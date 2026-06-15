<?php
/**
 * 管理员用户模型
 */

require_once __DIR__ . '/BaseModel.php';

class AdminUserModel extends BaseModel {
    protected $table = 'admin_users';
    
    // 获取用户通过用户名
    public function getByUsername(string $username): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE username = ?";
        return $this->db->queryOne($sql, [$username]);
    }
    
    // 验证密码
    public function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }
    
    // 更新登录信息
    public function updateLoginInfo(string $id, string $ip): bool {
        $sql = "UPDATE {$this->table} SET 
                last_login_at = NOW(), 
                last_login_ip = ?, 
                login_attempts = 0 
                WHERE id = ?";
        return $this->db->execute($sql, [$ip, $id]) > 0;
    }
    
    // 增加登录失败次数
    public function incrementLoginAttempts(string $id): bool {
        $sql = "UPDATE {$this->table} SET login_attempts = login_attempts + 1 WHERE id = ?";
        return $this->db->execute($sql, [$id]) > 0;
    }
    
    // 锁定账户
    public function lockAccount(string $id, int $minutes = 10): bool {
        $sql = "UPDATE {$this->table} SET locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?";
        return $this->db->execute($sql, [$minutes, $id]) > 0;
    }
    
    // 检查账户是否被锁定
    public function isLocked(string $id): bool {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE id = ? AND locked_until > NOW()";
        $result = $this->db->queryOne($sql, [$id]);
        return $result && (int)$result['count'] > 0;
    }
    
    // 创建管理员
    public function createAdmin(array $data): string {
        if (!isset($data['password'])) {
            throw new Exception('密码不能为空');
        }
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        $data['role'] = $data['role'] ?? 'admin';
        $data['status'] = 1;
        return $this->insert($data);
    }
    
    // 更新管理员信息
    public function updateAdmin(string $id, array $data): bool {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
        return $this->update($id, $data);
    }
}
