# Git源代码管理准备计划

## 一、当前项目结构分析

### 1.1 现状分析

当前项目目录结构如下：

```
prompt_manager/
├── .trae/                          # Trae AI工作目录
│   ├── documents/                  # 文档目录
│   └── specs/                      # 规范文档
├── api/                            # PHP后端API ✅
├── dist/                           # 编译输出目录 ❌ 需要清理
├── extension/                      # 浏览器插件 ✅
├── scripts/                        # 脚本目录
├── src/                            # uniapp源代码 ✅
├── static/                         # 静态资源
├── [各种配置文件散落在根目录]     ❌ 需要整理
```

### 1.2 存在的问题

1. **目录结构混乱** - 三个版本的代码没有清晰分离
2. **缺少统一文档** - 根目录下没有README.md
3. **缺少Git配置文件** - 没有.gitignore
4. **编译输出位置不当** - dist/目录在根目录
5. **配置文件混杂** - 多个项目的配置文件混在一起

---

## 二、重构方案

### 2.1 目录结构设计

```
prompt-manager/
├── .github/                        # GitHub相关文件
│   └── workflows/                  # GitHub Actions工作流
├── docs/                           # 项目文档
│   ├── images/                     # 文档图片
│   ├── deploy.md                   # 部署文档
│   └── api.md                      # API文档
├── backend/                        # PHP后端API（原api/）
│   ├── config/
│   ├── models/
│   ├── scripts/
│   ├── utils/
│   ├── index.php
│   ├── .htaccess
│   ├── .env.example
│   └── README.md
├── extension/                      # 浏览器插件（保持不变）
│   ├── src/
│   ├── public/
│   ├── dist/
│   ├── package.json
│   └── README.md
├── uniapp/                         # uniapp应用（原src/ + 相关文件）
│   ├── src/
│   ├── static/
│   ├── dist/
│   ├── package.json
│   ├── vite.config.ts
│   └── README.md
├── .gitignore                      # Git忽略文件
├── LICENSE                         # 开源许可证
├── README.md                       # 项目总览文档
├── CONTRIBUTING.md                 # 贡献指南
└── CODE_OF_CONDUCT.md              # 代码规范
```

### 2.2 重构步骤

#### 步骤1：创建新的目录结构

1. 创建 `docs/` 目录存放项目文档
2. 创建 `backend/` 目录，移动原 `api/` 内容
3. 创建 `uniapp/` 目录，移动原 `src/`、`static/` 及相关配置文件
4. 保留 `extension/` 目录不变
5. 保留 `.trae/` 目录在根目录（Trae AI工作区）

#### 步骤2：整理配置文件

将以下配置文件分别移动到对应目录：

**uniapp/目录：**
- package.json
- package-lock.json
- vite.config.ts
- tsconfig.json
- tsconfig.node.json
- .eslintrc.js
- manifest.json
- pages.json
- index.html
- 演示_index.html

**extension/目录（已正确）：**
- package.json
- package-lock.json
- vite.config.ts
- tsconfig.json
- tailwind.config.js
- postcss.config.js
- manifest.json

**backend/目录（已正确）：**
- 保持现有结构

#### 步骤3：创建根目录文档

1. **README.md** - 项目总览
   - 项目简介
   - 各版本功能介绍
   - 快速开始指南
   - 项目架构说明
   - 许可证信息

2. **.gitignore** - Git忽略配置
   - node_modules/
   - dist/
   - .env
   - IDE配置文件
   - 编译产物
   - 临时文件

3. **LICENSE** - 开源许可证（推荐MIT）

4. **CONTRIBUTING.md** - 贡献指南

#### 步骤4：各子目录README

为每个子项目创建独立的README.md：
- backend/README.md
- extension/README.md（已存在）
- uniapp/README.md

---

## 三、详细实施步骤

### 阶段一：文件移动与整理

| 操作 | 源路径 | 目标路径 |
|------|--------|----------|
| 重命名目录 | `api/` | `backend/` |
| 创建目录 | - | `docs/` |
| 创建目录 | - | `uniapp/` |
| 移动文件 | `src/` | `uniapp/src/` |
| 移动文件 | `static/` | `uniapp/static/` |
| 移动文件 | `package.json` | `uniapp/package.json` |
| 移动文件 | `package-lock.json` | `uniapp/package-lock.json` |
| 移动文件 | `vite.config.ts` | `uniapp/vite.config.ts` |
| 移动文件 | `tsconfig.json` | `uniapp/tsconfig.json` |
| 移动文件 | `tsconfig.node.json` | `uniapp/tsconfig.node.json` |
| 移动文件 | `.eslintrc.js` | `uniapp/.eslintrc.js` |
| 移动文件 | `manifest.json` | `uniapp/manifest.json` |
| 移动文件 | `pages.json` | `uniapp/pages.json` |
| 移动文件 | `index.html` | `uniapp/index.html` |
| 移动文件 | `演示_index.html` | `uniapp/演示_index.html` |
| 移动文件 | `dist/` | `uniapp/dist/` |
| 移动文档 | `.trae/documents/*` | `docs/` |
| 移动脚本 | `scripts/` | `docs/scripts/` |
| 移动文档 | `API_SERVER_SETUP.md` | `docs/` |
| 移动文档 | `API配置说明.md` | `docs/` |
| 移动文档 | `需求.md` | `docs/` |
| 删除文件 | `.htaccess` | -（移至backend/） |
| 删除文件 | `nginx.htaccess` | -（移至backend/） |
| 删除文件 | `.env` | -（移至backend/） |
| 删除文件 | `.env.example` | -（移至backend/） |

### 阶段二：创建Git标准文件

#### 1. .gitignore 文件

```gitignore
# Node modules
node_modules/

# Build outputs
dist/
build/

# Environment files
.env
.env.local

# IDE
.vscode/
.idea/
*.swp
*.swo

# OS files
.DS_Store
Thumbs.db

# Temporary files
*.log
*.tmp
*.crx
*.pem

# Browser extension
extension/dist.crx
extension/dist.pem

# Uniapp
uniapp/dist/
uniapp/unpackage/
```

#### 2. LICENSE 文件（MIT）

```
MIT License

Copyright (c) 2026 Prompt Manager

Permission is hereby granted...
```

#### 3. 根目录 README.md

```markdown
# Prompt Manager - 提示词管理器

一款跨平台的AI提示词管理工具，支持浏览器插件、微信小程序、H5网页等多端使用。

## 📦 项目结构

- **backend/** - PHP后端API服务
- **extension/** - Chrome浏览器插件
- **uniapp/** - 跨平台uniapp应用（H5、微信小程序等）
- **docs/** - 项目文档

## 🚀 快速开始

详见各子目录的README.md文档。

## 📄 许可证

MIT License
```

### 阶段三：各子项目文档

#### backend/README.md
- 项目介绍
- 安装部署
- API文档
- 数据库配置

#### extension/README.md
- 已存在，完善内容

#### uniapp/README.md
- 项目介绍
- 开发说明
- 各平台构建命令

---

## 四、Git最佳实践

### 4.1 分支管理策略

```
main (主分支，稳定版本)
├── develop (开发分支)
├── feature/xxx (功能分支)
└── hotfix/xxx (紧急修复分支)
```

### 4.2 提交规范

使用Conventional Commits规范：

- `feat:` 新功能
- `fix:` 修复bug
- `docs:` 文档更新
- `style:` 代码格式
- `refactor:` 重构
- `test:` 测试相关
- `chore:` 构建/工具相关

### 4.3 版本发布

使用语义化版本（Semantic Versioning）：

- v1.0.0 - 主版本号
- v1.1.0 - 次版本号
- v1.1.1 - 修订号

---

## 五、风险与注意事项

### 5.1 注意事项

1. **Git历史保留** - 文件移动后Git能追踪历史，无需担心丢失
2. **依赖处理** - 确保各子项目的package.json依赖正确
3. **构建路径** - 移动文件后需要调整构建配置的输出路径
4. **API地址** - 检查各项目中API地址配置

### 5.2 回滚方案

如果重构出现问题：
1. 使用Git checkout恢复
2. 或保留原始备份目录

---

## 六、验证清单

- [ ] 所有文件正确移动到目标位置
- [ ] .gitignore文件创建完成
- [ ] 根目录README.md创建完成
- [ ] 各子项目README.md创建/完善
- [ ] LICENSE文件添加
- [ ] 各子项目能够正常构建
- [ ] Git可以正常跟踪文件变化
- [ ] 删除旧的dist/等临时文件

---

## 七、后续步骤

1. 初始化Git仓库（如还未初始化）
2. 添加远程仓库（GitHub）
3. 进行首次提交
4. 创建主要分支
5. 添加GitHub保护规则
