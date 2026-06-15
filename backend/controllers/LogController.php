<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class LogController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // 获取访问日志
    public function accessLogs(): void {
        AuthMiddleware::authenticate();
        
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $pageSize = isset($_GET['pageSize']) ? max(1, min(100, intval($_GET['pageSize']))) : 20;
        $offset = ($page - 1) * $pageSize;
        
        // 筛选条件
        $where = [];
        $params = [];
        
        if (!empty($_GET['member_id'])) {
            $where[] = "l.member_id = ?";
            $params[] = $_GET['member_id'];
        }
        
        if (!empty($_GET['start_date'])) {
            $where[] = "l.created_at >= ?";
            $params[] = $_GET['start_date'] . ' 00:00:00';
        }
        
        if (!empty($_GET['end_date'])) {
            $where[] = "l.created_at <= ?";
            $params[] = $_GET['end_date'] . ' 23:59:59';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT l.*, m.username as member_name 
                FROM access_logs l 
                LEFT JOIN members m ON l.member_id = m.id 
                {$whereClause}
                ORDER BY l.created_at DESC 
                LIMIT ? OFFSET ?";
        
        $logs = $this->db->query($sql, array_merge($params, [$pageSize, $offset]));
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM access_logs l {$whereClause}";
        $countResult = $this->db->queryOne($countSql, $params);
        $total = $countResult['total'];
        
        Response::success([
            'list' => $logs,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalPages' => ceil($total / $pageSize)
            ]
        ]);
    }
    
    // 提示词热度统计
    public function promptStats(): void {
        AuthMiddleware::authenticate();
        
        $sql = "SELECT pv.prompt_id, p.title, SUM(pv.view_count) as total_views, COUNT(DISTINCT pv.member_id) as unique_viewers 
                FROM prompt_views pv 
                LEFT JOIN prompts p ON pv.prompt_id = p.id 
                GROUP BY pv.prompt_id 
                ORDER BY total_views DESC 
                LIMIT 10";
        
        $stats = $this->db->query($sql);
        
        // 获取趋势数据（最近7天）
        $trendSql = "SELECT DATE(created_at) as date, COUNT(*) as count 
                     FROM prompt_views 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
                     GROUP BY DATE(created_at) 
                     ORDER BY date";
        
        $trend = $this->db->query($trendSql);
        
        Response::success([
            'top_prompts' => $stats,
            'trend' => $trend
        ]);
    }
    
    // 记录访问（前端调用）
    public function record(): void {
        // 这个接口可能不需要认证（前端页面访问时记录）
        // AuthMiddleware::authenticate();
        
        $data = Response::getRequestBody();
        
        if (empty($data['page_path'])) {
            Response::validationError('页面路径不能为空');
        }
        
        $db = Database::getInstance();
        $id = $db->generateId();
        
        $sql = "INSERT INTO access_logs (id, member_id, page_path, prompt_id, stay_duration, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $db->execute($sql, [
            $id,
            $data['member_id'] ?? null,
            $data['page_path'],
            $data['prompt_id'] ?? null,
            $data['stay_duration'] ?? 0,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)
        ]);
        
        // 同时更新 prompt_views 表
        if (!empty($data['prompt_id'])) {
            $this->updatePromptViews($data['prompt_id'], $data['member_id'] ?? null);
        }
        
        Response::success(['id' => $id], '访问记录成功');
    }
    
    // 更新提示词浏览统计
    private function updatePromptViews(string $promptId, ?string $memberId): void {
        $sql = "SELECT * FROM prompt_views WHERE prompt_id = ? AND member_id " . ($memberId ? "= ?" : "IS NULL");
        $params = $memberId ? [$promptId, $memberId] : [$promptId];
        
        $existing = $this->db->queryOne($sql, $params);
        
        if ($existing) {
            $updateSql = "UPDATE prompt_views SET view_count = view_count + 1, last_viewed_at = NOW() WHERE id = ?";
            $this->db->execute($updateSql, [$existing['id']]);
        } else {
            $id = $this->db->generateId();
            $insertSql = "INSERT INTO prompt_views (id, prompt_id, member_id, view_count, last_viewed_at) VALUES (?, ?, ?, 1, NOW())";
            $this->db->execute($insertSql, [$id, $promptId, $memberId]);
        }
    }
}