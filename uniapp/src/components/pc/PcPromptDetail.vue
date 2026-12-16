<template>
  <div class="pc-detail-container">
    <div class="detail-header">
      <button class="back-btn" @click="goBack">
        <text>← 返回列表</text>
      </button>
      <div class="header-actions">
        <button 
          class="action-btn" 
          :class="{ active: isFavorite }"
          @click="toggleFavorite"
        >
          <text>{{ isFavorite ? '⭐ 已收藏' : '☆ 收藏' }}</text>
        </button>
        <button class="action-btn primary" @click="goToEdit">
          <text>编辑提示词</text>
        </button>
      </div>
    </div>

    <div v-if="isLoading" class="loading-state">
      <div class="loading-spinner"></div>
      <text class="loading-text">加载中...</text>
    </div>

    <div v-else-if="!prompt" class="empty-state">
      <text class="empty-icon">📭</text>
      <text class="empty-text">提示词不存在</text>
      <button class="empty-btn" @click="goBack">返回列表</button>
    </div>

    <div v-else class="detail-content">
      <div class="main-card">
        <div class="card-header">
          <div 
            class="cat-icon" 
            :style="{ background: colorMix(categoryColor, 15) }"
          >
            <text>{{ categoryIcon }}</text>
          </div>
          <div class="header-info">
            <h1 class="prompt-title">{{ prompt.title }}</h1>
            <div class="meta-row">
              <span class="meta-tag" :style="{ background: categoryColor }">
                {{ categoryName }}
              </span>
              <span class="meta-item">{{ formatTime(prompt.updated_at) }}</span>
              <span class="meta-item">{{ formatTime(prompt.created_at) }}</span>
            </div>
          </div>
        </div>

        <div class="rating-section" v-if="prompt.rating && prompt.rating > 0">
          <div class="rating-label">AI评分</div>
          <div class="rating-stars">
            <span 
              v-for="i in 5" 
              :key="i" 
              class="star" 
              :class="{ active: i <= (prompt.rating || 0) }"
            >★</span>
          </div>
          <div v-if="prompt.rating_reason" class="rating-reason">
            {{ prompt.rating_reason }}
          </div>
        </div>

        <div class="content-section">
          <div class="section-header">
            <h2 class="section-title">提示词内容</h2>
            <button class="copy-btn" @click="copyContent">
              <text class="copy-icon">📋</text>
              <text class="copy-text">{{ copyText }}</text>
            </button>
          </div>
          <pre class="content-text">{{ prompt.content }}</pre>
        </div>

        <div class="tags-section">
          <div class="section-header">
            <h2 class="section-title">标签</h2>
          </div>
          <div class="tags-list">
            <span 
              v-for="(tag, index) in prompt.tags" 
              :key="index"
              class="tag-item"
              :style="{ 
                background: colorMix(categoryColor, 10),
                color: colorMix(categoryColor, 70)
              }"
            >
              {{ tag }}
            </span>
            <span v-if="!prompt.tags || prompt.tags.length === 0" class="no-tags">
              暂无标签
            </span>
          </div>
        </div>

        <div class="usage-section">
          <div class="section-header">
            <h2 class="section-title">使用说明</h2>
          </div>
          <div class="usage-content">
            <div class="usage-item">
              <text class="usage-icon">💡</text>
              <div class="usage-info">
                <text class="usage-title">使用方法</text>
                <text class="usage-desc">将此提示词复制到支持AI对话的平台中，即可获取相应的回复结果。</text>
              </div>
            </div>
            <div class="usage-item">
              <text class="usage-icon">🎯</text>
              <div class="usage-info">
                <text class="usage-title">适用场景</text>
                <text class="usage-desc">根据提示词内容，适用于{{ categoryName }}相关的任务和场景。</text>
              </div>
            </div>
            <div class="usage-item">
              <text class="usage-icon">✨</text>
              <div class="usage-info">
                <text class="usage-title">优化建议</text>
                <text class="usage-desc">可以根据实际需求调整提示词中的参数和约束条件，以获得更好的效果。</text>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="sidebar">
        <div class="side-card related-card">
          <div class="card-header">
            <h3 class="card-title">相关提示词</h3>
          </div>
          <div v-if="relatedPrompts.length > 0" class="related-list">
            <div 
              v-for="rp in relatedPrompts" 
              :key="rp.id"
              class="related-item"
              :style="{ '--item-accent': getCategoryColor(rp.category_id) }"
              @click="goToDetail(rp.id)"
            >
              <div class="related-icon" :style="{ background: colorMix(getCategoryColor(rp.category_id), 15) }">
                <text>{{ getCategoryIcon(rp.category_id) }}</text>
              </div>
              <div class="related-info">
                <text class="related-title">{{ rp.title }}</text>
                <text class="related-category">{{ getCategoryName(rp.category_id) }}</text>
              </div>
            </div>
          </div>
          <div v-else class="related-empty">
            <text>暂无相关提示词</text>
          </div>
        </div>

        <div class="side-card stats-card">
          <div class="card-header">
            <h3 class="card-title">统计信息</h3>
          </div>
          <div class="stats-grid">
            <div class="stat-item">
              <text class="stat-value">{{ totalPrompts }}</text>
              <text class="stat-label">总提示词</text>
            </div>
            <div class="stat-item">
              <text class="stat-value">{{ categoryPrompts }}</text>
              <text class="stat-label">同分类</text>
            </div>
            <div class="stat-item">
              <text class="stat-value">{{ favoriteCount }}</text>
              <text class="stat-label">收藏数</text>
            </div>
          </div>
        </div>

        <div class="side-card quick-actions">
          <div class="card-header">
            <h3 class="card-title">快捷操作</h3>
          </div>
          <div class="action-list">
            <button class="action-item" @click="goToAdd">
              <text class="action-icon">+</text>
              <text class="action-text">添加新提示词</text>
            </button>
            <button class="action-item" @click="goToList">
              <text class="action-icon">📋</text>
              <text class="action-text">查看全部列表</text>
            </button>
            <button class="action-item" @click="goToCategory">
              <text class="action-icon">📁</text>
              <text class="action-text">分类管理</text>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usePromptStore } from '@/stores/prompt'
import { useCategoryStore } from '@/stores/category'
import type { Prompt } from '@/types'

const promptStore = usePromptStore()
const categoryStore = useCategoryStore()

const prompt = ref<Prompt | null>(null)
const isLoading = ref(false)
const copyText = ref('一键复制')

const isFavorite = computed(() => {
  if (!prompt.value) return false
  if (typeof prompt.value.is_favorite === 'number') {
    return prompt.value.is_favorite === 1
  }
  return prompt.value.is_favorite === true
})

const categoryColor = computed(() => {
  if (!prompt.value?.category_id) return '#5DC994'
  const category = categoryStore.getCategoryById(prompt.value.category_id)
  return category?.color || '#5DC994'
})

const categoryName = computed(() => {
  if (!prompt.value?.category_id) return '未分类'
  const category = categoryStore.getCategoryById(prompt.value.category_id)
  return category?.name || '未分类'
})

const categoryIcon = computed(() => {
  const icons: Record<string, string> = {
    writing: '✍️', code: '💻', translate: '🌐',
    image: '🖼', analysis: '📊', chat: '💬'
  }
  const name = categoryName.value || ''
  if (name.includes('写作')) return icons.writing
  if (name.includes('代码')) return icons.code
  if (name.includes('翻译')) return icons.translate
  if (name.includes('图像')) return icons.image
  if (name.includes('分析')) return icons.analysis
  if (name.includes('对话')) return icons.chat
  return '📝'
})

const relatedPrompts = computed(() => {
  if (!prompt.value) return []
  return promptStore.prompts
    .filter(p => p.id !== prompt.value?.id && p.category_id === prompt.value?.category_id)
    .slice(0, 5)
})

const totalPrompts = computed(() => promptStore.prompts.length)

const categoryPrompts = computed(() => {
  if (!prompt.value?.category_id) return 0
  return promptStore.prompts.filter(p => p.category_id === prompt.value?.category_id).length
})

const favoriteCount = computed(() => {
  return promptStore.prompts.filter(p => p.is_favorite).length
})

onMounted(async () => {
  await loadData()
})

async function loadData() {
  isLoading.value = true
  try {
    const pages = getCurrentPages()
    const currentPage = pages[pages.length - 1]
    const options = (currentPage as any)?.options || {}
    const promptId = options.id

    if (promptId) {
      prompt.value = await promptStore.getPrompt(promptId)
    }

    await categoryStore.loadCategories()
  } catch (error) {
    console.error('Failed to load data:', error)
    uni.showToast({ title: '加载失败', icon: 'none' })
  } finally {
    isLoading.value = false
  }
}

function getCategoryColor(categoryId: string): string {
  const category = categoryStore.getCategoryById(categoryId)
  return category?.color || '#5DC994'
}

function getCategoryName(categoryId: string): string {
  const category = categoryStore.getCategoryById(categoryId)
  return category?.name || '未分类'
}

function getCategoryIcon(categoryId: string): string {
  const icons: Record<string, string> = {
    writing: '✍️', code: '💻', translate: '🌐',
    image: '🖼', analysis: '📊', chat: '💬'
  }
  const category = categoryStore.getCategoryById(categoryId)
  const name = category?.name || ''
  if (name.includes('写作')) return icons.writing
  if (name.includes('代码')) return icons.code
  if (name.includes('翻译')) return icons.translate
  if (name.includes('图像')) return icons.image
  if (name.includes('分析')) return icons.analysis
  if (name.includes('对话')) return icons.chat
  return '📝'
}

function colorMix(color: string, percent: number): string {
  const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(color)
  if (!result) return `rgba(93, 201, 148, ${percent / 100})`
  return `rgba(${parseInt(result[1], 16)}, ${parseInt(result[2], 16)}, ${parseInt(result[3], 16)}, ${percent / 100})`
}

function formatTime(timestamp: number | string | undefined): string {
  if (!timestamp) return '无'
  const date = new Date(typeof timestamp === 'string' ? timestamp : timestamp)
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`
}

async function copyContent() {
  if (!prompt.value?.content) return
  await uni.setClipboardData({ data: prompt.value.content })
  copyText.value = '已复制'
  setTimeout(() => {
    copyText.value = '一键复制'
  }, 1500)
  uni.showToast({ title: '已复制到剪贴板', icon: 'success' })
}

async function toggleFavorite() {
  if (!prompt.value) return
  try {
    await promptStore.toggleFavorite(prompt.value.id)
    await loadData()
    uni.showToast({
      title: isFavorite.value ? '已取消收藏' : '已收藏',
      icon: 'success',
    })
  } catch (error) {
    uni.showToast({ title: '操作失败', icon: 'none' })
  }
}

function goBack() {
  uni.navigateBack()
}

function goToEdit() {
  if (!prompt.value) return
  uni.navigateTo({ url: `/pages/edit/edit?id=${prompt.value.id}` })
}

function goToDetail(id: string) {
  uni.redirectTo({ url: `/pages/detail/detail?id=${id}` })
}

function goToAdd() {
  uni.navigateTo({ url: '/pages/edit/edit' })
}

function goToList() {
  uni.navigateTo({ url: '/pages/list/list' })
}

function goToCategory() {
  uni.navigateTo({ url: '/pages/category/category' })
}
</script>

<style lang="scss" scoped>
.pc-detail-container {
  padding: 104px 28px 48px;
  max-width: 1400px;
  margin: 0 auto;
}

.detail-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--pc-border-color, #E2E8F0);
}

.back-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  border-radius: 6px;
  background: var(--pc-bg-surface, #FFFFFF);
  cursor: pointer;
  color: var(--pc-text-primary, #1E293B);
  font-size: 13px;
  font-weight: 500;
  transition: background-color 0.15s ease, border-color 0.15s ease;
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    border-color: var(--pc-text-primary, #1E293B);
  }
}

.header-actions {
  display: flex;
  gap: 8px;
}

.action-btn {
  padding: 6px 14px;
  border-radius: 6px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  background: var(--pc-bg-surface, #FFFFFF);
  cursor: pointer;
  color: var(--pc-text-primary, #1E293B);
  font-size: 13px;
  font-weight: 500;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    border-color: var(--pc-text-primary, #1E293B);
  }
  
  &.active {
    background: rgba(251, 191, 36, 0.1);
    border-color: #FBBF24;
    color: #92400E;
  }
  
  &.primary {
    background: var(--pc-text-primary, #1E293B);
    border-color: var(--pc-text-primary, #1E293B);
    color: #FFFFFF;
    
    &:hover {
      background: #0F172A;
      border-color: #0F172A;
    }
  }
}

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 120px 20px;
}

.loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid var(--pc-border-color, #E2E8F0);
  border-top-color: var(--pc-text-primary, #1E293B);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.loading-text {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  margin-top: 16px;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 120px 20px;
}

.empty-icon {
  font-size: 64px;
  margin-bottom: 20px;
  opacity: 0.7;
}

.empty-text {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  margin-bottom: 28px;
}

.empty-btn {
  padding: 8px 20px;
  background: var(--pc-text-primary, #1E293B);
  border: none;
  border-radius: 6px;
  color: #FFFFFF;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: background-color 0.15s ease;
  
  &:hover {
    background: #0F172A;
  }
}

.detail-content {
  display: grid;
  grid-template-columns: 1fr 320px;
  gap: 24px;
}

@media screen and (max-width: 1200px) {
  .detail-content {
    grid-template-columns: 1fr;
  }
}

.main-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 10px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  overflow: hidden;
}

.card-header {
  display: flex;
  gap: 18px;
  padding: 22px;
  background: var(--pc-bg-surface, #FFFFFF);
  border-bottom: 1px solid var(--pc-border-color, #E2E8F0);
}

.cat-icon {
  width: 56px;
  height: 56px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 26px;
  flex-shrink: 0;
}

.header-info {
  flex: 1;
}

.prompt-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 10px;
  letter-spacing: -0.1px;
}

.meta-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.meta-tag {
  padding: 3px 12px;
  border-radius: 4px;
  color: #FFFFFF;
  font-size: 12px;
  font-weight: 500;
}

.meta-item {
  font-size: 12px;
  color: var(--pc-text-muted, #64748B);
}

.rating-section {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 22px;
  background: var(--pc-bg-hover, #F8FAFC);
  border-bottom: 1px solid var(--pc-border-color, #E2E8F0);
}

.rating-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
}

.rating-stars {
  display: flex;
  gap: 4px;
}

.star {
  font-size: 18px;
  color: #E2E8F0;
  transition: color 0.15s ease;
  
  &.active {
    color: #FBBF24;
  }
}

.rating-reason {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
  margin-left: 8px;
  flex: 1;
}

.content-section {
  padding: 22px;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 14px;
}

.section-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin: 0;
}

.copy-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 5px 12px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  border-radius: 6px;
  background: transparent;
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease;
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    border-color: var(--pc-text-primary, #1E293B);
  }
}

.copy-icon {
  font-size: 13px;
}

.copy-text {
  font-size: 12px;
  font-weight: 500;
  color: var(--pc-text-primary, #1E293B);
}

.content-text {
  background: var(--pc-bg-hover, #F8FAFC);
  border: 1px solid var(--pc-border-color, #E2E8F0);
  border-radius: 8px;
  padding: 20px;
  font-size: 13px;
  color: var(--pc-text-primary, #1E293B);
  line-height: 1.8;
  white-space: pre-wrap;
  word-break: break-all;
  margin: 0;
  font-family: 'SF Mono', ui-monospace, Menlo, Monaco, Consolas, monospace;
}

.tags-section {
  padding: 0 22px 22px;
}

.tags-list {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.tag-item {
  padding: 3px 10px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 500;
}

.no-tags {
  font-size: 13px;
  color: var(--pc-text-muted, #94A3B8);
}

.usage-section {
  padding: 0 22px 22px;
  border-top: 1px solid var(--pc-border-color, #E2E8F0);
}

.usage-content {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.usage-item {
  display: flex;
  gap: 12px;
  padding: 14px;
  background: var(--pc-bg-hover, #F8FAFC);
  border: 1px solid var(--pc-border-color, #E2E8F0);
  border-radius: 8px;
  transition: background-color 0.15s ease;
  
  &:hover {
    background: var(--pc-bg-surface, #FFFFFF);
  }
}

.usage-icon {
  font-size: 22px;
  flex-shrink: 0;
}

.usage-info {
  flex: 1;
}

.usage-title {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin-bottom: 4px;
}

.usage-desc {
  font-size: 12px;
  color: var(--pc-text-muted, #64748B);
  line-height: 1.6;
}

.sidebar {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.side-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 10px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  overflow: hidden;
}

.side-card .card-header {
  padding: 14px 18px;
  background: var(--pc-bg-surface, #FFFFFF);
  border-bottom: 1px solid var(--pc-border-color, #E2E8F0);
}

.side-card .card-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin: 0;
}

.related-list {
  padding: 10px;
}

.related-item {
  display: flex;
  gap: 10px;
  padding: 10px;
  border-radius: 6px;
  cursor: pointer;
  transition: background-color 0.15s ease;
  margin-bottom: 6px;
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
  }
  
  &:last-child {
    margin-bottom: 0;
  }
}

.related-icon {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  flex-shrink: 0;
}

.related-info {
  flex: 1;
  min-width: 0;
}

.related-title {
  display: block;
  font-size: 13px;
  font-weight: 500;
  color: var(--pc-text-primary, #1E293B);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.related-category {
  font-size: 11px;
  color: var(--pc-text-muted, #64748B);
}

.related-empty {
  padding: 28px 18px;
  text-align: center;
  font-size: 12px;
  color: var(--pc-text-muted, #94A3B8);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  padding: 16px;
  gap: 10px;
}

.stat-item {
  text-align: center;
  padding: 12px 8px;
  background: var(--pc-bg-hover, #F8FAFC);
  border-radius: 6px;
}

.stat-value {
  display: block;
  font-size: 22px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  font-variant-numeric: tabular-nums;
}

.stat-label {
  font-size: 11px;
  color: var(--pc-text-muted, #64748B);
  margin-top: 4px;
  font-weight: 500;
}

.action-list {
  padding: 8px;
}

.action-item {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 10px 14px;
  border: none;
  border-radius: 6px;
  background: transparent;
  cursor: pointer;
  transition: background-color 0.15s ease;
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
  }
}

.action-icon {
  font-size: 16px;
}

.action-text {
  font-size: 13px;
  font-weight: 500;
  color: var(--pc-text-primary, #1E293B);
  text-align: left;
}
</style>
