<?php
/**
 * 分类模型类
 */

// 检查并加载依赖
if (!class_exists('BaseModel', false)) {
    require_once __DIR__ . '/BaseModel.php';
}

class CategoryModel extends BaseModel {
    protected $table = 'categories';
    
    // 获取所有分类（包含提示词数量，使用参数化查询）
    public function getAllCategoriesWithCount(): array {
        $sql = "SELECT c.*, 
                (SELECT COUNT(*) FROM prompts p WHERE p.category_id = c.id AND p.is_delete = 0) as prompt_count 
                FROM categories c 
                ORDER BY c.sort_order";
        return $this->db->query($sql);
    }
    
    public function getAllCategories(): array {
        $sql = "SELECT c.*, COUNT(p.id) as prompt_count 
                FROM categories c 
                LEFT JOIN prompts p ON c.id = p.category_id 
                GROUP BY c.id 
                ORDER BY c.sort_order";
        return $this->db->query($sql);
    }
    
    public function createCategory(array $data): string {
        // 确保整数字段正确转换
        if (isset($data['sort_order'])) {
            $data['sort_order'] = (int)$data['sort_order'];
        } else {
            $data['sort_order'] = 0;
        }
        
        return $this->insert($data);
    }
    
    public function updateCategory(string $id, array $data): bool {
        // 确保整数字段正确转换
        if (isset($data['sort_order'])) {
            $data['sort_order'] = (int)$data['sort_order'];
        }
        
        return $this->update($id, $data);
    }
    
    public function deleteCategory(string $id): bool {
        // 删除分类前，将关联的提示词的category_id设为NULL
        $this->db->execute("UPDATE prompts SET category_id = NULL WHERE category_id = ?", [$id]);
        return $this->delete($id);
    }
    
    public function getTotalCount(): int {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $result = $this->db->queryOne($sql);
        return $result ? (int)$result['count'] : 0;
    }
    
    public function reorderCategories(array $ids): bool {
        try {
            $this->db->beginTransaction();
            
            foreach ($ids as $index => $id) {
                $sql = "UPDATE {$this->table} SET sort_order = ? WHERE id = ?";
                $this->db->execute($sql, [$index, $id]);
            }
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }
}
