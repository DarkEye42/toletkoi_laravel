<?php

use Illuminate\Support\Facades\Schema;

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

Schema::dropIfExists('self_declarations');
echo "Table dropped\n";
