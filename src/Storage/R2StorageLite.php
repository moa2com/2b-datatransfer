<?php

namespace App\Storage;

/**
 * Lightweight Cloudflare R2 storage adapter
 * 
 * No AWS SDK dependency, pure PHP implementation
 */
class R2StorageLite implements StorageInterface
{
    private R2Client $client;
    private ?string $publicUrl;

    public function __construct(array $config)
    {
        $this->client = new R2Client($config);
        $this->publicUrl = $config['public_url'] ?? null;
    }

    public function put(string $path, string $contents): bool
    {
        return $this->client->putObject($path, $contents);
    }

    public function putFile(string $path, string $localTempFile): bool
    {
        return $this->client->putFile($path, $localTempFile);
    }

    public function get(string $path): ?string
    {
        return $this->client->getObject($path);
    }

    public function delete(string $path): bool
    {
        return $this->client->deleteObject($path);
    }

    public function exists(string $path): bool
    {
        return $this->client->headObject($path);
    }

    /**
     * @return resource|null
     */
    public function getStream(string $path)
    {
        $content = $this->get($path);
        if ($content === null) {
            return null;
        }
        
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        return $stream;
    }

    public function getFullPath(string $path): string
    {
        if ($this->publicUrl) {
            return rtrim($this->publicUrl, '/') . '/' . ltrim($path, '/');
        }
        return $this->client->getPresignedUrl($path, 3600);
    }

    public function getDriverName(): string
    {
        return 'r2';
    }
}
