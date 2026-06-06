<?php
/**
 * 数据库迁移脚本 - 添加软删除字段
 * 
 * 使用方法：
 * php add_soft_delete_field.php
 * 
 * 或通过浏览器访问：
 * http://your-domain/api/scripts/add_soft_delete_field.php
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<pre>";
echo "========================================\n";
echo "数据库迁移脚本 - 添加软删除字段\n";
echo "========================================\n\n";

try {
    // 引入数据库配置
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../utils/Database.php';
    
    $db = Database::getInstance();
    
    echo "步骤 1: 检查 prompts 表是否存在 is_delete 字段...\n";
    
    // 检查字段是否已存在
    $checkSql = "SHOW COLUMNS FROM prompts LIKE 'is_delete'";
    $result = $db->query($checkSql);
    
    if (!empty($result)) {
        echo "  ✓ is_delete 字段已存在，无需添加\n";
    } else {
        echo "  - is_delete 字段不存在，开始添加...\n";
        
        // 添加 is_delete 字段
        $alterSql = "ALTER TABLE prompts 
                     ADD COLUMN is_delete TINYINT(1) DEFAULT 0 
                     COMMENT '是否已删除: 0-未删除, 1-已删除'";
        
        $db->execute($alterSql);
        echo "  ✓ is_delete 字段添加成功\n";
    }
    
    echo "\n步骤 2: 更新现有数据...\n";
    
    // 确保所有现有记录的 is_delete 为 0
    $updateSql = "UPDATE prompts SET is_delete = 0 WHERE is_delete IS NULL";
    $affectedRows = $db->execute($updateSql);
    echo "  ✓ 已更新 {$affectedRows} 条记录\n";
    
    echo "\n步骤 3: 添加索引...\n";
    
    // 检查索引是否已存在
    $indexCheckSql = "SHOW INDEX FROM prompts WHERE Key_name = 'idx_is_delete'";
    $indexResult = $db->query($indexCheckSql);
    
    if (empty($indexResult)) {
        $indexSql = "ALTER TABLE prompts ADD INDEX idx_is_delete (is_delete)";
        $db->execute($indexSql);
        echo "  ✓ is_delete 索引添加成功\n";
    } else {
        echo "  ✓ is_delete 索引已存在\n";
    }
    
    echo "\n步骤 4: 验证表结构...\n";
    
    // 显示更新后的表结构
    $describeSql = "DESCRIBE prompts";
    $columns = $db->query($describeSql);
    
    echo "  prompts 表结构:\n";
    echo "  " . str_repeat("-", 60) . "\n";
    printf("  %-20s %-15s %-10s %-10s\n", "字段名", "类型", "允许空", "默认值");
    echo "  " . str_repeat("-", 60) . "\n";
    
    foreach ($columns as $column) {
        printf("  %-20s %-15s %-10s %-10s\n", 
            $column['Field'], 
            $column['Type'], 
            $column['Null'], 
            $column['Default'] ?? 'NULL'
        );
    }
    
    echo "\n========================================\n";
    echo "迁移完成！\n";
    echo "========================================\n";
    
    echo "\n变更说明:\n";
    echo "- 新增字段: is_delete (TINYINT(1), 默认值: 0)\n";
    echo "- 新增索引: idx_is_delete\n";
    echo "- 字段含义: 0 = 未删除, 1 = 已删除\n";
    echo "- 所有现有记录已设置为未删除状态\n";
    
} catch (Exception $e) {
    echo "\n❌ 迁移失败: " . $e->getMessage() . "\n";
    echo "错误详情: " . $e->getTraceAsString() . "\n";
}

echo "</pre>";
