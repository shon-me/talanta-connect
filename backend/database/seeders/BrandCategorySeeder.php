<?php

namespace Database\Seeders;

use App\Models\BrandCategory;
use Illuminate\Database\Seeder;

class BrandCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Food & Beverage',
            'Fashion & Apparel',
            'Beauty & Personal Care',
            'Technology',
            'Travel & Hospitality',
        ] as $name) {
            BrandCategory::firstOrCreate(['name' => $name]);
        }
    }
}
