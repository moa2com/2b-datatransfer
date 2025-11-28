<?php

namespace App\Storage;

/**
 * Storage Interface
 * Defines unified storage operation methods
 */
interface StorageInterface
{
    /**
     * Write content to specified path
     */
    public function put(string $path, string $contents): bool;

    /**
     * Upload local temp file to specified path
     */
    public function putFile(string $path, string $localTempFile): bool;

    /**
     * Get file content at specified path
     */
    public function get(string $path): ?string;

    /**
     * Delete file at specified path
     */
    public function delete(string $path): bool;

    /**
     * Check if file exists
     */
    public function exists(string $path): bool;

    /**
     * Get file stream (for large file downloads)
     * @return resource|null
     */
    public function getStream(string $path);

    /**
     * Get full access path or URL for file
     */
    public function getFullPath(string $path): string;

    /**
     * Get driver name
     */
    public function getDriverName(): string;
}
