<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Main categories
        $electronics = Category::create([
            'name' => 'Electronics',
            'description' => 'Electronic devices and accessories',
        ]);

        $clothing = Category::create([
            'name' => 'Clothing',
            'description' => 'Clothes and fashion items',
        ]);

        $food = Category::create([
            'name' => 'Food & Beverages',
            'description' => 'Food items and drinks',
        ]);

        $home = Category::create([
            'name' => 'Home & Garden',
            'description' => 'Home and garden products',
        ]);

        // Sub-categories for Electronics
        Category::create([
            'name' => 'Phones',
            'description' => 'Mobile phones and tablets',
            'parent_id' => $electronics->id,
        ]);

        Category::create([
            'name' => 'Laptops',
            'description' => 'Laptops and computers',
            'parent_id' => $electronics->id,
        ]);

        Category::create([
            'name' => 'Accessories',
            'description' => 'Electronic accessories',
            'parent_id' => $electronics->id,
        ]);

        // Sub-categories for Clothing
        Category::create([
            'name' => 'Men',
            'description' => 'Men clothing',
            'parent_id' => $clothing->id,
        ]);

        Category::create([
            'name' => 'Women',
            'description' => 'Women clothing',
            'parent_id' => $clothing->id,
        ]);

        // Sub-categories for Food
        Category::create([
            'name' => 'Snacks',
            'description' => 'Snacks and chips',
            'parent_id' => $food->id,
        ]);

        Category::create([
            'name' => 'Beverages',
            'description' => 'Drinks and juices',
            'parent_id' => $food->id,
        ]);
    }
}
