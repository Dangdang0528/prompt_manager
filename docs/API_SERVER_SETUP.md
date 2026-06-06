# API 服务器启动指南

## 🚀 快速启动

### 方案 1: 从 api 目录启动（推荐）

```bash
cd api
php -S localhost:8001
```

这样访问时：
- API URL: http://localhost:8001/api/...
- 注意：需要访问 `http://localhost:8001/api/index.php` 或者重写路由

### 方案 2: 从项目根目录启动

```bash
# 在项目根目录下
php -S localhost:8001 -t api
```

这样访问时：
- API URL: http://localhost:8001/... (不需要 /api 前缀)

### 方案 3: 使用测试脚本

如果已启动服务器，运行测试：

```bash
cd api
php test_api.php
```

## ⚙️ 配置步骤

### 1. 确保数据库已初始化

```bash
cd api
php scripts/init_database.php
```

### 2. 启动 API 服务器

**重要说明：**

我们的 API 服务器目前设计为从项目根目录或 api 目录都能工作。

#### 从 api 目录启动：

```bash
cd api
php -S localhost:8001
```

此时访问：
- `http://localhost:8001/index.php` → 正确
- `http://localhost:8001/api/index.php` → 可能会有问题

#### 从项目根目录启动（推荐）：

```bash
# 在项目根目录 (e:\WWWROOT\Trae_project\prompt_manager)
php -S localhost:8001 -t api
```

此时访问：
- `http://localhost:8001/index.php` → 正确，相当于 api/index.php
- `http://localhost:8001/prompts` → 正确，路由到 api/index.php

### 3. 更新前端 API 配置

前端已配置为 `http://localhost:8001/api`，但需要确保：

如果从项目根目录启动（`-t api`），则前端应该访问 `http://localhost:8001`（去掉 /api 前缀）。

#### 临时修改方法 1: 修改前端配置

修改 `src/utils/api-client.ts`:
```typescript
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8001'
```

#### 临时修改方法 2: 创建环境变量文件

创建 `.env` 文件：
```bash
VITE_API_BASE_URL=http://localhost:8001
```

### 4. 验证服务器

访问以下URL测试：
- http://localhost:8001/health → 应该返回JSON响应
- http://localhost:8001/categories → 应该返回分类列表

## 🛠️ 故障排除

### 问题 1: 跨域错误 (CORS)

确保 API 服务器正在运行，并且以下头部已设置：
- Access-Control-Allow-Origin: *
- Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS

### 问题 2: 404 错误

检查：
1. API 服务器是否正在运行在正确的端口 8001
2. 访问路径是否正确
3. API 服务器是否在正确的目录启动

### 问题 3: 数据库连接错误

检查：
1. MySQL 服务是否运行
2. 数据库配置是否正确（api/config/database.php）
3. 数据库表是否已创建（运行 init_database.php）

## 📊 推荐启动流程

1. **启动 API 服务器（在项目根目录）：**

```bash
# 打开终端1 - API服务器
cd e:\WWWROOT\Trae_project\prompt_manager
php -S localhost:8001 -t api
```

2. **启动前端开发服务器：**

```bash
# 打开终端2 - 前端
cd e:\WWWROOT\Trae_project\prompt_manager
npm run dev:h5
```

3. **测试连接：**

访问 http://localhost:8001/health 查看API是否正常

4. **使用前端：**

访问 http://localhost:5173 即可使用

## 🎯 当前推荐方案

由于我们的前端配置为 `http://localhost:8001/api`，最简单的方式是：

1. 从 api 目录启动服务器
2. 或者修改前端配置去掉 /api 前缀

最简单的解决方案是从项目根目录启动API服务器：

```bash
# 在项目根目录执行
php -S localhost:8001 -t api
```

然后修改前端的 api-client.ts:
```typescript
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8001'
```

这样前端会直接访问 http://localhost:8001/prompts 等，不需要 /api 前缀！
