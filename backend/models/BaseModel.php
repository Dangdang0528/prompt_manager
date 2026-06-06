<?php
/**
 * 基础模型类
 * 提供通用的数据库操作方法
 */

// 使用 require 确保依赖被加载
if (!class_exists('Database', false)) {
    require_once __DIR__ . '/../utils/Database.php';
}

class BaseModel {
    protected $db;
    protected $table = '';
    protected $primaryKey = 'id';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getAll(): array {
        $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC";
        return $this->db->query($sql);
    }
    
    public function getById(string $id): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->queryOne($sql, [$id]);
    }
    
    public function getByConditions(array $conditions): array {
        if (empty($conditions)) {
            return $this->getAll();
        }
        
        $where = [];
        $params = [];
        
        foreach ($conditions as $key => $value) {
            if (is_null($value)) {
                $where[] = "{$key} IS NULL";
            } else {
                $where[] = "{$key} = ?";
                $params[] = $value;
            }
        }
        
        $sql = "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC";
        return $this->db->query($sql, $params);
    }
    
    public function insert(array $data): string {
        if (!isset($data[$this->primaryKey])) {
            $data[$this->primaryKey] = $this->db->generateId();
        }
        
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        
        $sql = sprintf(
            "INSERT INTO {$this->table} (%s) VALUES (%s)",
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
        
        $this->db->execute($sql, array_values($data));
        return $data[$this->primaryKey];
    }
    
    public function update(string $id, array $data): bool {
        $sets = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            $sets[] = "{$key} = ?";
            $params[] = $value;
        }
        
        $params[] = $id;
        
        $sql = sprintf(
            "UPDATE {$this->table} SET %s WHERE {$this->primaryKey} = ?",
            implode(', ', $sets)
        );
        
        return $this->db->execute($sql, $params) > 0;
    }
    
    public function delete(string $id): bool {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->execute($sql, [$id]) > 0;
    }
    
    public function count(): int {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $result = $this->db->queryOne($sql);
        return $result ? (int)$result['count'] : 0;
    }
    
    public function paginate(int $page, int $pageSize): array {
        $offset = ($page - 1) * $pageSize;
        $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC LIMIT ? OFFSET ?";
        return $this->db->query($sql, [$pageSize, $offset]);
    }
}
