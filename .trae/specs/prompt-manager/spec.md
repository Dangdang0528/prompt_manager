# 提示词管理器 - 产品需求文档

## Overview
- **Summary**: 一款跨平台提示词管理软件，支持在Windows、macOS及移动操作系统上运行，具备提示词的创建、编辑、分类、搜索、管理功能，并集成"打分"和"润色"两个AI辅助功能模块。
- **Purpose**: 帮助用户高效管理和优化AI提示词，提升AI交互体验和工作效率。
- **Target Users**: AI用户、开发者、内容创作者、产品经理等需要频繁使用提示词的人群。

## Goals
- 实现跨平台运行（Windows、macOS、iOS、Android）
- 提供完整的提示词CRUD功能
- 支持提示词分类和标签管理
- 实现AI打分功能（1-5星评分）
- 实现AI润色功能
- 支持API配置管理
- 提供数据导入导出功能

## Non-Goals (Out of Scope)
- 不提供AI模型训练功能
- 不提供云端同步服务（本地优先架构）
- 不支持多人协作功能

## Background & Context
- 基于Uniapp框架实现跨平台开发
- 采用本地优先架构，使用SQLite存储数据
- 移动端界面需遵循马卡龙色系设计规范
- 需要调用外部大模型API实现打分和润色功能

## Functional Requirements
- **FR-1**: 提示词管理 - 支持创建、编辑、删除提示词
- **FR-2**: 分类管理 - 支持创建、编辑、删除分类，支持拖拽排序
- **FR-3**: 搜索功能 - 支持关键词搜索、分类筛选
- **FR-4**: 复制功能 - 一键复制提示词到剪贴板
- **FR-5**: 打分功能 - 调用AI对提示词进行1-5星评分
- **FR-6**: 润色功能 - 调用AI优化提示词内容
- **FR-7**: API配置 - 支持配置大模型API密钥和端点URL
- **FR-8**: 数据管理 - 支持JSON格式的数据导入导出
- **FR-9**: 收藏功能 - 支持提示词收藏/取消收藏
- **FR-10**: 主题切换 - 支持浅色/深色/薰衣草主题

## Non-Functional Requirements
- **NFR-1**: 跨平台兼容性 - 支持Windows、macOS、iOS、Android
- **NFR-2**: 响应式设计 - 适配PC端和移动端不同屏幕尺寸
- **NFR-3**: 性能要求 - 列表加载时间<500ms，搜索响应<300ms
- **NFR-4**: 错误处理 - API调用失败时给出明确提示
- **NFR-5**: 用户体验 - 流畅的动画效果和交互反馈

## Constraints
- **Technical**: Uniapp + Vue 3 + TypeScript + Pinia + SQLite
- **Business**: 本地优先架构，无云端依赖
- **Dependencies**: 需要外部大模型API服务支持

## Assumptions
- 用户已有大模型API密钥
- 用户理解基本的提示词使用方式
- 网络连接正常时才能使用AI打分和润色功能

## Acceptance Criteria

### AC-1: 提示词列表展示
- **Given**: 用户打开首页
- **When**: 页面加载完成
- **Then**: 显示提示词卡片列表，包含标题、预览内容、分类标签和操作按钮
- **Verification**: `programmatic`

### AC-2: 提示词搜索功能
- **Given**: 用户在搜索框输入关键词
- **When**: 输入完成后触发搜索
- **Then**: 列表只显示匹配的提示词，支持防抖搜索
- **Verification**: `programmatic`

### AC-3: 提示词分类筛选
- **Given**: 用户点击分类标签
- **When**: 选择某一分类
- **Then**: 列表只显示该分类下的提示词
- **Verification**: `programmatic`

### AC-4: 提示词创建
- **Given**: 用户点击添加按钮
- **When**: 填写标题、内容、分类、标签后保存
- **Then**: 提示词成功保存到数据库并显示在列表中
- **Verification**: `programmatic`

### AC-5: 提示词编辑
- **Given**: 用户选择一个提示词进行编辑
- **When**: 修改内容后保存
- **Then**: 提示词成功更新
- **Verification**: `programmatic`

### AC-6: 提示词删除
- **Given**: 用户选择删除提示词
- **When**: 确认删除操作
- **Then**: 提示词从数据库和列表中移除
- **Verification**: `programmatic`

### AC-7: 一键复制功能
- **Given**: 用户点击复制按钮
- **When**: 复制操作执行
- **Then**: 提示词内容复制到剪贴板，显示"复制成功"提示
- **Verification**: `human-judgment`

### AC-8: 提示词打分功能
- **Given**: 用户进入编辑页面并填写提示词内容
- **When**: 点击"打分"按钮
- **Then**: 调用AI API进行评分，显示1-5星评分结果和评分理由
- **Verification**: `programmatic`

### AC-9: 提示词润色功能
- **Given**: 用户进入编辑页面并填写提示词内容
- **When**: 点击"润色"按钮
- **Then**: 调用AI API优化提示词，显示润色后的内容
- **Verification**: `programmatic`

### AC-10: API配置管理
- **Given**: 用户进入设置页面的API配置项
- **When**: 输入API密钥和端点URL并保存
- **Then**: 配置信息成功保存，后续AI调用使用新配置
- **Verification**: `programmatic`

### AC-11: 数据导入导出
- **Given**: 用户在设置页面选择导入/导出功能
- **When**: 选择文件并确认操作
- **Then**: 数据成功导入或导出为JSON文件
- **Verification**: `programmatic`

### AC-12: 主题切换
- **Given**: 用户在设置页面选择主题
- **When**: 切换主题选项
- **Then**: 界面颜色风格随之变化
- **Verification**: `human-judgment`

### AC-13: API错误处理
- **Given**: API密钥无效或网络连接失败
- **When**: 用户尝试使用打分或润色功能
- **Then**: 显示明确的错误提示信息
- **Verification**: `programmatic`

## Open Questions
- [ ] 是否需要支持多种大模型提供商？
- [ ] 是否需要支持批量打分/润色功能？
- [ ] 是否需要支持提示词模板功能？