<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

file_put_contents('scratch_default_5.html', App\Models\InvoiceTemplate::find(5)->default_content);
echo "Written default_content of template 5 to scratch_default_5.html\n";
