<?php

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\HeroSlide;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBackendAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_upload_a_video_poster_and_required_slide_copy(): void
    {
        Storage::fake('public');
        $role = Role::create(['name' => 'ADMINISTRATOR', 'permision' => 'admin']);
        $admin = User::factory()->createOne(['role_id' => $role->id, 'is_active' => true]);

        $response = $this->actingAs($admin)
            ->post('/api/heroSlides', [
                'video_path' => UploadedFile::fake()->create('hero.mp4', 100, 'video/mp4'),
                'poster_path' => UploadedFile::fake()->create('poster.jpg', 10, 'image/jpeg'),
                'title' => 'Creator stories',
                'subtitle' => 'A story begins with a collaboration.',
                'sort_order' => 0,
                'is_active' => '1',
            ]);

        $response->assertCreated()
            ->assertJsonPath('title', 'Creator stories')
            ->assertJsonPath('subtitle', 'A story begins with a collaboration.');

        Storage::disk('public')->assertExists($response->json('video_path'));
        Storage::disk('public')->assertExists($response->json('poster_path'));

        $this->actingAs($admin)
            ->post("/api/heroSlides/{$response->json('id')}", [
                '_method' => 'PATCH',
                'title' => 'Creator stories',
                'subtitle' => 'A story begins with a collaboration.',
                'sort_order' => 0,
                'is_active' => '0',
            ])
            ->assertOk()
            ->assertJsonPath('is_active', false);
    }

    public function test_staff_and_administrator_can_access_admin_account_resources(): void
    {
        foreach (['STAFF', 'ADMINISTRATOR'] as $name) {
            $role = Role::create(['name' => $name, 'permision' => strtolower($name)]);
            $user = User::factory()->createOne(['role_id' => $role->id, 'is_active' => true]);

            $this->actingAs($user)
                ->getJson('/api/users')
                ->assertOk();
        }
    }

    public function test_administrator_can_update_landing_content_and_staff_cannot(): void
    {
        $staffRole = Role::create(['name' => 'STAFF', 'permision' => 'staff']);
        $staff = User::factory()->createOne(['role_id' => $staffRole->id, 'is_active' => true]);
        $adminRole = Role::create(['name' => 'ADMINISTRATOR', 'permision' => 'admin']);
        $admin = User::factory()->createOne(['role_id' => $adminRole->id, 'is_active' => true]);
        $slide = HeroSlide::create([
            'video_path' => '',
            'poster_path' => '',
            'title' => 'Before',
            'subtitle' => 'Original copy',
            'sort_order' => 0,
            'is_active' => true,
        ]);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $creatorUser = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        $creator = Creator::create(['user_id' => $creatorUser->id]);

        $this->actingAs($staff)
            ->patchJson("/api/heroSlides/{$slide->id}", [
                'title' => 'Staff edit',
                'sort_order' => 0,
                'is_active' => true,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patchJson("/api/heroSlides/{$slide->id}", [
                'title' => 'Updated',
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('title', 'Updated');

        $this->actingAs($admin)
            ->postJson('/api/featuredCreators', [
                'creator_id' => $creator->id,
                'sort_order' => 0,
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('creator_id', $creator->id);
    }
}
