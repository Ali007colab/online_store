<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get categories
        $phones = Category::where('name', 'Phones')->first();
        $laptops = Category::where('name', 'Laptops')->first();
        $accessories = Category::where('name', 'Accessories')->first();
        $men = Category::where('name', 'Men')->first();
        $women = Category::where('name', 'Women')->first();
        $snacks = Category::where('name', 'Snacks')->first();
        $beverages = Category::where('name', 'Beverages')->first();

        // Electronics products
        if ($phones) {
            Product::create([
                'name' => 'iPhone 15 Pro',
                'description' => 'Latest iPhone with A17 chip',
                'price' => 999.99,
                'amount' => 50,
                'unit' => 'piece',
                'category_id' => $phones->id,
                'is_active' => true,
            ]);

            Product::create([
                'name' => 'Samsung Galaxy S24',
                'description' => 'Premium Android smartphone',
                'price' => 899.99,
                'amount' => 30,
                'unit' => 'piece',
                'category_id' => $phones->id,
                'is_active' => true,
            ]);
        }

        if ($laptops) {
            Product::create([
                'name' => 'MacBook Pro 16"',
                'description' => 'Powerful laptop for professionals',
                'price' => 2499.99,
                'amount' => 20,
                'unit' => 'piece',
                'category_id' => $laptops->id,
                'is_active' => true,
            ]);

            Product::create([
                'name' => 'Dell XPS 15',
                'description' => 'High-performance Windows laptop',
                'price' => 1799.99,
                'amount' => 15,
                'unit' => 'piece',
                'category_id' => $laptops->id,
                'is_active' => true,
            ]);
        }

        if ($accessories) {
            Product::create([
                'name' => 'USB-C Cable',
                'description' => 'Fast charging USB-C cable 2m',
                'price' => 19.99,
                'amount' => 200,
                'unit' => 'piece',
                'category_id' => $accessories->id,
                'is_active' => true,
            ]);

            Product::create([
                'name' => 'Wireless Mouse',
                'description' => 'Ergonomic wireless mouse',
                'price' => 29.99,
                'amount' => 100,
                'unit' => 'piece',
                'category_id' => $accessories->id,
                'is_active' => true,
            ]);
        }

        // Clothing products
        if ($men) {
            Product::create([
                'name' => 'Men T-Shirt',
                'description' => 'Cotton t-shirt for men',
                'price' => 25.99,
                'amount' => 150,
                'unit' => 'piece',
                'category_id' => $men->id,
                'is_active' => true,
            ]);

            Product::create([
                'name' => 'Men Jeans',
                'description' => 'Blue denim jeans',
                'price' => 59.99,
                'amount' => 80,
                'unit' => 'piece',
                'category_id' => $men->id,
                'is_active' => true,
            ]);
        }

        if ($women) {
            Product::create([
                'name' => 'Women Dress',
                'description' => 'Elegant summer dress',
                'price' => 79.99,
                'amount' => 60,
                'unit' => 'piece',
                'category_id' => $women->id,
                'is_active' => true,
            ]);
        }

        // Food products
        if ($snacks) {
            Product::create([
                'name' => 'Potato Chips',
                'description' => 'Crispy potato chips',
                'price' => 3.99,
                'amount' => 500,
                'unit' => 'bag',
                'category_id' => $snacks->id,
                'is_active' => true,
            ]);
        }

        if ($beverages) {
            Product::create([
                'name' => 'Orange Juice',
                'description' => 'Fresh orange juice 1L',
                'price' => 4.99,
                'amount' => 300,
                'unit' => 'liter',
                'category_id' => $beverages->id,
                'is_active' => true,
            ]);

            Product::create([
                'name' => 'Mineral Water',
                'description' => 'Natural mineral water 1.5L',
                'price' => 1.99,
                'amount' => 1000,
                'unit' => 'liter',
                'category_id' => $beverages->id,
                'is_active' => true,
            ]);
        }
    }
}
