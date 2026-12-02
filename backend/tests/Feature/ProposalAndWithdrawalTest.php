<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Creator;
use App\Models\PaymentMethod;
use App\Models\Proposal;
use App\Models\Role;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WithdrawMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalAndWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_submission_and_brand_approval_create_a_pending_payment(): void
    {
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        /** @var User $brandUser */
        $brandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        /** @var User $creatorUser */
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        $brand = Brand::create(['user_id' => $brandUser->id]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);
        $proposal = Proposal::create([
            'brand_id' => $brand->id,
            'creator_id' => $creator->id,
            'initiated_by' => 'brand',
            'description' => 'Deliver a finished campaign video.',
            'amount' => 18000,
            'currency' => 'KSH',
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'accepted',
        ]);
        PaymentMethod::create([
            'brand_id' => $brand->id,
            'type' => 'manual',
            'details' => [],
            'is_default' => true,
        ]);

        $this->actingAs($creatorUser)
            ->postJson("/api/proposals/{$proposal->public_id}/complete")
            ->assertOk()
            ->assertJsonPath('work_status', 'submitted');

        $this->actingAs($brandUser)
            ->postJson("/api/proposals/{$proposal->public_id}/approve-completion")
            ->assertOk()
            ->assertJsonPath('proposal.work_status', 'approved')
            ->assertJsonPath('transaction.status', 'pending');

        $this->assertDatabaseHas('transactions', [
            'proposal_id' => $proposal->id,
            'type' => 'payment',
            'status' => 'pending',
            'amount' => 18000,
        ]);
        $this->assertDatabaseHas('wallets', [
            'creator_id' => $creator->id,
            'currency' => 'KSH',
            'balance' => 0,
        ]);
    }

    public function test_creator_can_initiate_a_proposal_without_supplying_their_own_profile_id(): void
    {
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        /** @var User $brandUser */
        $brandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        /** @var User $creatorUser */
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        $brand = Brand::create(['user_id' => $brandUser->id]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);

        $this->actingAs($creatorUser)
            ->postJson('/api/proposals', [
                'brand_id' => $brand->public_id,
                'description' => 'Create a product review.',
                'amount' => 1200,
                'currency' => 'KSH',
                'due_date' => now()->addDays(4)->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('initiated_by', 'creator')
            ->assertJsonPath('creator_id', $creator->id);
    }

    public function test_proposal_counter_terms_become_the_accepted_terms(): void
    {
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        /** @var User $brandUser */
        $brandUser = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        /** @var User $creatorUser */
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        $brand = Brand::create(['user_id' => $brandUser->id]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);
        $proposal = Proposal::create([
            'brand_id' => $brand->id,
            'creator_id' => $creator->id,
            'initiated_by' => 'brand',
            'description' => 'Create three product posts',
            'amount' => 1000,
            'currency' => 'KSH',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($creatorUser)
            ->postJson("/api/proposals/{$proposal->public_id}/responses", [
                'action' => 'counter',
                'message' => 'Please include a production fee.',
                'amount' => 1500,
                'due_date' => now()->addDays(7)->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('proposal.status', 'countered')
            ->assertJsonPath('proposal.amount', 1500);

        $this->actingAs($brandUser)
            ->postJson("/api/proposals/{$proposal->public_id}/responses", [
                'action' => 'accept',
                'message' => 'Agreed.',
            ])
            ->assertCreated()
            ->assertJsonPath('proposal.status', 'accepted')
            ->assertJsonPath('proposal.amount', 1500);

        $this->assertSame(2, $proposal->responses()->count());
    }

    public function test_pending_withdrawals_reserve_funds_and_completion_debits_once(): void
    {
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $staffRole = Role::create(['name' => 'STAFF', 'permision' => 'staff']);
        /** @var User $creatorUser */
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        /** @var User $staffUser */
        $staffUser = User::factory()->createOne(['role_id' => $staffRole->id, 'is_active' => true]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);
        $wallet = Wallet::create([
            'creator_id' => $creator->id,
            'currency' => 'KSH',
            'balance' => 5000,
        ]);
        $withdrawMethod = WithdrawMethod::create([
            'creator_id' => $creator->id,
            'type' => 'bank',
            'details' => ['account_label' => 'Primary'],
        ]);
        $withdrawalData = [
            'type' => 'withdraw',
            'wallet_id' => $wallet->id,
            'withdraw_method_id' => $withdrawMethod->id,
            'amount' => 3000,
        ];

        $this->actingAs($creatorUser)
            ->postJson('/api/transactions', $withdrawalData)
            ->assertCreated();

        $this->actingAs($creatorUser)
            ->postJson('/api/transactions', $withdrawalData)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $withdrawal = $creator->transactions()->firstOrFail();

        $this->actingAs($staffUser)
            ->patchJson("/api/transactions/{$withdrawal->public_id}/status", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('status', 'completed');

        $this->assertSame(2000, $wallet->fresh()->balance);
    }

    public function test_staged_withdrawals_reserve_funds_until_the_creator_submits_them(): void
    {
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        /** @var User $creatorUser */
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);
        $wallet = Wallet::create([
            'creator_id' => $creator->id,
            'currency' => 'KSH',
            'balance' => 5000,
        ]);
        $withdrawMethod = WithdrawMethod::create([
            'creator_id' => $creator->id,
            'type' => 'bank',
            'details' => ['account_label' => 'Primary'],
        ]);
        $request = [
            'wallet_id' => $wallet->id,
            'withdraw_method_id' => $withdrawMethod->id,
            'amount' => 3000,
        ];

        $response = $this->actingAs($creatorUser)
            ->postJson('/api/transactions/staged-withdrawals', $request)
            ->assertCreated()
            ->assertJsonPath('status', 'staged');

        $this->actingAs($creatorUser)
            ->postJson('/api/transactions/staged-withdrawals', $request)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $this->actingAs($creatorUser)
            ->postJson("/api/transactions/{$response->json('public_id')}/withdraw-now")
            ->assertOk()
            ->assertJsonPath('status', 'pending');
    }
}
