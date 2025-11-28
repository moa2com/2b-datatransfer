<?php

namespace App\Controllers;

/**
 * Base Controller
 * Provides unified response methods and utilities
 */
abstract class BaseController
{
    /**
     * Returns JSON success response
     */
    protected function success($data = [], string $message = 'Success', int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        
        $response = ['success' => true];
        
        if ($message !== 'Success') {
            $response['message'] = $message;
        }
        
        if (!empty($data)) {
            $response = array_merge($response, $data);
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Returns JSON error response
     */
    protected function error(string $message, int $code = 400, array $data = []): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        
        $response = [
            'success' => false,
            'message' => $message,
        ];
        
        if (!empty($data)) {
            $response = array_merge($response, $data);
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Get POST parameters
     */
    protected function getPost(string $key, $default = null)
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Get GET parameters
     */
    protected function getQuery(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Get request parameters (POST first)
     */
    protected function getInput(string $key, $default = null)
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    /**
     * Validate required parameters
     */
    protected function validateRequired(array $params): void
    {
        $missing = [];
        
        foreach ($params as $param) {
            if (!isset($_POST[$param]) && !isset($_GET[$param])) {
                $missing[] = $param;
            }
        }
        
        if (!empty($missing)) {
            $this->error('Missing required parameters: ' . implode(', ', $missing), 400);
        }
    }
}
