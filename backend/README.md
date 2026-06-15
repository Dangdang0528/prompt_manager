# Prompt Manager Backend

PHP 后端 API 服务，为提示词管理器提供完整的数据接口和后台管理功能。

## 功能特性

- ✅ 管理员认证（JWT Token）
- ✅ 仪表盘统计数据
- ✅ 提示词 CRUD（支持批量操作、隐藏/显示、软删除）
- ✅ 分类管理（CRUD + 关联检查）
- ✅ 标签管理（CRUD + 使用频率统计）
- ✅ 会员管理（列表 + 编辑）
- ✅ 收藏管理（列表 + 删除）
- ✅ 访问日志记录与查询
- ✅ 提示词热度分析
- ✅ 数据导入导出
- ✅ RESTful API 设计

## 技术栈

- PHP 8.0+
- MySQL 5.7+
- PDO（参数化查询）
- JWT Token 认证

## 项目结构

```
backend/
├── config/              # 配置文件
│   └── database.php     # 数据库配置
├── controllers/         # 控制器
│   ├── AuthController.php          # 管理员认证接口
│   ├── DashboardController.php     # 仪表盘统计接口
│   ├── CategoryAdminController.php # 分类管理接口
│   ├── TagController.php           # 标签管理接口
│   ├── MemberController.php        # 会员管理接口
│   ├── FavoriteController.php      # 收藏管理接口
│   └── LogController.php           # 访问日志接口
├── middleware/          # 中间件
│   └── AuthMiddleware.php          # JWT 认证中间件
├── models/              # 数据模型
│   ├── BaseModel.php               # 基础模型
│   ├── AdminUserModel.php          # 管理员用户模型
│   ├── PromptModel.php             # 提示词模型
│   ├── CategoryModel.php           # 分类模型
│   ├── PromptHistoryModel.php      # 历史记录模型
│   └── ApiConfigModel.php          # API 配置模型
├── scripts/             # 脚本
│   ├── init_database.php           # 初始化数据库
│   ├── admin_database_migration.php# 后台管理数据库迁移
│   ├── import_prompts.php          # 导入提示词
│   └── add_soft_delete_field.php   # 添加软删除字段
├── utils/               # 工具类
│   ├── Database.php                # 数据库连接
│   └── Response.php                # 统一响应
├── logs/                # 日志目录（自动创建）
├── index.php            # API 入口
├── .env.example         # 环境变量示例
└── nginx.htaccess       # Nginx 配置示例
```

## 快速开始

### 安装部署

1. 配置 Web 服务器（Apache/Nginx）指向本目录
2. 创建 MySQL 数据库
3. 复制 `.env.example` 为 `.env`，修改数据库配置
4. 运行 `scripts/init_database.php` 初始化基础数据库表
5. 运行 `scripts/admin_database_migration.php` 初始化后台管理相关表

### 配置示例

```env
# .env 文件示例
DB_HOST=localhost
DB_PORT=3306
DB_NAME=prompt_manager
DB_USER=root
DB_PASSWORD=your_password
```

### 数据库初始化

访问以下 URL 执行初始化脚本：
- `http://your-domain/scripts/init_database.php` - 创建基础表
- `http://your-domain/scripts/admin_database_migration.php` - 创建后台管理表

## API 接口

### 认证接口

| 方法 | 路径 | 说明 |
|------|------|------|
| POST | `/admin/login` | 管理员登录 |
| POST | `/admin/logout` | 登出 |
| GET | `/admin/profile` | 获取用户信息 |
| POST | `/admin/refresh` | 刷新 Token |
| GET | `/admin/captcha` | 获取验证码 |

### 仪表盘接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/dashboard/stats` | 获取统计数据（提示词总数、分类总数、标签总数、收藏总数） |
| GET | `/dashboard/category-stats` | 分类统计（各分类下提示词数量） |
| GET | `/dashboard/tag-stats` | 标签统计（使用频率 TOP 10） |
| GET | `/dashboard/daily-stats` | 每日统计（今日按小时、本周按星期） |

### 提示词管理接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/prompts` | 获取提示词列表（支持分类、搜索、标签筛选） |
| POST | `/prompts` | 创建提示词 |
| GET | `/prompts/{id}` | 获取提示词详情 |
| PUT | `/prompts/{id}` | 更新提示词 |
| DELETE | `/prompts/{id}` | 删除提示词（软删除，移至回收站） |
| GET | `/prompts/trash` | 获取回收站列表 |
| PUT | `/prompts/trash/{id}` | 恢复提示词 |
| DELETE | `/prompts/trash/{id}` | 永久删除提示词 |
| PUT | `/prompts/{id}/toggle-hidden` | 切换隐藏状态 |
| POST | `/prompts/batch-delete` | 批量删除 |
| POST | `/prompts/batch-toggle` | 批量隐藏/显示 |
| GET | `/prompts/{id}/history` | 获取提示词历史版本 |

### 分类管理接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/admin/categories` | 获取分类列表（含提示词数量） |
| POST | `/admin/categories` | 创建分类 |
| GET | `/admin/categories/{id}` | 获取分类详情 |
| PUT | `/admin/categories/{id}` | 更新分类 |
| DELETE | `/admin/categories/{id}` | 删除分类（需检查关联） |

### 标签管理接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/admin/tags` | 获取标签列表（含使用频率） |
| POST | `/admin/tags` | 创建标签 |
| PUT | `/admin/tags/{name}` | 重命名标签 |
| DELETE | `/admin/tags/{name}` | 删除标签 |

### 会员管理接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/admin/members` | 获取会员列表（分页） |
| GET | `/admin/members/{id}` | 获取会员详情（含收藏数量） |
| PUT | `/admin/members/{id}` | 更新会员信息 |

### 收藏管理接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/admin/favorites` | 获取收藏列表（支持会员ID、提示词ID筛选） |
| DELETE | `/admin/favorites/{id}` | 删除收藏 |

### 访问日志接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/admin/logs/access` | 获取访问日志（分页、日期筛选） |
| GET | `/admin/logs/prompt-stats` | 提示词热度统计（TOP 10 + 趋势） |
| POST | `/admin/logs/record` | 记录访问（前端调用） |

### 数据导入导出接口

| 方法 | 路径 | 说明 |
|------|------|------|
| POST | `/data` | 导出所有数据（分类 + 提示词） |
| PUT | `/data` | 批量导入提示词 |

### 健康检查

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/health` | 服务健康检查 |

## 数据库表结构

### 核心表

| 表名 | 说明 |
|------|------|
| `prompts` | 提示词表（含软删除字段 is_delete、隐藏字段 is_hidden） |
| `categories` | 分类表 |
| `prompt_history` | 提示词历史记录表 |
| `api_configs` | API 配置表 |

### 后台管理表

| 表名 | 说明 |
|------|------|
| `admin_users` | 管理员用户表 |
| `members` | 会员表 |
| `favorites` | 收藏表 |
| `access_logs` | 访问日志表 |
| `prompt_views` | 提示词浏览统计表 |

### 关键字段说明

**prompts 表**：
- `is_delete`: 软删除标记（0=正常，1=已删除）
- `is_hidden`: 隐藏标记（0=显示，1=隐藏）
- `tags`: JSON 格式存储的标签数组
- `category_id`: 分类ID（可为空）

**admin_users 表**：
- `login_attempts`: 登录失败次数
- `locked_until`: 账户锁定截止时间
- `status`: 账户状态（0=禁用，1=启用）

## 认证机制

- 使用 JWT Token 进行身份验证
- Access Token 有效期：2小时
- Refresh Token 有效期：7天
- Token 过期自动刷新机制
- 连续登录失败5次锁定账户10分钟

## 安全特性

- ✅ 参数化查询防止 SQL 注入
- ✅ 密码使用 bcrypt 加密存储
- ✅ Token 认证保护所有管理接口
- ✅ XSS 防护（strip_tags）
- ✅ 敏感操作日志记录
- ✅ CORS 跨域支持
- ✅ 验证码防暴力破解

## API 响应格式

### 成功响应

```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": { ... }
}
```

### 错误响应

```json
{
  "success": false,
  "code": 401,
  "message": "未授权访问"
}
```

## 开发说明

### 新增控制器规范

1. 控制器文件放在 `controllers/` 目录
2. 使用 `AuthMiddleware::authenticate()` 保护需要认证的接口
3. 使用 `Response::success()` 和 `Response::error()` 返回统一响应格式

### 模型开发规范

1. 模型文件放在 `models/` 目录
2. 继承 `BaseModel`
3. 使用 `$this->db` 进行数据库操作
4. 始终使用参数化查询

### 路由注册

在 `index.php` 中的路由处理部分添加新的资源路由，并创建对应的处理函数。

## 部署建议

### Nginx 配置示例

```nginx
server {
    listen 80;
    server_name prompt_api.dangdang.site;
    root /var/www/prompt_manager/backend;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\.env {
        deny all;
    }
    
    location /logs {
        deny all;
    }
}
```

## 许可证

MIT License