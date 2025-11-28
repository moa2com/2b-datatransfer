<?php

namespace App\Models;

use PDO;
use PDOException;
use Exception;

/**
 * Database Manager Class
 * Handles database connection and initialization
 */
class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    /**
     * Set database configuration
     */
    public static function setConfig(array $config): void
    {
        self::$config = $config;
    }

    /**
     * Get database connection instance (singleton pattern)
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            try {
                // Ensure database directory exists
                $dbPath = self::$config['path'] ?? '';
                $dbDir = dirname($dbPath);
                
                if (!is_dir($dbDir)) {
                    mkdir($dbDir, 0755, true);
                }

                // Create PDO connection
                $dsn = 'sqlite:' . $dbPath;
                $options = self::$config['options'] ?? [];
                
                self::$instance = new PDO($dsn, null, null, $options);
                
                // Initialize database tables
                self::initDatabase();
                
            } catch (PDOException $e) {
                throw new Exception('Database connection failed: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }

    /**
     * Initialize database tables
     */
    private static function initDatabase(): void
    {
        // Create transfers table
        $sql = "CREATE TABLE IF NOT EXISTS transfers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT UNIQUE NOT NULL,
            user_id TEXT NOT NULL,
            type TEXT NOT NULL,
            filename TEXT,
            filepath TEXT,
            storage TEXT DEFAULT 'local',
            file_size INTEGER,
            max_downloads INTEGER DEFAULT 0,
            download_count INTEGER DEFAULT 0,
            expire_time INTEGER NOT NULL,
            created_at INTEGER NOT NULL
        )";

        self::$instance->exec($sql);

        // Check and add storage column (upgrade existing database)
        self::addColumnIfNotExists('transfers', 'storage', "TEXT DEFAULT 'local'");

        // Create indexes
        self::$instance->exec("CREATE INDEX IF NOT EXISTS idx_code ON transfers(code)");
        self::$instance->exec("CREATE INDEX IF NOT EXISTS idx_expire ON transfers(expire_time)");
        self::$instance->exec("CREATE INDEX IF NOT EXISTS idx_user_id ON transfers(user_id)");

        // Create users table
        $usersSql = "CREATE TABLE IF NOT EXISTS users (
            user_id TEXT PRIMARY KEY NOT NULL,
            password TEXT,
            created_at INTEGER NOT NULL
        )";

        self::$instance->exec($usersSql);
    }

    /**
     * Begin transaction
     */
    public static function beginTransaction(): bool
    {
        return self::getInstance()->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public static function commit(): bool
    {
        return self::getInstance()->commit();
    }

    /**
     * Rollback transaction
     */
    public static function rollBack(): bool
    {
        return self::getInstance()->rollBack();
    }

    /**
     * Check and add column if not exists
     */
    private static function addColumnIfNotExists(string $table, string $column, string $definition): void
    {
        $columns = self::$instance->query("PRAGMA table_info({$table})")->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($columns as $col) {
            if ($col['name'] === $column) {
                return; // Column already exists
            }
        }

        // Add column
        self::$instance->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
    }
}
