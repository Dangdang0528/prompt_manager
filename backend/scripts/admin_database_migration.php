<?php
/**
 * 数据库迁移脚本 - 管理员与会员相关表
 * 执行此脚本将创建管理员、会员及相关功能表
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// 加载数据库配置
$configPath = __DIR__ . '/../config/database.php';
if (!file_exists($configPath)) {
    die("错误：数据库配置文件不存在！\n");
}

$config = require $configPath;

// 加载环境变量（兼容 putenv 被禁用的情况）
$envPath = __DIR__ . '/../.env';
if (@file_exists($envPath)) {
    $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines) {
        // 检查 putenv 是否可用
        $putenvEnabled = function_exists('putenv') && !in_array('putenv', explode(',', ini_get('disable_functions')));
        
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // 优先写入 $_ENV 和 $_SERVER，避免依赖 putenv
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
                
                // 如果 putenv 可用，也写入环境变量
                if ($putenvEnabled && !getenv($key)) {
                    @putenv("$key=$value");
                }
            }
        }
    }
}

echo "========================================\n";
echo "  数据库迁移脚本 - 管理员与会员模块\n";
echo "========================================\n\n";

try {
    // 建立数据库连接
    echo "[1/8] 正在连接数据库...\n";
    $dsn = sprintf(
        "mysql:host=%s;port=%s;dbname=%s;charset=%s",
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );
    
    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        $config['options']
    );
    echo "      ✓ 数据库连接成功\n\n";
    
    // 禁用自动提交（DDL语句会自动提交，这里主要用于确保数据插入操作的事务性）
    $pdo->setAttribute(PDO::ATTR_AUTOCOMMIT, false);
    echo "[2/8] 准备执行迁移操作...\n\n";
    
    // =============================================
    // 1. 创建管理员用户表 admin_users
    // =============================================
    echo "[3/8] 创建管理员用户表 (admin_users)...\n";
    
    $tableExists = $pdo->query("SHOW TABLES LIKE 'admin_users'")->rowCount() > 0;
    
    if (!$tableExists) {
        $sql = "CREATE TABLE admin_users (
            id VARCHAR(50) PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(100),
            role VARCHAR(20) DEFAULT 'admin',
            status TINYINT(1) DEFAULT 1,
            last_login_at DATETIME,
            last_login_ip VARCHAR(50),
            login_attempts INT DEFAULT 0,
            locked_until DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_username (username),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员用户表'";
        
        $pdo->exec($sql);
        echo "      ✓ 表 admin_users 创建成功\n";
    } else {
        echo "      ⊗ 表 admin_users 已存在，跳过创建\n";
    }
    echo "\n";
    
    // =============================================
    // 2. 创建会员表 members
    // =============================================
    echo "[4/8] 创建会员表 (members)...\n";
    
    $tableExists = $pdo->query("SHOW TABLES LIKE 'members'")->rowCount() > 0;
    
    if (!$tableExists) {
        $sql = "CREATE TABLE members (
            id VARCHAR(50) PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            email VARCHAR(100),
            status TINYINT(1) DEFAULT 1,
            last_login_at DATETIME,
            last_login_ip VARCHAR(50),
            last_login_device VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_username (username),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='会员表'";
        
        $pdo->exec($sql);
        echo "      ✓ 表 members 创建成功\n";
    } else {
        echo "      ⊗ 表 members 已存在，跳过创建\n";
    }
    echo "\n";
    
    // =============================================
    // 3. 创建收藏表 favorites
    // =============================================
    echo "[5/8] 创建收藏表 (favorites)...\n";
    
    $tableExists = $pdo->query("SHOW TABLES LIKE 'favorites'")->rowCount() > 0;
    
    if (!$tableExists) {
        $sql = "CREATE TABLE favorites (
            id VARCHAR(50) PRIMARY KEY,
            member_id VARCHAR(50) NOT NULL,
            prompt_id VARCHAR(50) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_member (member_id),
            INDEX idx_prompt (prompt_id),
            UNIQUE KEY uk_member_prompt (member_id, prompt_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='收藏表'";
        
        $pdo->exec($sql);
        echo "      ✓ 表 favorites 创建成功\n";
    } else {
        echo "      ⊗ 表 favorites 已存在，跳过创建\n";
    }
    echo "\n";
    
    // =============================================
    // 4. 创建访问日志表 access_logs
    // =============================================
    echo "[6/8] 创建访问日志表 (access_logs)...\n";
    
    $tableExists = $pdo->query("SHOW TABLES LIKE 'access_logs'")->rowCount() > 0;
    
    if (!$tableExists) {
        $sql = "CREATE TABLE access_logs (
            id VARCHAR(50) PRIMARY KEY,
            member_id VARCHAR(50),
            page_path VARCHAR(200) NOT NULL,
            prompt_id VARCHAR(50),
            stay_duration INT DEFAULT 0,
            ip_address VARCHAR(50),
            user_agent VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_member (member_id),
            INDEX idx_prompt (prompt_id),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='访问日志表'";
        
        $pdo->exec($sql);
        echo "      ✓ 表 access_logs 创建成功\n";
    } else {
        echo "      ⊗ 表 access_logs 已存在，跳过创建\n";
    }
    echo "\n";
    
    // =============================================
    // 5. 创建提示词浏览表 prompt_views
    // =============================================
    echo "[7/8] 创建提示词浏览表 (prompt_views)...\n";
    
    $tableExists = $pdo->query("SHOW TABLES LIKE 'prompt_views'")->rowCount() > 0;
    
    if (!$tableExists) {
        $sql = "CREATE TABLE prompt_views (
            id VARCHAR(50) PRIMARY KEY,
            prompt_id VARCHAR(50) NOT NULL,
            member_id VARCHAR(50),
            view_count INT DEFAULT 1,
            last_viewed_at DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_prompt (prompt_id),
            UNIQUE KEY uk_prompt_member (prompt_id, member_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='提示词浏览表'";
        
        $pdo->exec($sql);
        echo "      ✓ 表 prompt_views 创建成功\n";
    } else {
        echo "      ⊗ 表 prompt_views 已存在，跳过创建\n";
    }
    echo "\n";
    
    // =============================================
    // 6. 为 prompts 表添加 is_hidden 字段
    // =============================================
    echo "[8/8] 检查 prompts 表并添加 is_hidden 字段...\n";
    
    // 检查 prompts 表是否存在
    $promptsTableExists = $pdo->query("SHOW TABLES LIKE 'prompts'")->rowCount() > 0;
    
    if ($promptsTableExists) {
        // 检查 is_hidden 字段是否已存在
        $fieldExists = $pdo->query("SHOW COLUMNS FROM prompts LIKE 'is_hidden'")->rowCount() > 0;
        
        if (!$fieldExists) {
            // 先检查是否存在 is_delete 字段，如果存在则添加到其后，否则添加到表末尾
            $hasIsDelete = $pdo->query("SHOW COLUMNS FROM prompts LIKE 'is_delete'")->rowCount() > 0;
            if ($hasIsDelete) {
                $sql = "ALTER TABLE prompts ADD COLUMN is_hidden TINYINT(1) DEFAULT 0 COMMENT '是否隐藏' AFTER is_delete";
            } else {
                $sql = "ALTER TABLE prompts ADD COLUMN is_hidden TINYINT(1) DEFAULT 0 COMMENT '是否隐藏'";
            }
            $pdo->exec($sql);
            echo "      ✓ prompts 表添加 is_hidden 字段成功\n";
        } else {
            echo "      ⊗ prompts 表 is_hidden 字段已存在，跳过添加\n";
        }
    } else {
        echo "      ⊗ prompts 表不存在，跳过添加字段\n";
    }
    echo "\n";
    
    // =============================================
    // 7. 创建默认管理员账户
    // =============================================
    echo "[额外] 创建默认管理员账户...\n";
    
    $adminExists = $pdo->query("SELECT COUNT(*) FROM admin_users WHERE username = 'admin'")->fetchColumn();
    
    if ($adminExists == 0) {
        $adminId = generateUUID();
        $hashedPassword = password_hash('admin123', PASSWORD_BCRYPT);
        $now = date('Y-m-d H:i:s');
        
        $sql = "INSERT INTO admin_users (id, username, password, email, role, status, created_at, updated_at) 
                VALUES (:id, :username, :password, :email, :role, :status, :created_at, :updated_at)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $adminId,
            ':username' => 'admin',
            ':password' => $hashedPassword,
            ':email' => 'admin@example.com',
            ':role' => 'super_admin',
            ':status' => 1,
            ':created_at' => $now,
            ':updated_at' => $now
        ]);
        
        echo "      ✓ 默认管理员账户创建成功\n";
        echo "\n";
        echo "      ----------------------------------------\n";
        echo "      默认管理员账户信息：\n";
        echo "      ----------------------------------------\n";
        echo "      用户名：admin\n";
        echo "      密码：admin123\n";
        echo "      角色：super_admin\n";
        echo "      ----------------------------------------\n";
        echo "\n";
    } else {
        echo "      ⊗ 管理员账户已存在，跳过创建\n\n";
    }
    
    // 重新启用自动提交
    $pdo->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
    echo "========================================\n";
    echo "  ✓ 迁移操作完成\n";
    echo "========================================\n\n";
    
    // 显示所有表
    echo "========================================\n";
    echo "  数据库表列表\n";
    echo "========================================\n";
    
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $newTables = ['admin_users', 'members', 'favorites', 'access_logs', 'prompt_views'];
    
    foreach ($tables as $table) {
        $isNew = in_array($table, $newTables) ? ' [新建]' : '';
        echo "  • $table$isNew\n";
    }
    
    echo "\n";
    echo "========================================\n";
    echo "  ✓ 迁移完成！\n";
    echo "========================================\n";
    echo "\n";
    echo "提示：建议立即修改默认管理员密码！\n";
    
} catch (PDOException $e) {
    // DDL语句会自动提交，无法回滚
    if (isset($pdo)) {
        $pdo->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
    }
    
    echo "\n========================================\n";
    echo "  ✗ 迁移失败！\n";
    echo "========================================\n";
    echo "错误信息：" . $e->getMessage() . "\n";
    echo "错误代码：" . $e->getCode() . "\n";
    echo "\n请检查数据库配置和网络连接。\n";
    exit(1);
}

/**
 * 生成 UUID
 */
function generateUUID() {
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}
