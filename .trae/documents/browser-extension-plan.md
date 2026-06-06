# 浏览器插件版提示词管理器 - 项目规划文档

## 1. 项目概述

### 1.1 项目背景
基于现有的 UniApp 提示词管理器项目，开发一款浏览器插件，让用户在浏览网页过程中能够便捷地收藏、管理和使用提示词。

### 1.2 核心功能
- **提示词收藏**：一键收藏网页中的文本作为提示词
- **分类管理**：按类别组织提示词
- **快速搜索**：实时搜索提示词
- **一键使用**：快速复制或插入提示词到输入框
- **AI 辅助**：提示词打分和润色功能
- **功能开关**：独立控制打分/润色功能开启/关闭

### 1.3 目标用户群体
- AI 工具使用者：需要频繁使用提示词的设计师、开发者、内容创作者
- 知识工作者：需要收集和管理文本片段的研究人员、学生
- 日常用户：希望提高工作效率的普通浏览器用户

### 1.4 使用场景
- 在 ChatGPT、Midjourney 等 AI 工具页面快速调用提示词
- 浏览网页时发现优质文案，一键收藏为提示词
- 整理和分类个人提示词库
- 跨设备同步提示词数据

### 1.5 与现有项目的关系

#### 1.5.1 项目独立性
浏览器插件是一个**完全独立的项目**，与现有的 UniApp 项目（`src/` 目录）相互隔离：

| 对比项 | 现有 UniApp 项目 | 浏览器插件项目 |
|--------|------------------|----------------|
| 目录位置 | `src/` | `extension/`（新建） |
| 技术栈 | UniApp + Vue3 | Vue3 + Manifest V3 |
| 运行环境 | H5/微信小程序 | Chrome/Edge/Firefox |
| 构建工具 | UniApp CLI | Vite |

#### 1.5.2 无侵入性保证
- **不修改**现有项目的任何文件
- **不依赖**现有项目的构建配置
- **不影响**现有项目的开发、测试和部署流程

#### 1.5.3 资源共享
浏览器插件与现有项目共享以下资源：
- **后端 API**：使用同一套 PHP API（`http://prompt_api.dangdang.site/`）
- **类型定义**：复用 `src/types/index.ts` 中的类型定义
- **设计风格**：保持一致的视觉风格和配色方案

#### 1.5.4 数据同步
- 两个项目使用同一个数据库存储
- 数据实时同步，修改即时生效
- 用户在任一平台的操作都会同步到另一平台

---

## 2. 功能需求

### 2.1 核心功能模块

| 模块 | 功能 | 描述 |
|------|------|------|
| **提示词管理** | 列表展示 | 以卡片形式展示所有提示词 |
| | 添加提示词 | 手动输入或从网页选区添加 |
| | 编辑提示词 | 修改标题、内容、分类、标签 |
| | 删除提示词 | 支持单个删除和批量删除 |
| | 收藏标记 | 标记常用提示词为收藏 |
| **AI 辅助功能** | 提示词打分 | 使用 AI 对提示词进行 1-5 星质量评分并给出理由 |
| | 提示词润色 | 使用 AI 优化和改进提示词内容，提供建议列表 |
| | 一键应用 | 将润色后的内容应用到编辑区 |
| **分类管理** | 分类列表 | 展示所有分类及颜色标识 |
| | 创建分类 | 添加新分类（名称、颜色） |
| | 编辑分类 | 修改分类信息 |
| | 删除分类 | 删除分类（含提示词迁移） |
| **搜索功能** | 实时搜索 | 根据标题、内容、标签搜索 |
| | 分类筛选 | 按分类过滤提示词 |
| | 收藏筛选 | 只显示收藏的提示词 |
| **快速使用** | 一键复制 | 复制提示词到剪贴板 |
| | 智能粘贴 | 自动粘贴到当前页面输入框 |
| | 快捷插入 | 通过快捷键插入提示词 |
| **数据同步** | 云端同步 | 与后端 API 同步数据 |
| | 本地缓存 | 离线时使用本地数据 |
| **设置页面** | 提示词 API 配置 | 设置后端 API 地址 |
| | AI API 配置 | 设置 AI API 密钥、提供商、端点，支持连接测试 |
| | 功能开关 | 独立控制提示词打分/润色功能开启/关闭 |
| | 主题切换 | 亮色/暗色主题 |
| | 快捷键设置 | 通过 Chrome 扩展管理页面自定义快捷键 |

### 2.2 页面结构

```
插件根目录
├── popup.html          # 主弹出窗口
├── options.html        # 设置页面
└── content-script.js   # 页面注入脚本
```

### 2.3 API 接口对接

| 接口 | 方法 | 功能 |
|------|------|------|
| `/categories` | GET | 获取所有分类 |
| `/categories/{id}` | GET/PUT/DELETE | 分类增删改查 |
| `/prompts` | GET/POST | 获取/创建提示词 |
| `/prompts/{id}` | GET/PUT/DELETE | 提示词增删改查 |
| `/prompts?category_id={id}` | GET | 按分类查询 |
| `/prompts?search={keyword}` | GET | 搜索提示词 |
| `/prompts?favorites=1` | GET | 获取收藏提示词 |

---

## 3. 界面设计

### 3.1 设计原则
- **简洁高效**：减少操作步骤，一键完成常用操作
- **视觉清晰**：卡片式布局，信息层次分明
- **响应式设计**：适配不同屏幕尺寸
- **统一风格**：与现有 UniApp 项目保持视觉一致性

### 3.2 弹出窗口布局

#### 3.2.1 顶部区域
- Logo 和标题
- 搜索框（支持实时搜索）
- 分类筛选下拉菜单

#### 3.2.2 主体区域
- 提示词卡片列表
- 卡片内容：标题、标签、分类标识、收藏标记
- 卡片操作：复制按钮、更多操作菜单

#### 3.2.3 底部区域
- 添加提示词按钮
- 设置入口图标

### 3.3 设置页面布局

#### 3.3.1 API 配置
- API 地址输入框
- 测试连接按钮

#### 3.3.2 主题设置
- 亮色/暗色主题切换

#### 3.3.3 快捷键设置
- 自定义插入快捷键

### 3.4 提示词卡片样式

```
┌─────────────────────────────────────┐
│ ★ [分类颜色块] 提示词标题           │
│ 标签1 · 标签2 · 标签3               │
│ 提示词内容预览（截断显示）           │
│ ┌─────────┐ ┌─────────┐ ┌─────────┐ │
│ │  复制   │ │  编辑   │ │  删除   │ │
│ └─────────┘ └─────────┘ └─────────┘ │
└─────────────────────────────────────┘
```

### 3.5 颜色方案

| 元素 | 颜色值 |
|------|--------|
| 主色调 | `#5DC994` |
| 背景色 | `#F4F7F5` |
| 卡片背景 | `#FFFFFF` |
| 文字颜色 | `#1A1E1C` |
| 次要文字 | `#6B7A72` |
| 边框颜色 | `#E3EBE6` |

---

## 4. 技术选型

### 4.1 开发框架
- **Manifest V3**：Chrome 扩展最新标准
- **Vue 3 + TypeScript**：现代前端框架，类型安全
- **TailwindCSS 3**：原子化 CSS 框架
- **Pinia**：状态管理

### 4.2 技术栈

| 分类 | 技术 | 版本 | 用途 |
|------|------|------|------|
| 框架 | Vue | 3.4+ | 前端框架 |
| 语言 | TypeScript | 5.4+ | 类型安全 |
| 样式 | TailwindCSS | 3.4+ | 样式框架 |
| 状态管理 | Pinia | 2.1+ | 状态管理 |
| 构建工具 | Vite | 5.2+ | 构建工具 |
| 图标 | Lucide | 1.0+ | 图标库 |

### 4.3 依赖库

```json
{
  "dependencies": {
    "vue": "^3.4.21",
    "pinia": "^2.1.7",
    "lucide-vue-next": "^0.36.0",
    "axios": "^1.6.0"
  },
  "devDependencies": {
    "@types/chrome": "^0.0.267",
    "@types/node": "^20.11.0",
    "typescript": "^5.4.5",
    "vite": "^5.2.8",
    "tailwindcss": "^3.4.1",
    "postcss": "^8.4.31",
    "autoprefixer": "^10.4.16",
    "vue-tsc": "^2.0.11"
  }
}
```

### 4.4 项目结构

```
extension/
├── src/
│   ├── components/          # 组件目录
│   │   ├── PromptCard.vue   # 提示词卡片
│   │   ├── SearchBar.vue    # 搜索栏
│   │   ├── CategoryFilter.vue # 分类筛选
│   │   ├── TagBadge.vue     # 标签组件
│   │   ├── Modal.vue        # 弹窗组件
│   │   ├── PromptForm.vue   # 提示词表单组件
│   │   ├── RatingResult.vue # 评分结果组件
│   │   ├── PolishResult.vue # 润色结果组件
│   │   └── AiActions.vue    # AI 功能操作栏
│   ├── stores/              # 状态管理
│   │   ├── prompts.ts       # 提示词状态
│   │   ├── categories.ts    # 分类状态
│   │   └── settings.ts      # 设置状态（含 AI 配置）
│   ├── api/                 # API 接口
│   │   └── index.ts         # API 封装
│   ├── types/               # 类型定义
│   │   └── index.ts         # 类型声明（含 AI 评分、润色类型）
│   ├── utils/               # 工具函数
│   │   ├── storage.ts       # 本地存储
│   │   └── ai-api.ts        # AI API 封装
│   ├── popup/               # 弹窗页面
│   │   ├── App.vue          # 弹窗主组件
│   │   └── main.ts          # 弹窗入口文件
│   ├── options/             # 设置页面
│   │   ├── App.vue          # 设置页面主组件
│   │   └── main.ts          # 设置页面入口文件
│   └── style.css            # 全局样式
├── public/                  # 静态资源
│   ├── icons/               # 插件图标
│   │   ├── icon16.png
│   │   ├── icon48.png
│   │   ├── icon128.png
│   │   └── icon512.png
│   └── background.js        # 后台服务脚本（处理快捷键等）
├── popup.html               # 弹窗 HTML 入口
├── options.html             # 设置页面 HTML 入口
├── manifest.json            # 插件配置（含快捷键）
├── vite.config.ts           # Vite 配置
├── tailwind.config.js       # TailwindCSS 配置
├── postcss.config.js        # PostCSS 配置
├── tsconfig.json            # TypeScript 配置
└── package.json             # 依赖配置
```

---

## 5. 开发计划

### 5.1 阶段划分

| 阶段 | 时间 | 任务 | 里程碑 |
|------|------|------|--------|
| **第一阶段** | 第1-2周 | 项目初始化、基础配置 | 环境搭建完成 |
| **第二阶段** | 第3-4周 | 核心组件开发 | 提示词列表、搜索、分类筛选 |
| **第三阶段** | 第5-6周 | 提示词操作功能 | 添加、编辑、删除、复制 |
| **第四阶段** | 第7-8周 | AI 辅助功能 | 提示词打分、润色 |
| **第五阶段** | 第9-10周 | 设置页面、数据同步 | 设置页面、API 对接 |
| **第六阶段** | 第11-12周 | 测试、优化、打包 | 插件打包完成 |

### 5.2 详细任务清单

#### 第一阶段：项目初始化
- [x] 创建 Vite + Vue + TypeScript 项目
- [x] 安装依赖（TailwindCSS、Pinia、Lucide）
- [x] 配置 Manifest V3
- [x] 创建项目目录结构

#### 第二阶段：核心组件开发
- [x] 开发提示词卡片组件
- [x] 开发搜索栏组件
- [x] 开发分类筛选组件
- [x] 实现状态管理 Store（prompts、categories、settings）

#### 第三阶段：提示词操作功能
- [x] 实现添加提示词弹窗
- [x] 实现编辑提示词弹窗
- [x] 实现删除提示词功能
- [x] 实现一键复制功能

#### 第四阶段：AI 辅助功能
- [x] 集成 AI API（支持 OpenAI、智谱、DeepSeek）
- [x] 实现提示词打分功能（1-5 星评分+理由）
- [x] 实现提示词润色功能（优化内容+建议列表）
- [x] 实现 AI 功能开关控制
- [x] 开发评分结果组件和润色结果组件

#### 第五阶段：设置页面与数据同步
- [x] 开发设置页面
- [x] 实现提示词 API 配置功能
- [x] 实现 AI API 配置功能（提供商、密钥、端点、连接测试）
- [x] 实现功能开关（打分/润色）
- [x] 实现快捷键说明（链接到 Chrome 扩展管理页面）
- [x] 对接后端提示词 API
- [x] 完善后台服务脚本（background.js）

#### 第六阶段：测试与打包
- [x] 功能测试
- [x] 插件构建打包（vite build）
- [x] 生成完整发布目录（dist）

---

## 6. 数据存储方案

### 6.1 云端存储（优先）

使用现有 PHP API 进行数据存储，API 地址：`http://prompt_api.dangdang.site/`

#### 数据模型

**提示词表（prompts）**
| 字段 | 类型 | 说明 |
|------|------|------|
| id | VARCHAR(36) | 唯一标识 |
| title | VARCHAR(255) | 提示词标题 |
| content | TEXT | 提示词内容 |
| category_id | VARCHAR(36) | 分类ID |
| tags | TEXT(JSON) | 标签数组 |
| is_favorite | TINYINT(1) | 是否收藏 |
| rating | INT | 评分 |
| rating_reason | TEXT | 评分理由 |
| created_at | TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | 更新时间 |

**分类表（categories）**
| 字段 | 类型 | 说明 |
|------|------|------|
| id | VARCHAR(36) | 唯一标识 |
| name | VARCHAR(100) | 分类名称 |
| color | VARCHAR(7) | 分类颜色 |
| sort_order | INT | 排序序号 |
| created_at | TIMESTAMP | 创建时间 |

### 6.2 本地缓存（降级方案）

使用 Chrome `chrome.storage.local` 进行本地缓存：

```typescript
// 本地存储结构
interface LocalStorage {
  prompts: Prompt[]
  categories: Category[]
  lastSyncTime: number
  settings: {
    apiUrl: string
    theme: 'light' | 'dark'
    // AI API 配置
    aiApiKey: string
    aiApiUrl: string
    aiApiProvider: string
    // 功能开关
    enableRating: boolean
    enablePolish: boolean
  }
}

// AI 评分结果类型
interface RatingResult {
  score: number  // 1-5
  reason: string
}

// AI 润色结果类型
interface PolishResult {
  content: string
  suggestions: string[]
}

// AI 提供商配置
const AI_PROVIDERS = [
  { value: 'openai', name: 'OpenAI', icon: '🤖', defaultUrl: 'https://api.openai.com/v1/chat/completions', model: 'gpt-4' },
  { value: 'zhipu', name: '智谱AI', icon: '🧠', defaultUrl: 'https://open.bigmodel.cn/api/paas/v4/chat/completions', model: 'glm-4' },
  { value: 'deepseek', name: 'DeepSeek', icon: '🔍', defaultUrl: 'https://api.deepseek.com/chat/completions', model: 'deepseek-chat' },
  { value: 'custom', name: '自定义', icon: '⚙️', defaultUrl: '', model: '' },
]
```

### 6.3 AI API 集成

#### 支持的 AI 提供商
- **OpenAI**: 使用 GPT-4/GPT-3.5 模型
- **智谱AI**: 使用 GLM-4 模型
- **DeepSeek**: 使用 DeepSeek 模型
- **自定义**: 支持自定义 API 端点和模型

#### 功能实现
- **提示词打分**: 通过 AI 对提示词进行 1-5 星质量评价并生成理由
- **提示词润色**: 优化提示词内容，提供改进建议列表
- **连接测试**: 一键测试 AI API 配置是否正确

### 6.4 同步策略

1. **启动时同步**：插件启动时检查本地数据与云端数据版本
2. **增量同步**：只同步更新时间晚于本地的数据
3. **离线支持**：离线时使用本地缓存，联网后自动同步
4. **冲突处理**：以服务器数据为准，保留本地修改记录

---

## 7. 浏览器兼容性

### 7.1 支持的浏览器

| 浏览器 | 版本要求 | 说明 |
|--------|----------|------|
| Google Chrome | 91+ | 完全支持 Manifest V3 |
| Microsoft Edge | 91+ | 基于 Chromium，完全支持 |
| Brave | 91+ | 基于 Chromium，完全支持 |
| Firefox | 109+ | 部分支持 Manifest V3 |

### 7.2 兼容性处理

- 使用 `browser` API 兼容层（`webextension-polyfill`）
- 针对 Firefox 使用 Manifest V2 降级配置
- 优雅降级不支持的 API 功能

---

## 8. 测试策略

### 8.1 功能测试

| 测试项 | 测试内容 | 预期结果 |
|--------|----------|----------|
| 提示词列表 | 加载所有提示词 | 显示完整列表 |
| 添加提示词 | 输入标题和内容 | 提示词添加成功 |
| 编辑提示词 | 修改提示词信息 | 修改后同步到云端 |
| 删除提示词 | 删除单个提示词 | 提示词从列表消失 |
| 搜索功能 | 输入关键词 | 实时过滤匹配结果 |
| 分类筛选 | 选择分类 | 只显示该分类提示词 |
| 收藏功能 | 标记/取消收藏 | 收藏状态正确切换 |
| 复制功能 | 点击复制按钮 | 内容复制到剪贴板 |
| **AI 功能** | | |
| AI API 配置 | 输入 API 密钥和端点 | 连接测试成功 |
| 提示词打分 | 点击打分按钮 | 返回 1-5 星评分和理由 |
| 提示词润色 | 点击润色按钮 | 返回优化内容和建议列表 |
| 应用润色 | 点击应用按钮 | 编辑区内容更新为润色后内容 |
| 功能开关 | 关闭/打开打分/润色 | 对应功能正常禁用/启用 |

### 8.2 兼容性测试

| 测试项 | 测试内容 | 预期结果 |
|--------|----------|----------|
| Chrome | 安装并使用所有功能 | 功能正常 |
| Edge | 安装并使用所有功能 | 功能正常 |
| Firefox | 安装并使用核心功能 | 核心功能正常 |
| 不同屏幕 | 在不同分辨率下使用 | 布局自适应 |

### 8.3 用户体验测试

| 测试项 | 测试内容 | 预期结果 |
|--------|----------|----------|
| 响应速度 | 操作响应时间 | < 500ms |
| 操作便捷性 | 完成常用操作步骤 | ≤ 3 步 |
| 界面友好性 | 首次使用理解成本 | 无需教程即可上手 |

### 8.4 测试工具

- **单元测试**：Vitest
- **端到端测试**：Playwright
- **代码质量**：ESLint + Prettier

---

## 9. 发布计划

### 9.1 打包流程

1. **构建生产版本**
   ```bash
   npm run build
   ```

2. **生成 ZIP 包**
   - 压缩 `dist` 目录
   - 包含必要的图标文件

3. **验证打包结果**
   - 在 Chrome 开发者模式下加载已解压扩展
   - 测试所有功能

### 9.2 审核流程

| 平台 | 审核周期 | 注意事项 |
|------|----------|----------|
| Chrome Web Store | 1-3 天 | 符合政策，无违规内容 |
| Microsoft Edge Add-ons | 1-5 天 | 符合政策 |
| Firefox Add-ons | 3-7 天 | 需提供详细说明 |

### 9.3 发布版本

| 版本 | 发布时间 | 内容 |
|------|----------|------|
| v1.0.0 | 2026年6月 | 初始版本，核心功能（提示词管理、分类、搜索、AI 打分/润色、快捷键） |
| v1.1.0 | 发布后2周 | 性能优化、Bug修复 |
| v1.2.0 | 发布后1个月 | 新功能迭代 |

### 9.4 插件安装与使用

#### 发布目录结构
```
dist/
├── assets/                # 构建后的资源文件
├── icons/                 # 插件图标（16/48/128/512 像素）
├── manifest.json          # 插件配置
├── background.js          # 后台服务脚本
├── popup.html             # 弹窗入口
└── options.html           # 设置页面入口
```

#### 安装步骤
1. 打开 Chrome/Edge 浏览器
2. 进入扩展管理页面（`chrome://extensions/`）
3. 开启「开发者模式」
4. 点击「加载已解压的扩展程序」
5. 选择 `extension/dist` 目录

#### 快捷键说明
- **默认快捷键**: `Ctrl+Shift+P`（Windows/Linux）或 `Command+Shift+P`（Mac）
- **自定义设置**: 访问 `chrome://extensions/shortcuts` 修改快捷键

---

## 10. 后续迭代规划

### 10.1 已完成功能

- [x] 提示词管理（列表、添加、编辑、删除、复制）
- [x] 分类管理（列表、筛选）
- [x] 搜索功能
- [x] 收藏功能
- [x] AI 辅助打分和润色（支持 OpenAI/智谱/DeepSeek）
- [x] AI API 配置（含连接测试）
- [x] 功能开关控制
- [x] 快捷键（默认 `Ctrl+Shift+P`）
- [x] 插件打包和发布

### 10.2 短期规划（1-3个月）

- [ ] 提示词模板功能
- [ ] 导入/导出提示词数据
- [ ] 多语言支持
- [ ] 暗色主题

### 10.3 中期规划（3-6个月）

- [ ] AI 辅助生成提示词
- [ ] 团队共享提示词库
- [ ] 智能推荐提示词

### 10.4 长期规划（6个月+）

- [ ] 跨浏览器数据同步
- [ ] 支持更多 AI 平台集成
- [ ] 提示词市场/分享社区
- [ ] 高级搜索和筛选功能

---

## 附录：API 接口参考

### 提示词 API（后端）
**基础 URL**: `http://prompt_api.dangdang.site/`

| 方法 | 路径 | 描述 |
|------|------|------|
| GET | `/prompts` | 获取所有提示词 |
| GET | `/prompts/{id}` | 获取单个提示词 |
| POST | `/prompts` | 创建提示词 |
| PUT | `/prompts/{id}` | 更新提示词 |
| DELETE | `/prompts/{id}` | 删除提示词 |

### 分类 API（后端）
**基础 URL**: `http://prompt_api.dangdang.site/`

| 方法 | 路径 | 描述 |
|------|------|------|
| GET | `/categories` | 获取所有分类 |
| GET | `/categories/{id}` | 获取单个分类 |
| POST | `/categories` | 创建分类 |
| PUT | `/categories/{id}` | 更新分类 |
| DELETE | `/categories/{id}` | 删除分类 |

### AI API（第三方）

#### OpenAI API
- **基础 URL**: `https://api.openai.com/v1/chat/completions`
- **模型**: `gpt-4` 或 `gpt-3.5-turbo`
- **请求方式**: POST
- **认证**: Bearer Token

#### 智谱 API
- **基础 URL**: `https://open.bigmodel.cn/api/paas/v4/chat/completions`
- **模型**: `glm-4`
- **请求方式**: POST
- **认证**: Bearer Token

#### DeepSeek API
- **基础 URL**: `https://api.deepseek.com/chat/completions`
- **模型**: `deepseek-chat`
- **请求方式**: POST
- **认证**: Bearer Token

---

**文档版本**: v1.1  
**创建日期**: 2026年6月  
**最后更新**: 2026年6月（新增 AI 功能）  
**适用项目**: 浏览器插件版提示词管理器