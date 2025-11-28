<?php

namespace App\Core;

use App\Exceptions\AppException;
use App\Utils\Response;

/**
 * Exception Handler
 * Unified exception handling
 */
class ExceptionHandler
{
    private Logger $logger;
    private bool $debug;

    public function __construct(Logger $logger, bool $debug = false)
    {
        $this->logger = $logger;
        $this->debug = $debug;
    }

    /**
     * Handle exception
     */
    public function handle(\Throwable $e): void
    {
        // Log error
        $this->logger->error($e->getMessage(), [
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);

        // If app exception, use custom status code and message
        if ($e instanceof AppException) {
            $statusCode = $e->getStatusCode();
            $message = $e->getMessage();
            $data = $e->getData();
        } else {
            $statusCode = 500;
            $message = $this->debug ? $e->getMessage() : 'Internal server error';
            $data = [];
        }

        // If debug mode, add detailed info
        if ($this->debug) {
            $data['debug'] = [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => explode("\n", $e->getTraceAsString()),
            ];
        }

        // Return JSON response
        Response::error($message, $statusCode, $data);
    }

    /**
     * Register exception handler
     */
    public function register(): void
    {
        set_exception_handler([$this, 'handle']);
        
        set_error_handler(function ($severity, $message, $file, $line) {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
    }
}
