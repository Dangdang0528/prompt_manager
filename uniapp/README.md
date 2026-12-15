# Prompt Manager - 提示词管理器

跨平台提示词管理应用，基于 uni-app 框架构建，支持 H5 和微信小程序等多端发布。

## 功能特性

### 核心功能
- ✅ **提示词管理** - 创建、编辑、删除、查看提示词详情
- ✅ **分类管理** - 按分类组织提示词，支持颜色标记
- ✅ **搜索筛选** - 支持标题、内容、标签关键词搜索
- ✅ **收藏功能** - 一键收藏常用提示词
- ✅ **复制功能** - 快速复制提示词内容到剪贴板
- ✅ **标签系统** - 为提示词添加多标签管理

### 高级功能
- ✅ **懒加载/分页** - 支持大量数据的分页加载，提升性能
- ✅ **历史记录** - 提示词编辑历史追踪
- ✅ **批量导入** - 支持批量导入提示词数据
- ✅ **数据导出** - 导出提示词和分类数据
- ✅ **API 配置** - 支持自定义后端 API 地址
- ✅ **响应式设计** - 自适应 PC 端和移动端界面

### 页面结构
| 页面 | 路径 | 说明 |
|------|------|------|
| 首页 | `/pages/index/index` | 提示词列表，支持分类筛选和搜索 |
| 详情页 | `/pages/detail/detail` | 查看提示词详细信息 |
| 编辑页 | `/pages/edit/edit` | 创建和编辑提示词 |
| 分类页 | `/pages/category/category` | 管理提示词分类 |
| 列表页 | `/pages/list/list` | 高级搜索和筛选 |
| 标签页 | `/pages/tag/tag` | 按标签浏览提示词 |
| 设置页 | `/pages/settings/settings` | 应用设置 |
| API配置页 | `/pages/api-config/api-config` | 后端API配置 |
| 导入页 | `/pages/import/import` | 批量导入提示词 |
| 关于页 | `/pages/about/about` | 应用介绍 |

## 技术栈

### 前端框架
- **Vue 3** - 渐进式 JavaScript 框架
- **TypeScript** - 类型安全的 JavaScript 超集
- **Vite** - 下一代前端构建工具
- **Pinia** - Vue 3 状态管理库
- **uni-app** - 跨平台应用框架

### 构建工具
- **@dcloudio/uni-app** - uni-app 核心框架
- **@dcloudio/vite-plugin-uni** - Vite 插件
- **TypeScript** - 类型检查
- **ESLint** - 代码检查
- **Sass** - CSS 预处理器

## 项目结构

```
uniapp/
├── src/
│   ├── components/           # 公共组件
│   │   └── pc/              # PC端专用组件
│   │       ├── PcHeader.vue       # 页头
│   │       ├── PcFooter.vue       # 页脚
│   │       ├── PcSearch.vue       # 搜索框
│   │       ├── PcCategory.vue     # 分类组件
│   │       ├── PcCategoryNav.vue  # 分类导航
│   │       ├── PcPromptCard.vue   # 提示词卡片
│   │       ├── PcPromptList.vue   # 提示词列表
│   │       ├── PcPromptDetail.vue # 提示词详情
│   │       └── PcTag.vue          # 标签组件
│   ├── pages/               # 页面文件
│   │   ├── index/           # 首页
│   │   ├── detail/         # 详情页
│   │   ├── edit/           # 编辑页
│   │   ├── category/       # 分类页
│   │   ├── list/           # 列表页
│   │   ├── tag/            # 标签页
│   │   ├── settings/       # 设置页
│   │   ├── api-config/     # API配置页
│   │   ├── import/         # 导入页
│   │   └── about/          # 关于页
│   ├── stores/              # Pinia 状态管理
│   │   ├── prompt.ts       # 提示词状态
│   │   ├── category.ts     # 分类状态
│   │   ├── api.ts          # API配置状态
│   │   └── theme.ts        # 主题状态
│   ├── utils/              # 工具函数
│   │   ├── api-client.ts   # API客户端封装
│   │   ├── api.ts          # API接口定义
│   │   ├── db.ts           # 本地数据库
│   │   └── device.ts       # 设备检测
│   ├── types/              # TypeScript 类型定义
│   │   └── index.ts        # 类型导出
│   ├── styles/             # 样式文件
│   │   ├── global.scss     # 全局样式
│   │   ├── pc.scss         # PC端样式
│   │   └── variables.scss  # 样式变量
│   ├── App.vue             # 应用入口
│   ├── main.ts             # 主入口文件
│   └── pages.json          # 页面路由配置
├── static/                 # 静态资源
│   └── icons/             # 应用图标
├── package.json           # 项目配置
├── vite.config.ts         # Vite 配置
├── tsconfig.json          # TypeScript 配置
└── README.md              # 项目文档
```

## API 接口

应用通过 RESTful API 与后端交互，默认接口地址：`https://prompt.dangdang.site`

### 提示词接口
| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/prompts` | 获取提示词列表（支持分页） |
| GET | `/prompts/:id` | 获取单个提示词 |
| POST | `/prompts` | 创建提示词 |
| PUT | `/prompts/:id` | 更新提示词 |
| DELETE | `/prompts/:id` | 删除提示词 |
| PUT | `/prompts/:id` | 切换收藏状态 |

### 分类接口
| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/categories` | 获取所有分类 |
| GET | `/categories/:id` | 获取单个分类 |
| POST | `/categories` | 创建分类 |
| PUT | `/categories/:id` | 更新分类 |
| DELETE | `/categories/:id` | 删除分类 |

### 其他接口
| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/health` | 健康检查 |
| GET | `/configs` | 获取系统配置 |
| PUT | `/configs` | 更新系统配置 |
| POST | `/data` | 导出数据 |

## 开发指南

### 环境要求
- Node.js >= 18.0.0
- npm >= 9.0.0

### 安装依赖
```bash
npm install
```

### 开发命令

#### H5 开发
```bash
npm run dev:h5
```
启动后访问：`http://localhost:5173/`

#### 微信小程序开发
```bash
npm run dev:mp-weixin
```
使用微信开发者工具打开 `dist/build/mp-weixin` 目录

### 构建命令

#### H5 生产构建
```bash
npm run build:h5
```
构建产物位于：`dist/build/h5/`

#### 微信小程序构建
```bash
npm run build:mp-weixin
```
构建产物位于：`dist/build/mp-weixin/`

### 代码规范
```bash
# 检查代码
npm run lint

# 自动修复
npm run lint:fix
```

## 数据结构

### 提示词 (Prompt)
```typescript
interface Prompt {
  id: string              // 唯一标识
  title: string          // 标题
  content: string        // 内容
  category_id: string    // 分类ID
  tags: string[]         // 标签数组
  is_favorite: boolean | number  // 是否收藏
  rating?: number        // 评分 (1-5)
  rating_reason?: string // 评分理由
  created_at: number | string  // 创建时间
  updated_at: number | string  // 更新时间
}
```

### 分类 (Category)
```typescript
interface Category {
  id: string        // 唯一标识
  name: string      // 分类名称
  sort_order: number  // 排序权重
  color: string    // 颜色标记
  prompt_count?: number // 该分类下的提示词数量
}
```

## 环境变量

创建 `.env` 文件配置环境变量：
```env
VITE_API_BASE_URL=https://prompt.dangdang.site
```

## 部署说明

### H5 部署
1. 执行 `npm run build:h5`
2. 将 `dist/build/h5/` 目录下的文件部署到 Web 服务器
3. 配置 Nginx 伪静态规则（参考 backend 目录下的 nginx.htaccess）

### 微信小程序部署
1. 执行 `npm run build:mp-weixin`
2. 使用微信开发者工具打开 `dist/build/mp-weixin` 目录
3. 在微信公众平台提交审核

## 相关项目

- **Admin 后台管理** - `../admin/` - 提示词管理后台系统
- **Backend API** - `../backend/` - PHP 后端 API 服务
- **Browser Extension** - `../extension/` - Chrome 浏览器插件

## License

MIT License
