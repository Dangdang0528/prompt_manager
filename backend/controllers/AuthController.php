<?php
/**
 * 认证控制器
 * 处理管理员登录、登出、Token刷新等认证相关操作
 */

require_once __DIR__ . '/../models/AdminUserModel.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AuthController {
    private $adminModel;
    
    public function __construct() {
        $this->adminModel = new AdminUserModel();
    }
    
    // 登录
    public function login(): void {
        $data = Response::getRequestBody();
        
        // 验证必填字段
        if (empty($data['username']) || empty($data['password']) || empty($data['captcha'])) {
            Response::validationError('用户名、密码和验证码不能为空');
        }
        
        // 验证验证码（这里简化处理，实际应该使用 session 验证）
        if (strtolower($data['captcha']) !== strtolower($_SESSION['captcha'] ?? '')) {
            Response::validationError('验证码错误');
        }
        
        // 获取用户
        $user = $this->adminModel->getByUsername($data['username']);
        
        // 检查用户是否存在
        if (!$user) {
            Response::error('用户名或密码错误', 401);
        }
        
        // 检查账户状态
        if ((int)$user['status'] !== 1) {
            Response::error('账户已被禁用', 403);
        }
        
        // 检查是否被锁定
        if ($this->adminModel->isLocked($user['id'])) {
            Response::error('账户已被锁定，请稍后再试', 423);
        }
        
        // 验证密码
        if (!$this->adminModel->verifyPassword($data['password'], $user['password'])) {
            $this->adminModel->incrementLoginAttempts($user['id']);
            
            // 连续失败5次，锁定账户
            if ((int)$user['login_attempts'] >= 4) {
                $this->adminModel->lockAccount($user['id'], 10);
                Response::error('连续登录失败次数过多，账户已被锁定10分钟', 423);
            }
            
            Response::error('用户名或密码错误', 401);
        }
        
        // 更新登录信息
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $this->adminModel->updateLoginInfo($user['id'], $ip);
        
        // 生成 Token
        $tokens = AuthMiddleware::generateToken($user);
        
        Response::success([
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role']
            ],
            'tokens' => $tokens
        ], '登录成功');
    }
    
    // 登出
    public function logout(): void {
        // 清除 session
        session_destroy();
        Response::success(null, '登出成功');
    }
    
    // 获取当前用户信息
    public function profile(): void {
        $payload = AuthMiddleware::authenticate();
        
        $user = $this->adminModel->getById($payload['id']);
        if (!$user) {
            Response::notFound('用户不存在');
        }
        
        Response::success([
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'last_login_at' => $user['last_login_at'],
            'last_login_ip' => $user['last_login_ip']
        ]);
    }
    
    // 刷新 Token
    public function refresh(): void {
        $data = Response::getRequestBody();
        
        if (empty($data['refresh_token'])) {
            Response::validationError('刷新令牌不能为空');
        }
        
        $tokens = AuthMiddleware::refreshToken($data['refresh_token']);
        if (!$tokens) {
            Response::unauthorized('无效的刷新令牌');
        }
        
        Response::success($tokens, '令牌刷新成功');
    }
    
    // 生成验证码
    public function captcha(): void {
        // 清理所有输出缓冲
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        
        // 生成4位随机验证码
        $code = '';
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        for ($i = 0; $i < 4; $i++) {
            $code .= $chars[mt_rand(0, strlen($chars) - 1)];
        }
        
        // 存储到 session
        $_SESSION['captcha'] = $code;
        
        // 设置正确的响应头
        header('Content-Type: image/png');
        header('Content-Disposition: inline');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // 生成图片
        $width = 120;
        $height = 40;
        $image = imagecreate($width, $height);
        
        // 背景色
        $bg = imagecolorallocate($image, 255, 255, 255);
        
        // 文字颜色
        $textColor = imagecolorallocate($image, 0, 0, 0);
        
        // 绘制干扰线
        for ($i = 0; $i < 3; $i++) {
            $lineColor = imagecolorallocate($image, mt_rand(200, 255), mt_rand(200, 255), mt_rand(200, 255));
            imageline($image, 0, mt_rand(0, $height), $width, mt_rand(0, $height), $lineColor);
        }
        
        // 绘制验证码
        imagestring($image, 5, 20, 12, $code, $textColor);
        
        // 输出图片
        imagepng($image);
        imagedestroy($image);
        exit;
    }
}
