<?php

namespace App\Models;

use PDO;
use Exception;

/**
 * Transfer Model Class
 * Handles CRUD operations for transfer records
 */
class Transfer
{
    private PDO $db;

    public function __construct()
    {
        try {
            $this->db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Transfer constructor error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create new transfer record
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO transfers (
            code, user_id, type, filename, filepath, 
            file_size, max_downloads, download_count, expire_time, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['code'],
            $data['user_id'],
            $data['type'],
            $data['filename'] ?? null,
            $data['filepath'] ?? null,
            $data['file_size'] ?? null,
            $data['max_downloads'] ?? 0,
            $data['download_count'] ?? 0,
            $data['expire_time'],
            $data['created_at'] ?? time()
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Find record by pickup code
     */
    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM transfers WHERE code = ?");
        $stmt->execute([$code]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find records by user ID
     */
    public function findByUserId(string $userId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM transfers WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Update download count
     */
    public function incrementDownloadCount(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE transfers SET download_count = download_count + 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Delete record
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM transfers WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Find expired records
     */
    public function findExpired(): array
    {
        $currentTime = time();
        
        $sql = "SELECT * FROM transfers 
                WHERE expire_time < ? 
                   OR (max_downloads > 0 AND download_count >= max_downloads)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$currentTime]);
        
        return $stmt->fetchAll();
    }

    /**
     * Get total transfers (including deleted)
     */
    public function getTotalTransfers(): int
    {
        // Get from sqlite_sequence
        $stmt = $this->db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='sqlite_sequence'");
        
        if ($stmt->fetch()) {
            $stmt = $this->db->prepare("SELECT seq FROM sqlite_sequence WHERE name = 'transfers'");
            $stmt->execute();
            $row = $stmt->fetch();
            
            if ($row) {
                return (int)$row['seq'];
            }
        }

        // If no records, count current table rows
        $stmt = $this->db->query("SELECT COUNT(*) FROM transfers");
        return (int)$stmt->fetchColumn();
    }

    /**
     * Check if pickup code already exists
     */
    public function codeExists(string $code): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM transfers WHERE code = ?");
        $stmt->execute([$code]);
        
        return $stmt->fetch() !== false;
    }
}
