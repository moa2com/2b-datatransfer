<?php

namespace App\Storage;

/**
 * Lightweight Cloudflare R2 Client
 * 
 * Pure PHP implementation, no AWS SDK dependency
 * Uses AWS Signature V4 signing algorithm
 */
class R2Client
{
    private string $accessKeyId;
    private string $secretAccessKey;
    private string $endpoint;
    private string $bucket;
    private string $region = 'auto';

    public function __construct(array $config)
    {
        $this->accessKeyId = $config['access_key_id'];
        $this->secretAccessKey = $config['secret_access_key'];
        $this->endpoint = "https://{$config['account_id']}.r2.cloudflarestorage.com";
        $this->bucket = $config['bucket'];
    }

    /**
     * Upload file content
     */
    public function putObject(string $key, string $body, string $contentType = 'application/octet-stream'): bool
    {
        $response = $this->request('PUT', $key, $body, [
            'Content-Type' => $contentType,
        ]);
        return $response['code'] === 200;
    }

    /**
     * Upload local file
     */
    public function putFile(string $key, string $localPath): bool
    {
        if (!file_exists($localPath)) {
            return false;
        }
        $body = file_get_contents($localPath);
        $contentType = mime_content_type($localPath) ?: 'application/octet-stream';
        return $this->putObject($key, $body, $contentType);
    }

    /**
     * Get file content
     */
    public function getObject(string $key): ?string
    {
        $response = $this->request('GET', $key);
        return $response['code'] === 200 ? $response['body'] : null;
    }

    /**
     * Delete file
     */
    public function deleteObject(string $key): bool
    {
        $response = $this->request('DELETE', $key);
        return $response['code'] === 204 || $response['code'] === 200;
    }

    /**
     * Check if file exists
     */
    public function headObject(string $key): bool
    {
        $response = $this->request('HEAD', $key);
        return $response['code'] === 200;
    }

    /**
     * Generate presigned URL (for direct download)
     */
    public function getPresignedUrl(string $key, int $expires = 3600): string
    {
        $datetime = gmdate('Ymd\THis\Z');
        $date = gmdate('Ymd');
        $host = parse_url($this->endpoint, PHP_URL_HOST);
        $path = "/{$this->bucket}/" . ltrim($key, '/');
        
        $credentialScope = "{$date}/{$this->region}/s3/aws4_request";
        $credential = urlencode("{$this->accessKeyId}/{$credentialScope}");
        
        $queryParams = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => $credential,
            'X-Amz-Date' => $datetime,
            'X-Amz-Expires' => $expires,
            'X-Amz-SignedHeaders' => 'host',
        ];
        
        ksort($queryParams);
        $queryString = http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);
        
        $canonicalRequest = "GET\n{$path}\n{$queryString}\nhost:{$host}\n\nhost\nUNSIGNED-PAYLOAD";
        $stringToSign = "AWS4-HMAC-SHA256\n{$datetime}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);
        
        $signingKey = $this->getSigningKey($date);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);
        
        return "{$this->endpoint}{$path}?{$queryString}&X-Amz-Signature={$signature}";
    }

    /**
     * Send request
     */
    private function request(string $method, string $key, string $body = '', array $headers = []): array
    {
        $datetime = gmdate('Ymd\THis\Z');
        $date = gmdate('Ymd');
        $host = parse_url($this->endpoint, PHP_URL_HOST);
        $path = "/{$this->bucket}/" . ltrim($key, '/');
        $url = $this->endpoint . $path;

        // Calculate content hash
        $payloadHash = hash('sha256', $body);
        
        // Prepare request headers
        $headers['Host'] = $host;
        $headers['x-amz-date'] = $datetime;
        $headers['x-amz-content-sha256'] = $payloadHash;
        
        if ($body !== '' && !isset($headers['Content-Type'])) {
            $headers['Content-Type'] = 'application/octet-stream';
        }

        // Generate signature
        $headers['Authorization'] = $this->generateAuthorization($method, $path, $headers, $payloadHash, $datetime, $date);

        // Send request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $this->formatHeaders($headers),
            CURLOPT_TIMEOUT => 30,
        ]);

        if ($method === 'PUT' || $method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        if ($method === 'HEAD') {
            curl_setopt($ch, CURLOPT_NOBODY, true);
        }

        $responseBody = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            error_log("R2Client cURL error: {$error}");
        }

        return [
            'code' => $httpCode,
            'body' => $responseBody,
            'error' => $error,
        ];
    }

    /**
     * Generate Authorization header
     */
    private function generateAuthorization(string $method, string $path, array $headers, string $payloadHash, string $datetime, string $date): string
    {
        $credentialScope = "{$date}/{$this->region}/s3/aws4_request";
        
        // Canonicalize headers
        $canonicalHeaders = '';
        $signedHeaders = [];
        ksort($headers);
        
        foreach ($headers as $key => $value) {
            $lowerKey = strtolower($key);
            $canonicalHeaders .= "{$lowerKey}:{$value}\n";
            $signedHeaders[] = $lowerKey;
        }
        $signedHeadersStr = implode(';', $signedHeaders);
        
        // Canonical request
        $canonicalRequest = "{$method}\n{$path}\n\n{$canonicalHeaders}\n{$signedHeadersStr}\n{$payloadHash}";
        
        // String to sign
        $stringToSign = "AWS4-HMAC-SHA256\n{$datetime}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);
        
        // Calculate signature
        $signingKey = $this->getSigningKey($date);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);
        
        return "AWS4-HMAC-SHA256 Credential={$this->accessKeyId}/{$credentialScope}, SignedHeaders={$signedHeadersStr}, Signature={$signature}";
    }

    /**
     * Get signing key
     */
    private function getSigningKey(string $date): string
    {
        $kDate = hash_hmac('sha256', $date, "AWS4{$this->secretAccessKey}", true);
        $kRegion = hash_hmac('sha256', $this->region, $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    /**
     * Format request headers
     */
    private function formatHeaders(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $key => $value) {
            $formatted[] = "{$key}: {$value}";
        }
        return $formatted;
    }
}
