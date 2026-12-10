<?php
require 'vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = new App\Models\User();
echo 'Fillable: ' . implode(',', $user->getFillable()) . PHP_EOL;
echo 'email_verified_at in fillable: ' . (in_array('email_verified_at', $user->getFillable()) ? 'yes' : 'no') . PHP_EOL;