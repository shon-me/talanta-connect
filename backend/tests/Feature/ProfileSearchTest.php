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

    public function test_guests_can_load_brand_and_creator_directories_with_profile_photos(): void
    {
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $brandUser = User::factory()->createOne([
            'role_id' => $brandRole->id,
            'is_active' => true,
            'user_image' => 'user-images/brand.jpg',
        ]);
        $creatorUser = User::factory()->createOne([
            'role_id' => $creatorRole->id,
            'is_active' => true,
            'user_image' => 'user-images/creator.jpg',
        ]);
        Brand::create(['user_id' => $brandUser->id]);
        Creator::create(['user_id' => $creatorUser->id]);

        $this->getJson('/api/brands')
            ->assertOk()
            ->assertJsonPath('data.0.user.user_image', 'user-images/brand.jpg');
        $this->getJson('/api/creators')
            ->assertOk()
            ->assertJsonPath('data.0.user.user_image', 'user-images/creator.jpg');
    }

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

    public function test_directory_search_is_scoped_to_any_selected_categories(): void
    {
        $role = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $user = User::factory()->createOne([
            'name' => 'Local Market',
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $brand = Brand::create(['user_id' => $user->id]);
        $food = BrandCategory::create(['name' => 'Food']);
        $technology = BrandCategory::create(['name' => 'Technology']);
        $brand->brandCategories()->attach([$food->id, $technology->id]);

        $this->getJson('/api/brands?'.http_build_query([
            'search' => 'Technology',
            'category_ids' => [$food->id],
        ]))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/brands?'.http_build_query([
            'search' => 'Technology',
            'category_ids' => [$food->id, $technology->id],
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Local Market');

        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $creatorUser = User::factory()->createOne([
            'name' => 'Independent Creator',
            'role_id' => $creatorRole->id,
            'is_active' => true,
        ]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);
        $film = CreatorCategory::create(['name' => 'Film']);
        $music = CreatorCategory::create(['name' => 'Music']);
        $creator->creatorCategories()->attach([$film->id, $music->id]);

        $this->getJson('/api/creators?'.http_build_query([
            'search' => 'Music',
            'category_ids' => [$film->id],
        ]))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/creators?'.http_build_query([
            'search' => 'Music',
            'category_ids' => [$film->id, $music->id],
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Independent Creator');
    }

    public function test_profiles_require_at_least_one_role_category_and_sync_selected_categories(): void
    {
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);
        $creatorCategory = CreatorCategory::create(['name' => 'Photography']);

        $this->actingAs($creatorUser)
            ->patchJson("/api/creators/{$creator->public_id}", [
                'bio' => 'Portrait and product photography.',
                'category_ids' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_ids');

        $this->patchJson("/api/creators/{$creator->public_id}", [
            'bio' => 'Portrait and product photography.',
            'category_ids' => [$creatorCategory->id],
        ])
            ->assertOk()
            ->assertJsonPath('creator_categories.0.id', $creatorCategory->id);

        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $brandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        $brand = Brand::create(['user_id' => $brandUser->id]);
        $brandCategory = BrandCategory::create(['name' => 'Food']);

        $this->actingAs($brandUser)
            ->patchJson("/api/brands/{$brand->public_id}", [
                'bio' => 'A food company.',
                'category_ids' => [$brandCategory->id],
            ])
            ->assertOk()
            ->assertJsonPath('brand_categories.0.id', $brandCategory->id);
    }
}
