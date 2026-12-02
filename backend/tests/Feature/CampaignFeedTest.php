<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandCategory;
use App\Models\Campaing;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_returns_matching_active_campaigns_only(): void
    {
        $role = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $user = User::factory()->createOne([
            'name' => 'Kahawa Roasters',
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $brand = Brand::create(['user_id' => $user->id]);
        $category = BrandCategory::create(['name' => 'Food and Beverage']);
        $brand->brandCategories()->attach($category);

        $this->getJson('/api/brandCategories')
            ->assertOk()
            ->assertJsonPath('0.id', $category->id)
            ->assertJsonPath('0.name', 'Food and Beverage');

        Campaing::create([
            'brand_id' => $brand->id,
            'title' => 'Summer Coffee Launch',
            'status' => 'active',
        ]);
        Campaing::create([
            'brand_id' => $brand->id,
            'title' => 'Coffee Draft',
            'status' => 'draft',
        ]);

        $response = $this->getJson('/api/feed?search=Kahawa&brand_category_id='.$category->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Summer Coffee Launch');

        $this->assertArrayNotHasKey('email', $response->json('data.0.brand.user'));
    }
}
