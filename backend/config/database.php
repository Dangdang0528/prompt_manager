<?php
/**
 * 数据库配置文件
 * 安全说明：敏感配置通过环境变量管理，避免硬编码
 */

return [
    // 数据库主机地址
    'host' => getenv('DB_HOST') ?: 'localhost',
    
    // 数据库端口
    'port' => getenv('DB_PORT') ?: '3306',
    
    // 数据库名称
    'database' => getenv('DB_NAME') ?: 'prompt_manager',
    
    // 数据库用户名
    'username' => getenv('DB_USER') ?: 'root',
    
    // 数据库密码
    'password' => getenv('DB_PASSWORD') ?: '',
    
    // 字符集
    'charset' => 'utf8mb4',
    
    // 数据库连接选项
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => true,
    ],
];
