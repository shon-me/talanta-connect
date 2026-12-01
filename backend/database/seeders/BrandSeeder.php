<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = Role::query()->where('name', 'BRAND')->firstOrFail()->id;

        $brands = [
            [
                'name' => 'Kijani Coffee',
                'email' => 'kijani.brand@example.test',
                'bio' => 'A fictional independent coffee roaster focused on East African beans.',
                'categories' => ['Food & Beverage'],
            ],
            [
                'name' => 'Mwangaza Wear',
                'email' => 'mwangaza.brand@example.test',
                'bio' => 'A fictional apparel label making everyday clothing in small batches.',
                'categories' => ['Fashion & Apparel'],
            ],
        ];

        foreach ($brands as $brandData) {
            $user = User::query()->firstOrCreate(
                ['email' => $brandData['email']],
                [
                    'name' => $brandData['name'],
                    'password' => Str::random(64),
                    'role_id' => $roleId,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
            $brand = Brand::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['bio' => $brandData['bio']],
            );
            $categoryIds = BrandCategory::query()
                ->whereIn('name', $brandData['categories'])
                ->pluck('id');

            $brand->brandCategories()->sync($categoryIds);
        }
    }
}
