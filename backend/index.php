<?php
/**
 * API 入口文件
 * 统一处理所有 API 请求
 */

// ============================================
// 错误处理配置
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/api_errors.log');

// ============================================
// 捕获致命错误
// ============================================
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        header('Access-Control-Allow-Origin: *');
        header('Content-Type: application/json; charset=utf-8');
        
        $errorInfo = [
            'success' => false,
            'code' => 500,
            'message' => '服务器致命错误',
            'detail' => $error['message'],
            'file' => $error['file'],
            'line' => $error['line']
        ];
        
        error_log('Fatal Error: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
        echo json_encode($errorInfo);
    }
});

try {
    // ============================================
    // Session 初始化（用于验证码存储）
    // ============================================
    session_start();
    
    // ============================================
    // CORS 处理
    // ============================================
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400');
    
    // 检查是否是验证码请求，如果是则不设置 JSON 响应头
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (strpos($uri, '/admin/captcha') === false) {
        header('Content-Type: application/json; charset=utf-8');
    }

    // 处理 OPTIONS 请求（排除验证码接口，允许验证码请求继续处理）
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS' && strpos($uri, '/captcha') === false) {
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'OPTIONS OK']);
        exit();
    }

    // ============================================
    // 引入依赖文件
    // ============================================
    require_once __DIR__ . '/utils/Response.php';
    require_once __DIR__ . '/utils/Database.php';
    require_once __DIR__ . '/models/BaseModel.php';
    require_once __DIR__ . '/models/PromptModel.php';
    require_once __DIR__ . '/models/CategoryModel.php';
    require_once __DIR__ . '/models/PromptHistoryModel.php';
    require_once __DIR__ . '/models/ApiConfigModel.php';
    require_once __DIR__ . '/controllers/AuthController.php';

    // ============================================
    // 获取请求信息
    // ============================================
    $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN';
    $uri = $_SERVER['REQUEST_URI'] ?? 'UNKNOWN';
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';

    // ============================================
    // 路径解析 - 兼容多种部署方式
    // ============================================
    $path = '';
    
    if (isset($_GET['path']) && !empty($_GET['path'])) {
        $path = $_GET['path'];
    } elseif (!empty($pathInfo)) {
        $path = $pathInfo;
    } else {
        $path = parse_url($uri, PHP_URL_PATH) ?? '';
        if (!empty($scriptName)) {
            $path = str_replace($scriptName, '', $path);
        }
    }

    $path = trim($path, '/');

    // ============================================
    // 日志记录
    // ============================================
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/api_access_' . date('Y-m-d') . '.log';
    $logEntry = sprintf(
        "[%s] [%s] %s\n",
        date('Y-m-d H:i:s'),
        $requestMethod,
        $uri
    );
    file_put_contents($logFile, $logEntry, FILE_APPEND);

    // ============================================
    // 路由解析
    // ============================================
    $segments = $path ? explode('/', $path) : [];
    $resource = $segments[0] ?? '';
    $id = $segments[1] ?? null;
    $subResource = $segments[2] ?? null;
    $subId = $segments[3] ?? null;

    // ============================================
    // 路由处理
    // ============================================
    switch ($resource) {
        case 'categories':
            handleCategories($requestMethod, $id);
            break;
            
        case 'prompts':
            handlePrompts($requestMethod, $id, $subResource, $subId);
            break;
            
        case 'configs':
            handleConfigs($requestMethod);
            break;
            
        case 'data':
            handleData($requestMethod);
            break;
            
        case 'health':
            Response::success([
                'status' => 'ok',
                'timestamp' => time(),
                'php_version' => phpversion()
            ], '服务正常运行');
            break;
            
        case 'captcha':
            require_once __DIR__ . '/controllers/AuthController.php';
            $controller = new AuthController();
            if ($requestMethod === 'GET') {
                $controller->captcha();
            }
            break;
            
        case 'login':
            require_once __DIR__ . '/controllers/AuthController.php';
            $controller = new AuthController();
            if ($requestMethod === 'POST') {
                $controller->login();
            } elseif ($requestMethod === 'GET') {
                Response::success(['message' => '请使用 POST 方法登录']);
            }
            break;
            
        case 'logout':
            require_once __DIR__ . '/controllers/AuthController.php';
            $controller = new AuthController();
            if ($requestMethod === 'POST') {
                $controller->logout();
            }
            break;
            
        case 'refresh':
            require_once __DIR__ . '/controllers/AuthController.php';
            $controller = new AuthController();
            if ($requestMethod === 'POST') {
                $controller->refresh();
            }
            break;
            
        case 'admin':
            if (isset($segments[1]) && $segments[1] === 'tags') {
                handleAdminTags($requestMethod, $segments);
            } else {
                handleAdmin($requestMethod, $segments);
            }
            break;
            
        case 'tags':
            // 调整 segments 参数以兼容现有处理函数
            array_unshift($segments, '');
            handleAdminTags($requestMethod, $segments);
            break;
            
        case 'dashboard':
            handleDashboard($requestMethod, $segments);
            break;
            
        case 'categories':
            // 调整 segments 参数以兼容现有处理函数
            array_unshift($segments, '');
            array_unshift($segments, 'admin');
            handleAdminCategories($requestMethod, $segments);
            break;
            
        case 'admin/categories':
            handleAdminCategories($requestMethod, $segments);
            break;
            
        case 'members':
            // 调整 segments 参数以兼容现有处理函数
            array_unshift($segments, '');
            array_unshift($segments, 'admin');
            handleAdminMembers($requestMethod, $segments);
            break;
            
        case 'admin/members':
            handleAdminMembers($requestMethod, $segments);
            break;
            
        case 'favorites':
            // 调整 segments 参数以兼容现有处理函数
            array_unshift($segments, '');
            array_unshift($segments, 'admin');
            handleAdminFavorites($requestMethod, $segments);
            break;
            
        case 'admin/favorites':
            handleAdminFavorites($requestMethod, $segments);
            break;
            
        case 'logs':
            // 调整 segments 参数以兼容现有处理函数
            // 原始 segments: ['logs', 'access'] 或 ['logs', 'prompt-stats']
            // 需要变成: ['logs', '', 'access'] 或 ['logs', '', 'prompt-stats']
            array_splice($segments, 1, 0, '');
            handleAdminLogs($requestMethod, $segments);
            break;
            
        case 'admin/logs':
            handleAdminLogs($requestMethod, $segments);
            break;
            
        default:
            Response::error('API接口不存在: ' . $resource, 404);
    }

} catch (Exception $e) {
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json; charset=utf-8');
    
    $errorInfo = [
        'success' => false,
        'code' => 500,
        'message' => '服务器内部错误',
        'detail' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ];
    
    Response::logError('API Error: ' . $e->getMessage(), $e);
    echo json_encode($errorInfo);
}

// ============================================
// 分类接口处理函数
// ============================================
function handleCategories(string $method, ?string $id): void {
    $categoryModel = new CategoryModel();
    
    switch ($method) {
        case 'GET':
            if ($id) {
                $category = $categoryModel->getById($id);
                $category ? Response::success($category) : Response::notFound('分类不存在');
            } else {
                $categories = $categoryModel->getAllCategories();
                Response::success($categories);
            }
            break;
            
        case 'POST':
            $data = Response::getRequestBody();
            if (empty($data['name'])) {
                Response::validationError('分类名称不能为空');
            }
            $id = $categoryModel->createCategory($data);
            $category = $categoryModel->getById($id);
            Response::success($category, '分类创建成功', 201);
            break;
            
        case 'PUT':
            if (!$id) {
                Response::validationError('缺少分类ID');
            }
            $data = Response::getRequestBody();
            $categoryModel->updateCategory($id, $data);
            $category = $categoryModel->getById($id);
            Response::success($category, '分类更新成功');
            break;
            
        case 'DELETE':
            if (!$id) {
                Response::validationError('缺少分类ID');
            }
            $categoryModel->deleteCategory($id);
            Response::success(null, '分类删除成功');
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 提示词接口处理函数
// ============================================
function handlePrompts(string $method, ?string $id, ?string $subResource, ?string $subId): void {
    $promptModel = new PromptModel();
    $historyModel = new PromptHistoryModel();
    
    // 处理回收站相关接口
    if ($id === 'trash' || $id === 'deleted') {
        handleTrashPrompts($method, $subResource);
        return;
    }
    
    if ($id && $subResource === 'history') {
        handlePromptHistory($method, $id, $subId);
        return;
    }
    
    switch ($method) {
        case 'GET':
            if ($id) {
                // 检查提示词是否存在（包括已删除的）
                if ($promptModel->exists($id)) {
                    // 检查是否已被删除
                    if ($promptModel->isDeleted($id)) {
                        Response::error('该提示词已被删除', 410);  // 410 Gone
                    }
                }
                
                $prompt = $promptModel->getById($id);
                if ($prompt) {
                    $prompt['tags'] = json_decode($prompt['tags'], true) ?? [];
                    Response::success($prompt);
                } else {
                    Response::notFound('提示词不存在');
                }
            } else {
                // 分页参数
                $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
                $pageSize = isset($_GET['pageSize']) ? max(1, min(100, (int)$_GET['pageSize'])) : 20;
                
                $categoryId = $_GET['category_id'] ?? null;
                $search = $_GET['search'] ?? null;
                $favorites = $_GET['favorites'] ?? null;
                $tag = $_GET['tag'] ?? null;
                $isHidden = isset($_GET['is_hidden']) ? (int)$_GET['is_hidden'] : null;
                $startDate = $_GET['start_date'] ?? null;
                $endDate = $_GET['end_date'] ?? null;
                
                if ($favorites) {
                    $result = $promptModel->getFavoritePrompts();
                    $prompts = is_array($result) && isset($result['list']) ? $result['list'] : $result;
                    $total = is_array($result) && isset($result['total']) ? $result['total'] : count($prompts);
                } else {
                    $result = $promptModel->getAllPrompts($categoryId, $search, $page, $pageSize);
                    $prompts = $result['list'];
                    $total = $result['total'];
                }
                
                // 应用额外的筛选条件
                if ($tag || $isHidden !== null || $startDate || $endDate) {
                    $db = Database::getInstance();
                    $filteredPrompts = [];
                    $filteredTotal = 0;
                    
                    foreach ($prompts as $prompt) {
                        $match = true;
                        
                        // 标签筛选
                        if ($tag) {
                            $tags = json_decode($prompt['tags'], true) ?? [];
                            if (!in_array($tag, $tags)) {
                                $match = false;
                            }
                        }
                        
                        // 隐藏状态筛选
                        if ($match && $isHidden !== null) {
                            if ((int)$prompt['is_hidden'] !== $isHidden) {
                                $match = false;
                            }
                        }
                        
                        // 日期范围筛选
                        if ($match && $startDate) {
                            if ($prompt['created_at'] < $startDate . ' 00:00:00') {
                                $match = false;
                            }
                        }
                        
                        if ($match && $endDate) {
                            if ($prompt['created_at'] > $endDate . ' 23:59:59') {
                                $match = false;
                            }
                        }
                        
                        if ($match) {
                            $filteredPrompts[] = $prompt;
                        }
                    }
                    
                    $prompts = $filteredPrompts;
                    $total = count($filteredPrompts);
                }
                
                foreach ($prompts as &$prompt) {
                    $prompt['tags'] = json_decode($prompt['tags'], true) ?? [];
                }
                
                Response::success([
                    'list' => $prompts,
                    'total' => $total,
                    'page' => $page,
                    'pageSize' => $pageSize
                ]);
            }
            break;
            
        case 'POST':
            $data = Response::getRequestBody();
            
            if (empty($data['title'])) {
                Response::validationError('标题不能为空');
            }
            if (empty($data['content'])) {
                Response::validationError('内容不能为空');
            }
            
            $id = $promptModel->createPrompt($data);
            $prompt = $promptModel->getById($id);
            
            if ($prompt) {
                $historyModel->createHistory($prompt, '初始创建');
            }
            
            Response::success(['id' => $id], '提示词创建成功', 201);
            break;
            
        case 'PUT':
            if (!$id) {
                Response::validationError('缺少提示词ID');
            }
            
            // 检查提示词是否存在（包括已删除的）
            if ($promptModel->exists($id)) {
                if ($promptModel->isDeleted($id)) {
                    Response::error('该提示词已被删除，无法更新', 410);
                }
            }
            
            $data = Response::getRequestBody();
            $oldPrompt = $promptModel->getById($id);
            
            if (!$oldPrompt) {
                Response::notFound('提示词不存在');
            }
            
            // 处理恢复操作
            if (isset($data['restore']) && $data['restore'] === true) {
                $promptModel->restore($id);
                $prompt = $promptModel->getById($id);
                $prompt['tags'] = json_decode($prompt['tags'], true) ?? [];
                Response::success($prompt, '提示词已恢复');
                return;
            }
            
            if (isset($data['toggle_favorite'])) {
                $promptModel->toggleFavorite($id);
                $prompt = $promptModel->getById($id);
                $prompt['tags'] = json_decode($prompt['tags'], true) ?? [];
                Response::success($prompt, '收藏状态已切换');
                return;
            }
            
            $promptModel->updatePrompt($id, $data);
            $newPrompt = $promptModel->getById($id);
            
            if ($newPrompt) {
                $changeSummary = generateChangeSummary($oldPrompt, $data);
                $historyModel->createHistory($newPrompt, $changeSummary);
                $newPrompt['tags'] = json_decode($newPrompt['tags'], true) ?? [];
            }
            
            Response::success($newPrompt, '提示词更新成功');
            break;

        case 'batch-delete':
            if ($method === 'POST') {
                $data = Response::getRequestBody();
                if (empty($data['ids']) || !is_array($data['ids'])) {
                    Response::validationError('请选择要删除的提示词');
                }
                
                $ids = $data['ids'];
                $count = 0;
                foreach ($ids as $id) {
                    if ($promptModel->softDelete($id)) {
                        $count++;
                    }
                }
                
                Response::success(['deleted' => $count], "成功删除 {$count} 条提示词");
            }
            break;

        case 'batch-toggle':
            if ($method === 'POST') {
                $data = Response::getRequestBody();
                if (empty($data['ids']) || !is_array($data['ids'])) {
                    Response::validationError('请选择要操作的提示词');
                }
                
                $ids = $data['ids'];
                $action = $data['action'] ?? 'hide';
                $isHidden = ($action === 'hide') ? 1 : 0;
                
                $db = Database::getInstance();
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $sql = "UPDATE prompts SET is_hidden = ? WHERE id IN ({$placeholders})";
                $db->execute($sql, array_merge([$isHidden], $ids));
                
                Response::success(['count' => count($ids)], $action === 'hide' ? '隐藏成功' : '显示成功');
            }
            break;

        case 'toggle-hidden':
            if ($method === 'PUT') {
                if (!$id) {
                    Response::validationError('缺少提示词ID');
                }
                
                $prompt = $promptModel->getById($id);
                if (!$prompt) {
                    Response::notFound('提示词不存在');
                }
                
                $newHidden = ((int)$prompt['is_hidden'] === 0) ? 1 : 0;
                $promptModel->updatePrompt($id, ['is_hidden' => $newHidden]);
                
                Response::success(['is_hidden' => $newHidden], $newHidden ? '已隐藏' : '已显示');
            }
            break;
            
        case 'DELETE':
            if (!$id) {
                Response::validationError('缺少提示词ID');
            }
            
            // 检查提示词是否存在
            if (!$promptModel->exists($id)) {
                Response::notFound('提示词不存在');
            }
            
            // 检查是否已被删除
            if ($promptModel->isDeleted($id)) {
                Response::error('该提示词已被删除', 410);
            }
            
            // 执行软删除（不删除历史记录）
            $result = $promptModel->softDelete($id);
            
            if ($result) {
                Response::success(null, '提示词已移至回收站');
            } else {
                Response::error('删除失败', 500);
            }
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 回收站接口处理函数
// ============================================
function handleTrashPrompts(string $method, ?string $id): void {
    $promptModel = new PromptModel();
    $historyModel = new PromptHistoryModel();
    
    switch ($method) {
        case 'GET':
            // 获取回收站列表
            $prompts = $promptModel->getDeletedPrompts();
            foreach ($prompts as &$prompt) {
                $prompt['tags'] = json_decode($prompt['tags'], true) ?? [];
            }
            Response::success($prompts);
            break;
            
        case 'PUT':
            if (!$id) {
                Response::validationError('缺少提示词ID');
            }
            
            $data = Response::getRequestBody();
            
            // 恢复提示词
            if (isset($data['action']) && $data['action'] === 'restore') {
                $result = $promptModel->restore($id);
                if ($result) {
                    $prompt = $promptModel->getById($id);
                    $prompt['tags'] = json_decode($prompt['tags'], true) ?? [];
                    Response::success($prompt, '提示词已恢复');
                } else {
                    Response::error('恢复失败，提示词可能不在回收站中', 400);
                }
            } else {
                Response::validationError('未知操作');
            }
            break;
            
        case 'DELETE':
            // 永久删除
            if (!$id) {
                Response::validationError('缺少提示词ID');
            }
            
            // 先删除历史记录
            $historyModel->deleteByPromptId($id);
            // 永久删除提示词
            $result = $promptModel->permanentDelete($id);
            
            if ($result) {
                Response::success(null, '提示词已永久删除');
            } else {
                Response::error('永久删除失败', 500);
            }
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 历史记录接口处理函数
// ============================================
function handlePromptHistory(string $method, string $promptId, ?string $historyId): void {
    $historyModel = new PromptHistoryModel();
    
    switch ($method) {
        case 'GET':
            if ($historyId) {
                $history = $historyModel->getHistoryById($historyId);
                if ($history) {
                    $history['tags'] = json_decode($history['tags'], true) ?? [];
                    Response::success($history);
                } else {
                    Response::notFound('历史记录不存在');
                }
            } else {
                $histories = $historyModel->getHistoryByPromptId($promptId);
                foreach ($histories as &$history) {
                    $history['tags'] = json_decode($history['tags'], true) ?? [];
                }
                Response::success($histories);
            }
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 配置接口处理函数
// ============================================
function handleConfigs(string $method): void {
    $configModel = new ApiConfigModel();
    
    switch ($method) {
        case 'GET':
            $configs = $configModel->getAllConfigs();
            Response::success($configs);
            break;
            
        case 'PUT':
            $data = Response::getRequestBody();
            $configModel->setConfigs($data);
            Response::success(null, '配置更新成功');
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 数据导入导出接口处理函数
// ============================================
function handleData(string $method): void {
    $categoryModel = new CategoryModel();
    $promptModel = new PromptModel();
    $historyModel = new PromptHistoryModel();
    
    switch ($method) {
        case 'POST':
            // 数据导出
            $categories = $categoryModel->getAllCategories();
            $prompts = $promptModel->getAllPrompts();
            
            foreach ($prompts as &$prompt) {
                $prompt['tags'] = json_decode($prompt['tags'], true) ?? [];
            }
            
            $data = [
                'categories' => $categories,
                'prompts' => $prompts,
                'exported_at' => date('Y-m-d H:i:s'),
                'version' => '1.0'
            ];
            
            Response::success($data, '数据导出成功');
            break;
            
        case 'PUT':
            // 批量导入提示词
            $data = Response::getRequestBody();
            
            // 验证输入
            if (!isset($data['content']) || empty($data['content'])) {
                Response::validationError('请输入提示词内容');
            }
            
            $content = $data['content'];
            $categoryId = $data['category_id'] ?? '';
            $tags = $data['tags'] ?? ['待分类', '导入'];
            
            // 验证标签是否为数组
            if (!is_array($tags)) {
                Response::validationError('标签必须是数组格式');
            }
            
            // 解析提示词内容（按空白行分隔）
            $content = str_replace(["\r\n\r\n", "\r\r"], "\n\n", trim($content));
            $promptTexts = explode("\n\n", $content);
            
            // 过滤空内容
            $promptTexts = array_filter($promptTexts, function($text) {
                return !empty(trim($text));
            });
            
            if (empty($promptTexts)) {
                Response::validationError('未找到有效的提示词内容');
            }
            
            $totalCount = count($promptTexts);
            $successCount = 0;
            $failCount = 0;
            $failMessages = [];
            
            foreach ($promptTexts as $index => $promptContent) {
                try {
                    // 安全过滤：去除潜在危险字符
                    $promptContent = trim($promptContent);
                    $promptContent = strip_tags($promptContent);
                    
                    // 生成标题
                    $title = generateImportTitle($promptContent, $index + 1);
                    
                    // 验证内容长度
                    if (mb_strlen($promptContent) > 50000) {
                        throw new Exception('提示词内容过长');
                    }
                    
                    // 创建提示词
                    $promptData = [
                        'title' => $title,
                        'content' => $promptContent,
                        'category_id' => $categoryId ?: null,
                        'tags' => $tags,
                        'is_favorite' => 0,
                        'rating' => 0,
                    ];
                    
                    $id = $promptModel->createPrompt($promptData);
                    $successCount++;
                    
                } catch (Exception $e) {
                    $failCount++;
                    $failMessages[] = "第 " . ($index + 1) . " 条: " . $e->getMessage();
                }
            }
            
            Response::success([
                'total' => $totalCount,
                'success' => $successCount,
                'failed' => $failCount,
                'fail_messages' => $failMessages
            ], '导入完成');
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 生成导入标题
// ============================================
function generateImportTitle($content, $index): string {
    $title = trim(mb_substr($content, 0, 50));
    $title = rtrim($title, "。！？：；,.:;!?");
    
    if (mb_strlen($title) < 5) {
        $title = "提示词_" . $index;
    }
    
    return $title;
}

// ============================================
// 生成变更摘要
// ============================================
function generateChangeSummary(array $oldData, array $newData): string {
    $changes = [];
    
    if (isset($newData['title']) && $oldData['title'] !== $newData['title']) {
        $changes[] = '标题已修改';
    }
    if (isset($newData['content']) && $oldData['content'] !== $newData['content']) {
        $changes[] = '内容已修改';
    }
    if (isset($newData['tags'])) {
        $oldTags = isset($oldData['tags']) ? $oldData['tags'] : '[]';
        $newTags = is_array($newData['tags']) ? json_encode($newData['tags']) : $newData['tags'];
        if ($oldTags !== $newTags) {
            $changes[] = '标签已修改';
        }
    }
    if (isset($newData['rating']) && $oldData['rating'] != $newData['rating']) {
        $changes[] = '评分已修改';
    }
    
    return empty($changes) ? '无变更' : implode(', ', $changes);
}

// ============================================
// 管理员认证路由处理
// ============================================
function handleAdmin(string $method, array $segments): void {
    $controller = new AuthController();
    $action = $segments[1] ?? 'login';
    
    switch ($action) {
        case 'login':
            if ($method === 'POST') {
                $controller->login();
            } elseif ($method === 'GET') {
                Response::success(['message' => '请使用 POST 方法登录']);
            }
            break;
            
        case 'logout':
            if ($method === 'POST') {
                $controller->logout();
            }
            break;
            
        case 'profile':
            if ($method === 'GET') {
                $controller->profile();
            }
            break;
            
        case 'refresh':
            if ($method === 'POST') {
                $controller->refresh();
            }
            break;
            
        case 'captcha':
            if ($method === 'GET') {
                $controller->captcha();
            }
            break;
            
        default:
            Response::error('接口不存在', 404);
    }
}

// ============================================
// 仪表盘路由处理
// ============================================
function handleDashboard(string $method, array $segments): void {
    require_once __DIR__ . '/controllers/DashboardController.php';
    $controller = new DashboardController();
    $action = $segments[1] ?? 'stats';
    
    switch ($action) {
        case 'stats':
            if ($method === 'GET') {
                $controller->stats();
            }
            break;
            
        case 'category-stats':
            if ($method === 'GET') {
                $controller->categoryStats();
            }
            break;
            
        case 'tag-stats':
            if ($method === 'GET') {
                $controller->tagStats();
            }
            break;
            
        case 'daily-stats':
            if ($method === 'GET') {
                $controller->dailyStats();
            }
            break;
            
        default:
            Response::error('接口不存在', 404);
    }
}

// ============================================
// 分类管理路由处理
// ============================================
function handleAdminCategories(string $method, array $segments): void {
    require_once __DIR__ . '/controllers/CategoryAdminController.php';
    $controller = new CategoryAdminController();
    
    // 提取 ID
    $id = $segments[2] ?? null;
    
    switch ($method) {
        case 'GET':
            if ($id) {
                $controller->show($id);
            } else {
                $controller->index();
            }
            break;
            
        case 'POST':
            $controller->store();
            break;
            
        case 'PUT':
            if (!$id) {
                Response::validationError('缺少分类ID');
            }
            $controller->update($id);
            break;
            
        case 'DELETE':
            if (!$id) {
                Response::validationError('缺少分类ID');
            }
            $controller->destroy($id);
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 标签管理路由处理
// ============================================
function handleAdminTags(string $method, array $segments): void {
    require_once __DIR__ . '/controllers/TagController.php';
    $controller = new TagController();
    
    // 提取标签名称
    $tagName = urldecode($segments[2] ?? '');
    
    switch ($method) {
        case 'GET':
            if ($tagName) {
                $controller->show($tagName);
            } else {
                $controller->index();
            }
            break;
            
        case 'POST':
            $controller->store();
            break;
            
        case 'PUT':
            if (!$tagName) {
                Response::validationError('缺少标签名称');
            }
            $controller->update($tagName);
            break;
            
        case 'DELETE':
            if (!$tagName) {
                Response::validationError('缺少标签名称');
            }
            $controller->destroy($tagName);
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 会员管理路由处理
// ============================================
function handleAdminMembers(string $method, array $segments): void {
    require_once __DIR__ . '/controllers/MemberController.php';
    $controller = new MemberController();
    $memberId = $segments[2] ?? null;
    
    switch ($method) {
        case 'GET':
            if ($memberId) {
                $controller->show($memberId);
            } else {
                $controller->index();
            }
            break;
            
        case 'PUT':
            if (!$memberId) {
                Response::validationError('缺少会员ID');
            }
            $controller->update($memberId);
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 收藏管理路由处理
// ============================================
function handleAdminFavorites(string $method, array $segments): void {
    require_once __DIR__ . '/controllers/FavoriteController.php';
    $controller = new FavoriteController();
    $favoriteId = $segments[2] ?? null;
    
    switch ($method) {
        case 'GET':
            $controller->index();
            break;
            
        case 'DELETE':
            if (!$favoriteId) {
                Response::validationError('缺少收藏ID');
            }
            $controller->destroy($favoriteId);
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

// ============================================
// 日志管理路由处理
// ============================================
function handleAdminLogs(string $method, array $segments): void {
    require_once __DIR__ . '/controllers/LogController.php';
    $controller = new LogController();
    $action = $segments[2] ?? null;
    
    switch ($method) {
        case 'GET':
            if ($action === 'access') {
                $controller->accessLogs();
            } elseif ($action === 'prompt-stats') {
                $controller->promptStats();
            } else {
                Response::error('不支持的操作', 405);
            }
            break;
            
        case 'POST':
            if ($action === 'record') {
                $controller->record();
            } else {
                Response::error('不支持的操作', 405);
            }
            break;
            
        default:
            Response::error('不支持的请求方法', 405);
    }
}

