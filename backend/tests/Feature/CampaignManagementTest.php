<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_brands_manage_only_their_own_campaigns(): void
    {
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        /** @var User $brandUser */
        $brandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        /** @var User $otherBrandUser */
        $otherBrandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        Brand::create(['user_id' => $brandUser->id]);
        Brand::create(['user_id' => $otherBrandUser->id]);

        $campaign = $this->actingAs($brandUser)
            ->postJson('/api/campaings', [
                'title' => 'Spring Launch',
                'description' => 'A sample campaign.',
                'budget' => 10000,
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'draft');
        $campaignId = $campaign->json('public_id');

        $this->actingAs($brandUser)
            ->patchJson("/api/campaings/{$campaignId}", ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('status', 'active');

        $this->actingAs($otherBrandUser)
            ->patchJson("/api/campaings/{$campaignId}", ['title' => 'Taken over'])
            ->assertForbidden();
    }
}
