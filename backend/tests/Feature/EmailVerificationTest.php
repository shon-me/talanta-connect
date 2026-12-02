<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_email_uses_the_branded_html_and_text_templates(): void
    {
        config(['app.frontend_url' => 'https://talanta.test']);
        $user = User::factory()->make(['name' => 'Ari']);
        $verificationUrl = 'https://api.talanta.test/api/email/verify/signed-link';
        $mail = (new VerifyEmailNotification($verificationUrl))->toMail($user);

        $html = view($mail->view['html'], $mail->viewData)->render();
        $text = view($mail->view['text'], $mail->viewData)->render();

        $this->assertStringContainsString('https://talanta.test/talanta-connect-logo.svg', $html);
        $this->assertStringContainsString($verificationUrl, $html);
        $this->assertStringContainsString('Verify my email', $html);
        $this->assertStringContainsString($verificationUrl, $text);
    }

    public function test_a_valid_verification_link_activates_the_account_and_redirects_to_the_frontend(): void
    {
        config(['app.frontend_url' => 'https://talanta.test']);
        $role = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $user = User::factory()->unverified()->create([
            'is_active' => false,
            'role_id' => $role->id,
        ]);
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->get($url);

        $response->assertRedirect();
        $location = parse_url($response->headers->get('Location'));
        parse_str($location['query'], $query);

        $this->assertSame('https', $location['scheme']);
        $this->assertSame('talanta.test', $location['host']);
        $this->assertSame('/email-verified', $location['path']);
        $this->assertSame('success', $query['status']);
        $this->assertSame($user->email, $query['email']);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_an_already_verified_address_gets_an_informative_frontend_result(): void
    {
        config(['app.frontend_url' => 'https://talanta.test']);
        $role = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->get($url);

        $response->assertRedirect();
        $location = parse_url($response->headers->get('Location'));
        parse_str($location['query'], $query);

        $this->assertSame('https://talanta.test', $location['scheme'].'://'.$location['host']);
        $this->assertSame('/email-verified', $location['path']);
        $this->assertSame('already', $query['status']);
        $this->assertSame($user->email, $query['email']);
    }

    public function test_an_expired_verification_link_redirects_to_the_frontend_without_verifying_the_user(): void
    {
        config(['app.frontend_url' => 'https://talanta.test']);
        $role = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $user = User::factory()->unverified()->create(['role_id' => $role->id]);
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->subMinute(),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->get($url);

        $response->assertRedirect('https://talanta.test/email-verified?status=invalid');
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertFalse($user->fresh()->is_active);
    }
}
