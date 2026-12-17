<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckDebugLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'debug:logs {--tail=50}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Display debug logs with detailed error information';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $logPath = storage_path('logs/errors_debug.log');
        
        if (!file_exists($logPath)) {
            $this->info('No debug logs found yet.');
            return;
        }

        $lines = file($logPath);
        $tail = $this->option('tail');
        $displayLines = array_slice($lines, -$tail);

        $this->info('=== Debug Logs (Last ' . $tail . ' lines) ===');
        $this->line(implode('', $displayLines));
        $this->info('=== End of Debug Logs ===');
    }
}
