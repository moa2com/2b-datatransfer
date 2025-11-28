<?php

namespace App\Models;

use PDO;
use Exception;

/**
 * User Model Class
 * Handles user password management
 */
class User
{
    private PDO $db;

    public function __construct()
    {
        try {
            $this->db = Database::getInstance();
        } catch (Exception $e) {
            error_log("User constructor error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create or update user
     */
    public function createOrUpdate(string $userId, ?string $password = null): bool
    {
        // Check if user exists
        $user = $this->findByUserId($userId);
        
        if ($user) {
            // Update password
            $sql = "UPDATE users SET password = ? WHERE user_id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                $password ? password_hash($password, PASSWORD_DEFAULT) : null,
                $userId
            ]);
        } else {
            // Create new user
            $sql = "INSERT INTO users (user_id, password, created_at) VALUES (?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                $userId,
                $password ? password_hash($password, PASSWORD_DEFAULT) : null,
                time()
            ]);
        }
    }

    /**
     * Find user by user ID
     */
    public function findByUserId(string $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Verify password
     */
    public function verifyPassword(string $userId, string $password): bool
    {
        $user = $this->findByUserId($userId);
        
        // If user not exists or no password, return true (allow access)
        if (!$user || empty($user['password'])) {
            return true;
        }
        
        // Verify password
        return password_verify($password, $user['password']);
    }

    /**
     * Check if user needs password
     */
    public function needsPassword(string $userId): bool
    {
        $user = $this->findByUserId($userId);
        
        // User not exists or password empty, no password required
        return $user && !empty($user['password']);
    }

    /**
     * Set password
     */
    public function setPassword(string $userId, string $password): bool
    {
        return $this->createOrUpdate($userId, $password);
    }

    /**
     * Remove password
     */
    public function removePassword(string $userId): bool
    {
        return $this->createOrUpdate($userId, null);
    }

    /**
     * Check if user has password
     */
    public function hasPassword(string $userId): bool
    {
        $user = $this->findByUserId($userId);
        return $user && !empty($user['password']);
    }
}
