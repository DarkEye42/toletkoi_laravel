<?php

namespace Database\Seeders;

use App\Models\VerificationType;
use Illuminate\Database\Seeder;

class VerificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'National ID (NID)',
                'slug' => 'nid',
                'description' => 'Bangladesh National ID card, front side.',
                'kind' => VerificationType::KIND_DOCUMENT,
                'price' => 0,
                'is_required' => true,
            ],
            [
                'name' => 'Passport',
                'slug' => 'passport',
                'description' => 'Passport information page.',
                'kind' => VerificationType::KIND_DOCUMENT,
                'price' => 0,
                'is_required' => false,
            ],
            [
                'name' => 'Trade License',
                'slug' => 'trade_license',
                'description' => 'Valid trade licence for agencies and businesses.',
                'kind' => VerificationType::KIND_DOCUMENT,
                'price' => 0,
                'is_required' => false,
            ],
            [
                'name' => 'TIN Certificate',
                'slug' => 'tin',
                'description' => 'Tax Identification Number certificate.',
                'kind' => VerificationType::KIND_DOCUMENT,
                'price' => 0,
                'is_required' => false,
            ],
            [
                'name' => 'Phone Verified',
                'slug' => 'phone',
                'description' => 'Phone number verified via OTP.',
                'kind' => VerificationType::KIND_TIER,
                'price' => 0,
                'required_documents' => [],
            ],
            [
                'name' => 'Tenant Verified',
                'slug' => 'tenant',
                'description' => 'Tenant identity verified from NID, phone, location and selfie.',
                'kind' => VerificationType::KIND_TIER,
                'price' => 149,
                'required_documents' => ['nid', 'phone', 'geo_location', 'selfie', 'address_proof', 'trade_license?'],
            ],
            [
                'name' => 'Owner Verified',
                'slug' => 'owner',
                'description' => 'Owner identity verified from NID, phone, location and selfie.',
                'kind' => VerificationType::KIND_TIER,
                'price' => 149,
                'required_documents' => ['nid', 'phone', 'geo_location', 'selfie', 'address_proof', 'trade_license?'],
            ],
            [
                'name' => 'Property Verified',
                'slug' => 'property',
                'description' => 'Property ownership verified from owner NID, trade licence, tax receipt and photos.',
                'kind' => VerificationType::KIND_TIER,
                'price' => 399,
                'required_documents' => ['owner_nid', 'trade_license?', 'property_tax_receipt', 'property_photos'],
            ],
            [
                'name' => 'Physical Verification',
                'slug' => 'physical',
                'description' => 'On-site inspection by an offline agent (Phase 06/07).',
                'kind' => VerificationType::KIND_TIER,
                // Spec band is ৳699–999: seeded at the floor (৳699) as operator guidance,
                // not a customer-facing choice — the operator raises it to ৳999 when they choose.
                'price' => 699,
                'required_documents' => ['nid'],
            ],
        ];

        foreach ($types as $type) {
            VerificationType::updateOrCreate(
                ['slug' => $type['slug']],
                $type + ['is_active' => true]
            );
        }
    }
}
