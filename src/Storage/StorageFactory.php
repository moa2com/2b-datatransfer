<?php

namespace App\Storage;

use Exception;

/**
 * Storage Factory Class
 * Creates and manages storage driver instances
 */
class StorageFactory
{
    private array $config;
    private array $drivers = [];

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Get storage driver instance
     * 
     * @param string|null $name Driver name, null uses default driver
     */
    public function driver(?string $name = null): StorageInterface
    {
        $name = $name ?? $this->getDefaultDriver();

        if (!isset($this->drivers[$name])) {
            $this->drivers[$name] = $this->createDriver($name);
        }

        return $this->drivers[$name];
    }

    /**
     * Get default driver name
     */
    public function getDefaultDriver(): string
    {
        return $this->config['default'] ?? 'local';
    }

    /**
     * Create driver instance
     */
    private function createDriver(string $name): StorageInterface
    {
        $driverConfig = $this->config['drivers'][$name] ?? null;

        if ($driverConfig === null) {
            throw new Exception("Storage driver [{$name}] is not configured.");
        }

        return match ($name) {
            'local' => new LocalStorage($driverConfig),
            'r2' => new R2StorageLite($driverConfig),
            default => throw new Exception("Unsupported storage driver: {$name}")
        };
    }

    /**
     * Check if driver is available
     */
    public function hasDriver(string $name): bool
    {
        return isset($this->config['drivers'][$name]);
    }
}
