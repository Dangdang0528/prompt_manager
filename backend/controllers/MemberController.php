<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class MemberController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // 获取会员列表
    public function index(): void {
        AuthMiddleware::authenticate();
        
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $pageSize = isset($_GET['pageSize']) ? max(1, min(100, intval($_GET['pageSize']))) : 20;
        $offset = ($page - 1) * $pageSize;
        
        $sql = "SELECT id, username, email, status, last_login_at, last_login_ip, last_login_device, created_at 
                FROM members 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        $members = $this->db->query($sql, [$pageSize, $offset]);
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM members";
        $countResult = $this->db->queryOne($countSql);
        $total = $countResult['total'];
        
        Response::success([
            'list' => $members,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalPages' => ceil($total / $pageSize)
            ]
        ]);
    }
    
    // 获取单个会员
    public function show(string $id): void {
        AuthMiddleware::authenticate();
        
        $sql = "SELECT id, username, email, status, last_login_at, last_login_ip, last_login_device, created_at 
                FROM members WHERE id = ?";
        $member = $this->db->queryOne($sql, [$id]);
        
        if (!$member) {
            Response::notFound('会员不存在');
        }
        
        // 获取收藏数量
        $favSql = "SELECT COUNT(*) as count FROM favorites WHERE member_id = ?";
        $favResult = $this->db->queryOne($favSql, [$id]);
        $member['favorite_count'] = $favResult['count'];
        
        Response::success($member);
    }
    
    // 更新会员信息
    public function update(string $id): void {
        AuthMiddleware::authenticate();
        
        $data = Response::getRequestBody();
        
        // 检查会员是否存在
        $member = $this->db->queryOne("SELECT * FROM members WHERE id = ?", [$id]);
        if (!$member) {
            Response::notFound('会员不存在');
        }
        
        // 允许更新的字段
        $allowedFields = ['username', 'email', 'status'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (empty($updateData)) {
            Response::validationError('没有要更新的字段');
        }
        
        $sets = [];
        $params = [];
        foreach ($updateData as $key => $value) {
            $sets[] = "{$key} = ?";
            $params[] = $value;
        }
        $params[] = $id;
        
        $sql = "UPDATE members SET " . implode(', ', $sets) . " WHERE id = ?";
        $this->db->execute($sql, $params);
        
        $updatedMember = $this->db->queryOne("SELECT * FROM members WHERE id = ?", [$id]);
        Response::success($updatedMember, '会员信息更新成功');
    }
}