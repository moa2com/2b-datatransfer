<?php

namespace App\Controllers;

use App\Repositories\TransferRepository;
use App\Utils\Response;
use Exception;

/**
 * Stats Controller
 * Handles statistics requests
 */
class StatsController
{
    public function __construct(
        private TransferRepository $repository
    ) {}

    /**
     * Handle statistics request
     */
    public function handle(): void
    {
        try {
            $totalTransfers = $this->repository->getTotalTransfers();

            Response::success([
                'total_transfers' => $totalTransfers,
                'creation_time' => defined('APP_CREATION_TIME') ? APP_CREATION_TIME : 1704067200 // Default to 2024-01-01 if not defined
            ]);
        } catch (Exception $e) {
            Response::error('Failed to get statistics', 500);
        }
    }
}
