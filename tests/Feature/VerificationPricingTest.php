<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationType;
use Database\Seeders\VerificationTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerificationPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_types_carry_price_and_kind(): void
    {
        $this->seed(VerificationTypeSeeder::class);

        $phone = VerificationType::where('slug', 'phone')->sole();
        $this->assertSame(VerificationType::KIND_TIER, $phone->kind);
        $this->assertSame('0.00', $phone->price);

        $expected = ['tenant' => '149.00', 'owner' => '149.00', 'property' => '399.00', 'physical' => '699.00'];
        foreach ($expected as $slug => $price) {
            $type = VerificationType::where('slug', $slug)->sole();
            $this->assertSame(VerificationType::KIND_TIER, $type->kind, $slug);
            $this->assertSame($price, $type->price, $slug);
        }

        foreach (['nid', 'passport', 'trade_license', 'tin'] as $slug) {
            $type = VerificationType::where('slug', $slug)->sole();
            $this->assertSame(VerificationType::KIND_DOCUMENT, $type->kind, $slug);
            $this->assertSame('0.00', $type->price, $slug);
        }
    }

    public function test_property_tier_declares_owner_nid_and_trade_license_evidence(): void
    {
        $this->seed(VerificationTypeSeeder::class);

        $property = VerificationType::where('slug', 'property')->sole();
        $this->assertSame(['owner_nid', 'trade_license?', 'property_tax_receipt', 'property_photos'], $property->required_documents);

        $owner = VerificationType::where('slug', 'owner')->sole();
        $this->assertSame(['nid', 'phone', 'geo_location', 'selfie', 'address_proof', 'trade_license?'], $owner->required_documents);
        $this->assertSame($owner->required_documents, VerificationType::where('slug', 'tenant')->sole()->required_documents);

        $this->assertSame([], VerificationType::where('slug', 'phone')->sole()->required_documents);
    }

    public function test_document_submission_form_lists_only_document_types(): void
    {
        $this->seed(VerificationTypeSeeder::class);

        $response = $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get('/dashboard/verification')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['nid', 'passport', 'trade_license', 'tin'],
            $response->viewData('verificationTypes')->pluck('slug')->all()
        );

        $response->assertSee('National ID (NID)');
        $response->assertDontSee('Tenant Verified');
    }

    public function test_submit_rejects_a_tier_verification_type(): void
    {
        Storage::fake('local');
        $this->seed(VerificationTypeSeeder::class);

        $tenant = VerificationType::where('slug', 'tenant')->sole();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post('/dashboard/verification/submit', [
                'verification_type_id' => $tenant->id,
                'document' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('verification_type_id');

        $this->assertSame(0, Verification::count());
    }
}
