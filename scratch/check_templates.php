<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    $templates = DB::table('invoice_templates')->whereIn('id', [1, 3, 5])->get();
    foreach ($templates as $t) {
        echo "=== ID: {$t->id} ({$t->template_type}, {$t->invoice_size}) ===\n";
        echo "CUSTOM_CONTENT:\n" . $t->custom_content . "\n";
        echo "DEFAULT_CONTENT:\n" . $t->default_content . "\n\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
