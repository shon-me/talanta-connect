<?php

namespace Tests\Feature;

use App\Models\BrandCategory;
use App\Models\CreatorCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_and_edit_brand_and_creator_categories(): void
    {
        $admin = $this->createUser('ADMINISTRATOR', 'admin');
        $brandCategory = BrandCategory::create(['name' => 'Food']);
        $creatorCategory = CreatorCategory::create(['name' => 'Film']);

        $this->actingAs($admin)
            ->postJson('/api/brandCategories', ['name' => 'Retail'])
            ->assertCreated()
            ->assertJsonPath('name', 'Retail');

        $this->actingAs($admin)
            ->patchJson("/api/brandCategories/{$brandCategory->id}", ['name' => 'Hospitality'])
            ->assertOk()
            ->assertJsonPath('name', 'Hospitality');

        $this->actingAs($admin)
            ->postJson('/api/creatorCategories', ['name' => 'Music'])
            ->assertCreated()
            ->assertJsonPath('name', 'Music');

        $this->actingAs($admin)
            ->patchJson("/api/creatorCategories/{$creatorCategory->id}", ['name' => 'Photography'])
            ->assertOk()
            ->assertJsonPath('name', 'Photography');

        $this->assertDatabaseHas('brand_categories', ['id' => $brandCategory->id, 'name' => 'Hospitality']);
        $this->assertDatabaseHas('creator_categories', ['id' => $creatorCategory->id, 'name' => 'Photography']);
    }

    public function test_category_names_must_be_unique_within_their_category_type(): void
    {
        $admin = $this->createUser('ADMINISTRATOR', 'admin');
        BrandCategory::create(['name' => 'Food']);
        CreatorCategory::create(['name' => 'Film']);

        $this->actingAs($admin)
            ->postJson('/api/brandCategories', ['name' => 'Food'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($admin)
            ->postJson('/api/creatorCategories', ['name' => 'Film'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_staff_cannot_manage_categories(): void
    {
        $staff = $this->createUser('STAFF', 'staff');

        $this->actingAs($staff)
            ->postJson('/api/brandCategories', ['name' => 'Retail'])
            ->assertForbidden();
    }

    private function createUser(string $roleName, string $permission): User
    {
        $role = Role::create(['name' => $roleName, 'permision' => $permission]);

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }
}
