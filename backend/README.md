# Prompt Manager Backend

PHP 后端 API 服务，为提示词管理器提供数据接口。

## 功能特性

- ✅ 用户管理（注册、登录）
- ✅ 提示词 CRUD
- ✅ 分类管理
- ✅ 标签系统
- ✅ 数据软删除（回收站）
- ✅ RESTful API

## 技术栈

- PHP 7.4+
- MySQL 5.7+
- PDO

## 快速开始

### 安装部署

1. 配置 Web 服务器（Apache/Nginx）指向本目录
2. 创建 MySQL 数据库
3. 复制 `.env.example` 为 `.env`，修改数据库配置
4. 运行 `scripts/init_db.php` 初始化数据库表

### API 文档

详见 [../docs/API配置说明.md](../docs/API配置说明.md)
