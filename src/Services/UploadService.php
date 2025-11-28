<?php

namespace App\Services;

use App\Repositories\TransferRepository;
use App\Utils\CodeGenerator;
use App\Core\Logger;
use App\Storage\StorageFactory;
use App\Exceptions\ValidationException;
use Exception;

/**
 * Upload Service
 * Handles file and text upload logic
 */
class UploadService
{
    private int $maxFileSize;
    private array $allowedExtensions;

    public function __construct(
        private TransferRepository $repository,
        private CodeGenerator $codeGenerator,
        private Logger $logger,
        private StorageFactory $storageFactory,
        array $config = []
    ) {
        $this->maxFileSize = $config['max_file_size'] ?? 100 * 1024 * 1024; // 100MB
        $this->allowedExtensions = $config['allowed_extensions'] ?? [];
    }

    /**
     * Create file transfer
     */
    public function createFile(array $file, array $options): array
    {
        $this->validateFile($file);

        $userId = $options['user_id'] ?? 'anonymous';
        $safeUserId = $this->sanitizeUserId($userId);

        // Get current default storage driver
        $storage = $this->storageFactory->driver();

        // Generate unique filename and relative path
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $this->generateUniqueFilename($extension);
        $storagePath = $safeUserId . '/' . $filename;

        // Use storage adapter to save file
        if (!$storage->putFile($storagePath, $file['tmp_name'])) {
            throw new Exception('File save failed');
        }

        $code = $this->codeGenerator->generate();
        $expireTime = time() + ($options['expire_hours'] * 3600);

        $data = [
            'code' => $code,
            'user_id' => $userId,
            'type' => 'file',
            'filename' => $options['original_filename'] ?? $file['name'],
            'filepath' => $storagePath,
            'storage' => $storage->getDriverName(),
            'file_size' => $options['original_size'] ?? $file['size'],
            'max_downloads' => $options['max_downloads'] ?? 0,
            'download_count' => 0,
            'expire_time' => $expireTime,
            'created_at' => time()
        ];

        $this->repository->insert($data);

        $this->logger->info('File upload successful', [
            'code' => $code, 
            'filename' => $data['filename'],
            'storage' => $data['storage']
        ]);

        return ['code' => $code, 'expire_time' => $expireTime];
    }

    /**
     * Create text transfer
     */
    public function createText(string $content, array $options): array
    {
        if (empty(trim($content))) {
            throw new ValidationException('Text content cannot be empty');
        }

        $userId = $options['user_id'] ?? 'anonymous';
        $safeUserId = $this->sanitizeUserId($userId);

        // Get current default storage driver
        $storage = $this->storageFactory->driver();

        $code = $this->codeGenerator->generate();
        $expireTime = time() + ($options['expire_hours'] * 3600);

        // Generate text filename and relative path
        $storageFilename = date('Y-m-d-H-i-s') . '.txt';
        $storagePath = $safeUserId . '/' . $storageFilename;

        // Use storage adapter to save text
        if (!$storage->put($storagePath, $content)) {
            throw new Exception('Text save failed');
        }

        $data = [
            'code' => $code,
            'user_id' => $userId,
            'type' => 'text',
            'filename' => $storageFilename,
            'filepath' => $storagePath,
            'storage' => $storage->getDriverName(),
            'file_size' => strlen($content),
            'max_downloads' => $options['max_downloads'] ?? 0,
            'download_count' => 0,
            'expire_time' => $expireTime,
            'created_at' => time()
        ];

        $this->repository->insert($data);

        $this->logger->info('Text share created successfully', [
            'code' => $code, 
            'filepath' => $storagePath,
            'storage' => $data['storage']
        ]);

        return ['code' => $code, 'expire_time' => $expireTime];
    }

    private function validateFile(array $file): void
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new ValidationException($this->getUploadErrorMessage($file['error']));
        }

        if ($file['size'] > $this->maxFileSize) {
            throw new ValidationException('File size exceeds limit');
        }

        if (!empty($this->allowedExtensions)) {
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, $this->allowedExtensions)) {
                throw new ValidationException('Unsupported file type');
            }
        }
    }

    private function generateUniqueFilename(string $extension): string
    {
        return uniqid('upload_', true) . '.' . $extension;
    }

    private function getUploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File size exceeds limit',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            default => 'Upload error: ' . $error,
        };
    }

    /**
     * Sanitize user ID to prevent directory traversal attack
     */
    private function sanitizeUserId(string $userId): string
    {
        $safeUserId = preg_replace('/[^a-zA-Z0-9]/', '', $userId);
        return empty($safeUserId) ? 'anonymous' : $safeUserId;
    }
}
