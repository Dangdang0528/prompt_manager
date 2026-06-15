# 部署文档

## 环境要求

- Node.js 18+
- PHP 8.0+
- MySQL 5.7+
- Nginx/Apache

## 后端部署

### 1. 数据库迁移

```bash
cd backend/scripts
php admin_database_migration.php
```

### 2. 配置

复制环境变量文件：
```bash
cd backend
cp .env.example .env
```

编辑 `.env` 文件配置数据库连接。

### 3. Web 服务器配置

#### Nginx 配置示例：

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
    
    location ~ /\.ht {
        deny all;
    }
}
```

## 前端部署

### 1. 安装依赖

```bash
cd admin
npm install
```

### 2. 配置环境变量

创建 `.env.production` 文件：

```
VITE_APP_TITLE=提示词管理后台
VITE_API_BASE_URL=https://prompt.dangdang.site
```

### 3. 构建

```bash
npm run build
```

构建产物在 `dist` 目录。

### 4. Nginx 配置

```nginx
server {
    listen 80;
    server_name admin.prompt_manager.com;
    root /var/www/prompt_manager/admin/dist;
    index index.html;
    
    location / {
        try_files $uri $uri/ /index.html;
    }
    
    location ~ /\. {
        deny all;
    }
}
```

### 5. HTTPS 配置（推荐）

使用 Let's Encrypt 免费证书：

```bash
certbot --nginx -d admin.prompt_manager.com
```

## Docker 部署（可选）

创建 `docker-compose.yml`：

```yaml
version: '3.8'

services:
  frontend:
    image: nginx:alpine
    ports:
      - "80:80"
    volumes:
      - ./admin/dist:/usr/share/nginx/html
      - ./nginx-admin.conf:/etc/nginx/conf.d/default.conf
    depends_on:
      - backend

  backend:
    image: php:8.0-fpm
    volumes:
      - ./backend:/var/www/html
    depends_on:
      - db

  db:
    image: mysql:5.7
    environment:
      MYSQL_ROOT_PASSWORD: root_password
      MYSQL_DATABASE: prompt_manager
    volumes:
      - mysql_data:/var/lib/mysql

volumes:
  mysql_data:
```

## 安全检查清单

- [ ] 修改默认管理员密码
- [ ] 启用 HTTPS
- [ ] 配置防火墙
- [ ] 启用错误日志
- [ ] 定期备份数据库
- [ ] 配置自动备份
