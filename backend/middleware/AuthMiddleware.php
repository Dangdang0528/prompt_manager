<?php
/**
 * 认证中间件
 * 处理 JWT Token 生成、验证和刷新
 */

class AuthMiddleware {
    private static $secretKey = 'your-secret-key-change-this-in-production';
    private static $tokenExpiry = 7200; // 2小时
    private static $refreshExpiry = 604800; // 7天
    
    // 生成 Token
    public static function generateToken(array $user): array {
        $accessToken = self::createJWT([
            'id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'exp' => time() + self::$tokenExpiry
        ]);
        
        $refreshToken = self::createJWT([
            'id' => $user['id'],
            'type' => 'refresh',
            'exp' => time() + self::$refreshExpiry
        ]);
        
        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => self::$tokenExpiry
        ];
    }
    
    // 创建 JWT
    private static function createJWT(array $payload): string {
        $header = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload['iat'] = time();
        $payloadEncoded = base64_encode(json_encode($payload));
        $signature = base64_encode(hash_hmac('sha256', "$header.$payloadEncoded", self::$secretKey, true));
        return "$header.$payloadEncoded.$signature";
    }
    
    // 验证 Token
    public static function verifyToken(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        
        [$header, $payload, $signature] = $parts;
        
        // 验证签名
        $expectedSignature = base64_encode(hash_hmac('sha256', "$header.$payload", self::$secretKey, true));
        if ($signature !== $expectedSignature) {
            return null;
        }
        
        // 解析 payload
        $data = json_decode(base64_decode($payload), true);
        if (!$data || !isset($data['exp'])) {
            return null;
        }
        
        // 检查过期
        if ($data['exp'] < time()) {
            return null;
        }
        
        return $data;
    }
    
    // 刷新 Token
    public static function refreshToken(string $refreshToken): ?array {
        $payload = self::verifyToken($refreshToken);
        if (!$payload || !isset($payload['type']) || $payload['type'] !== 'refresh') {
            return null;
        }
        
        // 获取用户信息
        require_once __DIR__ . '/../models/AdminUserModel.php';
        $adminModel = new AdminUserModel();
        $user = $adminModel->getById($payload['id']);
        
        if (!$user || (int)$user['status'] !== 1) {
            return null;
        }
        
        return self::generateToken($user);
    }
    
    // 验证请求
    public static function authenticate(): ?array {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            Response::unauthorized('缺少认证令牌');
        }
        
        $payload = self::verifyToken($matches[1]);
        if (!$payload) {
            Response::unauthorized('无效或已过期的令牌');
        }
        
        return $payload;
    }
}
