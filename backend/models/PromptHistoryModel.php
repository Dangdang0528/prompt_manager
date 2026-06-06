<?php
/**
 * 提示词历史记录模型类
 */

// 检查并加载依赖
if (!class_exists('BaseModel', false)) {
    require_once __DIR__ . '/BaseModel.php';
}

class PromptHistoryModel extends BaseModel {
    protected $table = 'prompt_history';
    
    public function getHistoryByPromptId(string $promptId): array {
        $sql = "SELECT * FROM {$this->table} WHERE prompt_id = ? ORDER BY created_at DESC";
        return $this->db->query($sql, [$promptId]);
    }
    
    public function getHistoryById(string $historyId): ?array {
        return $this->getById($historyId);
    }
    
    public function createHistory(array $prompt, string $changeSummary): string {
        $data = [
            'id' => $this->db->generateId(),
            'prompt_id' => $prompt['id'],
            'title' => $prompt['title'],
            'content' => $prompt['content'],
            'tags' => isset($prompt['tags']) && is_string($prompt['tags']) ? $prompt['tags'] : json_encode($prompt['tags'] ?? [], JSON_UNESCAPED_UNICODE),
            'rating' => isset($prompt['rating']) && is_numeric($prompt['rating']) ? (int)$prompt['rating'] : 0,
            'rating_reason' => $prompt['rating_reason'] ?? '',
            'change_summary' => $changeSummary
        ];
        
        return $this->insert($data);
    }
    
    public function deleteByPromptId(string $promptId): bool {
        $sql = "DELETE FROM {$this->table} WHERE prompt_id = ?";
        return $this->db->execute($sql, [$promptId]) > 0;
    }
    
    public function getCount(?string $promptId = null): int {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $params = [];
        
        if ($promptId) {
            $sql .= " WHERE prompt_id = ?";
            $params[] = $promptId;
        }
        
        $result = $this->db->queryOne($sql, $params);
        return $result ? (int)$result['count'] : 0;
    }
}
