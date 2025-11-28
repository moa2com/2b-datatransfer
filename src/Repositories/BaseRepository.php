<?php

namespace App\Repositories;

use App\Models\Database;
use PDO;

/**
 * Base Repository
 * Provides common database operation methods
 */
abstract class BaseRepository
{
    protected PDO $db;
    protected string $table;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Query all records
     */
    public function findAll(array $conditions = [], array $orderBy = [], int $limit = null, int $offset = null): array
    {
        $sql = "SELECT * FROM {$this->table}";
        
        $where = $this->buildWhereClause($conditions);
        if (!empty($where)) {
            $sql .= " WHERE " . $where['clause'];
        }

        if (!empty($orderBy)) {
            $orderClauses = [];
            foreach ($orderBy as $column => $direction) {
                $orderClauses[] = "$column $direction";
            }
            $sql .= " ORDER BY " . implode(', ', $orderClauses);
        }

        if ($limit !== null) {
            $sql .= " LIMIT $limit";
            if ($offset !== null) {
                $sql .= " OFFSET $offset";
            }
        }

        $stmt = $this->db->prepare($sql);
        
        if (!empty($where)) {
            foreach ($where['params'] as $key => $value) {
                $stmt->bindValue($key, $value);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find record by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Find one record by conditions
     */
    public function findOne(array $conditions): ?array
    {
        $where = $this->buildWhereClause($conditions);
        $sql = "SELECT * FROM {$this->table} WHERE {$where['clause']} LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        foreach ($where['params'] as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Insert record
     */
    public function insert(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ":$col", $columns);
        
        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $this->table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->db->prepare($sql);
        
        foreach ($data as $column => $value) {
            $stmt->bindValue(":$column", $value);
        }

        $stmt->execute();
        return (int) $this->db->lastInsertId();
    }

    /**
     * Update record
     */
    public function update(array $conditions, array $data): int
    {
        $setClauses = [];
        foreach (array_keys($data) as $column) {
            $setClauses[] = "$column = :set_$column";
        }

        $where = $this->buildWhereClause($conditions);
        
        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s",
            $this->table,
            implode(', ', $setClauses),
            $where['clause']
        );

        $stmt = $this->db->prepare($sql);
        
        foreach ($data as $column => $value) {
            $stmt->bindValue(":set_$column", $value);
        }
        
        foreach ($where['params'] as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Delete record
     */
    public function delete(array $conditions): int
    {
        $where = $this->buildWhereClause($conditions);
        $sql = "DELETE FROM {$this->table} WHERE {$where['clause']}";
        
        $stmt = $this->db->prepare($sql);
        foreach ($where['params'] as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Count records
     */
    public function count(array $conditions = []): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        
        if (!empty($conditions)) {
            $where = $this->buildWhereClause($conditions);
            $sql .= " WHERE " . $where['clause'];
            
            $stmt = $this->db->prepare($sql);
            foreach ($where['params'] as $key => $value) {
                $stmt->bindValue($key, $value);
            }
        } else {
            $stmt = $this->db->prepare($sql);
        }

        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) $result['count'];
    }

    /**
     * Build WHERE clause
     */
    private function buildWhereClause(array $conditions): array
    {
        $clauses = [];
        $params = [];

        foreach ($conditions as $column => $value) {
            $paramName = ":where_$column";
            $clauses[] = "$column = $paramName";
            $params[$paramName] = $value;
        }

        return [
            'clause' => implode(' AND ', $clauses),
            'params' => $params,
        ];
    }
}
