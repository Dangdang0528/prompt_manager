<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class TagController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // 获取标签列表（含使用频率）
    public function index(): void {
        AuthMiddleware::authenticate();
        
        $sql = "SELECT tags FROM prompts WHERE is_delete = 0";
        $prompts = $this->db->query($sql);
        
        $tagCount = [];
        foreach ($prompts as $prompt) {
            $tags = json_decode($prompt['tags'], true);
            if (is_array($tags)) {
                foreach ($tags as $tag) {
                    $tag = trim($tag);
                    if (!empty($tag)) {
                        if (!isset($tagCount[$tag])) {
                            $tagCount[$tag] = [
                                'name' => $tag,
                                'count' => 0,
                                'created_at' => null
                            ];
                        }
                        $tagCount[$tag]['count']++;
                    }
                }
            }
        }
        
        // 排序并转换为数组
        uasort($tagCount, function($a, $b) {
            return $b['count'] - $a['count'];
        });
        
        $result = array_values($tagCount);
        Response::success($result);
    }
    
    // 创建标签（实际上是从提示词中提取的，这里主要提供查询功能）
    public function store(): void {
        AuthMiddleware::authenticate();
        
        // 标签不需要单独创建，它是从提示词的 tags JSON 字段中提取的
        // 这里只返回成功消息
        Response::success(null, '标签已自动创建', 201);
    }
    
    // 更新标签（重命名）
    public function update(string $oldTag): void {
        AuthMiddleware::authenticate();
        
        $data = Response::getRequestBody();
        $newTag = $data['name'] ?? '';
        
        if (empty($newTag) || trim($newTag) === '') {
            Response::validationError('标签名称不能为空');
        }
        
        $newTag = trim($newTag);
        
        // 更新所有提示词中的标签
        $sql = "SELECT id, tags FROM prompts WHERE is_delete = 0";
        $prompts = $this->db->query($sql);
        
        $count = 0;
        foreach ($prompts as $prompt) {
            $tags = json_decode($prompt['tags'], true);
            if (is_array($tags)) {
                $key = array_search($oldTag, $tags);
                if ($key !== false) {
                    $tags[$key] = $newTag;
                    $updateSql = "UPDATE prompts SET tags = ? WHERE id = ?";
                    $this->db->execute($updateSql, [json_encode($tags), $prompt['id']]);
                    $count++;
                }
            }
        }
        
        Response::success(['count' => $count], "已更新 {$count} 条提示词中的标签");
    }
    
    // 删除标签
    public function destroy(string $tagName): void {
        AuthMiddleware::authenticate();
        
        // 检查是否有提示词使用该标签
        $sql = "SELECT id, tags FROM prompts WHERE is_delete = 0";
        $prompts = $this->db->query($sql);
        
        $affectedCount = 0;
        foreach ($prompts as $prompt) {
            $tags = json_decode($prompt['tags'], true);
            if (is_array($tags)) {
                $key = array_search($tagName, $tags);
                if ($key !== false) {
                    // 从数组中移除该标签
                    array_splice($tags, $key, 1);
                    $updateSql = "UPDATE prompts SET tags = ? WHERE id = ?";
                    $this->db->execute($updateSql, [json_encode($tags), $prompt['id']]);
                    $affectedCount++;
                }
            }
        }
        
        Response::success(['count' => $affectedCount], "已从 {$affectedCount} 条提示词中移除该标签");
    }
    
    // 获取单个标签的使用频率
    public function show(string $tagName): void {
        AuthMiddleware::authenticate();
        
        $sql = "SELECT id, tags FROM prompts WHERE is_delete = 0";
        $prompts = $this->db->query($sql);
        
        $count = 0;
        foreach ($prompts as $prompt) {
            $tags = json_decode($prompt['tags'], true);
            if (is_array($tags) && in_array($tagName, $tags)) {
                $count++;
            }
        }
        
        Response::success([
            'name' => $tagName,
            'count' => $count
        ]);
    }
}