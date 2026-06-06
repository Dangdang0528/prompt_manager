<?php
/**
 * 数据库初始化脚本
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Database.php';

try {
    $dbConfig = require __DIR__ . '/../config/database.php';
    
    // 先连接数据库创建数据库（如果不存在）
    $tempDsn = sprintf(
        'mysql:host=%s;port=%s',
        $dbConfig['host'],
        $dbConfig['port']
    );
    
    $tempPdo = new PDO(
        $tempDsn,
        $dbConfig['username'],
        $dbConfig['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // 创建数据库
    $tempPdo->exec("CREATE DATABASE IF NOT EXISTS {$dbConfig['database']} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✅ 数据库创建成功\n";
    
    // 关闭临时连接
    $tempPdo = null;
    
    // 连接到目标数据库
    $db = Database::getInstance();
    $connection = $db->getConnection();
    
    // ============================================
    // 创建分类表
    // ============================================
    $createCategoriesTable = "
        CREATE TABLE IF NOT EXISTS categories (
            id VARCHAR(50) PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            color VARCHAR(20),
            sort_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_categories_sort (sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $connection->exec($createCategoriesTable);
    echo "✅ 分类表创建成功\n";
    
    // ============================================
    // 创建提示词表
    // ============================================
    $createPromptsTable = "
        CREATE TABLE IF NOT EXISTS prompts (
            id VARCHAR(50) PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            content TEXT NOT NULL,
            category_id VARCHAR(50),
            tags JSON,
            is_favorite TINYINT(1) DEFAULT 0,
            rating INT DEFAULT 0,
            rating_reason VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_prompts_category (category_id),
            INDEX idx_prompts_favorite (is_favorite),
            INDEX idx_prompts_created (created_at),
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $connection->exec($createPromptsTable);
    echo "✅ 提示词表创建成功\n";
    
    // ============================================
    // 创建提示词历史记录表
    // ============================================
    $createHistoryTable = "
        CREATE TABLE IF NOT EXISTS prompt_history (
            id VARCHAR(50) PRIMARY KEY,
            prompt_id VARCHAR(50) NOT NULL,
            title VARCHAR(200) NOT NULL,
            content TEXT NOT NULL,
            tags JSON,
            rating INT DEFAULT 0,
            rating_reason VARCHAR(500),
            change_summary VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_history_prompt (prompt_id),
            INDEX idx_history_created (created_at),
            FOREIGN KEY (prompt_id) REFERENCES prompts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $connection->exec($createHistoryTable);
    echo "✅ 历史记录表创建成功\n";
    
    // ============================================
    // 创建API配置表
    // ============================================
    $createConfigsTable = "
        CREATE TABLE IF NOT EXISTS api_configs (
            id VARCHAR(50) PRIMARY KEY,
            config_key VARCHAR(100) UNIQUE NOT NULL,
            config_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_config_key (config_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $connection->exec($createConfigsTable);
    echo "✅ 配置表创建成功\n";
    
    // ============================================
    // 插入初始分类数据（使用固定的ID）
    // ============================================
    $categories = [
        ['id' => 'cat_writing', 'name' => '写作创作', 'color' => '#5DC994', 'sort_order' => 1],
        ['id' => 'cat_coding', 'name' => '代码开发', 'color' => '#7B9CF4', 'sort_order' => 2],
        ['id' => 'cat_translation', 'name' => '翻译润色', 'color' => '#FF9A7B', 'sort_order' => 3],
        ['id' => 'cat_image', 'name' => '图像生成', 'color' => '#F4C94A', 'sort_order' => 4],
        ['id' => 'cat_analysis', 'name' => '数据分析', 'color' => '#C9A0F5', 'sort_order' => 5],
        ['id' => 'cat_chatbot', 'name' => '对话助手', 'color' => '#6EC6D8', 'sort_order' => 6],
    ];
    
    foreach ($categories as $cat) {
        $checkSql = "SELECT COUNT(*) as count FROM categories WHERE id = ?";
        $stmt = $connection->prepare($checkSql);
        $stmt->execute([$cat['id']]);
        $count = $stmt->fetchColumn();
        
        if ($count == 0) {
            $sql = "INSERT INTO categories (id, name, color, sort_order) VALUES (?, ?, ?, ?)";
            $stmt = $connection->prepare($sql);
            $stmt->execute([$cat['id'], $cat['name'], $cat['color'], $cat['sort_order']]);
            echo "✅ 插入分类: {$cat['name']}\n";
        }
    }
    echo "✅ 初始分类数据插入成功\n";
    
    // ============================================
    // 显示所有分类
    // ============================================
    echo "\n========================================\n";
    echo "📋 当前分类列表:\n";
    $stmt = $connection->query("SELECT id, name, color FROM categories ORDER BY sort_order");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "   - {$row['name']} (ID: {$row['id']})\n";
    }
    echo "========================================\n";
    
    // ============================================
    // 完成
    // ============================================
    echo "\n🎉 数据库初始化完成！\n";
    echo "数据库名称: {$dbConfig['database']}\n";
    echo "主机地址: {$dbConfig['host']}:{$dbConfig['port']}\n";
    echo "========================================\n";
    
} catch (Exception $e) {
    echo "❌ 数据库初始化失败: " . $e->getMessage() . "\n";
    echo "错误详情: " . $e->getFile() . " 第 " . $e->getLine() . " 行\n";
    exit(1);
}
