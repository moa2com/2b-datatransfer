<?php

namespace App\Core;

/**
 * Service Provider Base Class
 * For registering and bootstrapping services
 */
abstract class ServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Register services
     */
    abstract public function register(): void;

    /**
     * Bootstrap services (called after all service registration)
     */
    public function boot(): void
    {
        // Subclass can optionally implement
    }
}
