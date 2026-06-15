<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class FavoriteController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // 获取收藏列表
    public function index(): void {
        AuthMiddleware::authenticate();
        
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $pageSize = isset($_GET['pageSize']) ? max(1, min(100, intval($_GET['pageSize']))) : 20;
        $offset = ($page - 1) * $pageSize;
        
        // 筛选条件
        $where = [];
        $params = [];
        
        if (!empty($_GET['member_id'])) {
            $where[] = "f.member_id = ?";
            $params[] = $_GET['member_id'];
        }
        
        if (!empty($_GET['prompt_id'])) {
            $where[] = "f.prompt_id = ?";
            $params[] = $_GET['prompt_id'];
        }
        
        if (!empty($_GET['start_date'])) {
            $where[] = "f.created_at >= ?";
            $params[] = $_GET['start_date'] . ' 00:00:00';
        }
        
        if (!empty($_GET['end_date'])) {
            $where[] = "f.created_at <= ?";
            $params[] = $_GET['end_date'] . ' 23:59:59';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT f.*, m.username as member_name, p.title as prompt_title 
                FROM favorites f 
                LEFT JOIN members m ON f.member_id = m.id 
                LEFT JOIN prompts p ON f.prompt_id = p.id 
                {$whereClause}
                ORDER BY f.created_at DESC 
                LIMIT ? OFFSET ?";
        
        $favorites = $this->db->query($sql, array_merge($params, [$pageSize, $offset]));
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM favorites f {$whereClause}";
        $countResult = $this->db->queryOne($countSql, $params);
        $total = $countResult['total'];
        
        Response::success([
            'list' => $favorites,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalPages' => ceil($total / $pageSize)
            ]
        ]);
    }
    
    // 删除收藏
    public function destroy(string $id): void {
        AuthMiddleware::authenticate();
        
        $sql = "DELETE FROM favorites WHERE id = ?";
        $this->db->execute($sql, [$id]);
        
        Response::success(null, '收藏删除成功');
    }
}