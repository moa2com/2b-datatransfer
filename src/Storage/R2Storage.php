<?php

namespace App\Storage;

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;

/**
 * Cloudflare R2 storage adapter
 * R2 compatible with AWS S3 API
 */
class R2Storage implements StorageInterface
{
    private S3Client $client;
    private string $bucket;
    private ?string $publicUrl;

    public function __construct(array $config)
    {
        $this->bucket = $config['bucket'] ?? '';
        $this->publicUrl = $config['public_url'] ?? null;

        $this->client = new S3Client([
            'region' => 'auto',
            'version' => 'latest',
            'endpoint' => "https://{$config['account_id']}.r2.cloudflarestorage.com",
            'credentials' => [
                'key' => $config['access_key_id'],
                'secret' => $config['secret_access_key'],
            ],
            // R2 does not support some S3 features
            'use_path_style_endpoint' => true,
        ]);
    }

    public function put(string $path, string $contents): bool
    {
        try {
            $this->client->putObject([
                'Bucket' => $this->bucket,
                'Key' => $path,
                'Body' => $contents,
            ]);
            return true;
        } catch (S3Exception $e) {
            error_log("R2Storage put error: " . $e->getMessage());
            return false;
        }
    }

    public function putFile(string $path, string $localTempFile): bool
    {
        try {
            $this->client->putObject([
                'Bucket' => $this->bucket,
                'Key' => $path,
                'SourceFile' => $localTempFile,
            ]);
            return true;
        } catch (S3Exception $e) {
            error_log("R2Storage putFile error: " . $e->getMessage());
            return false;
        }
    }

    public function get(string $path): ?string
    {
        try {
            $result = $this->client->getObject([
                'Bucket' => $this->bucket,
                'Key' => $path,
            ]);
            return (string) $result['Body'];
        } catch (S3Exception $e) {
            error_log("R2Storage get error: " . $e->getMessage());
            return null;
        }
    }

    public function delete(string $path): bool
    {
        try {
            $this->client->deleteObject([
                'Bucket' => $this->bucket,
                'Key' => $path,
            ]);
            return true;
        } catch (S3Exception $e) {
            error_log("R2Storage delete error: " . $e->getMessage());
            return false;
        }
    }

    public function exists(string $path): bool
    {
        try {
            $this->client->headObject([
                'Bucket' => $this->bucket,
                'Key' => $path,
            ]);
            return true;
        } catch (S3Exception $e) {
            return false;
        }
    }

    /**
     * @return resource|null
     */
    public function getStream(string $path)
    {
        try {
            $result = $this->client->getObject([
                'Bucket' => $this->bucket,
                'Key' => $path,
            ]);
            
            // Return GuzzleHttp stream
            $body = $result['Body'];
            return $body->detach();
        } catch (S3Exception $e) {
            error_log("R2Storage getStream error: " . $e->getMessage());
            return null;
        }
    }

    public function getFullPath(string $path): string
    {
        // If public URL is configured, return public access URL
        if ($this->publicUrl) {
            return rtrim($this->publicUrl, '/') . '/' . ltrim($path, '/');
        }

        // Otherwise generate presigned URL (valid for 1 hour)
        return $this->getPresignedUrl($path, '+1 hour');
    }

    /**
     * Generate presigned URL
     */
    public function getPresignedUrl(string $path, string $expiry = '+1 hour'): string
    {
        $cmd = $this->client->getCommand('GetObject', [
            'Bucket' => $this->bucket,
            'Key' => $path,
        ]);

        $request = $this->client->createPresignedRequest($cmd, $expiry);
        return (string) $request->getUri();
    }

    public function getDriverName(): string
    {
        return 'r2';
    }
}
