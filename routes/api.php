<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\InventoryController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Public routes (no authentication required as per requirements)
Route::prefix('v1')->group(function () {
    
    // Categories routes
    Route::apiResource('categories', CategoryController::class);
    
    // Products routes
    Route::apiResource('products', ProductController::class);
    
    // Invoices routes
    Route::apiResource('invoices', InvoiceController::class);
    
    // Orders routes
    Route::apiResource('orders', OrderController::class);
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
    
    // Inventory routes
    Route::apiResource('inventories', InventoryController::class)->except(['destroy']);
    Route::get('inventory/product/{productId}', [InventoryController::class, 'productReport']);
    Route::get('inventory/summary', [InventoryController::class, 'summary']);
    Route::get('inventory/low-stock', [InventoryController::class, 'lowStock']);
    
});
