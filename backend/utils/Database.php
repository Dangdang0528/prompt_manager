<?php
/**
 * 数据库连接类
 * 采用单例模式确保连接唯一性
 * 提供参数化查询接口防止SQL注入
 */

class Database {
    /**
     * 单例实例
     * @var Database|null
     */
    private static $instance = null;
    
    /**
     * PDO连接对象
     * @var PDO|null
     */
    private $connection = null;
    
    /**
     * 配置信息
     * @var array
     */
    private $config = [];
    
    /**
     * 构造函数（私有，防止外部实例化）
     */
    private function __construct() {
        $this->loadConfig();
        $this->connect();
    }
    
    /**
     * 获取单例实例
     * @return Database
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 加载数据库配置
     */
    private function loadConfig(): void {
        $configFile = __DIR__ . '/../config/database.php';
        if (file_exists($configFile)) {
            $this->config = require $configFile;
        } else {
            throw new Exception('数据库配置文件不存在: ' . $configFile);
        }
    }
    
    /**
     * 建立数据库连接
     */
    private function connect(): void {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $this->config['host'],
                $this->config['port'],
                $this->config['database'],
                $this->config['charset']
            );
            
            $this->connection = new PDO(
                $dsn,
                $this->config['username'],
                $this->config['password'],
                $this->config['options']
            );
            
            $this->log('数据库连接成功', 'INFO');
        } catch (PDOException $e) {
            $this->log('数据库连接失败: ' . $e->getMessage(), 'ERROR');
            throw new Exception('数据库连接失败: ' . $e->getMessage());
        }
    }
    
    /**
     * 获取PDO连接对象
     * @return PDO
     */
    public function getConnection(): PDO {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }
    
    /**
     * 执行查询（SELECT语句）
     * @param string $sql SQL语句
     * @param array $params 参数数组
     * @return array 查询结果
     */
    public function query(string $sql, array $params = []): array {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $this->log('查询成功: ' . $sql, 'DEBUG');
            return $result;
        } catch (PDOException $e) {
            $this->log('查询失败: ' . $e->getMessage() . ' SQL: ' . $sql, 'ERROR');
            throw new Exception('数据库查询失败: ' . $e->getMessage());
        }
    }
    
    /**
     * 执行单条查询（返回单行）
     * @param string $sql SQL语句
     * @param array $params 参数数组
     * @return array|null 查询结果
     */
    public function queryOne(string $sql, array $params = []): ?array {
        $result = $this->query($sql, $params);
        return !empty($result) ? $result[0] : null;
    }
    
    /**
     * 执行非查询语句（INSERT, UPDATE, DELETE）
     * @param string $sql SQL语句
     * @param array $params 参数数组
     * @return int 受影响的行数
     */
    public function execute(string $sql, array $params = []): int {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            $affected = $stmt->rowCount();
            $this->log('执行成功: ' . $sql . ', 影响行数: ' . $affected, 'DEBUG');
            return $affected;
        } catch (PDOException $e) {
            $this->log('执行失败: ' . $e->getMessage() . ' SQL: ' . $sql, 'ERROR');
            throw new Exception('数据库操作失败: ' . $e->getMessage());
        }
    }
    
    /**
     * 执行插入语句并返回自增ID
     * @param string $sql SQL语句
     * @param array $params 参数数组
     * @return string 插入记录的ID
     */
    public function insert(string $sql, array $params = []): string {
        $this->execute($sql, $params);
        return $this->connection->lastInsertId();
    }
    
    /**
     * 开始事务
     */
    public function beginTransaction(): void {
        $this->connection->beginTransaction();
        $this->log('事务开始', 'INFO');
    }
    
    /**
     * 提交事务
     */
    public function commit(): void {
        $this->connection->commit();
        $this->log('事务提交', 'INFO');
    }
    
    /**
     * 回滚事务
     */
    public function rollback(): void {
        $this->connection->rollback();
        $this->log('事务回滚', 'WARNING');
    }
    
    /**
     * 检查是否在事务中
     * @return bool
     */
    public function inTransaction(): bool {
        return $this->connection->inTransaction();
    }
    
    /**
     * 生成唯一ID
     * @return string
     */
    public function generateId(): string {
        return 'id_' . uniqid() . '_' . mt_rand(1000, 9999);
    }
    
    /**
     * 日志记录
     * @param string $message 日志消息
     * @param string $level 日志级别
     */
    private function log(string $message, string $level = 'INFO'): void {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $logFile = $logDir . '/database_' . date('Y-m-d') . '.log';
        $logEntry = sprintf(
            "[%s] [%s] %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message
        );
        
        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
    
    /**
     * 防止克隆
     */
    private function __clone() {}
    
    /**
     * 防止反序列化
     */
    public function __wakeup() {}
}
