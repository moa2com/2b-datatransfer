<?php

namespace App\Core;

/**
 * Middleware Class
 * Provides common middleware functions
 */
class Middleware
{
    /**
     * CORS Middleware - Handle cross-origin requests
     */
    public static function cors(): void
    {
        // Allowed origin (should restrict to specific domains in production)
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');

        // Handle preflight request
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }

    /**
     * JSON response header middleware (API routes only)
     */
    public static function jsonResponse(): void
    {
        // Not set here, let controller set it
        // Because homepage needs to return HTML
    }

    /**
     * Security headers middleware
     */
    public static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
    }

    /**
     * Request loggingMiddleware
     */
    public static function requestLog(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = $_SERVER['REQUEST_URI'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        error_log("Request: [{$method}] {$uri} from {$ip}");
    }
}
