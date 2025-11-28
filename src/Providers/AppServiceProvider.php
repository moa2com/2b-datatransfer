<?php

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Core\Logger;
use App\Core\Config;
use App\Core\ExceptionHandler;
use App\Repositories\TransferRepository;
use App\Services\UploadService;
use App\Services\RetrieveService;
use App\Services\MyFilesService;
use App\Services\CleanupService;
use App\Storage\StorageFactory;
use App\Utils\CodeGenerator;

/**
 * Application Service Provider
 * Register core services
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register config service
        $this->app->singleton(Config::class, function ($app) {
            return new Config($app->getConfig());
        });

        // Register logger service
        $this->app->singleton(Logger::class, function ($app) {
            $logPath = $app->getConfig('app.paths.logs') . '/app.log';
            $logLevel = $app->getConfig('app.debug') ? Logger::DEBUG : Logger::INFO;
            return new Logger($logPath, $logLevel);
        });

        // Register exception handler
        $this->app->singleton(ExceptionHandler::class, function ($app) {
            $logger = $app->make(Logger::class);
            $debug = $app->getConfig('app.debug', false);
            return new ExceptionHandler($logger, $debug);
        });

        // Register repositories
        $this->app->singleton(TransferRepository::class, function () {
            return new TransferRepository();
        });

        // Register utility classes
        $this->app->singleton(CodeGenerator::class, function ($app) {
            return new CodeGenerator($app->make(TransferRepository::class));
        });

        // Register storage factory
        $this->app->singleton(StorageFactory::class, function ($app) {
            $storageConfig = require dirname(__DIR__, 2) . '/config/storage.php';
            return new StorageFactory($storageConfig);
        });

        // Register services
        $this->app->singleton(UploadService::class, function ($app) {
            $config = [
                'max_file_size' => 100 * 1024 * 1024, // 100MB
            ];
            return new UploadService(
                $app->make(TransferRepository::class),
                $app->make(CodeGenerator::class),
                $app->make(Logger::class),
                $app->make(StorageFactory::class),
                $config
            );
        });

        $this->app->singleton(RetrieveService::class, function ($app) {
            return new RetrieveService(
                $app->make(TransferRepository::class),
                $app->make(StorageFactory::class)
            );
        });

        $this->app->singleton(MyFilesService::class, function ($app) {
            return new MyFilesService(
                $app->make(TransferRepository::class),
                $app->make(StorageFactory::class)
            );
        });

        $this->app->singleton(CleanupService::class, function ($app) {
            return new CleanupService(
                $app->make(TransferRepository::class),
                $app->make(StorageFactory::class)
            );
        });
    }

    public function boot(): void
    {
        // Register exception handler
        $handler = $this->app->make(ExceptionHandler::class);
        $handler->register();
    }
}
