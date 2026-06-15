# PC端导航栏和页脚修复计划

## 概述
修复PC端导航栏显示、active状态同步、暗色模式切换以及实现PC端页脚功能。

## 当前状态分析

### 1. 导航栏问题
- **tag.vue**: PC端使用 `<PcTag v-else />`，但 PcTag 组件内部没有包含 PcHeader，导致导航栏不显示
- **category.vue**: 同样问题，PcCategory 组件没有 PcHeader
- **PcHeader.vue**: `activeNav` 状态是组件内部 ref，不与路由同步，刷新页面后状态丢失

### 2. 暗色模式问题
- **PcHeader.vue**: 背景色硬编码为白色渐变 `linear-gradient(180deg, rgba(255,255,255,0.98)...)`，不响应暗色模式
- **theme.ts**: `applyTheme()` 只在 `html` 上添加 `pc-dark` 类，但 PcHeader 样式没有使用 CSS 变量

### 3. 底部导航问题
- **pages.json**: tabBar 配置会在所有页面显示，包括PC端
- PC端页面没有隐藏 tabBar 的机制

### 4. 页脚缺失
- 所有PC端页面都没有统一的页脚组件

## 修改方案

### 任务1: 修复标签页导航栏显示
**文件**: `uniapp/src/pages/tag/tag.vue`

**修改内容**:
- 在 PC端内容区域添加 `<PcHeader />` 组件
- 调整 PcTag 组件的 padding-top 以适应导航栏

```vue
<view v-else class="pc-content">
  <PcHeader />
  <PcTag />
</view>
```

### 任务2: 修复分类页响应式布局
**文件**: `uniapp/src/pages/category/category.vue`

**修改内容**:
- 在 PC端内容区域添加 `<PcHeader />` 组件
- 调整 PcCategory 组件的 padding-top

```vue
<view v-else class="pc-content">
  <PcHeader />
  <PcCategory />
</view>
```

### 任务3: 修复导航栏active状态同步
**文件**: `uniapp/src/components/pc/PcHeader.vue`

**修改内容**:
1. 使用 Vue Router/uni-app 获取当前路由
2. 根据路由自动设置 activeNav 状态
3. 使用 `onMounted` 和路由监听同步状态

```typescript
import { useRoute } from 'vue-router' // 或使用 uni-app 的方法

// 根据路由路径判断 activeNav
function getActiveNavFromRoute(): string {
  const path = getCurrentPageRoute()
  if (path.includes('/pages/index/index')) return 'home'
  if (path.includes('/pages/category/category')) return 'category'
  if (path.includes('/pages/tag/tag')) return 'tags'
  if (path.includes('/pages/import/import')) return 'import'
  if (path.includes('/pages/about/about')) return 'about'
  return 'home'
}
```

### 任务4: 修复暗色模式切换
**文件**: `uniapp/src/components/pc/PcHeader.vue`

**修改内容**:
1. 移除硬编码的白色背景
2. 使用 CSS 变量 `var(--pc-bg-surface)` 作为背景
3. 添加暗色模式下的样式适配

```scss
.pc-header {
  background: var(--pc-bg-surface, #FFFFFF);
  // 移除硬编码的白色渐变
}
```

### 任务5: 隐藏PC端底部导航栏
**文件**: `uniapp/src/App.vue`

**修改内容**:
- 添加全局样式隐藏PC端的 tabBar
- 使用媒体查询或设备检测

```scss
/* PC端隐藏底部导航栏 */
@media screen and (min-width: 768px) {
  uni-tabbar {
    display: none !important;
  }
}
```

### 任务6: 创建PcFooter组件
**新文件**: `uniapp/src/components/pc/PcFooter.vue`

**内容**:
- 网站介绍
- 版权信息
- 联系方式
- 快速链接

### 任务7: 集成PcFooter到所有PC端页面
**文件**:
- `uniapp/src/pages/index/index.vue`
- `uniapp/src/pages/tag/tag.vue`
- `uniapp/src/pages/category/category.vue`
- `uniapp/src/pages/about/about.vue`
- `uniapp/src/pages/import/import.vue`

**修改内容**:
- 在每个PC端页面底部添加 `<PcFooter />`

## 文件修改清单

| 文件路径 | 操作 | 说明 |
|---------|------|------|
| `src/pages/tag/tag.vue` | 编辑 | 添加 PcHeader，调整布局 |
| `src/pages/category/category.vue` | 编辑 | 添加 PcHeader，调整布局 |
| `src/components/pc/PcHeader.vue` | 编辑 | 修复active状态同步、暗色模式 |
| `src/components/pc/PcTag.vue` | 编辑 | 移除顶部padding（由页面控制） |
| `src/components/pc/PcCategory.vue` | 编辑 | 移除顶部padding |
| `src/components/pc/PcAbout.vue` | 编辑 | 移除顶部padding |
| `src/components/pc/PcFooter.vue` | 新建 | 创建PC端页脚组件 |
| `src/App.vue` | 编辑 | 添加PC端隐藏tabBar样式 |
| `src/styles/pc.scss` | 编辑 | 添加暗色模式下PcHeader样式 |

## 验证步骤

1. **导航栏显示测试**:
   - 访问 `/pages/tag/tag` 和 `/pages/category/category`
   - 确认顶部导航栏正确显示

2. **active状态测试**:
   - 点击各导航项
   - 刷新页面，确认状态保持
   - 切换路由，确认状态同步

3. **暗色模式测试**:
   - 点击暗色模式切换按钮
   - 确认导航栏背景色变化
   - 确认文字颜色对比度符合标准

4. **底部导航测试**:
   - PC端确认 tabBar 不显示
   - 移动端确认 tabBar 正常显示

5. **页脚测试**:
   - 所有PC端页面底部显示页脚
   - 页脚样式一致
   - 响应式布局正常

## 假设与决策

1. **假设**: PC端最小宽度为 768px（标准平板/桌面断点）
2. **决策**: 使用 CSS 媒体查询隐藏 tabBar，而非修改 pages.json
3. **决策**: PcHeader 的 active 状态通过路由路径判断，而非手动设置
4. **决策**: 页脚内容与现有 PcAbout 的 footer-section 类似，可复用设计