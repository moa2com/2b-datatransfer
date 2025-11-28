<?php

namespace App\Services;

use App\Repositories\TransferRepository;
use App\Storage\StorageFactory;
use App\Utils\FileHelper;
use Exception;

/**
 * Retrieve Service Class
 * Handles file/text retrieval business logic
 */
class RetrieveService
{
    public function __construct(
        private TransferRepository $repository,
        private StorageFactory $storageFactory
    ) {}

    /**
     * Get info by pickup code
     */
    public function retrieve(string $code): array
    {
        $transfer = $this->repository->findByCode($code);

        if (!$transfer) {
            throw new Exception('Pickup code expired');
        }

        // Check if expired
        if ($transfer['expire_time'] < time()) {
            $this->cleanup($transfer);
            throw new Exception('Pickup code expired');
        }

        // Check download count limit
        if ($transfer['max_downloads'] > 0 && $transfer['download_count'] >= $transfer['max_downloads']) {
            $this->cleanup($transfer);
            throw new Exception('Pickup code expired');
        }

        // Prepare response data
        $response = [
            'type' => $transfer['type'],
            'user_id' => $transfer['user_id'],
            'created_at' => $transfer['created_at'],
            'expire_time' => date('Y-m-d H:i:s', $transfer['expire_time']),
            'download_count' => $transfer['download_count'],
            'max_downloads' => $transfer['max_downloads']
        ];

        if ($transfer['type'] === 'text') {
            // Get storage driver based on storage type
            $storageDriver = $transfer['storage'] ?? 'local';
            $storage = $this->storageFactory->driver($storageDriver);
            
            // Read text content from storage
            if (!$storage->exists($transfer['filepath'])) {
                throw new Exception('Text file not found');
            }
            
            $textContent = $storage->get($transfer['filepath']);
            if ($textContent === null) {
                throw new Exception('Text read failed');
            }

            $response['text_content'] = $textContent;
            $response['filename'] = $transfer['filename'];
            $this->repository->incrementDownloadCount($transfer['code']);
        } elseif ($transfer['type'] === 'file') {
            $response['filename'] = $transfer['filename'];
            $response['file_size'] = FileHelper::formatSize($transfer['file_size']);
            $response['download_url'] = 'download.php?code=' . $code;
        }

        return $response;
    }

    /**
     * Download file
     */
    public function download(string $code): array
    {
        $transfer = $this->repository->findByCode($code);

        if (!$transfer || $transfer['type'] !== 'file') {
            throw new Exception('Pickup code not found or expired');
        }

        if ($transfer['expire_time'] < time()) {
            $this->cleanup($transfer);
            throw new Exception('Pickup code expired');
        }

        if ($transfer['max_downloads'] > 0 && $transfer['download_count'] >= $transfer['max_downloads']) {
            $this->cleanup($transfer);
            throw new Exception('Download limit reached');
        }

        // Get storage driver based on storage type
        $storageDriver = $transfer['storage'] ?? 'local';
        $storage = $this->storageFactory->driver($storageDriver);

        if (!$storage->exists($transfer['filepath'])) {
            // If file physically lost, delete record
            $this->repository->delete(['id' => $transfer['id']]);
            throw new Exception('File not found');
        }

        $this->repository->incrementDownloadCount($transfer['code']);

        return [
            'storage' => $storageDriver,
            'filepath' => $transfer['filepath'],
            'filename' => $transfer['filename'],
            'filesize' => $transfer['file_size']
        ];
    }

    /**
     * Cleanup expired or over-limit records
     */
    private function cleanup(array $transfer): void
    {
        // Get storage driver based on storage type, delete file
        if (!empty($transfer['filepath'])) {
            $storageDriver = $transfer['storage'] ?? 'local';
            $storage = $this->storageFactory->driver($storageDriver);
            $storage->delete($transfer['filepath']);
        }

        $this->repository->delete(['id' => $transfer['id']]);
    }
}
