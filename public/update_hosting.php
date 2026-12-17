<?php
/**
 * East-Tek Database & Cache Update Script (Public Folder Version)
 * 
 * Upload this file to your hosting "public" directory,
 * access it via browser (e.g. yourdomain.com/update_hosting.php), and DELETE it immediately after execution.
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

define('LARAVEL_START', microtime(true));
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceTemplate;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

echo "<h2>East-Tek Hosting Update Script</h2>";
echo "<p>Starting template layout adjustments...</p>";

try {
    // Force Template ID 5 as the default sales template (Large A4) and Template ID 2 as default receiving template
    DB::table('invoice_templates')->where('template_type', 'sales')->update(['is_default_template' => 0]);
    DB::table('invoice_templates')->where('id', 5)->update(['is_default_template' => 1]);
    
    DB::table('invoice_templates')->where('template_type', 'receiving')->update(['is_default_template' => 0]);
    DB::table('invoice_templates')->where('id', 2)->update(['is_default_template' => 1]);
    echo "<p style='color: green;'>✓ Database forced defaults: Set ID 1 as default sales and ID 2 as default receiving.</p>";

    $templates = InvoiceTemplate::all();
    $updatedCount = 0;

    foreach ($templates as $t) {
        $custom = $t->custom_content;
        $default = $t->default_content;
        $changed = false;

        $old_custom = $custom;
        $old_default = $default;

        // 1. Remove old incorrect/adjacent placements
        $custom = str_replace('{customer_name}{agent_info}', '{customer_name}', $custom);
        $custom = str_replace('{customer_name} {agent_info}', '{customer_name}', $custom);
        
        $default = str_replace('{customer_name}{agent_info}', '{customer_name}', $default);
        $default = str_replace('{customer_name} {agent_info}', '{customer_name}', $default);

        // 2. Insert {agent_info} after the {note} block in custom_content
        if (strpos($custom, '{agent_info}') === false) {
            if (strpos($custom, '{note}') !== false) {
                $custom = preg_replace('/(\{note\}(?:(?!<\/p>)[\s\S])*<\/p>)/i', "$1\n        {agent_info}", $custom);
            } else {
                // Fallback: append after customer_name
                $custom = str_replace('{customer_name}', "{customer_name}\n        {agent_info}", $custom);
            }
        }

        // 3. Insert {agent_info} after the {note} block in default_content
        if (strpos($default, '{agent_info}') === false) {
            if (strpos($default, '{note}') !== false) {
                $default = preg_replace('/(\{note\}(?:(?!<\/p>)[\s\S])*<\/p>)/i', "$1\n        {agent_info}", $default);
            } else {
                // Fallback: append after customer_name
                $default = str_replace('{customer_name}', "{customer_name}\n        {agent_info}", $default);
            }
        }

        // Determine if there was an actual change
        $changed = ($custom !== $old_custom) || ($default !== $old_default);

        if ($changed) {
            $t->update([
                'custom_content' => $custom,
                'default_content' => $default
            ]);
            $updatedCount++;
            echo "<p style='color: green;'>✓ Updated Template ID: {$t->id} ({$t->template_type})</p>";
        }
    }

    echo "<p>Running database migrations...</p>";
    try {
        Artisan::call('migrate', ['--force' => true]);
        $migrationOutput = Artisan::output();
        echo "<p style='color: green;'>✓ Database migrations successfully run:</p>";
        echo "<pre>" . e($migrationOutput) . "</pre>";
    } catch (\Exception $e) {
        echo "<p style='color: red;'>✗ Failed running database migrations: " . $e->getMessage() . "</p>";
    }

    echo "<p>Clearing Laravel view and system cache...</p>";
    foreach (['cache:clear', 'view:clear', 'config:clear', 'route:clear', 'optimize:clear'] as $cmd) {
        try {
            Artisan::call($cmd);
            echo "<p>✓ Artisan command success: {$cmd}</p>";
        } catch (\Exception $e) {
            echo "<p style='color: red;'>✗ Failed Artisan command: {$cmd} ({$e->getMessage()})</p>";
        }
    }

    echo "<h3 style='color: green;'>Update completed successfully! Please DELETE this file (update_hosting.php) now.</h3>";

} catch (\Exception $e) {
    echo "<h3 style='color: red;'>Error during update: " . $e->getMessage() . "</h3>";
}
