<?php

namespace App\Repositories;

/**
 * Transfer Repository
 * Handles data access for transfers table
 */
class TransferRepository extends BaseRepository
{
    protected string $table = 'transfers';

    /**
     * Find record by pickup code
     */
    public function findByCode(string $code): ?array
    {
        return $this->findOne(['code' => $code]);
    }

    /**
     * Get all records by user ID
     */
    public function findByUserId(string $userId): array
    {
        return $this->findAll(
            ['user_id' => $userId],
            ['created_at' => 'DESC']
        );
    }

    /**
     * Get active records (not expired)
     */
    public function findActiveByUserId(string $userId): array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE user_id = :user_id 
                AND (expire_time > :now OR expire_time IS NULL)
                AND (max_downloads = 0 OR download_count < max_downloads)
                ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':now', time());
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Increment download count
     */
    public function incrementDownloadCount(string $code): bool
    {
        $sql = "UPDATE {$this->table} 
                SET download_count = download_count + 1 
                WHERE code = :code";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':code', $code);

        return $stmt->execute();
    }

    /**
     * Delete specific user record
     */
    public function deleteByUserIdAndCode(string $userId, string $code): bool
    {
        return $this->delete([
            'user_id' => $userId,
            'code' => $code
        ]) > 0;
    }

    /**
     * Get total transfer count
     */
    public function getTotalTransfers(): int
    {
        // Try to get accurate auto-increment ID from sqlite_sequence
        $stmt = $this->db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='sqlite_sequence'");

        if ($stmt->fetch()) {
            $stmt = $this->db->prepare("SELECT seq FROM sqlite_sequence WHERE name = 'transfers'");
            $stmt->execute();
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($row) {
                return (int)$row['seq'];
            }
        }

        return $this->count();
    }

    /**
     * Cleanup expired records
     */
    public function deleteExpired(): int
    {
        $sql = "DELETE FROM {$this->table} 
                WHERE expire_time IS NOT NULL 
                AND expire_time < :now";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':now', time());
        $stmt->execute();

        return $stmt->rowCount();
    }

    /**
     * Check if pickup code exists
     */
    public function codeExists(string $code): bool
    {
        $result = $this->findOne(['code' => $code]);
        return $result !== null;
    }

    /**
     * Find expired records
     */
    public function findExpired(): array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE (expire_time IS NOT NULL AND expire_time < :now)
                   OR (max_downloads > 0 AND download_count >= max_downloads)";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':now', time());
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
