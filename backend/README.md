# Prompt Manager Backend API

提示词管理系统后端 API 服务，提供完整的提示词管理、用户认证、数据统计等功能。

## 目录结构

```
backend/
├── config/                  # 配置文件目录
│   └── database.php         # 数据库配置
├── controllers/             # 控制器目录
│   ├── AuthController.php          # 认证控制器
│   ├── DashboardController.php     # 仪表盘控制器
│   ├── CategoryAdminController.php # 分类管理控制器
│   ├── TagController.php           # 标签管理控制器
│   ├── MemberController.php        # 会员管理控制器
│   ├── FavoriteController.php      # 收藏管理控制器
│   └── LogController.php           # 日志管理控制器
├── middleware/              # 中间件目录
│   └── AuthMiddleware.php   # JWT 认证中间件
├── models/                  # 模型目录
│   ├── BaseModel.php        # 基础模型
│   ├── AdminUserModel.php   # 管理员用户模型
│   ├── ApiConfigModel.php   # API 配置模型
│   ├── CategoryModel.php    # 分类模型
│   ├── PromptModel.php      # 提示词模型
│   └── PromptHistoryModel.php # 提示词历史模型
├── scripts/                 # 脚本目录
│   ├── init_database.php          # 数据库初始化脚本
│   ├── admin_database_migration.php # 管理员表迁移脚本
│   ├── import_prompts.php         # 提示词导入脚本
│   └── add_soft_delete_field.php  # 软删除字段添加脚本
├── utils/                   # 工具类目录
│   ├── Database.php         # 数据库连接工具
│   └── Response.php         # 统一响应工具
├── logs/                    # 日志目录（自动创建）
├── .env.example             # 环境变量示例
├── index.php                # API 入口文件
├── nginx.htaccess           # Nginx 配置示例
└── README.md                # 项目说明文档
```

## 技术栈

- **语言**: PHP 8.0+
- **数据库**: MySQL 5.7+ / MariaDB 10.2+
- **认证**: JWT Token
- **数据库连接**: PDO（参数化查询防SQL注入）

## 安装与配置

### 环境要求

- PHP 8.0 或更高版本
- MySQL 5.7+ 或 MariaDB 10.2+
- 启用 PHP 扩展：`pdo_mysql`, `json`, `session`

### 安装步骤

1. **克隆项目**
```bash
git clone <repository-url>
cd backend
```

2. **创建环境配置文件**
```bash
cp .env.example .env
```

3. **配置数据库连接**

编辑 `.env` 文件，设置数据库连接信息：
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=prompt_manager
DB_USER=root
DB_PASSWORD=your_password
```

4. **初始化数据库**

执行数据库初始化脚本：
```bash
php scripts/init_database.php
php scripts/admin_database_migration.php
```

5. **配置 Web 服务器**

**Nginx 配置示例：**
```nginx
server {
    listen 80;
    server_name prompt_api.dangdang.site;
    root /path/to/backend;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

**Apache 配置示例（.htaccess）：**
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?$1 [L,QSA]
```

## 统一响应格式

所有 API 接口返回统一的 JSON 格式：

### 成功响应
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {}
}
```

### 错误响应
```json
{
    "success": false,
    "code": 400,
    "message": "错误描述",
    "data": null
}
```

### 分页响应
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "list": [],
        "total": 100,
        "page": 1,
        "pageSize": 20
    }
}
```

---

## API 接口文档

### 1. 认证接口

#### 1.1 获取验证码
- **接口路径**: `GET /captcha`
- **请求方法**: GET
- **描述**: 获取登录验证码图片
- **无需认证**

**响应**:
- 返回 PNG 图片格式
- 验证码存储在 Session 中，有效期为一次会话

---

#### 1.2 管理员登录
- **接口路径**: `POST /login`
- **请求方法**: POST
- **描述**: 管理员登录获取 Token
- **无需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| username | string | 是 | 用户名 |
| password | string | 是 | 密码 |
| captcha | string | 是 | 验证码 |

**请求示例**:
```json
{
    "username": "admin",
    "password": "password123",
    "captcha": "Abc1"
}
```

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "登录成功",
    "data": {
        "user": {
            "id": "1",
            "username": "admin",
            "email": "admin@example.com",
            "role": "admin"
        },
        "tokens": {
            "access_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
            "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
            "token_type": "Bearer",
            "expires_in": 7200
        }
    }
}
```

**错误响应**:
| 错误码 | 描述 |
|--------|------|
| 401 | 用户名或密码错误 |
| 403 | 账户已被禁用 |
| 422 | 用户名、密码和验证码不能为空 |
| 423 | 账户已被锁定，请稍后再试 |

---

#### 1.3 管理员登出
- **接口路径**: `POST /logout`
- **请求方法**: POST
- **描述**: 管理员登出
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "登出成功",
    "data": null
}
```

---

#### 1.4 刷新 Token
- **接口路径**: `POST /refresh`
- **请求方法**: POST
- **描述**: 使用刷新令牌获取新的访问令牌
- **无需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| refresh_token | string | 是 | 刷新令牌 |

**请求示例**:
```json
{
    "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
}
```

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "令牌刷新成功",
    "data": {
        "access_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
        "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
        "token_type": "Bearer",
        "expires_in": 7200
    }
}
```

**错误响应**:
| 错误码 | 描述 |
|--------|------|
| 401 | 无效的刷新令牌 |
| 422 | 刷新令牌不能为空 |

---

#### 1.5 获取当前用户信息
- **接口路径**: `GET /admin/profile`
- **请求方法**: GET
- **描述**: 获取当前登录管理员信息
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "id": "1",
        "username": "admin",
        "email": "admin@example.com",
        "role": "admin",
        "last_login_at": "2024-01-15 10:30:00",
        "last_login_ip": "192.168.1.1"
    }
}
```

---

### 2. 仪表盘接口

#### 2.1 获取统计数据
- **接口路径**: `GET /dashboard/stats`
- **请求方法**: GET
- **描述**: 获取系统统计概览
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "promptCount": 150,
        "categoryCount": 15,
        "tagCount": 45,
        "favoriteCount": 89
    }
}
```

---

#### 2.2 获取分类统计
- **接口路径**: `GET /dashboard/category-stats`
- **请求方法**: GET
- **描述**: 获取各分类下提示词数量统计
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": [
        {
            "id": "1",
            "name": "写作助手",
            "prompt_count": 30
        },
        {
            "id": "2",
            "name": "代码生成",
            "prompt_count": 25
        }
    ]
}
```

---

#### 2.3 获取标签统计
- **接口路径**: `GET /dashboard/tag-stats`
- **请求方法**: GET
- **描述**: 获取标签使用频率 TOP 10
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": [
        {
            "tag": "AI",
            "count": 50
        },
        {
            "tag": "写作",
            "count": 35
        }
    ]
}
```

---

#### 2.4 获取每日统计
- **接口路径**: `GET /dashboard/daily-stats`
- **请求方法**: GET
- **描述**: 获取今日和本周的提示词创建统计
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "today": [
            {"hour": 9, "count": 5},
            {"hour": 10, "count": 8}
        ],
        "week": [
            {"day_of_week": 1, "count": 20},
            {"day_of_week": 2, "count": 15}
        ]
    }
}
```

---

### 3. 提示词接口

#### 3.1 获取提示词列表
- **接口路径**: `GET /prompts`
- **请求方法**: GET
- **描述**: 获取提示词列表（支持分页和筛选）
- **无需认证**

**查询参数**:
| 参数名 | 类型 | 必填 | 默认值 | 说明 |
|--------|------|------|--------|------|
| page | int | 否 | 1 | 页码 |
| pageSize | int | 否 | 20 | 每页条数（最大100） |
| category_id | string | 否 | - | 分类ID筛选 |
| search | string | 否 | - | 关键词搜索 |
| favorites | int | 否 | - | 是否收藏（1是） |
| tag | string | 否 | - | 标签筛选 |
| is_hidden | int | 否 | - | 是否隐藏（0/1） |
| start_date | string | 否 | - | 开始日期（YYYY-MM-DD） |
| end_date | string | 否 | - | 结束日期（YYYY-MM-DD） |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "list": [
            {
                "id": "1",
                "title": "文章润色助手",
                "content": "请帮我润色以下文章...",
                "category_id": "1",
                "tags": ["写作", "AI"],
                "is_favorite": 0,
                "rating": 5,
                "is_hidden": 0,
                "created_at": "2024-01-15 10:30:00",
                "updated_at": "2024-01-15 10:30:00"
            }
        ],
        "total": 150,
        "page": 1,
        "pageSize": 20
    }
}
```

---

#### 3.2 获取单个提示词
- **接口路径**: `GET /prompts/{id}`
- **请求方法**: GET
- **描述**: 获取单个提示词详情
- **无需认证**

**路径参数**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| id | string | 是 | 提示词ID |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "id": "1",
        "title": "文章润色助手",
        "content": "请帮我润色以下文章...",
        "category_id": "1",
        "tags": ["写作", "AI"],
        "is_favorite": 0,
        "rating": 5,
        "is_hidden": 0,
        "created_at": "2024-01-15 10:30:00",
        "updated_at": "2024-01-15 10:30:00"
    }
}
```

**错误响应**:
| 错误码 | 描述 |
|--------|------|
| 404 | 提示词不存在 |
| 410 | 该提示词已被删除 |

---

#### 3.3 创建提示词
- **接口路径**: `POST /prompts`
- **请求方法**: POST
- **描述**: 创建新提示词
- **需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| title | string | 是 | 提示词标题 |
| content | string | 是 | 提示词内容 |
| category_id | string | 否 | 分类ID |
| tags | array | 否 | 标签数组 |
| is_favorite | int | 否 | 是否收藏（0/1） |
| rating | int | 否 | 评分（0-5） |

**请求示例**:
```json
{
    "title": "代码优化助手",
    "content": "请帮我优化以下代码...",
    "category_id": "2",
    "tags": ["代码", "优化"],
    "is_favorite": 0,
    "rating": 4
}
```

**成功响应** (201):
```json
{
    "success": true,
    "code": 201,
    "message": "提示词创建成功",
    "data": {
        "id": "2"
    }
}
```

**错误响应**:
| 错误码 | 描述 |
|--------|------|
| 422 | 标题不能为空 / 内容不能为空 |

---

#### 3.4 更新提示词
- **接口路径**: `PUT /prompts/{id}`
- **请求方法**: PUT
- **描述**: 更新提示词信息
- **需认证**

**路径参数**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| id | string | 是 | 提示词ID |

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| title | string | 否 | 提示词标题 |
| content | string | 否 | 提示词内容 |
| category_id | string | 否 | 分类ID |
| tags | array | 否 | 标签数组 |
| is_favorite | int | 否 | 是否收藏（0/1） |
| rating | int | 否 | 评分（0-5） |
| restore | boolean | 否 | 是否恢复（从回收站恢复） |
| toggle_favorite | boolean | 否 | 是否切换收藏状态 |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "提示词更新成功",
    "data": {
        "id": "1",
        "title": "更新后的标题",
        "content": "更新后的内容...",
        "tags": ["更新后的标签"]
    }
}
```

---

#### 3.5 删除提示词（软删除）
- **接口路径**: `DELETE /prompts/{id}`
- **请求方法**: DELETE
- **描述**: 将提示词移至回收站
- **需认证**

**路径参数**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| id | string | 是 | 提示词ID |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "提示词已移至回收站",
    "data": null
}
```

**错误响应**:
| 错误码 | 描述 |
|--------|------|
| 404 | 提示词不存在 |
| 410 | 该提示词已被删除 |

---

#### 3.6 批量删除提示词
- **接口路径**: `POST /prompts/batch-delete`
- **请求方法**: POST
- **描述**: 批量删除提示词（软删除）
- **需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| ids | array | 是 | 提示词ID数组 |

**请求示例**:
```json
{
    "ids": ["1", "2", "3"]
}
```

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "成功删除 3 条提示词",
    "data": {
        "deleted": 3
    }
}
```

---

#### 3.7 批量隐藏/显示提示词
- **接口路径**: `POST /prompts/batch-toggle`
- **请求方法**: POST
- **描述**: 批量隐藏或显示提示词
- **需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| ids | array | 是 | 提示词ID数组 |
| action | string | 是 | 操作类型（hide/show） |

**请求示例**:
```json
{
    "ids": ["1", "2", "3"],
    "action": "hide"
}
```

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "隐藏成功",
    "data": {
        "count": 3
    }
}
```

---

#### 3.8 获取回收站列表
- **接口路径**: `GET /prompts/trash` 或 `GET /prompts/deleted`
- **请求方法**: GET
- **描述**: 获取已删除的提示词列表
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": [
        {
            "id": "1",
            "title": "已删除的提示词",
            "content": "...",
            "deleted_at": "2024-01-15 10:30:00"
        }
    ]
}
```

---

#### 3.9 恢复提示词
- **接口路径**: `PUT /prompts/trash/{id}`
- **请求方法**: PUT
- **描述**: 从回收站恢复提示词
- **需认证**

**路径参数**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| id | string | 是 | 提示词ID |

**请求体**:
```json
{
    "action": "restore"
}
```

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "提示词已恢复",
    "data": {
        "id": "1",
        "title": "恢复的提示词",
        "content": "..."
    }
}
```

---

#### 3.10 永久删除提示词
- **接口路径**: `DELETE /prompts/trash/{id}`
- **请求方法**: DELETE
- **描述**: 从回收站永久删除提示词（不可恢复）
- **需认证**

**路径参数**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| id | string | 是 | 提示词ID |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "提示词已永久删除",
    "data": null
}
```

---

#### 3.11 获取提示词历史记录
- **接口路径**: `GET /prompts/{id}/history`
- **请求方法**: GET
- **描述**: 获取提示词的修改历史记录
- **需认证**

**路径参数**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| id | string | 是 | 提示词ID |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": [
        {
            "id": "1",
            "prompt_id": "1",
            "title": "历史版本标题",
            "content": "历史版本内容...",
            "tags": ["标签"],
            "change_type": "初始创建",
            "created_at": "2024-01-15 10:30:00"
        }
    ]
}
```

---

### 4. 分类接口

#### 4.1 获取分类列表（公开）
- **接口路径**: `GET /categories`
- **请求方法**: GET
- **描述**: 获取所有分类列表（公开访问）
- **无需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": [
        {
            "id": "1",
            "name": "写作助手",
            "description": "写作相关提示词",
            "created_at": "2024-01-15 10:30:00"
        }
    ]
}
```

---

#### 4.2 获取单个分类（公开）
- **接口路径**: `GET /categories/{id}`
- **请求方法**: GET
- **描述**: 获取单个分类详情（公开访问）
- **无需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "id": "1",
        "name": "写作助手",
        "description": "写作相关提示词",
        "created_at": "2024-01-15 10:30:00"
    }
}
```

---

#### 4.3 创建分类（管理）
- **接口路径**: `POST /admin/categories`
- **请求方法**: POST
- **描述**: 创建新分类
- **需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| name | string | 是 | 分类名称（2-20字符） |
| description | string | 否 | 分类描述 |

**成功响应** (201):
```json
{
    "success": true,
    "code": 201,
    "message": "分类创建成功",
    "data": {
        "id": "1",
        "name": "新分类",
        "description": "分类描述"
    }
}
```

---

#### 4.4 更新分类
- **接口路径**: `PUT /admin/categories/{id}`
- **请求方法**: PUT
- **描述**: 更新分类信息
- **需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| name | string | 否 | 分类名称（2-20字符） |
| description | string | 否 | 分类描述 |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "分类更新成功",
    "data": {
        "id": "1",
        "name": "更新后的分类",
        "description": "更新后的描述"
    }
}
```

---

#### 4.5 删除分类
- **接口路径**: `DELETE /admin/categories/{id}`
- **请求方法**: DELETE
- **描述**: 删除分类（需先清空分类下的提示词）
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "分类删除成功",
    "data": null
}
```

**错误响应**:
| 错误码 | 描述 |
|--------|------|
| 400 | 该分类下有提示词，请先迁移或删除 |
| 404 | 分类不存在 |

---

### 5. 标签接口

#### 5.1 获取标签列表
- **接口路径**: `GET /admin/tags`
- **请求方法**: GET
- **描述**: 获取所有标签及使用频率
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": [
        {
            "name": "AI",
            "count": 50
        },
        {
            "name": "写作",
            "count": 35
        }
    ]
}
```

---

#### 5.2 获取标签详情
- **接口路径**: `GET /admin/tags/{tagName}`
- **请求方法**: GET
- **描述**: 获取单个标签的使用统计
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "name": "AI",
        "count": 50
    }
}
```

---

#### 5.3 更新标签（重命名）
- **接口路径**: `PUT /admin/tags/{oldTagName}`
- **请求方法**: PUT
- **描述**: 重命名标签（会更新所有使用该标签的提示词）
- **需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| name | string | 是 | 新标签名称 |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "已更新 15 条提示词中的标签",
    "data": {
        "count": 15
    }
}
```

---

#### 5.4 删除标签
- **接口路径**: `DELETE /admin/tags/{tagName}`
- **请求方法**: DELETE
- **描述**: 删除标签（会从所有提示词中移除该标签）
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "已从 15 条提示词中移除该标签",
    "data": {
        "count": 15
    }
}
```

---

### 6. 会员接口

#### 6.1 获取会员列表
- **接口路径**: `GET /admin/members`
- **请求方法**: GET
- **描述**: 获取会员列表（支持分页）
- **需认证**

**查询参数**:
| 参数名 | 类型 | 必填 | 默认值 | 说明 |
|--------|------|------|--------|------|
| page | int | 否 | 1 | 页码 |
| pageSize | int | 否 | 20 | 每页条数（最大100） |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "list": [
            {
                "id": "1",
                "username": "user1",
                "email": "user1@example.com",
                "status": 1,
                "last_login_at": "2024-01-15 10:30:00",
                "last_login_ip": "192.168.1.1",
                "created_at": "2024-01-01 00:00:00"
            }
        ],
        "pagination": {
            "total": 100,
            "page": 1,
            "pageSize": 20,
            "totalPages": 5
        }
    }
}
```

---

#### 6.2 获取会员详情
- **接口路径**: `GET /admin/members/{id}`
- **请求方法**: GET
- **描述**: 获取单个会员详情
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "id": "1",
        "username": "user1",
        "email": "user1@example.com",
        "status": 1,
        "last_login_at": "2024-01-15 10:30:00",
        "last_login_ip": "192.168.1.1",
        "favorite_count": 10,
        "created_at": "2024-01-01 00:00:00"
    }
}
```

---

#### 6.3 更新会员信息
- **接口路径**: `PUT /admin/members/{id}`
- **请求方法**: PUT
- **描述**: 更新会员信息
- **需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| username | string | 否 | 用户名 |
| email | string | 否 | 邮箱 |
| status | int | 否 | 状态（0禁用/1启用） |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "会员信息更新成功",
    "data": {
        "id": "1",
        "username": "updated_user",
        "email": "updated@example.com",
        "status": 1
    }
}
```

---

### 7. 收藏接口

#### 7.1 获取收藏列表
- **接口路径**: `GET /admin/favorites`
- **请求方法**: GET
- **描述**: 获取收藏列表（支持筛选和分页）
- **需认证**

**查询参数**:
| 参数名 | 类型 | 必填 | 默认值 | 说明 |
|--------|------|------|--------|------|
| page | int | 否 | 1 | 页码 |
| pageSize | int | 否 | 20 | 每页条数 |
| member_id | string | 否 | - | 会员ID筛选 |
| prompt_id | string | 否 | - | 提示词ID筛选 |
| start_date | string | 否 | - | 开始日期 |
| end_date | string | 否 | - | 结束日期 |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "list": [
            {
                "id": "1",
                "member_id": "1",
                "member_name": "user1",
                "prompt_id": "1",
                "prompt_title": "文章润色助手",
                "created_at": "2024-01-15 10:30:00"
            }
        ],
        "pagination": {
            "total": 50,
            "page": 1,
            "pageSize": 20,
            "totalPages": 3
        }
    }
}
```

---

#### 7.2 删除收藏
- **接口路径**: `DELETE /admin/favorites/{id}`
- **请求方法**: DELETE
- **描述**: 删除收藏记录
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "收藏删除成功",
    "data": null
}
```

---

### 8. 日志接口

#### 8.1 获取访问日志
- **接口路径**: `GET /logs/access`
- **请求方法**: GET
- **描述**: 获取用户访问日志（支持筛选和分页）
- **需认证**

**查询参数**:
| 参数名 | 类型 | 必填 | 默认值 | 说明 |
|--------|------|------|--------|------|
| page | int | 否 | 1 | 页码 |
| pageSize | int | 否 | 20 | 每页条数 |
| member_id | string | 否 | - | 会员ID筛选 |
| start_date | string | 否 | - | 开始日期 |
| end_date | string | 否 | - | 结束日期 |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "list": [
            {
                "id": "1",
                "member_id": "1",
                "member_name": "user1",
                "page_path": "/prompts/1",
                "prompt_id": "1",
                "stay_duration": 120,
                "ip_address": "192.168.1.1",
                "created_at": "2024-01-15 10:30:00"
            }
        ],
        "pagination": {
            "total": 100,
            "page": 1,
            "pageSize": 20,
            "totalPages": 5
        }
    }
}
```

---

#### 8.2 获取提示词热度统计
- **接口路径**: `GET /logs/prompt-stats`
- **请求方法**: GET
- **描述**: 获取提示词访问热度统计
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "top_prompts": [
            {
                "prompt_id": "1",
                "title": "文章润色助手",
                "total_views": 500,
                "unique_viewers": 150
            }
        ],
        "trend": [
            {"date": "2024-01-01", "count": 50},
            {"date": "2024-01-02", "count": 60}
        ]
    }
}
```

---

#### 8.3 记录访问日志
- **接口路径**: `POST /logs/record`
- **请求方法**: POST
- **描述**: 前端调用记录页面访问日志
- **无需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| page_path | string | 是 | 页面路径 |
| member_id | string | 否 | 会员ID |
| prompt_id | string | 否 | 提示词ID |
| stay_duration | int | 否 | 停留时长（秒） |

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "访问记录成功",
    "data": {
        "id": "1"
    }
}
```

---

### 9. 配置接口

#### 9.1 获取配置列表
- **接口路径**: `GET /configs`
- **请求方法**: GET
- **描述**: 获取系统配置列表
- **无需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "api_key": "...",
        "api_url": "https://api.example.com",
        "max_prompt_length": 50000
    }
}
```

---

#### 9.2 更新配置
- **接口路径**: `PUT /configs`
- **请求方法**: PUT
- **描述**: 更新系统配置
- **需认证**

**请求体**:
```json
{
    "api_key": "new-api-key",
    "api_url": "https://new-api.example.com"
}
```

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "配置更新成功",
    "data": null
}
```

---

### 10. 数据导入导出接口

#### 10.1 导出数据
- **接口路径**: `POST /data`
- **请求方法**: POST
- **描述**: 导出所有提示词和分类数据
- **需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "数据导出成功",
    "data": {
        "categories": [...],
        "prompts": [...],
        "exported_at": "2024-01-15 10:30:00",
        "version": "1.0"
    }
}
```

---

#### 10.2 批量导入提示词
- **接口路径**: `PUT /data`
- **请求方法**: PUT
- **描述**: 批量导入提示词（按空白行分隔）
- **需认证**

**请求体**:
| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| content | string | 是 | 提示词内容（多条用空行分隔） |
| category_id | string | 否 | 分类ID |
| tags | array | 否 | 标签数组（默认 ["待分类", "导入"]） |

**请求示例**:
```json
{
    "content": "提示词1内容\n\n提示词2内容\n\n提示词3内容",
    "category_id": "1",
    "tags": ["批量导入", "待审核"]
}
```

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "导入完成",
    "data": {
        "total": 3,
        "success": 3,
        "failed": 0,
        "fail_messages": []
    }
}
```

---

### 11. 健康检查

#### 11.1 健康检查
- **接口路径**: `GET /health`
- **请求方法**: GET
- **描述**: 服务健康检查
- **无需认证**

**成功响应** (200):
```json
{
    "success": true,
    "code": 200,
    "message": "服务正常运行",
    "data": {
        "status": "ok",
        "timestamp": 1705317000,
        "php_version": "8.0.20"
    }
}
```

---

## 认证说明

### JWT Token 使用方式

所有需要认证的接口，请求头需携带 `Authorization`：

```
Authorization: Bearer <access_token>
```

### Token 有效期
- **Access Token**: 2小时
- **Refresh Token**: 7天

### 认证失败响应

当 Token 无效或过期时，返回：
```json
{
    "success": false,
    "code": 401,
    "message": "无效或已过期的令牌",
    "data": null
}
```

---

## 错误码说明

| 错误码 | HTTP状态码 | 描述 |
|--------|-----------|------|
| 200 | 200 | 操作成功 |
| 201 | 201 | 创建成功 |
| 400 | 400 | 请求参数错误 |
| 401 | 401 | 未授权（Token无效或过期） |
| 403 | 403 | 禁止访问（账户禁用等） |
| 404 | 404 | 资源不存在 |
| 405 | 405 | 不支持的请求方法 |
| 410 | 410 | 资源已删除（Gone） |
| 422 | 422 | 参数验证失败 |
| 423 | 423 | 账户锁定 |
| 500 | 500 | 服务器内部错误 |

---

## 安全特性

1. **SQL 注入防护**: 使用 PDO 参数化查询，所有 SQL 语句均使用预编译绑定
2. **密码安全**: 使用 bcrypt 算法加密存储密码
3. **JWT 认证**: 使用 HS256 算法签名 Token
4. **XSS 防护**: 对用户输入进行适当过滤和转义
5. **验证码**: 登录时需要验证码防止暴力破解
6. **账户锁定**: 连续5次登录失败自动锁定账户10分钟
7. **CORS 配置**: 支持跨域请求，配置允许的来源和方法

---

## 日志记录

系统自动记录以下日志：

1. **API 访问日志**: `logs/api_access_YYYY-MM-DD.log`
   - 记录所有 API 请求的时间、方法和路径

2. **API 错误日志**: `logs/api_errors.log`
   - 记录致命错误和异常信息

3. **错误详情日志**: `logs/api_error_YYYY-MM-DD.log`
   - 记录详细的错误堆栈信息

---

## 部署建议

### 生产环境配置

1. **设置环境变量**: 在 `.env` 中配置数据库连接信息
2. **修改 JWT 密钥**: 在 `middleware/AuthMiddleware.php` 中修改 `$secretKey`
3. **配置 HTTPS**: 生产环境必须使用 HTTPS
4. **配置 Nginx**: 参考 `nginx.htaccess` 配置
5. **设置文件权限**: 
   - `logs/` 目录需要写权限
   - 配置文件禁止直接访问

### 性能优化

1. **开启 PHP OPcache**: 提升 PHP 执行性能
2. **数据库索引**: 为常用查询字段创建索引
3. **连接池**: 考虑使用数据库连接池
4. **缓存策略**: 对频繁访问的静态数据进行缓存

---

## 开发命令

```bash
# 初始化数据库
php scripts/init_database.php

# 迁移管理员表
php scripts/admin_database_migration.php

# 导入提示词（需要修改脚本中的数据源）
php scripts/import_prompts.php

# 添加软删除字段
php scripts/add_soft_delete_field.php
```

---

## 版本历史

| 版本 | 日期 | 更新内容 |
|------|------|----------|
| 1.0 | 2024-01-15 | 初始版本