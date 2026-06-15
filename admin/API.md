# API 接口文档

## 基础信息

- 基础 URL：`https://prompt.dangdang.site`
- 认证方式：JWT Bearer Token
- 数据格式：JSON

## 认证接口

### 登录
- **URL**: `/admin/login`
- **Method**: POST
- **Body**:
```json
{
  "username": "admin",
  "password": "admin123",
  "captcha": "xxxx"
}
```
- **Response**:
```json
{
  "success": true,
  "data": {
    "user": {
      "id": "xxx",
      "username": "admin",
      "role": "super_admin"
    },
    "tokens": {
      "access_token": "xxx",
      "refresh_token": "xxx",
      "expires_in": 7200
    }
  }
}
```

### 获取用户信息
- **URL**: `/admin/profile`
- **Method**: GET
- **Headers**: `Authorization: Bearer {token}`

### 刷新 Token
- **URL**: `/admin/refresh`
- **Method**: POST
- **Body**:
```json
{
  "refresh_token": "xxx"
}
```

## 仪表盘接口

### 获取统计数据
- **URL**: `/admin/dashboard/stats`
- **Method**: GET

### 获取分类统计
- **URL**: `/admin/dashboard/category-stats`
- **Method**: GET

### 获取标签统计
- **URL**: `/admin/dashboard/tag-stats`
- **Method**: GET

### 获取每日统计
- **URL**: `/admin/dashboard/daily-stats`
- **Method**: GET

## 提示词管理接口

### 获取列表
- **URL**: `/prompts`
- **Method**: GET
- **Params**: `page`, `pageSize`, `search`, `category_id`, `tag`, `is_hidden`, `start_date`, `end_date`

### 获取详情
- **URL**: `/prompts/{id}`
- **Method**: GET

### 创建
- **URL**: `/prompts`
- **Method**: POST

### 更新
- **URL**: `/prompts/{id}`
- **Method**: PUT

### 删除
- **URL**: `/prompts/{id}`
- **Method**: DELETE

### 批量删除
- **URL**: `/prompts/batch-delete`
- **Method**: POST

### 批量隐藏/显示
- **URL**: `/prompts/batch-toggle`
- **Method**: POST

## 分类管理接口

### 获取列表
- **URL**: `/admin/categories`
- **Method**: GET

### 创建
- **URL**: `/admin/categories`
- **Method**: POST

### 更新
- **URL**: `/admin/categories/{id}`
- **Method**: PUT

### 删除
- **URL**: `/admin/categories/{id}`
- **Method**: DELETE

## 标签管理接口

### 获取列表
- **URL**: `/admin/tags`
- **Method**: GET

### 重命名
- **URL**: `/admin/tags/{tagName}`
- **Method**: PUT

### 删除
- **URL**: `/admin/tags/{tagName}`
- **Method**: DELETE

## 会员管理接口

### 获取列表
- **URL**: `/admin/members`
- **Method**: GET
- **Params**: `page`, `pageSize`

### 获取详情
- **URL**: `/admin/members/{id}`
- **Method**: GET

### 更新
- **URL**: `/admin/members/{id}`
- **Method**: PUT

## 收藏管理接口

### 获取列表
- **URL**: `/admin/favorites`
- **Method**: GET
- **Params**: `page`, `pageSize`, `member_id`, `prompt_id`, `start_date`, `end_date`

### 删除
- **URL**: `/admin/favorites/{id}`
- **Method**: DELETE

## 访问日志接口

### 获取日志
- **URL**: `/admin/logs/access`
- **Method**: GET
- **Params**: `page`, `pageSize`, `member_id`, `start_date`, `end_date`

### 获取热度统计
- **URL**: `/admin/logs/prompt-stats`
- **Method**: GET

### 记录访问
- **URL**: `/admin/logs/record`
- **Method**: POST

## 错误码

| 错误码 | 说明 |
|--------|------|
| 200 | 成功 |
| 400 | 请求参数错误 |
| 401 | 未授权/Token 过期 |
| 403 | 权限不足 |
| 404 | 资源不存在 |
| 422 | 数据验证失败 |
| 500 | 服务器内部错误 |
