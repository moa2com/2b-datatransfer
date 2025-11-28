<?php

namespace App\Controllers;

use App\Services\UploadService;
use App\Services\CleanupService;
use App\Utils\Response;
use Exception;

/**
 * Upload Controller
 * Handles file and text upload requests
 */
class UploadController
{
    public function __construct(
        private UploadService $uploadService,
        private CleanupService $cleanupService
    ) {}

    /**
     * Handle upload requests
     */
    public function handle(): void
    {
        // Clean expired files first
        $this->cleanupService->cleanExpired();

        // Validate request method
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Please use POST method', 405);
        }

        try {
            $type = $_POST['type'] ?? 'file';

            // Get common options
            $options = [
                'user_id' => $_POST['user_id'] ?? '',
                'expire_hours' => isset($_POST['expire_hours']) ? intval($_POST['expire_hours']) : 168,
                'max_downloads' => isset($_POST['max_downloads']) ? intval($_POST['max_downloads']) : 0,
            ];

            if ($type === 'text') {
                $textContent = $_POST['text_content'] ?? '';
                $result = $this->uploadService->createText($textContent, $options);
            } elseif ($type === 'file') {
                if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception('File upload failed');
                }

                // Add file specific options
                $options['original_filename'] = $_POST['original_filename'] ?? $_FILES['file']['name'];
                $options['original_size'] = isset($_POST['original_size']) ? intval($_POST['original_size']) : $_FILES['file']['size'];

                $result = $this->uploadService->createFile($_FILES['file'], $options);
            } else {
                Response::error('Invalid upload type');
            }

            Response::success($result);
        } catch (\Throwable $e) {
            error_log("UploadController Error: " . $e->getMessage());
            Response::error($e->getMessage());
        }
    }
}
