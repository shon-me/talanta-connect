<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandCategory;
use App\Models\Creator;
use App\Models\CreatorCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_seeders_create_linked_profiles_and_are_repeatable(): void
    {
        Storage::fake('public');

        $this->seed();
        $this->seed();

        $this->assertSame(2, Brand::query()->count());
        $this->assertSame(2, Creator::query()->count());
        $this->assertSame(5, BrandCategory::query()->count());
        $this->assertSame(5, CreatorCategory::query()->count());
        $this->assertSame(2, Brand::query()->whereHas('brandCategories')->count());
        $this->assertSame(2, Creator::query()->whereHas('creatorCategories')->whereHas('wallets')->count());
        $this->assertSame(6, User::query()->count());
    }
}
