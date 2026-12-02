<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Campaing;
use App\Models\Creator;
use App\Models\PaymentMethod;
use App\Models\Proposal;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_completion_credits_the_creator_wallet_only_once(): void
    {
        $staffRole = Role::create(['name' => 'STAFF', 'permision' => 'staff']);
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);

        /** @var User $staff */
        $staff = User::factory()->createOne(['role_id' => $staffRole->id, 'is_active' => true]);
        /** @var User $brandUser */
        $brandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        /** @var User $creatorUser */
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        $brand = Brand::create(['user_id' => $brandUser->id]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);
        $wallet = Wallet::create([
            'creator_id' => $creator->id,
            'currency' => 'KSH',
            'balance' => 0,
        ]);
        $campaign = Campaing::create([
            'brand_id' => $brand->id,
            'title' => 'Campaign',
            'status' => 'active',
        ]);
        $proposal = Proposal::create([
            'creator_id' => $creator->id,
            'brand_id' => $brand->id,
            'campaing_id' => $campaign->id,
            'initiated_by' => 'brand',
            'description' => 'Create campaign content',
            'amount' => 2500,
            'currency' => 'KSH',
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => 'accepted',
            'work_status' => 'approved',
        ]);
        $paymentMethod = PaymentMethod::create([
            'brand_id' => $brand->id,
            'type' => 'manual',
            'details' => [],
        ]);

        $this->actingAs($brandUser)
            ->postJson('/api/transactions', [
                'type' => 'payment',
                'proposal_id' => $proposal->public_id,
                'payment_method_id' => $paymentMethod->id,
            ])
            ->assertCreated();

        $transaction = Transaction::query()->latest('id')->firstOrFail();

        $this->actingAs($staff)
            ->patchJson("/api/transactions/{$transaction->public_id}/status", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('status', 'completed');

        $this->assertSame(2500, $wallet->fresh()->balance);

        $this->actingAs($staff)
            ->patchJson("/api/transactions/{$transaction->public_id}/status", ['status' => 'completed'])
            ->assertUnprocessable();

        $this->assertSame(2500, $wallet->fresh()->balance);
    }
}
