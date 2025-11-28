<?php

namespace App\Controllers;

use App\Services\RetrieveService;
use App\Services\CleanupService;
use App\Utils\CodeGenerator;
use App\Utils\Response;
use Exception;

/**
 * Retrieve Controller
 * Handles pickup code query requests
 */
class RetrieveController
{
    public function __construct(
        private RetrieveService $retrieveService,
        private CleanupService $cleanupService
    ) {}

    /**
     * Handle retrieval requests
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
            // Get pickup code
            $code = isset($_POST['code']) ? strtoupper(trim($_POST['code'])) : '';

            if (empty($code)) {
                Response::error('Please enter pickup code', 400);
            }

            if (!CodeGenerator::validate($code)) {
                Response::error('Invalid pickup code format', 400);
            }

            // Query info
            $result = $this->retrieveService->retrieve($code);

            Response::success($result);
        } catch (Exception $e) {
            Response::error($e->getMessage());
        }
    }
}
