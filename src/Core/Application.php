<?php

namespace App\Core;

/**
 * Application Container - Dependency Injection Container
 * Manages lifecycle of all services
 */
class Application
{
    private static ?Application $instance = null;
    private array $bindings = [];
    private array $instances = [];
    private array $config = [];

    private function __construct()
    {
    }

    /**
     * Get application instance (singleton)
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Set configuration
     */
    public function setConfig(array $config): void
    {
        $this->config = $config;
    }

    /**
     * Get configuration
     */
    public function getConfig(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->config;
        }

        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * Bind service to container
     */
    public function bind(string $abstract, $concrete, bool $shared = false): void
    {
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'shared' => $shared,
        ];
    }

    /**
     * Bind singleton service
     */
    public function singleton(string $abstract, $concrete): void
    {
        $this->bind($abstract, $concrete, true);
    }

    /**
     * Resolve service from container
     */
    public function make(string $abstract)
    {
        // If instance exists, return it directly
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // If binding exists, use binding
        if (isset($this->bindings[$abstract])) {
            $concrete = $this->bindings[$abstract]['concrete'];
            $shared = $this->bindings[$abstract]['shared'];

            // If closure, execute it
            if ($concrete instanceof \Closure) {
                $object = $concrete($this);
            } else {
                $object = $this->build($concrete);
            }

            // If shared (singleton), save instance
            if ($shared) {
                $this->instances[$abstract] = $object;
            }

            return $object;
        }

        // If no binding, try to instantiate directly
        return $this->build($abstract);
    }

    /**
     * Build class instance
     */
    private function build(string $concrete)
    {
        try {
            $reflector = new \ReflectionClass($concrete);

            if (!$reflector->isInstantiable()) {
                throw new \Exception("Class {$concrete} is not instantiable");
            }

            $constructor = $reflector->getConstructor();

            // If no constructor, instantiate directly
            if ($constructor === null) {
                return new $concrete;
            }

            // Resolve constructor parameters
            $dependencies = $this->resolveDependencies($constructor->getParameters());

            return $reflector->newInstanceArgs($dependencies);
        } catch (\ReflectionException $e) {
            throw new \Exception("Error building {$concrete}: " . $e->getMessage());
        }
    }

    /**
     * Resolve dependency
     */
    private function resolveDependencies(array $parameters): array
    {
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();

            if ($type === null || $type->isBuiltin()) {
                // If has default value, use it
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    throw new \Exception("Cannot resolve parameter {$parameter->getName()}");
                }
            } else {
                // Resolve type dependency
                $dependencies[] = $this->make($type->getName());
            }
        }

        return $dependencies;
    }

    /**
     * Get all bindings
     */
    public function getBindings(): array
    {
        return $this->bindings;
    }
}
