<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class ErrorHandler
{
    /**
     * Log detailed error information
     */
    public static function logDetailedError($message, $context = [], $exception = null)
    {
        $errorLog = [
            'message' => $message,
            'timestamp' => now(),
            'url' => request()->url(),
            'method' => request()->method(),
            'ip' => request()->ip(),
            'context' => $context
        ];

        if ($exception) {
            $errorLog['exception'] = [
                'class' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString()
            ];
        }

        Log::error($message, $errorLog);

        // Also write to a dedicated error file
        $logPath = storage_path('logs/errors_debug.log');
        $logContent = json_encode($errorLog, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL . str_repeat('-', 80) . PHP_EOL;
        file_put_contents($logPath, $logContent, FILE_APPEND);

        return $errorLog;
    }

    /**
     * Handle array offset errors safely
     */
    public static function safeArrayAccess($array, $key, $default = null)
    {
        if (!is_array($array) && !($array instanceof \ArrayAccess)) {
            Log::warning('Attempting array access on non-array type: ' . gettype($array));
            return $default;
        }

        if (!isset($array[$key])) {
            Log::warning('Array key not found: ' . $key, ['available_keys' => array_keys($array)]);
            return $default;
        }

        return $array[$key];
    }

    /**
     * Validate array structure
     */
    public static function validateArrayStructure($array, $requiredKeys, $context = 'Unknown')
    {
        if (!is_array($array)) {
            self::logDetailedError(
                "Invalid array structure in {$context}",
                ['expected_array' => true, 'received_type' => gettype($array)]
            );
            return false;
        }

        $missingKeys = [];
        foreach ($requiredKeys as $key) {
            if (!isset($array[$key])) {
                $missingKeys[] = $key;
            }
        }

        if (!empty($missingKeys)) {
            self::logDetailedError(
                "Missing required keys in {$context}",
                [
                    'missing_keys' => $missingKeys,
                    'available_keys' => array_keys($array),
                    'required_keys' => $requiredKeys
                ]
            );
            return false;
        }

        return true;
    }
}
