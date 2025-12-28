<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InventoryController extends Controller
{
    /**
     * Display a listing of inventory transactions
     */
    public function index(Request $request)
    {
        $query = Inventory::with('product');

        // Filter by product
        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Filter by transaction type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by reference type
        if ($request->has('reference_type')) {
            $query->where('reference_type', $request->reference_type);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->to_date);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'transaction_date');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $inventories = $query->paginate($perPage);

        return response()->json($inventories);
    }

    /**
     * Store a new inventory transaction (adjustment)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'type' => 'required|in:in,out',
            'reference_type' => 'nullable|string',
            'notes' => 'nullable|string',
            'transaction_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $product = Product::findOrFail($request->product_id);

            // Check if type is 'out', ensure we have enough stock
            if ($request->type === 'out' && $product->amount < $request->quantity) {
                throw new \Exception("Insufficient stock for product: {$product->name}. Available: {$product->amount}, Requested: {$request->quantity}");
            }

            // Create inventory transaction
            $inventory = Inventory::create([
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
                'type' => $request->type,
                'reference_type' => $request->reference_type ?? 'adjustment',
                'reference_id' => null,
                'notes' => $request->notes,
                'transaction_date' => $request->transaction_date ?? now(),
            ]);

            // Update product amount
            if ($request->type === 'in') {
                $product->amount += $request->quantity;
            } else {
                $product->amount -= $request->quantity;
            }
            $product->save();

            DB::commit();

            return response()->json([
                'message' => 'Inventory transaction created successfully',
                'inventory' => $inventory->load('product')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create inventory transaction',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified inventory transaction
     */
    public function show(Inventory $inventory)
    {
        $inventory->load('product');
        
        return response()->json($inventory);
    }

    /**
     * Get inventory report for a specific product
     */
    public function productReport($productId)
    {
        $product = Product::findOrFail($productId);

        $transactions = Inventory::where('product_id', $productId)
            ->orderBy('transaction_date', 'desc')
            ->get();

        $totalIn = Inventory::where('product_id', $productId)
            ->where('type', 'in')
            ->sum('quantity');

        $totalOut = Inventory::where('product_id', $productId)
            ->where('type', 'out')
            ->sum('quantity');

        $currentStock = $totalIn - $totalOut;

        return response()->json([
            'product' => $product,
            'current_stock' => $currentStock,
            'product_amount' => $product->amount, // should match current_stock
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'transactions' => $transactions
        ]);
    }

    /**
     * Get overall inventory summary
     */
    public function summary()
    {
        $products = Product::with('inventoryTransactions')->get();

        $summary = $products->map(function ($product) {
            $totalIn = $product->inventoryTransactions()
                ->where('type', 'in')
                ->sum('quantity');

            $totalOut = $product->inventoryTransactions()
                ->where('type', 'out')
                ->sum('quantity');

            $currentStock = $totalIn - $totalOut;

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'current_stock' => $currentStock,
                'product_amount' => $product->amount,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'price' => $product->price,
                'stock_value' => $currentStock * $product->price,
            ];
        });

        $totalStockValue = $summary->sum('stock_value');

        return response()->json([
            'products' => $summary,
            'total_stock_value' => $totalStockValue
        ]);
    }

    /**
     * Get low stock products
     */
    public function lowStock(Request $request)
    {
        $threshold = $request->get('threshold', 10);

        $products = Product::where('amount', '<=', $threshold)
            ->where('is_active', true)
            ->get();

        return response()->json([
            'threshold' => $threshold,
            'low_stock_products' => $products
        ]);
    }

    /**
     * Update inventory transaction notes
     */
    public function update(Request $request, Inventory $inventory)
    {
        $validator = Validator::make($request->all(), [
            'notes' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $inventory->update([
            'notes' => $request->notes
        ]);

        return response()->json([
            'message' => 'Inventory transaction updated successfully',
            'inventory' => $inventory->load('product')
        ]);
    }

    /**
     * Remove the specified inventory transaction (not recommended)
     */
    public function destroy(Inventory $inventory)
    {
        return response()->json([
            'message' => 'Inventory transactions should not be deleted for audit purposes. Consider creating a reversal transaction instead.'
        ], 403);
    }
}
