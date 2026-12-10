<?php

namespace Tests\Feature;

use App\Models\SelfDeclaration;
use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class SelfDeclarationTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    protected function verifiedUser(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $overrides));
    }

    public function test_a_user_may_hold_only_one_self_declaration(): void
    {
        Storage::fake('local');
        $user = $this->verifiedUser();

        $payload = ['document' => UploadedFile::fake()->create('declaration.pdf', 100, 'application/pdf')];
        $this->actingAs($user)->post('/dashboard/self-declaration', $payload)->assertRedirect();
        $this->actingAs($user)->post('/dashboard/self-declaration', $payload)->assertSessionHasErrors('document');

        $this->assertSame(1, SelfDeclaration::count());
    }

    public function test_admin_approval_grants_the_badge_and_rejection_does_not(): void
    {
        Storage::fake('local');
        $admin = $this->makeAdminWithPermission('manage verifications');
        $user = $this->verifiedUser();
        $type = VerificationType::create(['name' => 'Owner', 'slug' => 'owner', 'kind' => 'tier', 'price' => 149, 'is_active' => true]);
        Verification::create(['user_id' => $user->id, 'verification_type_id' => $type->id, 'status' => 'approved', 'verified_at' => now()]);

        $this->actingAs($user)->post('/dashboard/self-declaration', [
            'document' => UploadedFile::fake()->create('declaration.pdf', 100, 'application/pdf'),
        ]);
        $declaration = SelfDeclaration::sole();

        $this->assertNull($user->fresh()->highestVerifiedTier());

        $this->actingAs($admin)->post('/admin/self-declarations/'.$declaration->id.'/approve')->assertRedirect();
        $this->assertSame('owner', $user->fresh()->highestVerifiedTier());

        $this->actingAs($admin)->post('/admin/self-declarations/'.$declaration->id.'/reject', [
            'rejection_reason' => 'Document is illegible.',
        ])->assertRedirect();
        $this->assertNull($user->fresh()->highestVerifiedTier());
    }

    public function test_badge_shows_the_highest_approved_tier_only(): void
    {
        $user = $this->verifiedUser();
        $phone = VerificationType::create(['name' => 'Phone', 'slug' => 'phone', 'kind' => 'tier', 'price' => 0, 'is_active' => true]);
        $owner = VerificationType::create(['name' => 'Owner', 'slug' => 'owner', 'kind' => 'tier', 'price' => 149, 'is_active' => true]);

        Verification::create(['user_id' => $user->id, 'verification_type_id' => $phone->id, 'status' => 'approved', 'verified_at' => now()]);
        SelfDeclaration::create(['user_id' => $user->id, 'document_path' => '', 'status' => 'approved']);

        $this->assertSame('phone', $user->fresh()->highestVerifiedTier());

        Verification::create(['user_id' => $user->id, 'verification_type_id' => $owner->id, 'status' => 'approved', 'verified_at' => now()]);
        $this->assertSame('owner', $user->fresh()->highestVerifiedTier());
    }

    public function test_badge_component_renders_nothing_for_unverified_users(): void
    {
        $user = $this->verifiedUser();

        $html = view('components.verified-badge', ['user' => $user])->render();
        $this->assertSame('', trim($html));
    }

    public function test_non_admin_cannot_review_a_declaration(): void
    {
        Storage::fake('local');
        $user = $this->verifiedUser();
        $this->actingAs($user)->post('/dashboard/self-declaration', [
            'document' => UploadedFile::fake()->create('declaration.pdf', 100, 'application/pdf'),
        ]);
        $declaration = SelfDeclaration::sole();

        $this->actingAs($this->verifiedUser())
            ->post('/admin/self-declarations/'.$declaration->id.'/approve')
            ->assertForbidden();

        $this->assertSame('pending', $declaration->fresh()->status);
    }
}
