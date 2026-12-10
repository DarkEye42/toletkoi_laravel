<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationDocument;
use App\Models\VerificationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerificationEvidenceTest extends TestCase
{
    use RefreshDatabase;

    protected function verifiedUser()
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    public function test_evidence_can_only_be_attached_to_own_verification(): void
    {
        Storage::fake('local');
        $type = VerificationType::create(['name' => 'Owner', 'slug' => 'owner', 'kind' => 'tier', 'price' => 149, 'is_active' => true]);
        $owner = $this->verifiedUser();
        $other = $this->verifiedUser();
        $verification = Verification::create([
            'user_id' => $owner->id,
            'verification_type_id' => $type->id,
            'status' => 'pending',
            'metadata' => ['payment_order_id' => 'TLK-TEST'],
        ]);

        $this->actingAs($other)
            ->post('/dashboard/verification/'.$verification->id.'/evidence', [
                'documents' => [UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg')],
            ])
            ->assertNotFound();

        $this->assertSame(0, VerificationDocument::count());
    }

    public function test_multi_file_evidence_is_stored_against_the_verification(): void
    {
        Storage::fake('local');
        $type = VerificationType::create(['name' => 'Property', 'slug' => 'property', 'kind' => 'tier', 'price' => 399, 'is_active' => true,
            'required_documents' => ['owner_nid', 'trade_license?', 'property_tax_receipt', 'property_photos']]);
        $user = $this->verifiedUser();
        $verification = Verification::create([
            'user_id' => $user->id,
            'verification_type_id' => $type->id,
            'status' => 'pending',
            'metadata' => ['payment_order_id' => 'TLK-TEST'],
        ]);

        $this->actingAs($user)
            ->post('/dashboard/verification/'.$verification->id.'/evidence', [
                'documents' => [
                    UploadedFile::fake()->create('owner-nid.jpg', 100, 'image/jpeg'),
                    UploadedFile::fake()->create('tax.jpg', 100, 'image/jpeg'),
                    UploadedFile::fake()->create('photo-1.jpg', 100, 'image/jpeg'),
                ],
            ])
            ->assertRedirect();

        $this->assertSame(3, VerificationDocument::where('verification_id', $verification->id)->count());
    }

    public function test_geolocation_is_recorded_on_the_verification(): void
    {
        Storage::fake('local');
        $type = VerificationType::create(['name' => 'Owner', 'slug' => 'owner', 'kind' => 'tier', 'price' => 149, 'is_active' => true]);
        $user = $this->verifiedUser();
        $verification = Verification::create([
            'user_id' => $user->id,
            'verification_type_id' => $type->id,
            'status' => 'pending',
            'metadata' => ['payment_order_id' => 'TLK-TEST'],
        ]);

        $this->actingAs($user)
            ->post('/dashboard/verification/'.$verification->id.'/evidence', [
                'documents' => [UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg')],
                'geo_lat' => 23.8103,
                'geo_lng' => 90.4125,
                'geo_address' => 'Gulshan 1, Dhaka',
            ]);

        $metadata = $verification->fresh()->metadata;
        $this->assertSame(23.8103, (float) $metadata['geo_lat']);
        $this->assertSame(90.4125, (float) $metadata['geo_lng']);
        $this->assertSame('Gulshan 1, Dhaka', $metadata['geo_address']);
    }

    public function test_evidence_requires_an_existing_verification(): void
    {
        Storage::fake('local');
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->post('/dashboard/verification/999999/evidence', [
                'documents' => [UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg')],
            ])
            ->assertNotFound();
    }

    public function test_document_tiers_still_use_the_original_single_upload(): void
    {
        Storage::fake('local');
        $type = VerificationType::create(['name' => 'NID', 'slug' => 'nid', 'kind' => 'document', 'price' => 0, 'is_active' => true]);
        $user = $this->verifiedUser();

        $this->actingAs($user)->post('/dashboard/verification/submit', [
            'verification_type_id' => $type->id,
            'document' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $this->assertSame(1, Verification::count());
        $this->assertSame(1, VerificationDocument::count());
    }
}
