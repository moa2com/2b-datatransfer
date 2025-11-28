<?php

namespace App\Storage;

/**
 * Local storage adapter
 */
class LocalStorage implements StorageInterface
{
    private string $root;

    public function __construct(array $config)
    {
        $this->root = rtrim($config['root'] ?? '', '/\\');
        
        if (!is_dir($this->root)) {
            mkdir($this->root, 0755, true);
        }
    }

    public function put(string $path, string $contents): bool
    {
        $fullPath = $this->getFullPath($path);
        $dir = dirname($fullPath);
        
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return file_put_contents($fullPath, $contents) !== false;
    }

    public function putFile(string $path, string $localTempFile): bool
    {
        $fullPath = $this->getFullPath($path);
        $dir = dirname($fullPath);
        
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Try move_uploaded_file, use rename if fails
        if (is_uploaded_file($localTempFile)) {
            return move_uploaded_file($localTempFile, $fullPath);
        }
        
        return rename($localTempFile, $fullPath);
    }

    public function get(string $path): ?string
    {
        $fullPath = $this->getFullPath($path);
        
        if (!file_exists($fullPath)) {
            return null;
        }

        return file_get_contents($fullPath);
    }

    public function delete(string $path): bool
    {
        $fullPath = $this->getFullPath($path);
        
        if (file_exists($fullPath)) {
            return @unlink($fullPath);
        }

        return true;
    }

    public function exists(string $path): bool
    {
        return file_exists($this->getFullPath($path));
    }

    /**
     * @return resource|null
     */
    public function getStream(string $path)
    {
        $fullPath = $this->getFullPath($path);
        
        if (!file_exists($fullPath)) {
            return null;
        }

        return fopen($fullPath, 'rb');
    }

    public function getFullPath(string $path): string
    {
        return $this->root . '/' . ltrim($path, '/\\');
    }

    public function getDriverName(): string
    {
        return 'local';
    }
}
