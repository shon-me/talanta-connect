<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandCategory;
use App\Models\Creator;
use App\Models\CreatorCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_roles_can_search_profiles_by_name_and_category(): void
    {
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        /** @var User $brandUser */
        $brandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        /** @var User $creatorUser */
        $creatorUser = User::factory()->createOne([
            'name' => 'Kito Films',
            'role_id' => $creatorRole->id,
            'is_active' => true,
        ]);
        $brand = Brand::create([
            'user_id' => $brandUser->id,
            'bio' => 'A local tea company.',
        ]);
        $creator = Creator::create([
            'user_id' => $creatorUser->id,
            'bio' => 'Short documentary work.',
        ]);
        $creatorCategory = CreatorCategory::create(['name' => 'Film']);
        $brandCategory = BrandCategory::create(['name' => 'Tea']);
        $creator->creatorCategories()->attach($creatorCategory);
        $brand->brandCategories()->attach($brandCategory);

        $this->actingAs($brandUser)
            ->getJson('/api/creators?search=Kito&category_id='.$creatorCategory->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Kito Films');

        $this->actingAs($brandUser)
            ->getJson('/api/brands?search=Tea&category_id='.$brandCategory->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.bio', 'A local tea company.');
    }
}
