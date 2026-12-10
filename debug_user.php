<?php
require 'vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = App\Models\User::create(['name' => 'Test', 'email' => 'test@test.com', 'email_verified_at' => now(), 'password' => bcrypt('password')]);
echo 'email_verified_at: ' . $user->email_verified_at . PHP_EOL;
echo 'hasVerifiedEmail: ' . ($user->hasVerifiedEmail() ? 'true' : 'false') . PHP_EOL;