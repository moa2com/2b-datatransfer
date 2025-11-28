<?php

namespace App\Services;

use App\Models\Transfer;
use App\Utils\CodeGenerator;
use App\Utils\FileHelper;
use Exception;

/**
 * Text Service Class
 * Handles text sharing business logic
 */
class TextService
{
    private Transfer $transferModel;
    private CodeGenerator $codeGenerator;
    private string $uploadDir;

    public function __construct()
    {
        $this->transferModel = new Transfer();
        $this->codeGenerator = new CodeGenerator();
        $this->uploadDir = dirname(__DIR__, 2) . '/uploads';
        
        // Ensure upload directory exists
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    /**
     * Create text share
     */
    public function create(string $textContent, array $options): array
    {
        // Validate text content
        if (empty(trim($textContent))) {
            throw new Exception('Text content cannot be empty');
        }

        // Validate user ID
        if (empty($options['user_id']) || !preg_match('/^[A-Z0-9]{8}$/', $options['user_id'])) {
            throw new Exception('Invalid user ID');
        }

        // Generate pickup code
        $code = $this->codeGenerator->generate();

        // Calculate expire time
        $expireHours = $options['expire_hours'] ?? 168;
        $expireTime = time() + ($expireHours * 3600);

        // Generate filename (timestamp-code.txt format)
        $filename = date('Y-m-d-H-i-s') . '.txt';
        $filepath = $this->uploadDir . '/' . $filename;

        // Save text content as file
        if (file_put_contents($filepath, $textContent) === false) {
            throw new Exception('Text save failed');
        }

        // Get file size
        $fileSize = filesize($filepath);

        // Save to database
        $this->transferModel->create([
            'code' => $code,
            'user_id' => $options['user_id'],
            'type' => 'text',
            'filename' => $filename,
            'filepath' => $filepath,
            'file_size' => $fileSize,
            'max_downloads' => $options['max_downloads'] ?? 0,
            'expire_time' => $expireTime,
            'created_at' => time()
        ]);

        return [
            'code' => $code,
            'type' => 'text',
            'filename' => $filename,
            'expire_time' => date('Y-m-d H:i:s', $expireTime),
            'max_downloads' => $options['max_downloads'] ?? 0
        ];
    }
}
