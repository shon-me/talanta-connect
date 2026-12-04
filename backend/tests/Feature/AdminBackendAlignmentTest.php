<?php

namespace Tests\Feature;

use App\Models\Brand;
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
        config()->set('filesystems.media_disk', 'r2');
        Storage::fake('r2');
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

        Storage::disk('r2')->assertExists($response->json('video_path'));
        Storage::disk('r2')->assertExists($response->json('poster_path'));

        $updatedResponse = $this->actingAs($admin)
            ->post("/api/heroSlides/{$response->json('id')}", [
                '_method' => 'PATCH',
                'video_path' => UploadedFile::fake()->create('new-hero.mp4', 100, 'video/mp4'),
                'poster_path' => UploadedFile::fake()->create('new-poster.jpg', 10, 'image/jpeg'),
                'title' => 'Creator stories',
                'subtitle' => 'A story begins with a collaboration.',
                'sort_order' => 0,
                'is_active' => '0',
            ]);

        $updatedResponse->assertOk()->assertJsonPath('is_active', false);
        $newVideoPath = $updatedResponse->json('video_path');
        $newPosterPath = $updatedResponse->json('poster_path');
        Storage::disk('r2')->assertMissing($response->json('video_path'));
        Storage::disk('r2')->assertMissing($response->json('poster_path'));
        Storage::disk('r2')->assertExists($newVideoPath);
        Storage::disk('r2')->assertExists($newPosterPath);

        $this->delete("/api/heroSlides/{$response->json('id')}")
            ->assertNoContent();
        Storage::disk('r2')->assertMissing($newVideoPath);
        Storage::disk('r2')->assertMissing($newPosterPath);
    }

    public function test_administrator_can_store_replace_and_delete_featured_images_on_r2(): void
    {
        config()->set('filesystems.media_disk', 'r2');
        Storage::fake('r2');
        $adminRole = Role::create(['name' => 'ADMINISTRATOR', 'permision' => 'admin']);
        $brandRole = Role::create(['name' => 'BRAND', 'permision' => 'brand']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $admin = User::factory()->createOne(['role_id' => $adminRole->id, 'is_active' => true]);
        $brandOwner = User::factory()->createOne(['role_id' => $brandRole->id, 'is_active' => true]);
        $creatorOwner = User::factory()->createOne(['role_id' => $creatorRole->id, 'is_active' => true]);
        $brand = Brand::create(['user_id' => $brandOwner->id]);
        $creator = Creator::create(['user_id' => $creatorOwner->id]);
        $imageContents = file_get_contents(database_path('seeders/img/apple-touch-icon.png'));

        $featuredBrandResponse = $this->actingAs($admin)
            ->post('/api/featuredBrands', [
                'brand_id' => $brand->id,
                'image_path' => UploadedFile::fake()->createWithContent('brand.png', $imageContents),
                'sort_order' => 0,
                'is_active' => '1',
            ]);

        $featuredBrandResponse->assertCreated();
        $oldBrandImagePath = $featuredBrandResponse->json('image_path');
        Storage::disk('r2')->assertExists($oldBrandImagePath);

        $featuredBrandUpdateResponse = $this->post(
            "/api/featuredBrands/{$featuredBrandResponse->json('id')}",
            [
                '_method' => 'PATCH',
                'image_path' => UploadedFile::fake()->createWithContent('brand-new.png', $imageContents),
            ],
        );

        $featuredBrandUpdateResponse->assertOk();
        $newBrandImagePath = $featuredBrandUpdateResponse->json('image_path');
        Storage::disk('r2')->assertMissing($oldBrandImagePath);
        Storage::disk('r2')->assertExists($newBrandImagePath);

        $this->delete("/api/featuredBrands/{$featuredBrandResponse->json('id')}")
            ->assertNoContent();
        Storage::disk('r2')->assertMissing($newBrandImagePath);

        $featuredCreatorResponse = $this->post('/api/featuredCreators', [
            'creator_id' => $creator->id,
            'image_path' => UploadedFile::fake()->createWithContent('creator.png', $imageContents),
            'sort_order' => 0,
            'is_active' => '1',
        ]);

        $featuredCreatorResponse->assertCreated();
        $creatorImagePath = $featuredCreatorResponse->json('image_path');
        Storage::disk('r2')->assertExists($creatorImagePath);

        $this->delete("/api/featuredCreators/{$featuredCreatorResponse->json('id')}")
            ->assertNoContent();
        Storage::disk('r2')->assertMissing($creatorImagePath);
    }

    public function test_administrator_can_store_replace_and_delete_user_images_on_r2(): void
    {
        config()->set('filesystems.media_disk', 'r2');
        Storage::fake('r2');
        $adminRole = Role::create(['name' => 'ADMINISTRATOR', 'permision' => 'admin']);
        $creatorRole = Role::create(['name' => 'CREATOR', 'permision' => 'creator']);
        $admin = User::factory()->createOne(['role_id' => $adminRole->id, 'is_active' => true]);
        $imageContents = file_get_contents(database_path('seeders/img/apple-touch-icon.png'));

        $createResponse = $this->actingAs($admin)
            ->post('/api/users', [
                'name' => 'R2 Avatar User',
                'email' => 'r2-avatar@example.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'user_image' => UploadedFile::fake()->createWithContent('avatar.png', $imageContents),
                'role_id' => $creatorRole->id,
            ]);

        $createResponse->assertCreated();
        $oldImagePath = $createResponse->json('user_image');
        Storage::disk('r2')->assertExists($oldImagePath);

        $updateResponse = $this->post("/api/users/{$createResponse->json('id')}", [
            '_method' => 'PATCH',
            'user_image' => UploadedFile::fake()->createWithContent('avatar-new.png', $imageContents),
        ]);

        $updateResponse->assertOk();
        $newImagePath = $updateResponse->json('user_image');
        Storage::disk('r2')->assertMissing($oldImagePath);
        Storage::disk('r2')->assertExists($newImagePath);

        $this->delete("/api/users/{$createResponse->json('id')}")
            ->assertNoContent();
        Storage::disk('r2')->assertMissing($newImagePath);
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
