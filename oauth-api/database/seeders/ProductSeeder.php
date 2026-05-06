<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run()
    {
        // Make sure we have sellers
        $sellers = User::where('role', 'seller')->get();

        if ($sellers->isEmpty()) {
            // Create 5 sample sellers
            $sellers = User::factory(5)->create([
                'role' => 'seller',
                'is_verified' => true,
            ]);
        }

        $categories = Category::all();

        $this->command->info('Creating 1,000 products... This may take a moment.');

        $products = [];

        for ($i = 1; $i <= 1000; $i++) {
            $seller = $sellers->random();
            $category = $categories->random();
            $price = rand(100, 50000) / 100;
            $stock = rand(0, 500);

            $products[] = [
                'seller_id' => $seller->id,
                'category_id' => $category->id,
                'name' => $this->generateProductName($category->name, $i),
                'slug' => 'product-' . Str::random(12),
                'description' => $this->generateDescription(),
                'price' => $price,
                'stock' => $stock,
                'images' => json_encode(['https://picsum.photos/id/' . rand(1, 200) . '/400/400']),
                'status' => $stock > 0 ? 'active' : 'out_of_stock',
                'views' => rand(0, 5000),
                'rating_avg' => rand(0, 50) / 10,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Show progress every 100 items
            if ($i % 100 == 0) {
                Product::insert($products);
                $products = [];
                $this->command->info("✓ Created {$i} products");
            }
        }

        // Insert remaining products
        if (!empty($products)) {
            Product::insert($products);
        }

        $this->command->info('✓ TOTAL: 1,000 products created successfully!');
    }

    private function generateProductName($category, $index)
    {
        $prefixes = ['Premium', 'Deluxe', 'Pro', 'Ultra', 'Smart', 'Essential', 'Classic', 'Modern'];
        $prefix = $prefixes[array_rand($prefixes)];
        return "{$prefix} {$category} Item #{$index}";
    }

    private function generateDescription()
    {
        $descriptions = [
            "High-quality product with excellent features. Perfect for everyday use.",
            "Premium quality at an affordable price. Satisfaction guaranteed.",
            "Best-selling product with thousands of happy customers.",
            "Limited stock available. Order now while supplies last!",
            "Features modern design and reliable performance.",
        ];
        return $descriptions[array_rand($descriptions)];
    }
}
