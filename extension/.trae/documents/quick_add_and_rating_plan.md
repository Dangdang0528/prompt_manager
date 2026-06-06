# 浏览器插件功能增强计划

## 一、功能概述

本计划包含两个主要功能模块的开发与优化：

1. **一键添加提示词功能**：通过快捷键触发模态框，AI自动处理提示词
2. **评分数据保存优化**：修复评分数据未保存的问题，优化评分显示

---

## 二、现状分析

### 2.1 快捷键机制现状

**文件**: [manifest.json](file:///e:/WWWROOT/Trae_project/prompt_manager/extension/manifest.json#L29-L37)

```json
"commands": {
  "_execute_action": {
    "suggested_key": {
      "default": "Ctrl+Shift+P",
      "mac": "Command+Shift+P"
    },
    "description": "打开提示词管理器"
  }
}
```

- 目前只有一个快捷键 `_execute_action`，用于打开插件弹窗
- **缺少**：一键添加功能的专用快捷键

**文件**: [public/background.js](file:///e:/WWWROOT/Trae_project/prompt_manager/extension/public/background.js#L5-L10)

- 仅监听 `_execute_action` 命令
- **缺少**：`quick-add` 命令的处理逻辑

### 2.2 AI接口配置现状

**文件**: [src/stores/settings.ts](file:///e:/WWWROOT/Trae_project/prompt_manager/extension/src/stores/settings.ts#L12-L19)

- 已有 `aiApiKey`, `aiApiUrl`, `aiApiProvider` 配置项
- 功能开关：`enableRating`, `enablePolish`

**文件**: [src/utils/ai-api.ts](file:///e:/WWWROOT/Trae_project/prompt_manager/extension/src/utils/ai-api.ts#L127-L147)

- `ratePrompt()` 函数已实现评分功能
- `polishPrompt()` 函数已实现润色功能
- **缺少**：自动生成标题、分类、标签的AI函数

### 2.3 评分数据保存问题分析

**文件**: [src/components/PromptForm.vue](file:///e:/WWWROOT/Trae_project/prompt_manager/extension/src/components/PromptForm.vue#L241-L253)

```typescript
async function handleSubmit() {
  emit('save', {
    title: form.title.trim(),
    content: form.content.trim(),
    category_id: form.category_id,
    tags: [...form.tags]
    // ❌ 缺少 rating 和 rating_reason
  })
}
```

**问题**：
1. `handleSubmit` 函数没有保存评分结果
2. `ratingResult` 作为 prop 传入，但没有在提交时包含
3. Prompt 类型中有 `rating` 和 `rating_reason` 字段，但未被使用

**文件**: [src/stores/prompts.ts](file:///e:/WWWROOT/Trae_project/prompt_manager/extension/src/stores/prompts.ts#L63-L95)

- `addPrompt` 函数没有处理 `rating` 字段
- `updatePrompt` 函数没有处理 `rating` 字段

**文件**: [src/api/index.ts](file:///e:/WWWROOT/Trae_project/prompt_manager/extension/src/api/index.ts#L58-L77)

- API 客户端的 `createPrompt` 和 `updatePrompt` 没有包含 `rating` 字段

### 2.4 PromptCard 组件现状

**文件**: [src/components/PromptCard.vue](file:///e:/WWWROOT/Trae_project/prompt_manager/extension/src/components/PromptCard.vue)

- **缺少**：评分结果的显示逻辑
- Prompt 类型有 `rating` 和 `rating_reason` 字段，但组件没有展示

---

## 三、修改方案

### 3.1 一键添加功能实现

#### 3.1.1 新增快捷键命令

**修改文件**: `manifest.json`

```json
"commands": {
  "_execute_action": {
    "suggested_key": {
      "default": "Ctrl+Shift+P",
      "mac": "Command+Shift+P"
    },
    "description": "打开提示词管理器"
  },
  "quick-add": {
    "suggested_key": {
      "default": "Ctrl+Shift+A",
      "mac": "Command+Shift+A"
    },
    "description": "一键添加提示词"
  }
}
```

#### 3.1.2 更新 background.js

**修改文件**: `public/background.js`

- 监听 `quick-add` 命令
- 在当前页面注入模态框脚本或打开新窗口

#### 3.1.3 创建一键添加模态框组件

**新建文件**: `src/components/QuickAddModal.vue`

功能：
- 居中模态框，半透明遮罩背景
- 大文本输入框，支持粘贴
- 回车键触发AI处理
- 显示处理进度和结果
- AI接口配置检查提示

#### 3.1.4 新增AI自动处理函数

**修改文件**: `src/utils/ai-api.ts`

新增函数：
```typescript
// 自动生成标题
export async function generateTitle(content: string): Promise<string>

// 自动分类
export async function autoCategorize(content: string, categories: Category[]): Promise<string>

// 自动生成标签
export async function autoGenerateTags(content: string): Promise<string[]>

// 一键处理（组合以上功能）
export async function quickProcessPrompt(content: string, categories: Category[]): Promise<{
  title: string
  category_id: string
  tags: string[]
  rating: RatingResult
}>
```

#### 3.1.5 更新设置页面

**修改文件**: `src/options/App.vue`

- 添加一键添加快捷键设置项
- 提供跳转到 Chrome 快捷键设置页面的链接

#### 3.1.6 新增权限

**修改文件**: `manifest.json`

可能需要添加：
- `scripting` 权限：用于在当前页面注入模态框

### 3.2 评分数据保存修复

#### 3.2.1 修改 PromptForm 组件

**修改文件**: `src/components/PromptForm.vue`

```typescript
async function handleSubmit() {
  emit('save', {
    title: form.title.trim(),
    content: form.content.trim(),
    category_id: form.category_id,
    tags: [...form.tags],
    // ✅ 新增评分数据
    rating: props.ratingResult?.score,
    rating_reason: props.ratingResult?.reason
  })
}
```

#### 3.2.2 修改 prompts store

**修改文件**: `src/stores/prompts.ts`

- `addPrompt` 函数添加 `rating` 和 `rating_reason` 参数处理
- `updatePrompt` 函数添加 `rating` 和 `rating_reason` 参数处理

#### 3.2.3 修改 API 客户端

**修改文件**: `src/api/index.ts`

- `createPrompt` 接口添加 `rating` 和 `rating_reason` 字段
- `updatePrompt` 接口添加 `rating` 和 `rating_reason` 字段

#### 3.2.4 修改 PromptCard 组件

**修改文件**: `src/components/PromptCard.vue`

- 添加评分显示区域
- 展开时显示评分星级和理由

#### 3.2.5 添加评分保存日志

**修改文件**: `src/stores/prompts.ts`

- 添加详细的日志记录，追踪评分数据的保存流程

---

## 四、详细实施步骤

### 步骤1：修改 manifest.json

1. 添加 `quick-add` 快捷键命令
2. 添加 `scripting` 权限（如需要）

### 步骤2：更新 background.js

1. 添加 `quick-add` 命令监听
2. 实现打开模态框的逻辑

### 步骤3：创建 AI 自动处理函数

1. 在 `ai-api.ts` 中添加 AI 提示模板
2. 实现 `generateTitle` 函数
3. 实现 `autoCategorize` 函数
4. 实现 `autoGenerateTags` 函数
5. 实现 `quickProcessPrompt` 组合函数

### 步骤4：创建 QuickAddModal 组件

1. 创建组件文件
2. 实现模态框 UI
3. 实现输入和 AI 处理逻辑
4. 实现结果展示和保存

### 步骤5：修改 PromptForm 组件

1. 修改 `handleSubmit` 函数，保存评分数据
2. 添加评分数据到 emit 参数

### 步骤6：修改 prompts store

1. 修改 `addPrompt` 函数，处理评分字段
2. 修改 `updatePrompt` 函数，处理评分字段
3. 添加日志记录

### 步骤7：修改 API 客户端

1. 修改 `createPrompt` 接口
2. 修改 `updatePrompt` 接口

### 步骤8：修改 PromptCard 组件

1. 添加评分显示区域
2. 实现展开时显示评分详情

### 步骤9：更新设置页面

1. 添加快捷键设置说明
2. 添加跳转链接

### 步骤10：测试验证

1. 测试一键添加功能
2. 测试评分数据保存（本地模式）
3. 测试评分数据保存（服务器模式）
4. 测试评分显示

---

## 五、新增文件清单

| 文件路径 | 说明 |
|---------|------|
| `src/components/QuickAddModal.vue` | 一键添加模态框组件 |
| `src/content/quick-add-inject.ts` | 内容脚本（注入模态框到当前页面） |

---

## 六、修改文件清单

| 文件路径 | 修改内容 |
|---------|---------|
| `manifest.json` | 添加快捷键命令、权限 |
| `public/background.js` | 添加命令监听 |
| `src/utils/ai-api.ts` | 添加AI自动处理函数 |
| `src/components/PromptForm.vue` | 保存评分数据 |
| `src/stores/prompts.ts` | 处理评分字段 |
| `src/api/index.ts` | API接口添加评分字段 |
| `src/components/PromptCard.vue` | 显示评分结果 |
| `src/options/App.vue` | 快捷键设置说明 |
| `src/types/index.ts` | 可能需要更新类型定义 |

---

## 七、风险与注意事项

### 7.1 快捷键冲突

- 用户可能已设置其他扩展使用相同快捷键
- 解决方案：在设置页面提示用户自定义快捷键

### 7.2 AI接口未配置

- 用户未配置AI接口时，一键添加功能不可用
- 解决方案：显示明确提示"本功能需要配置AI接口"

### 7.3 后端API兼容性

- 后端API可能不支持 `rating` 和 `rating_reason` 字段
- 解决方案：需要确认后端API是否支持，或添加字段支持

### 7.4 内容脚本注入

- 部分页面可能禁止内容脚本注入
- 解决方案：优雅降级，提示用户使用弹窗添加

---

## 八、验证方案

### 8.1 一键添加功能验证

1. 按 `Ctrl+Shift+A` 触发模态框
2. 输入提示词内容，按回车
3. 验证AI生成标题、分类、标签、评分
4. 验证数据保存成功

### 8.2 评分保存验证

**本地模式**：
1. 对提示词进行评分
2. 保存提示词
3. 刷新页面，验证评分数据存在
4. 检查 `chrome.storage.local` 中的数据

**服务器模式**：
1. 对提示词进行评分
2. 保存提示词
3. 刷新页面，验证评分数据存在
4. 检查服务器返回的数据

### 8.3 评分显示验证

1. 查看已评分的提示词
2. 展开提示词，验证评分星级显示
3. 验证评分理由显示

---

## 九、依赖说明

- 无需新增外部依赖
- 使用现有的 AI API 调用机制
- 使用现有的 Chrome Extension API
