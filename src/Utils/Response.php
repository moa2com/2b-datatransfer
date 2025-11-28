<?php

namespace App\Utils;

/**
 * HTTP Response Helper Class
 */
class Response
{
    /**
     * Send JSON response
     */
    public static function json(array $data, int $statusCode = 200): void
    {
        // Clear any previous output buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code($statusCode);
        
        // Set response headers
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Send success response
     */
    public static function success(array $data = [], string $message = ''): void
    {
        $response = ['success' => true];
        
        if ($message) {
            $response['message'] = $message;
        }
        
        $response = array_merge($response, $data);
        
        self::json($response);
    }

    /**
     * Send error response
     */
    public static function error(string $message, int $statusCode = 400): void
    {
        self::json([
            'success' => false,
            'message' => $message
        ], $statusCode);
    }

    /**
     * Send file download response (local file path)
     */
    public static function download(string $filepath, string $filename, int $filesize): void
    {
        if (!file_exists($filepath)) {
            self::error('File not found', 404);
        }

        // Clear output buffer
        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . $filesize);
        header('Cache-Control: no-cache');
        
        readfile($filepath);
        exit;
    }

    /**
     * Send file download response (stream, supports remote storage)
     * @param resource $stream
     */
    public static function downloadStream($stream, string $filename, int $filesize): void
    {
        // Clear output buffer
        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . $filesize);
        header('Cache-Control: no-cache');
        
        // Stream output
        fpassthru($stream);
        fclose($stream);
        exit;
    }
}
