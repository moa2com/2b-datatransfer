<?php

namespace App\Services;

use App\Repositories\TransferRepository;
use App\Storage\StorageFactory;
use App\Utils\FileHelper;
use Exception;

/**
 * My Files Service Class
 * Handles user file list queries
 */
class MyFilesService
{
    public function __construct(
        private TransferRepository $repository,
        private StorageFactory $storageFactory
    ) {}

    /**
     * Get all files for user
     */
    public function getUserFiles(string $userId): array
    {
        // Validate user ID
        if (empty($userId) || !preg_match('/^[A-Z0-9]{8}$/', $userId)) {
            throw new Exception('Invalid user ID');
        }

        // Get all active transfers for user
        $transfers = $this->repository->findActiveByUserId($userId);

        // Process data, add formatted info
        $result = [];
        $currentTime = time();

        foreach ($transfers as $transfer) {
            // Calculate remaining time
            $remainingTime = $transfer['expire_time'] - $currentTime;
            $remainingDays = floor($remainingTime / 86400);
            $remainingHours = floor(($remainingTime % 86400) / 3600);

            $item = [
                'id' => $transfer['id'],
                'code' => $transfer['code'],
                'type' => $transfer['type'],
                'created_at' => date('Y-m-d H:i', $transfer['created_at']),
                'expire_time' => date('Y-m-d H:i', $transfer['expire_time']),
                'download_count' => $transfer['download_count'],
                'max_downloads' => $transfer['max_downloads'],
                'is_expired' => false,
                'is_limit_reached' => false,
                'status' => 'active',
            ];

            // Add remaining time info
            // Add remaining time info
            if ($remainingDays > 0) {
                $item['remaining_time'] = $remainingDays  . ' days';
            } elseif ($remainingHours > 0) {
                $item['remaining_time'] = $remainingHours  . ' hours';
            } else {
                $item['remaining_time'] = 'Expiring soon';
            }

            // Add extra info based on type
            if ($transfer['type'] === 'file') {
                $item['filename'] = $transfer['filename'];
                $item['file_size'] = FileHelper::formatSize($transfer['file_size']);
                $item['file_size_raw'] = $transfer['file_size'];
            } else {
                $item['filename'] = $transfer['filename'];
                
                // Read text content using storage adapter
                $textContent = '';
                if (!empty($transfer['filepath'])) {
                    $storageName = $transfer['storage'] ?? 'local';
                    $storage = $this->storageFactory->driver($storageName);
                    $content = $storage->get($transfer['filepath']);
                    if ($content !== null) {
                        $textContent = $content;
                    }
                }

                // Return full text content (important: needed for frontend detail page)
                $item['text_content'] = $textContent;
                
                // Also keep preview
                $item['text_preview'] = mb_substr($textContent, 0, 50);
                if (mb_strlen($textContent) > 50) {
                    $item['text_preview'] .= '...';
                }
            }

            $result[] = $item;
        }

        return $result;
    }

    /**
     * Delete specific user file
     */
    public function deleteUserFile(string $userId, string $code): bool
    {
        // Validate user ID
        if (empty($userId) || !preg_match('/^[A-Z0-9]{8}$/', $userId)) {
            throw new Exception('Invalid user ID');
        }

        // Find record
        $transfer = $this->repository->findByCode($code);

        if (!$transfer) {
            throw new Exception('Record not found');
        }

        // Verify belongs to user
        if ($transfer['user_id'] !== $userId) {
            throw new Exception('No permission to delete this record');
        }

        // Delete file (if file type)
        if ($transfer['type'] === 'file' && !empty($transfer['filepath'])) {
            FileHelper::safeDelete($transfer['filepath']);
        }

        // Delete database record
        return $this->repository->delete(['id' => $transfer['id']]) > 0;
    }
}
