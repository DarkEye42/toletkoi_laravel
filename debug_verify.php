<?php
require 'vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = App\Models\User::where('email', 'test@test.com')->first();
echo 'User verified: ' . ($user->hasVerifiedEmail() ? 'yes' : 'no') . PHP_EOL;
echo 'email_verified_at: ' . $user->email_verified_at . PHP_EOL;