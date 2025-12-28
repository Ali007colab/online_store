<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    /**
     * Display a listing of orders
     */
    public function index(Request $request)
    {
        $query = Order::with('items.product');

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search by customer name or email
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $orders = $query->paginate($perPage);

        return response()->json($orders);
    }

    /**
     * Store a newly created order
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'nullable|email',
            'customer_phone' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $totalPrice = 0;
            $orderItems = [];

            // Calculate total and prepare order items
            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                
                // Check stock availability
                $currentStock = $product->amount;
                if ($currentStock < $item['quantity']) {
                    throw new \Exception("Insufficient stock for product: {$product->name}. Available: {$currentStock}, Requested: {$item['quantity']}");
                }

                $subtotal = $product->price * $item['quantity'];
                $totalPrice += $subtotal;

                $orderItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                    'subtotal' => $subtotal,
                ];
            }

            // Create order
            $order = Order::create([
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'customer_phone' => $request->customer_phone,
                'customer_address' => $request->customer_address,
                'total_price' => $totalPrice,
                'status' => 'pending',
                'notes' => $request->notes,
            ]);

            // Create order items and update inventory
            foreach ($orderItems as $itemData) {
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price' => $itemData['price'],
                    'subtotal' => $itemData['subtotal'],
                ]);

                $product = Product::findOrFail($itemData['product_id']);
                
                // Update product amount
                $product->amount -= $itemData['quantity'];
                $product->save();

                // Create inventory transaction
                Inventory::create([
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'type' => 'out',
                    'reference_type' => 'order',
                    'reference_id' => $order->id,
                    'notes' => "Order #$order->id - {$product->name}",
                    'transaction_date' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order->load('items.product')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified order
     */
    public function show(Order $order)
    {
        $order->load('items.product', 'inventoryTransactions');
        
        return response()->json($order);
    }

    /**
     * Update the specified order
     */
    public function update(Request $request, Order $order)
    {
        $validator = Validator::make($request->all(), [
            'customer_name' => 'string|max:255',
            'customer_email' => 'nullable|email',
            'customer_phone' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'status' => 'in:pending,processing,shipped,delivered,cancelled',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $order->update($request->only([
            'customer_name',
            'customer_email',
            'customer_phone',
            'customer_address',
            'status',
            'notes',
        ]));

        return response()->json([
            'message' => 'Order updated successfully',
            'order' => $order->load('items.product')
        ]);
    }

    /**
     * Cancel an order and restore inventory
     */
    public function cancel(Order $order)
    {
        if ($order->status === 'cancelled') {
            return response()->json([
                'message' => 'Order is already cancelled'
            ], 400);
        }

        if (in_array($order->status, ['shipped', 'delivered'])) {
            return response()->json([
                'message' => 'Cannot cancel order that has been shipped or delivered'
            ], 400);
        }

        try {
            DB::beginTransaction();

            // Restore inventory for each order item
            foreach ($order->items as $item) {
                $product = Product::findOrFail($item->product_id);
                $product->amount += $item->quantity;
                $product->save();

                // Create inventory transaction for return
                Inventory::create([
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'type' => 'in',
                    'reference_type' => 'order_cancelled',
                    'reference_id' => $order->id,
                    'notes' => "Order #$order->id cancelled - {$product->name}",
                    'transaction_date' => now(),
                ]);
            }

            $order->update(['status' => 'cancelled']);

            DB::commit();

            return response()->json([
                'message' => 'Order cancelled successfully',
                'order' => $order->load('items.product')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to cancel order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified order
     */
    public function destroy(Order $order)
    {
        if ($order->status !== 'cancelled' && $order->status !== 'delivered') {
            return response()->json([
                'message' => 'Can only delete cancelled or delivered orders'
            ], 400);
        }

        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully'
        ], 200);
    }
}
