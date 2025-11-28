<?php

/**
 * Application Entry V4.0 - Enterprise Architecture
 * 
 * Architecture Features:
 * - Dependency Injection Container
 * - Service Provider Pattern
 * - Repository Pattern
 * - Middleware System
 * - Unified Exception Handling
 * - Complete Logging System
 */

// Import core classes
use App\Core\Application;
use App\Core\Router;
use App\Core\Middleware;
use App\Models\Database;

// Debug log
$debugLog = dirname(__DIR__) . '/storage/logs/debug.log';
// file_put_contents($debugLog, date('[Y-m-d H:i:s] ') . "Request: " . $_SERVER['REQUEST_URI'] . "\n", FILE_APPEND);

try {
    // Load bootstrap file
    $config = require dirname(__DIR__) . '/config/bootstrap.php';

    // Get application instance
    $app = Application::getInstance();

    // Register configuration
    $app->setConfig($config);

    // Initialize database
    Database::setConfig($config['database']);

    // Register service providers
    $providers = require dirname(__DIR__) . '/config/providers.php';
    foreach ($providers as $providerClass) {
        $provider = new $providerClass($app);
        $provider->register();
        $provider->boot();
    }

    // Initialize router
    $router = new Router($config);

    // Add middleware
    $router->addMiddleware([Middleware::class, 'cors']);
    $router->addMiddleware([Middleware::class, 'requestLog']);

    // Register routes
    $router->register('/', 'HomeController', 'index');
    $router->register('/index.php', 'HomeController', 'index');
    $router->register('/upload.php', 'UploadController', 'handle');
    $router->register('/retrieve.php', 'RetrieveController', 'handle');
    $router->register('/download.php', 'DownloadController', 'handle');
    $router->register('/stats.php', 'StatsController', 'handle');
    $router->register('/myfiles.php', 'MyFilesController', 'getList');
    $router->register('/delete-file.php', 'MyFilesController', 'delete');

    // Execute route dispatch
    $router->dispatch($_SERVER['REQUEST_URI']);
} catch (Throwable $e) {
    $errorMsg = date('[Y-m-d H:i:s] ') . "Fatal Error: " . $e->getMessage() . "\nStack Trace:\n" . $e->getTraceAsString() . "\n";
    // file_put_contents($debugLog, $errorMsg, FILE_APPEND);

    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Server Error', 'message' => $e->getMessage()]);
}
