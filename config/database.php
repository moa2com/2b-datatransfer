<?php
/**
 * Database Configuration
 */

return [
    'driver' => 'sqlite',
    'path' => dirname(__DIR__) . '/storage/database/database.db',
    
    // PDO options
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
];
