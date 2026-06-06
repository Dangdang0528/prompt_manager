# 提示词管理系统 - MySQL数据库迁移实施计划

## 项目概述
将提示词管理系统从当前使用的浏览器 IndexedDB 存储方式迁移到 MySQL 数据库进行数据持久化存储，同时新增提示词详情页和历史记录功能。

## 实施步骤

### 阶段一：数据库设计与配置

#### 1.1 MySQL 数据库连接配置
- 创建 `api/config/database.php` - 数据库连接配置文件
- 配置项：主机地址、端口、数据库名、用户名、密码
- 实现数据库连接类（单例模式）

#### 1.2 数据表设计
```sql
-- 分类表
CREATE TABLE categories (
    id VARCHAR(50) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    color VARCHAR(20),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 提示词表
CREATE TABLE prompts (
    id VARCHAR(50) PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    category_id VARCHAR(50),
    tags JSON,
    is_favorite TINYINT(1) DEFAULT 0,
    is_delete TINYINT(1) DEFAULT 0 COMMENT '软删除标记: 0-未删除, 1-已删除',
    rating INT DEFAULT 0,
    rating_reason VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_is_delete (is_delete)
);

-- 提示词历史记录表
CREATE TABLE prompt_history (
    id VARCHAR(50) PRIMARY KEY,
    prompt_id VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    tags JSON,
    rating INT DEFAULT 0,
    rating_reason VARCHAR(500),
    change_summary VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (prompt_id) REFERENCES prompts(id) ON DELETE CASCADE
);

-- API配置表
CREATE TABLE api_configs (
    id VARCHAR(50) PRIMARY KEY,
    config_key VARCHAR(100) UNIQUE NOT NULL,
    config_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### 阶段二：API 层开发

#### 2.1 基础架构文件
- `api/index.php` - API 入口文件，统一路由处理
- `api/config/database.php` - 数据库配置
- `api/models/BaseModel.php` - 基础模型类
- `api/models/PromptModel.php` - 提示词模型
- `api/models/CategoryModel.php` - 分类模型
- `api/models/PromptHistoryModel.php` - 历史记录模型
- `api/utils/Response.php` - 统一响应工具类

#### 2.2 API 接口实现
**分类接口：**
- `GET /api/categories` - 获取所有分类
- `POST /api/categories` - 创建分类
- `PUT /api/categories/{id}` - 更新分类
- `DELETE /api/categories/{id}` - 删除分类

**提示词接口：**
- `GET /api/prompts` - 获取提示词列表（支持分类筛选、搜索，自动过滤已删除记录）
- `GET /api/prompts/{id}` - 获取单个提示词详情（已删除记录返回 410 错误）
- `POST /api/prompts` - 创建提示词（同时创建历史记录）
- `PUT /api/prompts/{id}` - 更新提示词（同时创建历史记录）
- `DELETE /api/prompts/{id}` - 软删除提示词（移至回收站）
- `PUT /api/prompts/{id}/favorite` - 切换收藏状态

**回收站接口：**
- `GET /api/prompts/trash` - 获取回收站列表
- `PUT /api/prompts/trash/{id}` - 恢复已删除的提示词
- `DELETE /api/prompts/trash/{id}` - 永久删除提示词

**历史记录接口：**
- `GET /api/prompts/{id}/history` - 获取提示词的历史记录列表
- `GET /api/prompts/{id}/history/{history_id}` - 获取历史记录详情

**API配置接口：**
- `GET /api/configs` - 获取所有配置
- `PUT /api/configs` - 更新配置

**数据管理接口：**
- `POST /api/data/export` - 导出所有数据
- `POST /api/data/import` - 导入数据

### 阶段三：前端改造

#### 3.1 API 服务层重构
- 创建 `src/utils/api-client.ts` - API 请求客户端
- 修改 `src/stores/prompt.ts` - 使用 API 替代 IndexedDB
- 修改 `src/stores/category.ts` - 使用 API 替代 IndexedDB
- 修改 `src/utils/db.ts` - 保留为兼容层或移除

#### 3.2 新增提示词详情页
- 创建 `src/pages/detail/detail.vue`
- 实现只读模式展示提示词内容
- 实现收藏功能
- 实现复制功能
- 实现评分展示

#### 3.3 修改列表页交互
- 修改 `src/pages/index/index.vue`
- 点击列表项跳转到详情页
- 传递提示词 ID 参数

#### 3.4 修改编辑页
- 修改 `src/pages/edit/edit.vue`
- 保存时自动创建历史记录
- 保持与详情页的样式一致性

#### 3.5 历史记录功能
- 在详情页添加历史记录查看区域
- 实现历史记录列表展示
- 实现版本对比功能（可选）

### 阶段四：数据迁移与测试

#### 4.1 数据迁移脚本
- 创建 `api/scripts/migrate_from_json.php`
- 支持从 IndexedDB 导出的 JSON 文件导入

#### 4.2 单元测试
- 使用 Postman 或编写 PHP 单元测试
- 测试所有 CRUD 接口
- 测试历史记录自动创建
- 测试数据一致性

#### 4.3 前端功能测试
- 测试列表页加载和筛选
- 测试详情页查看功能
- 测试编辑和保存功能
- 测试历史记录功能

## 文件清单

### 新建文件
```
api/
├── config/
│   └── database.php
├── index.php
├── models/
│   ├── BaseModel.php
│   ├── PromptModel.php
│   ├── CategoryModel.php
│   ├── PromptHistoryModel.php
│   └── ApiConfigModel.php
├── utils/
│   ├── Database.php
│   └── Response.php
├── prompts_api.php
└── scripts/
    ├── migrate_from_json.php
    └── add_soft_delete_field.php

src/
├── utils/
│   └── api-client.ts (修改)
├── pages/
│   └── detail/
│       └── detail.vue (新建)
└── stores/
    ├── prompt.ts (修改)
    └── category.ts (修改)
```

## 技术要求

### 安全要求
- 所有数据库操作使用参数化查询
- API 接口添加基础的身份验证
- 敏感配置使用环境变量
- 输入数据严格验证和过滤

### 性能要求
- 数据库连接使用连接池
- 列表接口支持分页
- 合理使用数据库索引

### 错误处理
- 所有 API 返回统一格式
- 详细错误日志记录
- 用户友好的错误提示

## 实施顺序
1. 数据库设计与配置
2. API 层基础架构
3. 分类相关接口
4. 提示词基础 CRUD 接口
5. 历史记录接口
6. 前端 API 客户端
7. 前端 Store 重构
8. 提示词详情页
9. 历史记录前端功能
10. 测试与调试

---

## 软删除功能实现

### 概述
提示词表（prompts）实现了软删除功能，删除操作不会真正移除数据，而是将 `is_delete` 字段标记为 1。这样可以：
- 防止误删导致数据丢失
- 支持数据恢复（回收站功能）
- 保留历史记录用于审计

### 数据库变更

#### 新增字段
```sql
ALTER TABLE prompts 
ADD COLUMN is_delete TINYINT(1) DEFAULT 0 
COMMENT '软删除标记: 0-未删除, 1-已删除';
```

#### 新增索引
```sql
ALTER TABLE prompts ADD INDEX idx_is_delete (is_delete);
```

### API 接口变更

#### 1. 获取提示词列表
**接口**: `GET /api/prompts`

**变更**: 自动添加 `WHERE is_delete = 0` 条件，只返回未删除的记录。

#### 2. 获取单个提示词
**接口**: `GET /api/prompts/{id}`

**变更**: 
- 添加 `is_delete = 0` 条件过滤
- 如果记录存在但已被删除，返回 HTTP 410 (Gone) 错误
- 错误信息: "该提示词已被删除"

#### 3. 删除提示词
**接口**: `DELETE /api/prompts/{id}`

**变更**:
- 不再执行物理删除（DELETE FROM）
- 改为软删除：`UPDATE prompts SET is_delete = 1 WHERE id = ?`
- 返回消息: "提示词已移至回收站"
- 历史记录不会被删除

#### 4. 回收站列表
**接口**: `GET /api/prompts/trash`

**功能**: 获取所有 `is_delete = 1` 的记录

#### 5. 恢复提示词
**接口**: `PUT /api/prompts/trash/{id}`

**请求体**:
```json
{
  "action": "restore"
}
```

**功能**: 将 `is_delete` 设置为 0，恢复记录

#### 6. 永久删除
**接口**: `DELETE /api/prompts/trash/{id}`

**功能**: 
- 先删除关联的历史记录
- 再执行物理删除（DELETE FROM）

### Model 层新增方法

| 方法 | 说明 |
|------|------|
| `softDelete($id)` | 软删除提示词 |
| `restore($id)` | 恢复已删除的提示词 |
| `permanentDelete($id)` | 永久删除（物理删除） |
| `getDeletedPrompts()` | 获取回收站列表 |
| `exists($id)` | 检查记录是否存在（包括已删除） |
| `isDeleted($id)` | 检查记录是否已被删除 |
| `getByIdIncludeDeleted($id)` | 获取记录（包括已删除） |

### 错误处理

| 场景 | HTTP 状态码 | 错误信息 |
|------|-------------|----------|
| 访问已删除的记录 | 410 Gone | "该提示词已被删除" |
| 更新已删除的记录 | 410 Gone | "该提示词已被删除，无法更新" |
| 删除不存在的记录 | 404 Not Found | "提示词不存在" |
| 重复删除 | 410 Gone | "该提示词已被删除" |

### 数据迁移

执行迁移脚本添加 `is_delete` 字段：

```bash
# 命令行执行
php api/scripts/add_soft_delete_field.php

# 或通过浏览器访问
http://your-domain/api/scripts/add_soft_delete_field.php
```

迁移脚本会：
1. 检查字段是否已存在
2. 添加 `is_delete` 字段（默认值 0）
3. 更新现有记录为未删除状态
4. 添加索引优化查询性能

### 前端适配建议

1. **删除操作**: 提示用户"已移至回收站"而非"已删除"
2. **回收站页面**: 新增回收站管理页面
3. **恢复功能**: 提供恢复已删除记录的功能
4. **永久删除**: 在回收站中提供永久删除选项，需二次确认

---

**文档版本**: v1.1  
**更新日期**: 2026年6月  
**更新内容**: 新增软删除功能实现说明
