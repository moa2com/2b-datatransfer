<?php

namespace App\Services;

use App\Repositories\TransferRepository;
use App\Storage\StorageFactory;

/**
 * Cleanup Service Class
 * Handles cleanup of expired files and data
 */
class CleanupService
{
    public function __construct(
        private TransferRepository $repository,
        private StorageFactory $storageFactory
    ) {}

    /**
     * Cleanup expired files and records
     */
    public function cleanExpired(): int
    {
        $expired = $this->repository->findExpired();
        $count = 0;

        foreach ($expired as $item) {
            // Get storage driver based on storage type, delete file
            if (!empty($item['filepath'])) {
                $storageDriver = $item['storage'] ?? 'local';
                $storage = $this->storageFactory->driver($storageDriver);
                $storage->delete($item['filepath']);
            }

            // Delete database record
            $this->repository->delete(['id' => $item['id']]);
            $count++;
        }

        return $count;
    }
}
