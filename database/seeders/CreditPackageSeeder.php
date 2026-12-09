<?php

namespace Database\Seeders;

use App\Models\CreditPackage;
use Illuminate\Database\Seeder;

class CreditPackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Starter',
                'name_bn' => null,
                'credits' => 50,
                'price' => 49,
                'bonus_credits' => 0,
                'description' => 'A small top-up for occasional contact unlocks.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Standard',
                'name_bn' => null,
                'credits' => 150,
                'price' => 129,
                'bonus_credits' => 0,
                'description' => 'The everyday package for active renters.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Plus',
                'name_bn' => null,
                'credits' => 400,
                'price' => 299,
                'bonus_credits' => 0,
                'description' => 'More unlocks for a serious property search.',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Pro',
                'name_bn' => null,
                'credits' => 1000,
                'price' => 649,
                'bonus_credits' => 0,
                'description' => 'High-volume credits for agents and power users.',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Business',
                'name_bn' => null,
                'credits' => 3000,
                'price' => 1499,
                'bonus_credits' => 0,
                'description' => 'Best value for teams and large portfolios.',
                'is_active' => true,
                'sort_order' => 5,
            ],
        ];

        foreach ($packages as $package) {
            CreditPackage::updateOrCreate(
                ['name' => $package['name']],
                $package
            );
        }

        CreditPackage::whereNotIn('name', array_column($packages, 'name'))
            ->update(['is_active' => false]);

        $this->command->info('Credit packages seeded successfully!');
    }
}
