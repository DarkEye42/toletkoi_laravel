<?php

namespace Database\Seeders;

use App\Models\JobOpening;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JobOpeningSeeder extends Seeder
{
    public function run(): void
    {
        $openings = [
            ['title' => 'Field Verification Agent', 'department' => 'Operations', 'location' => 'Dhaka', 'type' => 'Full-time', 'description' => 'Visit rental properties in your assigned area, verify room condition, utilities and photos, and submit structured visit reports.', 'requirements' => 'Smartphone with camera, familiarity with Dhaka areas, honest and punctual.', 'sort_order' => 1],
            ['title' => 'Customer Support Specialist', 'department' => 'Support', 'location' => 'Remote', 'type' => 'Full-time', 'description' => 'Help tenants and landlords with listings, verification, credits and Order Home requests.', 'requirements' => 'Good Bangla and English communication, calm problem-solving, basic computer skills.', 'sort_order' => 2],
        ];

        foreach ($openings as $opening) {
            JobOpening::updateOrCreate(
                ['slug' => Str::slug($opening['title'])],
                $opening + ['slug' => Str::slug($opening['title']), 'is_published' => true]
            );
        }
    }
}
