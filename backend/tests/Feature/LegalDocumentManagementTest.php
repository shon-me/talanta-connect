<?php

namespace Tests\Feature;

use App\Models\LegalDocument;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalDocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_legal_documents_are_publicly_readable(): void
    {
        $document = LegalDocument::create([
            'slug' => 'privacy-policy',
            'title' => 'Privacy Policy',
            'content' => 'How we handle information.',
        ]);

        $this->getJson('/api/legal-documents/privacy-policy')
            ->assertOk()
            ->assertJsonPath('slug', $document->slug)
            ->assertJsonPath('content', $document->content);
    }

    public function test_administrator_can_edit_and_download_legal_documents(): void
    {
        $admin = $this->createUser('ADMINISTRATOR');
        $document = $this->createDocument();

        $this->actingAs($admin)
            ->putJson("/api/legal-documents/{$document->slug}", [
                'title' => 'Updated Privacy Policy',
                'content' => 'Updated policy text.',
            ])
            ->assertOk()
            ->assertJsonPath('title', 'Updated Privacy Policy')
            ->assertJsonPath('content', 'Updated policy text.');

        $this->actingAs($admin)
            ->get("/api/legal-documents/{$document->slug}/download")
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=privacy-policy.md')
            ->assertSeeText('Updated policy text.');
    }

    public function test_staff_can_download_but_cannot_edit_legal_documents(): void
    {
        $staff = $this->createUser('STAFF');
        $document = $this->createDocument();

        $this->actingAs($staff)
            ->get("/api/legal-documents/{$document->slug}/download")
            ->assertOk()
            ->assertSeeText($document->content);

        $this->actingAs($staff)
            ->putJson("/api/legal-documents/{$document->slug}", [
                'title' => 'Changed by staff',
                'content' => 'Not allowed.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('legal_documents', [
            'id' => $document->id,
            'title' => $document->title,
            'content' => $document->content,
        ]);
    }

    public function test_regular_users_cannot_download_legal_documents(): void
    {
        $creator = $this->createUser('CREATOR');
        $document = $this->createDocument();

        $this->actingAs($creator)
            ->get("/api/legal-documents/{$document->slug}/download")
            ->assertForbidden();
    }

    public function test_seeded_documents_are_created_once_without_overwriting_admin_edits(): void
    {
        $this->seed(LegalDocumentSeeder::class);
        $document = LegalDocument::query()->where('slug', 'privacy-policy')->firstOrFail();
        $contact = LegalDocument::query()->where('slug', 'contact')->firstOrFail();
        $document->update(['content' => 'Administrator-edited policy.']);

        $this->seed(LegalDocumentSeeder::class);

        $this->assertSame(6, LegalDocument::count());
        $this->assertSame('Administrator-edited policy.', $document->fresh()->content);
        $this->assertStringContainsString('TATUZI TECH SOLUTIONS', $contact->content);
        $this->assertStringContainsString('GERSHON NGETICH', $contact->content);
        $this->assertStringContainsString('ngetichgershon@gmail.com', $contact->content);
    }

    private function createDocument(): LegalDocument
    {
        return LegalDocument::create([
            'slug' => 'privacy-policy',
            'title' => 'Privacy Policy',
            'content' => 'Original policy text.',
        ]);
    }

    private function createUser(string $roleName): User
    {
        $role = Role::create(['name' => $roleName, 'permision' => strtolower($roleName)]);

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }
}
