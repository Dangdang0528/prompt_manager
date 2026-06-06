<?php
/**
 * 统一响应工具类
 * 提供统一的JSON响应格式和错误处理
 */

class Response {
    /**
     * 成功响应
     * @param mixed $data 返回数据
     * @param string $message 提示消息
     * @param int $code 状态码
     */
    public static function success($data = null, string $message = '操作成功', int $code = 200): void {
        self::send([
            'success' => true,
            'code' => $code,
            'message' => $message,
            'data' => $data
        ]);
    }
    
    /**
     * 错误响应
     * @param string $message 错误消息
     * @param int $code 状态码
     * @param mixed $data 附加数据
     */
    public static function error(string $message = '操作失败', int $code = 400, $data = null): void {
        self::send([
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data
        ]);
    }
    
    /**
     * 未找到资源响应
     * @param string $message 错误消息
     */
    public static function notFound(string $message = '资源不存在'): void {
        self::error($message, 404);
    }
    
    /**
     * 服务器错误响应
     * @param string $message 错误消息
     */
    public static function serverError(string $message = '服务器内部错误'): void {
        self::error($message, 500);
    }
    
    /**
     * 参数验证失败响应
     * @param string $message 错误消息
     * @param mixed $errors 错误详情
     */
    public static function validationError(string $message = '参数验证失败', $errors = null): void {
        self::error($message, 422, $errors);
    }
    
    /**
     * 未授权响应
     * @param string $message 错误消息
     */
    public static function unauthorized(string $message = '未授权访问'): void {
        self::error($message, 401);
    }
    
    /**
     * 发送JSON响应
     * @param array $data 响应数据
     */
    private static function send(array $data): void {
        // 设置HTTP状态码
        http_response_code($data['code']);
        
        // 设置响应头
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
        
        // 处理OPTIONS请求
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
        
        // 输出JSON响应
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    
    /**
     * 获取请求体数据
     * @return array
     */
    public static function getRequestBody(): array {
        $input = file_get_contents('php://input');
        if (empty($input)) {
            return [];
        }
        
        $data = json_decode($input, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            self::validationError('请求体JSON格式错误');
        }
        
        return $data ?? [];
    }
    
    /**
     * 获取分页参数
     * @return array
     */
    public static function getPagination(): array {
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $pageSize = isset($_GET['pageSize']) ? max(1, min(100, intval($_GET['pageSize']))) : 20;
        $offset = ($page - 1) * $pageSize;
        
        return [
            'page' => $page,
            'pageSize' => $pageSize,
            'offset' => $offset
        ];
    }
    
    /**
     * 返回分页响应
     * @param array $data 数据列表
     * @param int $total 总记录数
     * @param int $page 当前页码
     * @param int $pageSize 每页条数
     */
    public static function paginate(array $data, int $total, int $page, int $pageSize): void {
        self::success([
            'list' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalPages' => ceil($total / $pageSize)
            ]
        ]);
    }
    
    /**
     * 记录错误日志
     * @param string $message 错误消息
     * @param Exception|null $exception 异常对象
     */
    public static function logError(string $message, ?Exception $exception = null): void {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $logFile = $logDir . '/api_error_' . date('Y-m-d') . '.log';
        $logEntry = sprintf(
            "[%s] [ERROR] %s\n",
            date('Y-m-d H:i:s'),
            $message
        );
        
        if ($exception) {
            $logEntry .= sprintf(
                "Exception: %s\nFile: %s:%d\nStack Trace:\n%s\n",
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
                $exception->getTraceAsString()
            );
        }
        
        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
}
