<?php
/**
 * Application Configuration
 */

return [
    // Application info
    'app' => [
        'title' => 'TO-B Data Express - Secure, Instant, Anonymous',
        'description' => 'TO-B Data Express is a secure, instant, and anonymous data transfer tool that supports quick sharing of files and text.',
        'keywords' => 'file transfer, text sharing, quick transfer, file sharing, TO-B, temporary file storage, TO-B Data Express',
    ],
    
    // Timezone settings
    'timezone' => 'Asia/Shanghai',
    
    // Error display (should be false in production)
    'debug' => false,
    
    // Path configuration
    'paths' => [
        'root' => dirname(__DIR__),
        'storage' => dirname(__DIR__) . '/storage',
        'uploads' => dirname(__DIR__) . '/storage/uploads',
        'database' => dirname(__DIR__) . '/storage/database',
        'logs' => dirname(__DIR__) . '/storage/logs',
    ],
];
