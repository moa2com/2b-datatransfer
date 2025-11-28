<?php

namespace App\Services;

use App\Models\Transfer;
use App\Utils\CodeGenerator;
use App\Utils\FileHelper;
use Exception;

/**
 * File Service Class
 * Handles file upload business logic
 */
class FileService
{
    private Transfer $transferModel;
    private CodeGenerator $codeGenerator;
    private string $uploadDir;

    public function __construct(string $uploadDir)
    {
        $this->transferModel = new Transfer();
        $this->codeGenerator = new CodeGenerator();
        $this->uploadDir = $uploadDir;
    }

    /**
     * Handle file upload
     */
    public function upload(array $file, array $options): array
    {
        // Validate user ID
        if (empty($options['user_id']) || !preg_match('/^[A-Z0-9]{8}$/', $options['user_id'])) {
            throw new Exception('Invalid user ID');
        }

        // Get file info
        $fileName = $options['original_filename'] ?? $file['name'];
        $tmpName = $file['tmp_name'];
        $isCompressed = $options['is_compressed'] ?? false;
        $originalSize = $options['original_size'] ?? $file['size'];

        // Process compressed file
        if ($isCompressed) {
            $compressedData = file_get_contents($tmpName);
            $decompressedData = gzdecode($compressedData);

            if ($decompressedData === false) {
                throw new Exception('File decompression failed');
            }

            $tmpName = tempnam(sys_get_temp_dir(), 'upload_');
            file_put_contents($tmpName, $decompressedData);
            $fileSize = strlen($decompressedData);
        } else {
            $fileSize = $file['size'];
        }

        // Validate file size
        if ($fileSize > MAX_FILE_SIZE) {
            throw new Exception('File size exceeds limit (max ' . FileHelper::formatSize(MAX_FILE_SIZE) . ')');
        }

        // Validate file extension
        if (!FileHelper::isAllowedExtension($fileName)) {
            throw new Exception('Unsupported file type');
        }

        // Generate unique filename and pickup code
        $newFileName = FileHelper::generateUniqueFilename($fileName);
        $filePath = $this->uploadDir . '/' . $newFileName;
        $code = $this->codeGenerator->generate();

        // Save file
        if ($isCompressed) {
            if (!copy($tmpName, $filePath)) {
                throw new Exception('File save failed');
            }
            @unlink($tmpName);
        } else {
            if (!move_uploaded_file($tmpName, $filePath)) {
                throw new Exception('File save failed');
            }
        }

        // Calculate expire time
        $expireHours = $options['expire_hours'] ?? 168;
        $expireTime = time() + ($expireHours * 3600);

        // Save to database
        $this->transferModel->create([
            'code' => $code,
            'user_id' => $options['user_id'],
            'type' => 'file',
            'filename' => $fileName,
            'filepath' => $filePath,
            'file_size' => $fileSize,
            'max_downloads' => $options['max_downloads'] ?? 0,
            'expire_time' => $expireTime,
            'created_at' => time()
        ]);

        return [
            'code' => $code,
            'type' => 'file',
            'filename' => $fileName,
            'file_size' => FileHelper::formatSize($fileSize),
            'expire_time' => date('Y-m-d H:i:s', $expireTime),
            'max_downloads' => $options['max_downloads'] ?? 0
        ];
    }
}
