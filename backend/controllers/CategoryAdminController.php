<?php
/**
 * 分类管理控制器
 * 处理分类的 CRUD 操作（需认证）
 */

require_once __DIR__ . '/../models/CategoryModel.php';
require_once __DIR__ . '/../models/PromptModel.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class CategoryAdminController {
    private $categoryModel;
    private $promptModel;
    
    public function __construct() {
        $this->categoryModel = new CategoryModel();
        $this->promptModel = new PromptModel();
    }
    
    // 获取分类列表
    public function index(): void {
        AuthMiddleware::authenticate();
        
        $categories = $this->categoryModel->getAllCategoriesWithCount();
        
        Response::success($categories);
    }
    
    // 获取单个分类
    public function show(string $id): void {
        AuthMiddleware::authenticate();
        
        $category = $this->categoryModel->getById($id);
        if (!$category) {
            Response::notFound('分类不存在');
        }
        
        Response::success($category);
    }
    
    // 创建分类
    public function store(): void {
        AuthMiddleware::authenticate();
        
        $data = Response::getRequestBody();
        
        // 验证必填字段
        if (empty($data['name'])) {
            Response::validationError('分类名称不能为空');
        }
        
        if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 20) {
            Response::validationError('分类名称长度必须在 2-20 个字符之间');
        }
        
        // 创建分类
        $id = $this->categoryModel->createCategory($data);
        $category = $this->categoryModel->getById($id);
        
        Response::success($category, '分类创建成功', 201);
    }
    
    // 更新分类
    public function update(string $id): void {
        AuthMiddleware::authenticate();
        
        $data = Response::getRequestBody();
        
        // 检查分类是否存在
        $category = $this->categoryModel->getById($id);
        if (!$category) {
            Response::notFound('分类不存在');
        }
        
        // 验证必填字段
        if (isset($data['name'])) {
            if (empty($data['name'])) {
                Response::validationError('分类名称不能为空');
            }
            if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 20) {
                Response::validationError('分类名称长度必须在 2-20 个字符之间');
            }
        }
        
        $this->categoryModel->updateCategory($id, $data);
        $category = $this->categoryModel->getById($id);
        
        Response::success($category, '分类更新成功');
    }
    
    // 删除分类
    public function destroy(string $id): void {
        AuthMiddleware::authenticate();
        
        // 检查分类是否存在
        $category = $this->categoryModel->getById($id);
        if (!$category) {
            Response::notFound('分类不存在');
        }
        
        // 检查关联的提示词数量
        $promptCount = $this->getPromptCountByCategory($id);
        if ($promptCount > 0) {
            Response::error("该分类下有 {$promptCount} 条提示词，请先迁移或删除", 400);
        }
        
        $this->categoryModel->deleteCategory($id);
        Response::success(null, '分类删除成功');
    }
    
    // 获取分类关联的提示词数量
    private function getPromptCountByCategory(string $categoryId): int {
        $db = Database::getInstance();
        $sql = "SELECT COUNT(*) as count FROM prompts WHERE category_id = ? AND is_delete = 0";
        $result = $db->queryOne($sql, [$categoryId]);
        return $result ? (int)$result['count'] : 0;
    }
}