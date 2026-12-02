<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ResendVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unverified_account_can_request_a_new_verification_email(): void
    {
        $user = $this->createUser();
        Notification::fake();

        $this->postJson('/api/email/resend', ['email' => $user->email])
            ->assertOk()
            ->assertJson(['message' => 'A new verification email has been sent.']);

        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_a_verified_account_cannot_request_another_verification_email(): void
    {
        $user = $this->createUser(verified: true);
        Notification::fake();

        $this->postJson('/api/email/resend', ['email' => $user->email])
            ->assertStatus(409)
            ->assertJson(['message' => 'This email address is already verified.']);

        Notification::assertNothingSent();
    }

    public function test_resend_returns_not_found_for_an_unknown_email(): void
    {
        $this->postJson('/api/email/resend', ['email' => 'unknown@example.com'])
            ->assertNotFound();
    }

    private function createUser(bool $verified = false): User
    {
        $role = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);

        return User::factory()
            ->when(! $verified, fn ($factory) => $factory->unverified())
            ->create(['role_id' => $role->id]);
    }
}
