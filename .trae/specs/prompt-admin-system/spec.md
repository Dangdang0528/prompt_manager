# 提示词管理后台系统 - 产品需求规范

## 1. 概述与目标

### 1.1 项目概述
- **项目名称**: Prompt Manager Admin（提示词管理后台系统）
- **项目类型**: 独立的 Vue.js 后台管理系统 + PHP API 后端
- **核心功能**: 为提示词管理系统提供完整的后台管理能力，包括用户管理、内容管理、数据分析等功能
- **目标用户**: 系统管理员、内容运营人员

### 1.2 项目目标
- 构建独立于现有 UniApp 项目之外的专业后台管理系统
- 提供完整的用户认证和权限管理机制
- 实现提示词、分类、标签的增删改查管理
- 提供数据可视化仪表盘和统计分析功能
- 记录和分析用户行为数据

## 2. 技术架构

### 2.1 技术选型

**前端技术栈**:
- Vue 3 + Composition API
- TypeScript
- Vite
- Element Plus（UI 组件库）
- Pinia（状态管理）
- Vue Router（路由管理）
- ECharts（数据可视化）
- Axios（HTTP 请求）

**后端技术栈**:
- PHP 8.0+
- 复用现有 `backend/` 目录
- Session/Token 认证机制

**数据库**:
- MySQL（复用现有数据库）
- 新增表：管理员用户表、会员表、收藏表、访问日志表

### 2.2 部署架构
```
┌─────────────────┐     ┌─────────────────┐
│  Admin Frontend │────▶│   PHP Backend   │
│   (独立部署)     │     │  (复用现有)     │
└─────────────────┘     └─────────────────┘
                               │
                               ▼
                        ┌─────────────────┐
                        │    MySQL DB     │
                        └─────────────────┘
```

### 2.3 目录结构
```
prompt_manager/
├── admin/                    # 后台管理系统前端（新建）
│   ├── src/
│   │   ├── api/             # API 请求封装
│   │   ├── assets/          # 静态资源
│   │   ├── components/      # 公共组件
│   │   ├── composables/     # 组合式函数
│   │   ├── layouts/         # 布局组件
│   │   ├── router/          # 路由配置
│   │   ├── stores/          # Pinia 状态管理
│   │   ├── utils/           # 工具函数
│   │   ├── views/           # 页面组件
│   │   ├── App.vue
│   │   └── main.ts
│   ├── index.html
│   ├── vite.config.ts
│   └── package.json
└── backend/                  # PHP 后端（扩展现有）
    ├── controllers/          # 控制器（新建）
    ├── middleware/          # 中间件（新建）
    └── ...
```

## 3. 功能需求

### 3.1 用户认证模块

#### 3.1.1 登录功能
- **登录页面**: 包含用户名/密码输入框、验证码、登录按钮
- **验证码**: 4位数字字母组合，60秒刷新机制
- **错误处理**:
  - 用户名/密码错误提示"用户名或密码错误"
  - 验证码错误提示"验证码错误"
  - 账号锁定提示（连续5次失败锁定10分钟）
- **记住登录**: 支持"记住我"选项（7天有效期）

#### 3.1.2 认证机制
- **认证方式**: JWT Token
- **Token 有效期**: 2小时（access_token）+ 7天（refresh_token）
- **Token 刷新**: 访问接口时自动刷新
- **登出功能**: 清除 Token，跳转登录页

#### 3.1.3 权限控制
- **管理员角色**: super_admin（超级管理员）
- **权限验证**: 所有管理接口需验证 Token
- **接口保护**: 未授权访问返回 401

### 3.2 仪表盘模块

#### 3.2.1 数据概览卡片
| 指标 | 说明 | 数据来源 |
|------|------|----------|
| 提示词总量 | 所有未删除提示词数量 | prompts 表 COUNT |
| 分类数量 | 所有分类数量 | categories 表 COUNT |
| 标签数量 | 所有标签数量 | prompts.tags JSON 展开统计 |
| 收藏数量 | 所有收藏记录数量 | favorites 表 COUNT |

#### 3.2.2 数据可视化图表

**图表1: 提示词分类占比饼图**
- 类型: 饼图/环形图
- 数据: 各分类下的提示词数量
- 交互: 鼠标悬停显示具体数量

**图表2: 标签使用频率柱状图**
- 类型: 水平柱状图
- 数据: TOP 10 使用频率最高的标签
- 交互: 点击标签筛选相关提示词

**图表3: 今日新增提示词折线图**
- 类型: 折线图
- 数据: 当天 0-24 点每小时新增数量
- 刷新: 每5分钟自动刷新

**图表4: 本周新增趋势折线图**
- 类型: 折线图
- 数据: 最近7天每天新增数量
- 交互: 显示趋势变化

### 3.3 提示词管理模块

#### 3.3.1 提示词列表页
- **列表字段**:
  | 字段 | 说明 | 格式 |
  |------|------|------|
  | id | 唯一编号 | 系统生成 |
  | created_at | 创建时间 | YYYY-MM-DD HH:mm:ss |
  | title | 提示词标题 | 字符串 |
  | category | 所属分类 | 分类名称 |
  | tags | 关联标签 | 标签数组 |
  | actions | 操作 | 按钮组 |

- **操作按钮**:
  - 编辑（icon: Edit）
  - 删除（icon: Delete）
  - 隐藏/显示（icon: View/Hide）

- **列表特性**:
  - 按创建时间倒序排列
  - 支持分页（默认20条/页）
  - 支持全选批量操作

#### 3.3.2 高级搜索与筛选
- **搜索条件**:
  - 标题关键词搜索（模糊匹配）
  - 分类筛选（下拉选择）
  - 标签筛选（多选）
  - 日期范围筛选
  - 收藏状态筛选

- **筛选交互**:
  - 实时筛选（防抖300ms）
  - 筛选条件显示在列表上方
  - 支持清空所有筛选条件

#### 3.3.3 提示词编辑功能
- **编辑弹窗**: Modal 组件，最大宽度 800px
- **编辑字段**:
  | 字段 | 输入类型 | 验证规则 |
  |------|----------|----------|
  | 标题 | 单行文本 | 必填，2-100字符 |
  | 内容 | 多行文本 | 必填，1-50000字符 |
  | 分类 | 下拉选择 | 必填 |
  | 标签 | 多选标签输入 | 可选 |

- **操作按钮**:
  - 保存（primary）
  - 取消（default）

#### 3.3.4 批量操作功能
- **批量删除**:
  1. 勾选要删除的提示词
  2. 点击"批量删除"按钮
  3. 弹出确认对话框："确定要删除选中的 {n} 条提示词吗？"
  4. 确认后执行删除，显示成功提示

- **批量隐藏/显示**:
  1. 勾选要操作的提示词
  2. 点击相应按钮
  3. 弹出确认对话框
  4. 确认后执行操作，显示成功提示

### 3.4 分类管理模块

#### 3.4.1 分类列表页
- **列表字段**:
  | 字段 | 说明 |
  |------|------|
  | 分类名称 | 分类显示名称 |
  | 颜色标识 | 分类颜色 |
  | 提示词数量 | 关联的提示词数量 |
  | 排序 | 排序序号 |
  | 操作 | 编辑/删除按钮 |

#### 3.4.2 新增分类
- **表单字段**:
  | 字段 | 类型 | 验证 |
  |------|------|------|
  | 分类名称 | 单行文本 | 必填，2-20字符 |
  | 描述 | 多行文本 | 可选，0-200字符 |
  | 颜色 | 颜色选择器 | 默认 #409EFF |
  | 排序 | 数字输入 | 默认0 |

#### 3.4.3 编辑分类
- **支持修改**: 分类名称、描述、颜色、排序
- **交互**: 点击编辑按钮弹出编辑表单

#### 3.4.4 删除分类
- **检查逻辑**:
  1. 查询该分类关联的提示词数量
  2. 如果有关联提示词，提示"该分类下有 {n} 条提示词，请先迁移或删除"
  3. 如果无关联，执行删除操作
- **删除确认**: "确定要删除分类 '{name}' 吗？"

### 3.5 标签管理模块

#### 3.5.1 标签列表页
- **列表字段**:
  | 字段 | 说明 |
  |------|------|
  | 标签名称 | 标签显示名称 |
  | 使用频率 | 使用该标签的提示词数量 |
  | 创建时间 | 首次使用时间 |
  | 操作 | 编辑/删除按钮 |

#### 3.5.2 标签 CRUD
- **新增**: 输入标签名称，自动创建
- **编辑**: 修改标签名称
- **删除**: 检查关联提示词，有关联则提示迁移

### 3.6 会员管理模块

#### 3.6.1 会员列表页
- **列表字段**:
  | 字段 | 说明 |
  |------|------|
  | 用户ID | 唯一标识 |
  | 用户名 | 登录用户名 |
  | 注册时间 | 账号创建时间 |
  | 最后登录时间 | 最近一次登录时间 |
  | 最后登录IP | 最近登录IP地址 |
  | 最后登录设备 | User-Agent 摘要 |
  | 操作 | 编辑按钮 |

#### 3.6.2 会员编辑功能
- **编辑弹窗**: 展示用户详细信息
- **可编辑字段**:
  | 字段 | 说明 |
  |------|------|
  | 用户名 | 登录用户名 |
  | 邮箱 | 邮箱地址 |
  | 状态 | 启用/禁用 |

### 3.7 收藏管理模块

#### 3.7.1 收藏列表页
- **列表字段**:
  | 字段 | 说明 |
  |------|------|
  | 收藏ID | 唯一标识 |
  | 用户 | 收藏用户 |
  | 提示词 | 被收藏的提示词标题 |
  | 收藏时间 | 收藏操作时间 |

- **筛选条件**:
  - 用户ID筛选
  - 提示词ID筛选
  - 时间范围筛选

### 3.8 访问日志与热度分析模块

#### 3.8.1 访问日志记录
- **记录字段**:
  | 字段 | 说明 |
  |------|------|
  | 日志ID | 唯一标识 |
  | 用户ID | 操作用户 |
  | 页面路径 | 访问的路由路径 |
  | 访问时间 | 时间戳 |
  | 停留时长 | 秒数 |
  | IP地址 | 客户端IP |
  | 设备信息 | User-Agent |

- **记录时机**:
  - 页面进入时
  - 页面切换时（计算停留时长）
  - 用户登出时

#### 3.8.2 热度分析功能
- **统计维度**:
  - 各提示词的访问次数
  - 访问趋势（按日/周/月）
  - 热门提示词 TOP 10

- **展示方式**:
  - 热度排行榜表格
  - 访问趋势折线图

## 4. 数据库设计

### 4.1 新增数据表

#### 4.1.1 管理员用户表 (admin_users)
```sql
CREATE TABLE admin_users (
    id VARCHAR(50) PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    role VARCHAR(20) DEFAULT 'admin',
    status TINYINT(1) DEFAULT 1,
    last_login_at DATETIME,
    last_login_ip VARCHAR(50),
    login_attempts INT DEFAULT 0,
    locked_until DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_status (status)
);
```

#### 4.1.2 会员表 (members)
```sql
CREATE TABLE members (
    id VARCHAR(50) PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100),
    status TINYINT(1) DEFAULT 1,
    last_login_at DATETIME,
    last_login_ip VARCHAR(50),
    last_login_device VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_status (status)
);
```

#### 4.1.3 收藏表 (favorites)
```sql
CREATE TABLE favorites (
    id VARCHAR(50) PRIMARY KEY,
    member_id VARCHAR(50) NOT NULL,
    prompt_id VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_prompt (prompt_id),
    UNIQUE KEY uk_member_prompt (member_id, prompt_id)
);
```

#### 4.1.4 访问日志表 (access_logs)
```sql
CREATE TABLE access_logs (
    id VARCHAR(50) PRIMARY KEY,
    member_id VARCHAR(50),
    page_path VARCHAR(200) NOT NULL,
    prompt_id VARCHAR(50),
    stay_duration INT DEFAULT 0,
    ip_address VARCHAR(50),
    user_agent VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_prompt (prompt_id),
    INDEX idx_created (created_at)
);
```

#### 4.1.5 提示词浏览表 (prompt_views)
```sql
CREATE TABLE prompt_views (
    id VARCHAR(50) PRIMARY KEY,
    prompt_id VARCHAR(50) NOT NULL,
    member_id VARCHAR(50),
    view_count INT DEFAULT 1,
    last_viewed_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_prompt (prompt_id),
    UNIQUE KEY uk_prompt_member (prompt_id, member_id)
);
```

### 4.2 修改现有表

#### 4.2.1 提示词表 (prompts)
新增字段：
```sql
ALTER TABLE prompts ADD COLUMN is_hidden TINYINT(1) DEFAULT 0 COMMENT '是否隐藏';
```

## 5. API 接口设计

### 5.1 认证接口 (/admin/auth)

| 方法 | 路径 | 说明 |
|------|------|------|
| POST | /auth/login | 管理员登录 |
| POST | /auth/logout | 登出 |
| GET | /auth/profile | 获取当前用户信息 |
| POST | /auth/refresh | 刷新 Token |

### 5.2 仪表盘接口 (/admin/dashboard)

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /dashboard/stats | 获取统计数据 |
| GET | /dashboard/category-stats | 分类统计 |
| GET | /dashboard/tag-stats | 标签使用频率统计 |
| GET | /dashboard/daily-stats | 每日新增统计 |

### 5.3 提示词管理接口 (/admin/prompts)

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /prompts | 获取提示词列表 |
| GET | /prompts/{id} | 获取提示词详情 |
| POST | /prompts | 创建提示词 |
| PUT | /prompts/{id} | 更新提示词 |
| DELETE | /prompts/{id} | 删除提示词 |
| PUT | /prompts/{id}/toggle-hidden | 切换隐藏状态 |
| POST | /prompts/batch-delete | 批量删除 |
| POST | /prompts/batch-toggle | 批量切换隐藏状态 |

### 5.4 分类管理接口 (/admin/categories)

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /categories | 获取分类列表 |
| GET | /categories/{id} | 获取分类详情 |
| POST | /categories | 创建分类 |
| PUT | /categories/{id} | 更新分类 |
| DELETE | /categories/{id} | 删除分类 |

### 5.5 标签管理接口 (/admin/tags)

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /tags | 获取标签列表（含使用频率） |
| POST | /tags | 创建标签 |
| PUT | /tags/{id} | 更新标签 |
| DELETE | /tags/{id} | 删除标签 |

### 5.6 会员管理接口 (/admin/members)

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /members | 获取会员列表 |
| GET | /members/{id} | 获取会员详情 |
| PUT | /members/{id} | 更新会员信息 |

### 5.7 收藏管理接口 (/admin/favorites)

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /favorites | 获取收藏列表 |
| DELETE | /favorites/{id} | 删除收藏 |

### 5.8 访问日志接口 (/admin/logs)

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /logs/access | 获取访问日志 |
| GET | /logs/prompt-stats | 提示词热度统计 |

## 6. 界面设计

### 6.1 页面结构
```
┌──────────────────────────────────────────────────────┐
│  Logo  │  提示词管理后台  │          │  admin  │ 退出 │  ← Header
├────────┴───────────────────────────┬────────────────┤
│                                    │                │
│  首页仪表盘                        │                │
│  提示词管理                        │    主内容区     │
│  分类管理                          │                │
│  标签管理                          │                │
│  会员管理                          │                │
│  收藏管理                          │                │
│  访问日志                          │                │
│                                    │                │
└────────────────────────────────────┴────────────────┘
                侧边栏（可折叠）
```

### 6.2 登录页面
- 居中卡片式布局
- 背景：渐变色或纯色
- Logo 居中显示
- 用户名/密码/验证码 三项输入
- 登录按钮
- 验证码图片点击刷新

### 6.3 仪表盘页面
- 4个统计卡片（提示词总量、分类数量、标签数量、收藏数量）
- 2x2 图表布局
- 分类占比饼图（左上）
- 标签使用频率柱状图（右上）
- 今日新增折线图（左下）
- 本周新增趋势折线图（右下）

### 6.4 提示词列表页
- 顶部搜索筛选区
- 批量操作按钮区
- 数据表格
- 分页组件

## 7. 非功能需求

### 7.1 性能要求
- 列表页加载时间 < 1秒
- 图表渲染时间 < 2秒
- 接口响应时间 < 500ms

### 7.2 安全要求
- 密码加密存储（bcrypt）
- SQL 注入防护（参数化查询）
- XSS 防护（输出转义）
- CSRF 防护（Token 验证）
- 敏感操作日志记录

### 7.3 兼容性要求
- 现代浏览器（Chrome, Firefox, Safari, Edge）
- 响应式布局（适配不同屏幕尺寸）

## 8. 项目交付物

### 8.1 前端交付物
- 完整的 Vue 3 后台管理系统源码
- 项目配置文件（vite.config.ts, package.json 等）
- 环境变量配置文件（.env.example）

### 8.2 后端交付物
- 新增 PHP 控制器文件
- 新增中间件文件
- 数据库迁移脚本
- API 接口文档

## 9. 验收标准

### 9.1 功能验收
- [ ] 管理员可以正常登录和登出
- [ ] 仪表盘正确显示统计数据和图表
- [ ] 提示词列表、搜索、筛选功能正常
- [ ] 提示词编辑、删除、批量操作功能正常
- [ ] 分类管理 CRUD 功能正常
- [ ] 标签管理 CRUD 功能正常
- [ ] 会员列表和编辑功能正常
- [ ] 收藏列表显示正常
- [ ] 访问日志记录和展示正常
- [ ] 提示词热度分析功能正常

### 9.2 安全验收
- [ ] 未授权访问被正确拦截
- [ ] 敏感操作有日志记录
- [ ] 错误信息不泄露系统细节

### 9.3 性能验收
- [ ] 页面加载速度符合要求
- [ ] 接口响应时间符合要求
