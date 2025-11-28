<?php

namespace App\Utils;

/**
 * File Processing Helper Class
 */
class FileHelper
{
    /**
     * Format file size
     */
    public static function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Check if file extension is allowed
     */
    public static function isAllowedExtension(string $filename): bool
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (empty(ALLOWED_EXTENSIONS)) {
            return true;
        }
        
        return in_array($ext, ALLOWED_EXTENSIONS);
    }

    /**
     * Generate unique filename
     */
    public static function generateUniqueFilename(string $originalFilename): string
    {
        $ext = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
        $hash = md5(uniqid(mt_rand(), true));
        
        return $hash . '.' . $ext;
    }

    /**
     * Get icon for file extension
     */
    public static function getFileIcon(string $filename): string
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        $iconMap = [
            'pdf' => '📄',
            'doc' => '📝',
            'docx' => '📝',
            'xls' => '📊',
            'xlsx' => '📊',
            'jpg' => '🖼️',
            'jpeg' => '🖼️',
            'png' => '🖼️',
            'gif' => '🖼️',
            'zip' => '📦',
            'rar' => '📦',
            '7z' => '📦',
            'txt' => '📄',
        ];

        return $iconMap[$ext] ?? '📄';
    }

    /**
     * Safe delete file
     */
    public static function safeDelete(string $filepath): bool
    {
        if (file_exists($filepath)) {
            return @unlink($filepath);
        }
        
        return false;
    }
}
