<?php
/**
 * Application Bootstrap File
 * Responsible for initializing app environment, loading config and autoloading classes
 */

// Load application configuration
$appConfig = require __DIR__ . '/app.php';
$dbConfig = require __DIR__ . '/database.php';

// Set timezone
date_default_timezone_set($appConfig['timezone']);

// Error reporting settings
if ($appConfig['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Load constants
require_once __DIR__ . '/constants.php';

// Simple autoloader (PSR-4 style)
spl_autoload_register(function ($class) {
    // Project namespace prefix
    $prefix = 'App\\';
    
    // Base directory
    $baseDir = dirname(__DIR__) . '/src/';
    
    // Check if class uses namespace prefix
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    // Get relative class name
    $relativeClass = substr($class, $len);
    
    // Replace namespace prefix with base directory, replace namespace separator with directory separator
    // and append .php suffix
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    // If file exists, load it
    if (file_exists($file)) {
        require $file;
    }
});

// Ensure required directories exist
$directories = [
    $appConfig['paths']['storage'],
    $appConfig['paths']['uploads'],
    $appConfig['paths']['database'],
    $appConfig['paths']['logs'],
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Initialize database configuration
use App\Models\Database;
Database::setConfig($dbConfig);

// Return configuration array for application use
return [
    'app' => $appConfig,
    'database' => $dbConfig,
];
