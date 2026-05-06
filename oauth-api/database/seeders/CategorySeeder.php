<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            ['name' => 'Electronics', 'slug' => 'electronics'],
            ['name' => 'Clothing', 'slug' => 'clothing'],
            ['name' => 'Home & Living', 'slug' => 'home-living'],
            ['name' => 'Books', 'slug' => 'books'],
            ['name' => 'Sports', 'slug' => 'sports'],
            ['name' => 'Toys', 'slug' => 'toys'],
            ['name' => 'Beauty', 'slug' => 'beauty'],
            ['name' => 'Automotive', 'slug' => 'automotive'],
        ];

        foreach ($categories as $cat) {
            Category::create($cat);
        }

        $this->command->info('✓ Created ' . count($categories) . ' categories');
    }
}
