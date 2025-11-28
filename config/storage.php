<?php

/**
 * Storage Configuration
 * 
 * Supports local storage and Cloudflare R2 storage
 * Switch storage method for new uploads via 'default' config
 * Stored files will auto-select driver based on database storage field
 */

return [
    // Default storage driver (used for new uploads)
    // Options:'local', 'r2'
    'default' => 'local',

    // Driver configuration
    'drivers' => [
        // Local storage
        'local' => [
            'root' => dirname(__DIR__) . '/storage/uploads',
        ],

        // Cloudflare R2 storage
        // R2 compatible with AWS S3 API
        'r2' => [
            // R2 Account ID (view in Cloudflare Dashboard)
            'account_id' => '',
            
            // API token Access Key ID
            'access_key_id' => '',
            
            // API token Secret Access Key
            'secret_access_key' => '',
            
            // Bucket name
            'bucket' => '',
            
            // Optional: public access URL (if configured)
            // Example:'https://pub-xxx.r2.dev' or custom domain
            'public_url' => '',
        ],
    ],
];
