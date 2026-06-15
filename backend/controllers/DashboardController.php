<?php

require_once __DIR__ . '/../models/PromptModel.php';
require_once __DIR__ . '/../models/CategoryModel.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class DashboardController {
    private $promptModel;
    private $categoryModel;
    
    public function __construct() {
        $this->promptModel = new PromptModel();
        $this->categoryModel = new CategoryModel();
    }
    
    // 获取统计数据
    public function stats(): void {
        // 验证认证
        AuthMiddleware::authenticate();
        
        // 提示词总数
        $promptCount = $this->promptModel->getTotalCount();
        
        // 分类总数
        $categoryCount = $this->categoryModel->getTotalCount();
        
        // 标签总数（需要从 prompts 表的 tags JSON 字段中统计）
        $tagCount = $this->getTagCount();
        
        // 收藏总数（需要从 favorites 表中统计）
        $favoriteCount = $this->getFavoriteCount();
        
        Response::success([
            'promptCount' => $promptCount,
            'categoryCount' => $categoryCount,
            'tagCount' => $tagCount,
            'favoriteCount' => $favoriteCount
        ]);
    }
    
    // 获取分类统计
    public function categoryStats(): void {
        // 验证认证
        AuthMiddleware::authenticate();
        
        $stats = $this->promptModel->getCategoryStats();
        
        Response::success($stats);
    }
    
    // 获取标签使用频率统计
    public function tagStats(): void {
        // 验证认证
        AuthMiddleware::authenticate();
        
        $db = Database::getInstance();
        $sql = "SELECT tags FROM prompts WHERE is_delete = 0";
        $prompts = $db->query($sql);
        
        $tagCount = [];
        foreach ($prompts as $prompt) {
            $tags = json_decode($prompt['tags'], true);
            if (is_array($tags)) {
                foreach ($tags as $tag) {
                    $tag = trim($tag);
                    if (!empty($tag)) {
                        if (!isset($tagCount[$tag])) {
                            $tagCount[$tag] = 0;
                        }
                        $tagCount[$tag]++;
                    }
                }
            }
        }
        
        // 排序并取 TOP 10
        arsort($tagCount);
        $topTags = array_slice($tagCount, 0, 10, true);
        
        $result = [];
        foreach ($topTags as $tag => $count) {
            $result[] = [
                'tag' => $tag,
                'count' => $count
            ];
        }
        
        Response::success($result);
    }
    
    // 获取每日统计
    public function dailyStats(): void {
        // 验证认证
        AuthMiddleware::authenticate();
        
        $db = Database::getInstance();
        
        // 今日统计（按小时）
        $today = date('Y-m-d');
        $sqlToday = "SELECT HOUR(created_at) as hour, COUNT(*) as count 
                     FROM prompts 
                     WHERE DATE(created_at) = ? AND is_delete = 0 
                     GROUP BY HOUR(created_at)";
        $todayStats = $db->query($sqlToday, [$today]);
        
        // 本周统计（按星期）
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));
        $sqlWeek = "SELECT DAYOFWEEK(created_at) as day_of_week, COUNT(*) as count 
                    FROM prompts 
                    WHERE DATE(created_at) BETWEEN ? AND ? AND is_delete = 0 
                    GROUP BY DAYOFWEEK(created_at)";
        $weekStats = $db->query($sqlWeek, [$weekStart, $weekEnd]);
        
        Response::success([
            'today' => $todayStats,
            'week' => $weekStats
        ]);
    }
    
    // 获取标签总数
    private function getTagCount(): int {
        $db = Database::getInstance();
        $sql = "SELECT tags FROM prompts WHERE is_delete = 0";
        $prompts = $db->query($sql);
        
        $allTags = [];
        foreach ($prompts as $prompt) {
            $tags = json_decode($prompt['tags'], true);
            if (is_array($tags)) {
                foreach ($tags as $tag) {
                    $tag = trim($tag);
                    if (!empty($tag) && !in_array($tag, $allTags)) {
                        $allTags[] = $tag;
                    }
                }
            }
        }
        
        return count($allTags);
    }
    
    // 获取收藏总数
    private function getFavoriteCount(): int {
        try {
            $db = Database::getInstance();
            $sql = "SELECT COUNT(*) as count FROM favorites";
            $result = $db->queryOne($sql);
            return $result ? (int)$result['count'] : 0;
        } catch (Exception $e) {
            return 0;
        }
    }
}
