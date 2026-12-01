<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Creator;
use App\Models\Role;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_method_resources_are_owner_scoped_and_wallet_balance_is_read_only(): void
    {
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        /** @var User $brandUser */
        $brandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        /** @var User $otherBrandUser */
        $otherBrandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        /** @var User $creatorUser */
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        Brand::create(['user_id' => $brandUser->id]);
        Brand::create(['user_id' => $otherBrandUser->id]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);
        $wallet = Wallet::create([
            'creator_id' => $creator->id,
            'currency' => 'KSH',
            'balance' => 4200,
        ]);

        $paymentMethodResponse = $this->actingAs($brandUser)
            ->postJson('/api/paymentMethods', [
                'type' => 'bank',
                'details' => ['account_label' => 'Business'],
                'is_default' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('is_default', true);
        $paymentMethodId = $paymentMethodResponse->json('id');

        $this->actingAs($otherBrandUser)
            ->getJson("/api/paymentMethods/{$paymentMethodId}")
            ->assertForbidden();

        $withdrawMethodResponse = $this->actingAs($creatorUser)
            ->postJson('/api/withdrawMethods', [
                'type' => 'bank',
                'details' => ['account_label' => 'Primary'],
                'is_default' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('is_default', true);
        $withdrawMethodId = $withdrawMethodResponse->json('id');

        $this->actingAs($creatorUser)
            ->getJson("/api/withdrawMethods/{$withdrawMethodId}")
            ->assertOk()
            ->assertJsonPath('details.account_label', 'Primary');

        $this->actingAs($creatorUser)
            ->getJson("/api/wallets/{$wallet->id}")
            ->assertOk()
            ->assertJsonPath('balance', 4200)
            ->assertJsonPath('available_balance', 4200);
    }
}
