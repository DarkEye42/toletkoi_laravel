<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\SelfDeclaration;
use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationType;

$user = User::factory()->create(['email_verified_at' => now()]);

// Create a verification type and verification
$phone = VerificationType::create(['name' => 'Phone', 'slug' => 'phone', 'kind' => 'tier', 'price' => 0, 'is_active' => true]);
Verification::create(['user_id' => $user->id, 'verification_type_id' => $phone->id, 'status' => 'approved', 'verified_at' => now()]);

// Create approved self-declaration
SelfDeclaration::create(['user_id' => $user->id, 'document_path' => '', 'status' => 'approved']);

echo 'SelfDeclaration count: '.SelfDeclaration::count()."\n";
echo 'User selfDeclarations: '.$user->selfDeclarations()->count()."\n";
echo 'User selfDeclarations approved: '.$user->selfDeclarations()->where('status', 'approved')->count()."\n";

$tier = $user->fresh()->highestVerifiedTier();
echo 'highestVerifiedTier: '.var_export($tier, true)."\n";
