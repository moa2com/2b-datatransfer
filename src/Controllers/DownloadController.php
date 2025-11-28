<?php

namespace App\Controllers;

use App\Services\RetrieveService;
use App\Services\CleanupService;
use App\Storage\StorageFactory;
use App\Utils\Response;
use Exception;

/**
 * Download Controller
 * Handle file download requests
 */
class DownloadController
{
    public function __construct(
        private RetrieveService $retrieveService,
        private CleanupService $cleanupService,
        private StorageFactory $storageFactory
    ) {}

    /**
     * Handle download request
     */
    public function handle(): void
    {
        // Clean expired files first
        $this->cleanupService->cleanExpired();

        try {
            // Get pickup code
            $code = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';

            if (empty($code)) {
                die('Please provide pickup code');
            }

            // Get file info
            $fileInfo = $this->retrieveService->download($code);

            // Get storage driver based on storage type
            $storage = $this->storageFactory->driver($fileInfo['storage']);
            
            // Get file stream
            $stream = $storage->getStream($fileInfo['filepath']);
            if ($stream === null) {
                throw new Exception('File read failed');
            }

            // Send file
            Response::downloadStream(
                $stream,
                $fileInfo['filename'],
                $fileInfo['filesize']
            );
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }
}
