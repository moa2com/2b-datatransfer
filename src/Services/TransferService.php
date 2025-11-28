<?php

namespace App\Services;

use App\Repositories\TransferRepository;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Core\Logger;

/**
 * Transfer Service
 * Handles file and text transfer business logic
 */
class TransferService
{
    public function __construct(
        private TransferRepository $transferRepository,
        private Logger $logger
    ) {}

    /**
     * Create transfer record
     */
    public function createTransfer(array $data): array
    {
        // Validate required fields
        $this->validateTransferData($data);

        // Generate pickup code
        $code = $this->generateUniqueCode();

        // Prepare data
        $transferData = [
            'code' => $code,
            'type' => $data['type'],
            'user_id' => $data['user_id'] ?? '',
            'created_at' => time(),
            'expire_at' => $data['expire_at'] ?? null,
            'max_downloads' => $data['max_downloads'] ?? 0,
            'download_count' => 0,
        ];

        // Add extra fields based on type
        if ($data['type'] === 'file') {
            $transferData['filename'] = $data['filename'];
            $transferData['file_path'] = $data['file_path'];
            $transferData['file_size'] = $data['file_size'];
            $transferData['mime_type'] = $data['mime_type'] ?? 'application/octet-stream';
        } else {
            $transferData['text_content'] = $data['text_content'];
        }

        // Insert into database
        $id = $this->transferRepository->insert($transferData);

        $this->logger->info("Create transfer record", [
            'id' => $id,
            'code' => $code,
            'type' => $data['type']
        ]);

        return array_merge($transferData, ['id' => $id]);
    }

    /**
     * Get record by pickup code
     */
    public function getByCode(string $code): array
    {
        $transfer = $this->transferRepository->findByCode($code);

        if (!$transfer) {
            throw new NotFoundException('Pickup code invalid or expired');
        }

        // Check if expired
        if ($this->isExpired($transfer)) {
            throw new NotFoundException('Pickup code expired');
        }

        // Check download count
        if ($this->isDownloadLimitReached($transfer)) {
            throw new NotFoundException('Download limit reached');
        }

        return $transfer;
    }

    /**
     * Record download
     */
    public function recordDownload(string $code): void
    {
        $this->transferRepository->incrementDownloadCount($code);
        
        $this->logger->info("Record download", ['code' => $code]);
    }

    /**
     * Get all files for user
     */
    public function getUserFiles(string $userId): array
    {
        return $this->transferRepository->findActiveByUserId($userId);
    }

    /**
     * Delete user file
     */
    public function deleteUserFile(string $userId, string $code): void
    {
        $success = $this->transferRepository->deleteByUserIdAndCode($userId, $code);

        if (!$success) {
            throw new NotFoundException('File not found or no permission to delete');
        }

        $this->logger->info("Delete user file", [
            'user_id' => $userId,
            'code' => $code
        ]);
    }

    /**
     * Get total transfer count
     */
    public function getTotalTransfers(): int
    {
        return $this->transferRepository->getTotalTransfers();
    }

    /**
     * Cleanup expired records
     */
    public function cleanExpired(): int
    {
        $count = $this->transferRepository->deleteExpired();
        
        $this->logger->info("Clean expired records", ['count' => $count]);
        
        return $count;
    }

    /**
     * Validate transfer data
     */
    private function validateTransferData(array $data): void
    {
        if (empty($data['type'])) {
            throw new ValidationException('Transfer type cannot be empty');
        }

        if (!in_array($data['type'], ['file', 'text'])) {
            throw new ValidationException('Invalid transfer type');
        }

        if ($data['type'] === 'file' && empty($data['filename'])) {
            throw new ValidationException('Filename cannot be empty');
        }

        if ($data['type'] === 'text' && empty($data['text_content'])) {
            throw new ValidationException('Text content cannot be empty');
        }
    }

    /**
     * Generate unique pickup code
     */
    private function generateUniqueCode(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxAttempts = 10;

        for ($i = 0; $i < $maxAttempts; $i++) {
            $code = '';
            for ($j = 0; $j < 6; $j++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }

            // Check if already exists
            if (!$this->transferRepository->findByCode($code)) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate unique pickup code');
    }

    /**
     * Check if expired
     */
    private function isExpired(array $transfer): bool
    {
        if (empty($transfer['expire_at'])) {
            return false;
        }

        return time() > $transfer['expire_at'];
    }

    /**
     * Check if download limit reached
     */
    private function isDownloadLimitReached(array $transfer): bool
    {
        if ($transfer['max_downloads'] == 0) {
            return false;
        }

        return $transfer['download_count'] >= $transfer['max_downloads'];
    }
}
