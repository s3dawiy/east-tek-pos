<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$templates = DB::table('invoice_templates')->whereIn('id', [1, 3, 5])->get();

foreach ($templates as $t) {
    echo "-- Template ID: {$t->id} ({$t->template_type})\n";
    $customEscaped = addslashes($t->custom_content);
    $defaultEscaped = addslashes($t->default_content);
    echo "UPDATE invoice_templates SET custom_content = '{$customEscaped}', default_content = '{$defaultEscaped}' WHERE id = {$t->id};\n\n";
}
