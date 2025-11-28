<?php

namespace App\Controllers;

use App\Services\TransferService;
use App\Exceptions\ValidationException;
use App\Utils\Response;

/**
 * My Files Controller V4
 * Uses dependency injection and service layer
 */
class MyFilesControllerV4
{
    public function __construct(
        private TransferService $transferService
    ) {}

    public function getList(): void
    {
        // Get user ID
        $userId = $_GET['user_id'] ?? '';
        
        // Fallback: parse from QUERY_STRING
        if (empty($userId) && !empty($_SERVER['QUERY_STRING'])) {
            parse_str($_SERVER['QUERY_STRING'], $params);
            $userId = $params['user_id'] ?? '';
        }

        if (empty($userId)) {
            throw new ValidationException('Please provide user ID');
        }

        // Get file list
        $files = $this->transferService->getUserFiles($userId);
        
        // Format file list
        $formattedFiles = array_map([$this, 'formatFile'], $files);

        Response::success([
            'files' => $formattedFiles,
            'total' => count($formattedFiles)
        ]);
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Please use POST method', 405);
        }

        $userId = $_POST['user_id'] ?? '';
        $code = $_POST['code'] ?? '';

        if (empty($userId) || empty($code)) {
            throw new ValidationException('Missing required parameters');
        }

        $this->transferService->deleteUserFile($userId, $code);

        Response::success([], 'Deleted successfully');
    }

    private function formatFile(array $file): array
    {
        $now = time();
        $isActive = ($file['expire_at'] === null || $file['expire_at'] > $now) &&
                    ($file['max_downloads'] == 0 || $file['download_count'] < $file['max_downloads']);

        return [
            'code' => $file['code'],
            'type' => $file['type'],
            'filename' => $file['filename'] ?? null,
            'file_size' => $this->formatFileSize($file['file_size'] ?? 0),
            'text_preview' => isset($file['text_content']) ? mb_substr($file['text_content'], 0, 50) : null,
            'created_at' => date('Y-m-d H:i:s', $file['created_at']),
            'expire_time' => $file['expire_at'] ? date('Y-m-d H:i:s', $file['expire_at']) : 'Permanent',
            'remaining_time' => $this->getRemainingTime($file['expire_at']),
            'download_count' => $file['download_count'],
            'max_downloads' => $file['max_downloads'],
            'status' => $isActive ? 'active' : 'expired',
        ];
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes === 0) return '0 B';
        
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = floor(log($bytes, 1024));
        
        return round($bytes / pow(1024, $power), 2) . ' ' . $units[$power];
    }

    private function getRemainingTime(?int $expireAt): string
    {
        if ($expireAt === null) {
            return 'Permanent';
        }

        $remaining = $expireAt - time();
        
        if ($remaining <= 0) {
            return 'Expired';
        }

        $days = floor($remaining / 86400);
        $hours = floor(($remaining % 86400) / 3600);
        $minutes = floor(($remaining % 3600) / 60);

        if ($days > 0) {
            return "{$days} days {$hours} hours";
        } elseif ($hours > 0) {
            return "{$hours} hours {$minutes} minutes";
        } else {
            return "{$minutes} minutes";
        }
    }
}
