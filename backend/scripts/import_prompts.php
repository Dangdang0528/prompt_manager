<?php
/**
 * 批量导入提示词脚本
 * 从txt文件导入提示词，自动生成标题、分类和标签
 * 
 * 使用方法：
 * 1. 将提示词txt文件放在本脚本同一目录，命名为 prompts.txt
 * 2. 修改下方配置参数（默认分类ID、默认标签等）
 * 3. 在命令行运行：php import_prompts.php
 * 
 * txt文件格式要求：
 * - 每条提示词之间用空白行分隔
 * - 每条提示词只有正文内容
 */

// ==================== 配置参数 ====================
$config = [
    'input_file' => __DIR__ . '/prompts.txt',      // 输入文件路径
    'default_category_id' => '',                    // 默认分类ID（留空则不设置分类）
    'default_tags' => ['待分类', '导入'],           // 默认标签
    'title_prefix' => '',                           // 标题前缀（如"提示词-"）
    'batch_size' => 50,                             // 每批导入数量
];
// ==================================================

require_once __DIR__ . '/../utils/Database.php';
require_once __DIR__ . '/../models/BaseModel.php';
require_once __DIR__ . '/../models/PromptModel.php';
require_once __DIR__ . '/../models/CategoryModel.php';

// 初始化数据库连接
$db = new Database();

// 读取并解析txt文件
function readPromptsFromFile($filePath): array {
    if (!file_exists($filePath)) {
        die("错误：文件不存在: {$filePath}\n");
    }
    
    $content = file_get_contents($filePath);
    $content = str_replace(["\r\n\r\n", "\r\r"], "\n\n", $content);
    $content = trim($content);
    
    // 按空白行分割
    $prompts = explode("\n\n", $content);
    
    // 过滤空内容并清理
    $result = [];
    foreach ($prompts as $prompt) {
        $prompt = trim($prompt);
        $prompt = str_replace(["\r\n", "\r"], "\n", $prompt);
        if (!empty($prompt)) {
            $result[] = $prompt;
        }
    }
    
    return $result;
}

// 从内容生成标题
function generateTitle($content, $index, $prefix = ''): string {
    // 尝试从内容提取前30个字符作为标题
    $title = trim(substr($content, 0, 50));
    
    // 如果提取的标题以标点结尾，去掉
    $title = rtrim($title, "。！？：；,.:;!?");
    
    // 如果标题太短，使用序号
    if (mb_strlen($title) < 5) {
        $title = "提示词_{$index}";
    }
    
    return $prefix . $title;
}

// 显示分类列表供用户选择
function showCategories() {
    global $db;
    
    $sql = "SELECT id, name, color, prompt_count FROM categories ORDER BY sort_order";
    $categories = $db->query($sql);
    
    echo "\n当前可用分类列表：\n";
    echo "========================================\n";
    echo "ID\t名称\t\t提示词数量\n";
    echo "----------------------------------------\n";
    
    foreach ($categories as $cat) {
        $name = $cat['name'];
        if (mb_strlen($name) < 8) $name .= "\t";
        echo "{$cat['id']}\t{$name}\t{$cat['prompt_count']}\n";
    }
    
    echo "========================================\n";
}

// 主程序
function main() {
    global $config, $db;
    
    echo "========================================\n";
    echo "      提示词批量导入工具\n";
    echo "========================================\n\n";
    
    // 检查输入文件
    if (!file_exists($config['input_file'])) {
        die("错误：输入文件不存在！\n请将提示词文件放在 " . $config['input_file'] . "\n");
    }
    
    // 读取提示词
    $prompts = readPromptsFromFile($config['input_file']);
    $totalCount = count($prompts);
    
    echo "已读取 {$totalCount} 条提示词\n\n";
    
    // 显示分类列表
    showCategories();
    
    // 让用户选择分类
    echo "\n请输入要导入到的分类ID（直接回车使用默认分类）：";
    $categoryId = trim(fgets(STDIN));
    
    if (empty($categoryId)) {
        $categoryId = $config['default_category_id'];
        if (!empty($categoryId)) {
            echo "使用默认分类ID: {$categoryId}\n";
        } else {
            echo "不设置分类\n";
        }
    }
    
    // 确认导入
    echo "\n即将导入 {$totalCount} 条提示词";
    if (!empty($categoryId)) {
        echo " 到分类ID: {$categoryId}";
    }
    echo "\n标签: [" . implode(', ', $config['default_tags']) . "]\n";
    echo "确定继续吗？(Y/N): ";
    
    $confirm = trim(strtoupper(fgets(STDIN)));
    if ($confirm !== 'Y' && $confirm !== 'YES') {
        echo "操作已取消\n";
        exit;
    }
    
    // 开始导入
    echo "\n开始导入...\n";
    $successCount = 0;
    $failCount = 0;
    $promptModel = new PromptModel();
    
    foreach ($prompts as $index => $content) {
        try {
            $title = generateTitle($content, $index + 1, $config['title_prefix']);
            
            $data = [
                'title' => $title,
                'content' => $content,
                'category_id' => $categoryId,
                'tags' => $config['default_tags'],
                'is_favorite' => 0,
                'rating' => 0,
            ];
            
            $id = $promptModel->createPrompt($data);
            $successCount++;
            
            // 显示进度
            if (($index + 1) % $config['batch_size'] == 0 || ($index + 1) == $totalCount) {
                echo "已导入: {$successCount}/{$totalCount}\r";
                flush();
            }
            
        } catch (Exception $e) {
            $failCount++;
            echo "\n导入失败 (第" . ($index + 1) . "条): " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n\n========================================\n";
    echo "导入完成！\n";
    echo "成功: {$successCount} 条\n";
    echo "失败: {$failCount} 条\n";
    echo "========================================\n";
}

// 运行主程序
main();
?>