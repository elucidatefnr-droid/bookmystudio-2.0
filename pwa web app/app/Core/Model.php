<?php
/**
 * StudioHub Core Model
 */

namespace App\Core;

use PDO;

abstract class Model {
    protected PDO $db;
    protected string $table;
    protected string $primaryKey = 'id';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function all(string $orderBy = 'id DESC'): array {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` ORDER BY {$orderBy}");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function find(mixed $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public function where(string $column, mixed $value, string $operator = '='): array {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE `{$column}` {$operator} :val");
        $stmt->execute(['val' => $value]);
        return $stmt->fetchAll();
    }

    public function findWhere(string $column, mixed $value): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE `{$column}` = :val LIMIT 1");
        $stmt->execute(['val' => $value]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public function create(array $data): int {
        $columns = implode('`, `', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO `{$this->table}` (`{$columns}`) VALUES ({$placeholders})";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(mixed $id, array $data): bool {
        $setParts = [];
        foreach ($data as $key => $val) {
            $setParts[] = "`{$key}` = :{$key}";
        }
        $setString = implode(', ', $setParts);
        $data['__id'] = $id;
        $sql = "UPDATE `{$this->table}` SET {$setString} WHERE `{$this->primaryKey}` = :__id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(mixed $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function query(string $sql, array $params = []): array {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function queryOne(string $sql, array $params = []): ?array {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public function execute(string $sql, array $params = []): bool {
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}
