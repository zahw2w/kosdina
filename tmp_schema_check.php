<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
foreach (['advertisements', 'loan_offers'] as $table) {
    echo "TABLE {$table}:\n";
    $cols = Illuminate\Support\Facades\DB::select('SHOW COLUMNS FROM ' . $table);
    foreach ($cols as $col) {
        echo "{$col->Field} {$col->Type} {$col->Null} {$col->Key} {$col->Default}\n";
    }
}
