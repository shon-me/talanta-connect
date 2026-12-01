<?php

namespace Database\Seeders;

use App\Models\CreatorCategory;
use Illuminate\Database\Seeder;

class CreatorCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Food',
            'Fashion',
            'Photography',
            'Fitness',
            'Gaming',
        ] as $name) {
            CreatorCategory::firstOrCreate(['name' => $name]);
        }
    }
}
