<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'amount',
        'unit',
        'category_id',
        'image',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get the category that owns the product
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the invoice items for the product
     */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Get the order items for the product
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the inventory transactions for the product
     */
    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    /**
     * Get the current stock from inventory transactions
     */
    public function getCurrentStock(): int
    {
        $inStock = $this->inventoryTransactions()
            ->where('type', 'in')
            ->sum('quantity');
        
        $outStock = $this->inventoryTransactions()
            ->where('type', 'out')
            ->sum('quantity');
        
        return $inStock - $outStock;
    }
}
