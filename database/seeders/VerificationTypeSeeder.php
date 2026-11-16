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
                'is_required' => true,
            ],
            [
                'name' => 'Passport',
                'slug' => 'passport',
                'description' => 'Passport information page.',
                'is_required' => false,
            ],
            [
                'name' => 'Trade License',
                'slug' => 'trade_license',
                'description' => 'Valid trade licence for agencies and businesses.',
                'is_required' => false,
            ],
            [
                'name' => 'TIN Certificate',
                'slug' => 'tin',
                'description' => 'Tax Identification Number certificate.',
                'is_required' => false,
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
