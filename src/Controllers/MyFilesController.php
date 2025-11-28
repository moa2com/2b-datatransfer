<?php

namespace App\Controllers;

use App\Services\MyFilesService;
use App\Utils\Response;
use Exception;

/**
 * My Files Controller
 * Handles user file list queries and management
 */
class MyFilesController
{
    public function __construct(
        private MyFilesService $myFilesService
    ) {}

    /**
     * Get user file list
     */
    public function getList(): void
    {
        try {
            // Get user ID (compatible with multiple methods)
            $userId = isset($_GET['user_id']) ? trim($_GET['user_id']) : '';

            // If not in GET, try to parse from REQUEST_URI
            if (empty($userId) && !empty($_SERVER['QUERY_STRING'])) {
                parse_str($_SERVER['QUERY_STRING'], $params);
                $userId = isset($params['user_id']) ? trim($params['user_id']) : '';
            }

            if (empty($userId)) {
                Response::error('Please provide user ID', 400);
            }

            // Get file list
            $files = $this->myFilesService->getUserFiles($userId);

            Response::success([
                'files' => $files,
                'total' => count($files)
            ]);
        } catch (Exception $e) {
            Response::error($e->getMessage());
        }
    }

    /**
     * Delete user file
     */
    public function delete(): void
    {
        // Validate request method
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Please use POST method', 405);
        }

        try {
            // Get parameters
            $userId = $_POST['user_id'] ?? '';
            $code = $_POST['code'] ?? '';

            if (empty($userId) || empty($code)) {
                Response::error('Missing required parameters', 400);
            }

            // Delete file
            $this->myFilesService->deleteUserFile($userId, $code);

            Response::success([], 'Deleted successfully');
        } catch (Exception $e) {
            Response::error($e->getMessage());
        }
    }
}
