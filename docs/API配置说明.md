# API 配置说明

## 数据库配置

### 1. 修改数据库连接配置

编辑 `api/config/database.php` 文件：

```php
return [
    // 数据库主机地址
    'host' => getenv('DB_HOST') ?: 'localhost',
    
    // 数据库端口
    'port' => getenv('DB_PORT') ?: 3306,
    
    // 数据库名称
    'database' => getenv('DB_NAME') ?: 'prompt_manager',
    
    // 数据库用户名
    'username' => getenv('DB_USER') ?: 'root',
    
    // 数据库密码
    'password' => getenv('DB_PASSWORD') ?: '',
    
    // 字符集
    'charset' => 'utf8mb4',
];
```

### 2. 使用环境变量（推荐）

可以通过设置环境变量来配置数据库连接：

```bash
# Windows PowerShell
$env:DB_HOST = "localhost"
$env:DB_PORT = "3306"
$env:DB_NAME = "prompt_manager"
$env:DB_USER = "root"
$env:DB_PASSWORD = "your_password"

# Linux/macOS
export DB_HOST="localhost"
export DB_PORT="3306"
export DB_NAME="prompt_manager"
export DB_USER="root"
export DB_PASSWORD="your_password"
```

## 数据库初始化

### 1. 运行初始化脚本

确保 MySQL 服务正在运行，然后执行：

```bash
php api/scripts/init_database.php
```

这将自动创建：
- `prompt_manager` 数据库
- `categories` 表（分类表）
- `prompts` 表（提示词表）
- `prompt_history` 表（历史记录表）
- `api_configs` 表（API配置表）
- 默认分类数据
- 默认API配置

### 2. 验证初始化

脚本运行成功后会显示：

```
✓ 数据库连接成功
✓ 数据库 'prompt_manager' 已创建或已存在
✓ 已选择数据库 'prompt_manager'
✓ 分类表 'categories' 已创建
✓ 提示词表 'prompts' 已创建
✓ 历史记录表 'prompt_history' 已创建
✓ API配置表 'api_configs' 已创建
✓ 默认数据插入完成

========================================
✓ 数据库初始化完成！
========================================

数据库信息:
  - 数据库名: prompt_manager
  - 表数量: 4
```

## 启动 API 服务器

### 开发环境

```bash
cd api
php -S localhost:8000
```

API 将运行在 http://localhost:8000

### 生产环境

建议使用 Nginx 或 Apache 配置：

#### Nginx 配置示例

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/your/project;
    index index.php;

    location /api {
        try_files $uri $uri/ /api/index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## API 接口列表

### 基础信息

- **Base URL**: `http://localhost:8000/api`
- **Content-Type**: `application/json`
- **编码**: UTF-8

### 分类接口

| 方法 | 路径 | 描述 |
|------|------|------|
| GET | `/categories` | 获取所有分类 |
| GET | `/categories/{id}` | 获取单个分类 |
| POST | `/categories` | 创建分类 |
| PUT | `/categories/{id}` | 更新分类 |
| DELETE | `/categories/{id}` | 删除分类 |

### 提示词接口

| 方法 | 路径 | 描述 |
|------|------|------|
| GET | `/prompts` | 获取提示词列表 |
| GET | `/prompts/{id}` | 获取单个提示词 |
| POST | `/prompts` | 创建提示词 |
| PUT | `/prompts/{id}` | 更新提示词 |
| DELETE | `/prompts/{id}` | 删除提示词 |
| PUT | `/prompts/{id}` | 切换收藏状态 |

### 历史记录接口

| 方法 | 路径 | 描述 |
|------|------|------|
| GET | `/prompts/{id}/history` | 获取历史记录列表 |
| GET | `/prompts/{id}/history/{history_id}` | 获取历史记录详情 |

### 配置接口

| 方法 | 路径 | 描述 |
|------|------|------|
| GET | `/configs` | 获取所有配置 |
| PUT | `/configs` | 更新配置 |

### 数据管理接口

| 方法 | 路径 | 描述 |
|------|------|------|
| POST | `/data` | 导出所有数据 |

## 错误处理

### 响应格式

成功响应：
```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {}
}
```

错误响应：
```json
{
  "success": false,
  "code": 400,
  "message": "错误信息",
  "data": null
}
```

### HTTP 状态码

| 状态码 | 说明 |
|--------|------|
| 200 | 成功 |
| 201 | 创建成功 |
| 400 | 请求参数错误 |
| 404 | 资源不存在 |
| 405 | 不支持该请求方法 |
| 422 | 参数验证失败 |
| 500 | 服务器内部错误 |

## 安全建议

1. **数据库安全**
   - 使用强密码
   - 限制数据库用户权限
   - 定期备份数据

2. **API 安全**
   - 生产环境添加身份验证
   - 使用 HTTPS
   - 限制 IP 访问
   - 添加请求频率限制

3. **输入验证**
   - 所有输入都经过验证和过滤
   - 使用参数化查询防止 SQL 注入
