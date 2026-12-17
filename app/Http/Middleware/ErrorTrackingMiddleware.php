<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ErrorTrackingMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            $response = $next($request);
            
            // Check if response has error
            if ($response->status() >= 400) {
                Log::warning('Request resulted in error response', [
                    'status' => $response->status(),
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'url' => $request->url()
                ]);
            }
            
            return $response;
        } catch (\Exception $e) {
            Log::error('Exception caught in ErrorTrackingMiddleware', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'path' => $request->path(),
                'url' => $request->url(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Write to debug log file
            $logPath = storage_path('logs/errors_debug.log');
            $logContent = json_encode([
                'timestamp' => now(),
                'message' => 'Exception in request handling',
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'url' => $request->url()
            ], JSON_PRETTY_PRINT) . PHP_EOL . str_repeat('-', 80) . PHP_EOL;
            file_put_contents($logPath, $logContent, FILE_APPEND);
            
            throw $e;
        }
    }
}
