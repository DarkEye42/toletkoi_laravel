<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Schema;

echo 'Table exists: '.(Schema::hasTable('self_declarations') ? 'yes' : 'no')."\n";

if (Schema::hasTable('self_declarations')) {
    $indexes = Schema::getIndexes('self_declarations');
    echo "Indexes:\n";
    foreach ($indexes as $index) {
        echo "  - {$index['name']}: unique={$index['unique']}, columns=".implode(', ', $index['columns'])."\n";
    }

    $columns = Schema::getColumnListing('self_declarations');
    echo 'Columns: '.implode(', ', $columns)."\n";
}
