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
    // CORS 处理
    // ============================================
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400');
    header('Content-Type: application/json; charset=utf-8');

    // 处理 OPTIONS 请求
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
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
                $categoryId = $_GET['category_id'] ?? null;
                $search = $_GET['search'] ?? null;
                $favorites = $_GET['favorites'] ?? null;
                
                if ($favorites) {
                    $prompts = $promptModel->getFavoritePrompts();
                } else {
                    $prompts = $promptModel->getAllPrompts($categoryId, $search);
                }
                
                foreach ($prompts as &$prompt) {
                    $prompt['tags'] = json_decode($prompt['tags'], true) ?? [];
                }
                
                Response::success($prompts);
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
    
    switch ($method) {
        case 'POST':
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
            
        default:
            Response::error('不支持的请求方法', 405);
    }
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
