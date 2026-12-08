<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Verification;
use App\Models\VerificationDocument;
use App\Models\VerificationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VerificationKycTest extends TestCase
{
    use RefreshDatabase;

    protected function makeType(string $slug = 'nid'): VerificationType
    {
        return VerificationType::create([
            'name' => strtoupper($slug),
            'slug' => $slug,
            'is_active' => true,
        ]);
    }

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makeAdmin(): User
    {
        $admin = $this->makeUser();
        $role = Role::where('name', 'Admin')->first()
            ?? Role::create(['name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);
        $admin->assignRole($role);

        return $admin;
    }

    protected function makeVerification(User $user, VerificationType $type, array $overrides = []): Verification
    {
        return Verification::create(array_merge([
            'user_id' => $user->id,
            'verification_type_id' => $type->id,
            'status' => 'pending',
        ], $overrides));
    }

    public function test_user_can_view_the_verification_page(): void
    {
        $this->actingAs($this->makeUser())
            ->get('/dashboard/verification')
            ->assertOk();
    }

    public function test_user_can_submit_a_verification_document(): void
    {
        Storage::fake('local');

        $type = $this->makeType();
        $user = $this->makeUser();

        $this->actingAs($user)
            ->post('/dashboard/verification/submit', [
                'verification_type_id' => $type->id,
                'document' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $verification = Verification::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $verification->status);

        $document = VerificationDocument::where('verification_id', $verification->id)->firstOrFail();
        $this->assertSame('nid.pdf', $document->original_name);
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_user_cannot_submit_duplicate_verification_for_the_same_type(): void
    {
        Storage::fake('local');

        $type = $this->makeType();
        $user = $this->makeUser();
        $this->makeVerification($user, $type);

        $this->actingAs($user)
            ->post('/dashboard/verification/submit', [
                'verification_type_id' => $type->id,
                'document' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('document');

        $this->assertSame(1, Verification::where('user_id', $user->id)->count());
    }

    public function test_user_cannot_submit_disallowed_file_types(): void
    {
        Storage::fake('local');

        $type = $this->makeType();

        $this->actingAs($this->makeUser())
            ->post('/dashboard/verification/submit', [
                'verification_type_id' => $type->id,
                'document' => UploadedFile::fake()->create('malware.exe', 10),
            ])
            ->assertSessionHasErrors('document');

        $this->assertSame(0, Verification::count());
    }

    public function test_non_admin_cannot_access_the_verification_queue(): void
    {
        $this->actingAs($this->makeUser())
            ->get('/admin/verifications')
            ->assertForbidden();
    }

    public function test_admin_can_view_the_verification_queue(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/admin/verifications')
            ->assertOk();
    }

    public function test_admin_can_approve_a_pending_verification(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();
        UserProfile::create(['user_id' => $user->id, 'nid_number' => '1234567890']);
        $verification = $this->makeVerification($user, $this->makeType('nid'));

        $this->actingAs($admin)
            ->post('/admin/verifications/' . $verification->id . '/approve')
            ->assertRedirect();

        $verification->refresh();
        $this->assertSame('approved', $verification->status);
        $this->assertNotNull($verification->verified_at);
        $this->assertSame((string) $admin->id, $verification->verified_by);
        $this->assertTrue($verification->expires_at->between(now()->addDays(364), now()->addDays(366)));

        $this->assertNotNull($user->fresh()->profile->nid_verified_at);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'verification.approved',
            'auditable_id' => $verification->id,
        ]);

        $this->assertSame(1, $user->fresh()->notifications()->count());
    }

    public function test_admin_can_reject_a_pending_verification_with_a_reason(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();
        UserProfile::create(['user_id' => $user->id, 'nid_number' => '1234567890']);
        $verification = $this->makeVerification($user, $this->makeType('nid'));

        $this->actingAs($admin)
            ->post('/admin/verifications/' . $verification->id . '/reject', [
                'rejection_reason' => 'The document photo is blurred.',
            ])
            ->assertRedirect();

        $verification->refresh();
        $this->assertSame('rejected', $verification->status);
        $this->assertSame('The document photo is blurred.', $verification->rejection_reason);

        $this->assertNull($user->fresh()->profile->nid_verified_at);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'verification.rejected',
            'auditable_id' => $verification->id,
        ]);

        $this->assertSame(1, $user->fresh()->notifications()->count());
    }

    public function test_rejecting_requires_a_reason(): void
    {
        $admin = $this->makeAdmin();
        $verification = $this->makeVerification($this->makeUser(), $this->makeType());

        $this->actingAs($admin)
            ->post('/admin/verifications/' . $verification->id . '/reject', [])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame('pending', $verification->fresh()->status);
    }

    public function test_only_pending_verifications_can_be_approved(): void
    {
        $admin = $this->makeAdmin();
        $verification = $this->makeVerification(
            $this->makeUser(),
            $this->makeType(),
            ['status' => 'approved']
        );

        $this->actingAs($admin)
            ->post('/admin/verifications/' . $verification->id . '/approve')
            ->assertSessionHasErrors('verification');

        $this->assertSame('approved', $verification->fresh()->status);
        $this->assertNull($verification->fresh()->verified_at);
    }

    public function test_admin_can_download_a_private_kyc_document(): void
    {
        Storage::fake('local');

        $admin = $this->makeAdmin();
        $verification = $this->makeVerification($this->makeUser(), $this->makeType());
        Storage::disk('local')->put('verifications/1/nid.pdf', 'document-bytes');
        $document = VerificationDocument::create([
            'verification_id' => $verification->id,
            'path' => 'verifications/1/nid.pdf',
            'original_name' => 'nid.pdf',
            'mime_type' => 'application/pdf',
            'size' => 14,
        ]);

        $this->actingAs($admin)
            ->get('/admin/verifications/' . $verification->id . '/documents/' . $document->id)
            ->assertDownload('nid.pdf');
    }

    public function test_document_download_rejects_a_mismatched_verification(): void
    {
        Storage::fake('local');

        $admin = $this->makeAdmin();
        $type = $this->makeType();
        $verification = $this->makeVerification($this->makeUser(), $type);
        $other = $this->makeVerification($this->makeUser(), $type);
        Storage::disk('local')->put('verifications/1/nid.pdf', 'document-bytes');
        $document = VerificationDocument::create([
            'verification_id' => $other->id,
            'path' => 'verifications/1/nid.pdf',
            'original_name' => 'nid.pdf',
            'mime_type' => 'application/pdf',
            'size' => 14,
        ]);

        $this->actingAs($admin)
            ->get('/admin/verifications/' . $verification->id . '/documents/' . $document->id)
            ->assertNotFound();
    }

    public function test_non_admin_cannot_download_kyc_documents(): void
    {
        Storage::fake('local');

        $verification = $this->makeVerification($this->makeUser(), $this->makeType());
        $document = VerificationDocument::create([
            'verification_id' => $verification->id,
            'path' => 'verifications/1/nid.pdf',
            'original_name' => 'nid.pdf',
            'mime_type' => 'application/pdf',
            'size' => 14,
        ]);

        $this->actingAs($this->makeUser())
            ->get('/admin/verifications/' . $verification->id . '/documents/' . $document->id)
            ->assertForbidden();
    }
}
