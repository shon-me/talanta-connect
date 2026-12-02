<?php

namespace Database\Seeders;

use App\Models\Creator;
use App\Models\CreatorCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = Role::query()->where('name', 'CREATOR')->firstOrFail()->id;

        $creators = [
            [
                'name' => 'Amina Wanjiku',
                'email' => 'amina.creator@example.test',
                'bio' => 'A fictional food creator sharing home cooking and local ingredients.',
                'categories' => ['Food', 'Photography'],
            ],
            [
                'name' => 'Noah Otieno',
                'email' => 'noah.creator@example.test',
                'bio' => 'A fictional creator covering style, movement, and everyday fitness.',
                'categories' => ['Fashion', 'Fitness'],
            ],
            [
                'name' => 'Krill Shots',
                'email' => 'krill.creator@example.test',
                'bio' => 'A fictional creator covering style, movement, and everyday fitness.',
                'categories' => ['Fashion', 'Fitness'],
            ],
            [
                'name' => 'Grey The Creator',
                'email' => 'grey.creator@example.test',
                'bio' => 'A fictional creator covering style, movement, and everyday fitness.',
                'categories' => ['Fashion', 'Fitness'],
            ],
            [
                'name' => 'Hillary King',
                'email' => 'hillary.creator@example.test',
                'bio' => 'A fictional creator covering style, movement, and everyday fitness.',
                'categories' => ['Fashion', 'Fitness'],
            ],
            [
                'name' => 'Max Mwenda',
                'email' => 'max.creator@example.test',
                'bio' => 'A fictional creator covering style, movement, and everyday fitness.',
                'categories' => ['Fashion', 'Fitness'],
            ],
            [
                'name' => 'Javan Mboya',
                'email' => 'javan.creator@example.test',
                'bio' => 'A fictional creator covering style, movement, and everyday fitness.',
                'categories' => ['Fashion', 'Fitness'],
            ],
        ];

        foreach ($creators as $creatorData) {
            $user = User::query()->firstOrCreate(
                ['email' => $creatorData['email']],
                [
                    'name' => $creatorData['name'],
                    'password' => 'password',
                    'role_id' => $roleId,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
            $creator = Creator::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['bio' => $creatorData['bio']],
            );
            $categoryIds = CreatorCategory::query()
                ->whereIn('name', $creatorData['categories'])
                ->pluck('id');

            $creator->creatorCategories()->sync($categoryIds);
            $creator->wallets()->firstOrCreate(
                ['currency' => 'KSH'],
                ['balance' => 0],
            );
        }
    }
}
