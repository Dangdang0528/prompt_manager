<?php
/**
 * 提示词模型类
 * 支持软删除功能（is_delete 字段）
 */

if (!class_exists('BaseModel', false)) {
    require_once __DIR__ . '/BaseModel.php';
}

class PromptModel extends BaseModel {
    protected $table = 'prompts';
    
    /**
     * 获取所有提示词（过滤已删除记录，支持分页）
     * @param string|null $categoryId 分类ID
     * @param string|null $search 搜索关键词
     * @param int $page 页码
     * @param int $pageSize 每页数量
     * @return array ['list' => [], 'total' => int]
     */
    public function getAllPrompts(?string $categoryId = null, ?string $search = null, int $page = 1, int $pageSize = 20): array {
        $where = ["is_delete = 0"];  // 默认过滤已删除记录
        $params = [];
        
        if ($categoryId) {
            $where[] = "category_id = ?";
            $params[] = $categoryId;
        }
        
        if ($search) {
            $where[] = "(title LIKE ? OR content LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} WHERE " . implode(' AND ', $where);
        $countResult = $this->db->queryOne($countSql, $params);
        $total = $countResult ? (int)$countResult['total'] : 0;
        
        // 计算偏移量
        $offset = ($page - 1) * $pageSize;
        
        // 获取分页数据（关联分类表获取分类名称）
        $sql = "SELECT p.*, c.name as category_name 
                FROM {$this->table} p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE " . implode(' AND ', $where) . " 
                ORDER BY p.created_at DESC 
                LIMIT {$pageSize} OFFSET {$offset}";
        
        $list = $this->db->query($sql, $params);
        
        return [
            'list' => $list,
            'total' => $total
        ];
    }
    
    /**
     * 获取收藏的提示词（过滤已删除记录）
     * @return array
     */
    public function getFavoritePrompts(): array {
        $sql = "SELECT * FROM {$this->table} WHERE is_favorite = 1 AND is_delete = 0 ORDER BY created_at DESC";
        return $this->db->query($sql);
    }
    
    /**
     * 根据 ID 获取提示词（过滤已删除记录）
     * @param string $id
     * @return array|null
     */
    public function getById(string $id): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE id = ? AND is_delete = 0";
        return $this->db->queryOne($sql, [$id]);
    }
    
    /**
     * 根据 ID 获取提示词（包含已删除记录，用于内部检查）
     * @param string $id
     * @return array|null
     */
    public function getByIdIncludeDeleted(string $id): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE id = ?";
        return $this->db->queryOne($sql, [$id]);
    }
    
    /**
     * 创建提示词
     * @param array $data
     * @return string
     */
    public function createPrompt(array $data): string {
        // 处理tags字段
        if (isset($data['tags']) && is_array($data['tags'])) {
            $data['tags'] = json_encode($data['tags'], JSON_UNESCAPED_UNICODE);
        }
        
        // 确保整数字段正确转换
        $data['is_favorite'] = isset($data['is_favorite']) ? (int)$data['is_favorite'] : 0;
        $data['rating'] = isset($data['rating']) && is_numeric($data['rating']) ? (int)$data['rating'] : 0;
        $data['is_delete'] = 0;  // 新建记录默认未删除
        
        // 处理 category_id - 如果为空字符串则设为 null
        if (!isset($data['category_id']) || $data['category_id'] === '' || $data['category_id'] === 'undefined') {
            $data['category_id'] = null;
        }
        
        return $this->insert($data);
    }
    
    /**
     * 更新提示词
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function updatePrompt(string $id, array $data): bool {
        // 处理tags字段
        if (isset($data['tags']) && is_array($data['tags'])) {
            $data['tags'] = json_encode($data['tags'], JSON_UNESCAPED_UNICODE);
        }
        
        // 确保整数字段正确转换
        if (isset($data['is_favorite'])) {
            $data['is_favorite'] = (int)$data['is_favorite'];
        }
        if (isset($data['rating']) && is_numeric($data['rating'])) {
            $data['rating'] = (int)$data['rating'];
        }
        
        // 处理 category_id - 如果为空字符串则设为 null
        if (isset($data['category_id'])) {
            if ($data['category_id'] === '' || $data['category_id'] === 'undefined' || $data['category_id'] === null) {
                $data['category_id'] = null;
            }
        }
        
        return $this->update($id, $data);
    }
    
    /**
     * 切换收藏状态
     * @param string $id
     * @return bool
     */
    public function toggleFavorite(string $id): bool {
        $sql = "UPDATE {$this->table} SET is_favorite = 1 - is_favorite WHERE id = ? AND is_delete = 0";
        return $this->db->execute($sql, [$id]) > 0;
    }
    
    /**
     * 软删除提示词
     * @param string $id
     * @return bool
     */
    public function softDelete(string $id): bool {
        $sql = "UPDATE {$this->table} SET is_delete = 1, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND is_delete = 0";
        return $this->db->execute($sql, [$id]) > 0;
    }
    
    /**
     * 恢复已删除的提示词
     * @param string $id
     * @return bool
     */
    public function restore(string $id): bool {
        $sql = "UPDATE {$this->table} SET is_delete = 0, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND is_delete = 1";
        return $this->db->execute($sql, [$id]) > 0;
    }
    
    /**
     * 永久删除提示词（物理删除）
     * @param string $id
     * @return bool
     */
    public function permanentDelete(string $id): bool {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        return $this->db->execute($sql, [$id]) > 0;
    }
    
    /**
     * 获取已删除的提示词列表（回收站）
     * @return array
     */
    public function getDeletedPrompts(): array {
        $sql = "SELECT * FROM {$this->table} WHERE is_delete = 1 ORDER BY updated_at DESC";
        return $this->db->query($sql);
    }
    
    /**
     * 获取分类统计（过滤已删除记录）
     * @return array
     */
    public function getCategoryStats(): array {
        $sql = "SELECT c.id, c.name, c.color, COUNT(p.id) as count 
                FROM categories c 
                LEFT JOIN prompts p ON c.id = p.category_id AND p.is_delete = 0 
                GROUP BY c.id ORDER BY c.sort_order";
        return $this->db->query($sql);
    }
    
    /**
     * 获取提示词总数（过滤已删除记录）
     * @return int
     */
    public function getTotalCount(): int {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE is_delete = 0";
        $result = $this->db->queryOne($sql);
        return $result ? (int)$result['count'] : 0;
    }
    
    /**
     * 检查提示词是否存在（包括已删除的）
     * @param string $id
     * @return bool
     */
    public function exists(string $id): bool {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE id = ?";
        $result = $this->db->queryOne($sql, [$id]);
        return $result && (int)$result['count'] > 0;
    }
    
    /**
     * 检查提示词是否已被删除
     * @param string $id
     * @return bool
     */
    public function isDeleted(string $id): bool {
        $sql = "SELECT is_delete FROM {$this->table} WHERE id = ?";
        $result = $this->db->queryOne($sql, [$id]);
        return $result && (int)$result['is_delete'] === 1;
    }
}
