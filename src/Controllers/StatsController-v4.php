<?php

namespace App\Controllers;

use App\Services\TransferService;
use App\Utils\Response;

/**
 * Stats Controller V4
 * Uses dependency injection and service layer
 */
class StatsControllerV4
{
    public function __construct(
        private TransferService $transferService
    ) {}

    public function handle(): void
    {
        $totalTransfers = $this->transferService->getTotalTransfers();

        Response::success([
            'total_transfers' => $totalTransfers,
            'creation_time' => APP_CREATION_TIME
        ]);
    }
}
