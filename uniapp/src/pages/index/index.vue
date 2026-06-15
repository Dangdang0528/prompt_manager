<template>
  <!-- #ifdef H5 -->
  <view v-if="isPC" class="pc-container">
    <PcHeader />
    <main class="pc-main-content">
      <PcSearch :totalCount="totalCount" />
      <PcCategoryNav 
        :selectedId="promptStore.selectedCategoryId" 
        @select="handleCategorySelect" 
      />
      
      <div v-if="promptStore.isLoading" class="pc-loading">
        <div class="pc-loading-spinner"></div>
      </div>
      
      <div v-else-if="displayedPrompts.length > 0" class="pc-grid">
        <PcPromptCard 
          v-for="prompt in displayedPrompts" 
          :key="prompt.id" 
          :prompt="prompt" 
        />
      </div>
      
      <div v-else class="pc-empty-state">
        <text class="pc-empty-icon">📭</text>
        <text class="pc-empty-text">暂无提示词，快去添加吧</text>
        <button class="pc-empty-btn" @click="goToEdit">添加提示词</button>
      </div>
      
      <div 
        v-if="!promptStore.isLoading && displayedPrompts.length > 0 && hasMore" 
        ref="loadMoreRef"
        class="pc-load-more"
      >
        <div class="pc-load-more-content">
          <text class="pc-load-more-text">加载更多</text>
          <span class="pc-load-more-count">（还有 {{ totalCount - loadCount }} 条）</span>
        </div>
      </div>
      
      <div 
        v-if="isLoadingMore && displayedPrompts.length > 0" 
        class="pc-load-more pc-loading-more"
      >
        <div class="pc-loading-dots">
          <span class="pc-dot"></span>
          <span class="pc-dot"></span>
          <span class="pc-dot"></span>
        </div>
        <text class="pc-loading-text">加载中...</text>
      </div>
      
      <div 
        v-if="!promptStore.isLoading && displayedPrompts.length > 0 && !hasMore" 
        class="pc-load-more pc-load-end"
      >
        <text class="pc-end-text">已加载全部 {{ totalCount }} 条提示词</text>
      </div>
    </main>
    <PcFooter />
  </view>
  <!-- #endif -->

  <!-- 移动端界面 -->
  <view v-else class="page-container">
    <scroll-view class="content" scroll-y>
      <view class="app-header">
        <view class="avatar-wrap">
          <view class="avatar">P</view>
          <view class="greeting-block">
            <view class="greeting-sub">您好 👋</view>
            <view class="greeting-name">我的提示词库</view>
          </view>
        </view>
        <view class="header-actions">
          <view class="icon-btn">
            <text class="icon-text">🔔</text>
          </view>
          <view class="icon-btn">
            <text class="icon-text">⋮</text>
          </view>
        </view>
      </view>

      <view class="stats-row">
        <view class="stat-chip">
          <view class="stat-dot" style="background: #5DC994;"></view>
          <text class="stat-value">{{ promptStore.filteredPrompts.length }}</text>
          <text class="stat-label">个提示词</text>
        </view>
        <view class="stat-chip">
          <view class="stat-dot" style="background: #7B9CF4;"></view>
          <text class="stat-value">{{ categoryCount }}</text>
          <text class="stat-label">个分类</text>
        </view>
      </view>

      <view class="search-wrap">
        <view class="search-bar">
          <text class="search-icon">🔍</text>
          <input 
            class="search-input" 
            type="text" 
            placeholder="搜索提示词、分类..."
            :value="localSearchQuery"
            @input="handleLocalSearch"
            @confirm="handleSearchSubmit"
          />
          <view class="search-btn" @click="handleSearchSubmit">
            <text class="search-btn-text">搜索</text>
          </view>
        </view>
      </view>

      <scroll-view class="tabs-scroll" scroll-x>
        <view 
          v-for="cat in allCategories" 
          :key="cat.id"
          class="tab-pill"
          :class="{ active: promptStore.selectedCategoryId === cat.id }"
          @click="promptStore.setCategory(cat.id)"
        >
          <view v-if="cat.id === 'all'" class="tab-dot" :style="{ background: '#5DC994' }"></view>
          <text>{{ cat.name }}</text>
        </view>
      </scroll-view>

      <view class="section-label">
        <text class="section-title">全部提示词</text>
        <text class="section-action">查看全部</text>
      </view>

      <view class="cards-list">
        <view 
          v-for="prompt in promptStore.filteredPrompts" 
          :key="prompt.id"
          class="prompt-card"
          :style="{ '--card-accent': getCategoryColor(prompt.category_id) }"
          @click="goToDetail(prompt.id)"
        >
          <view class="card-top">
            <view 
              class="cat-icon" 
              :style="{ 
                background: colorMix(getCategoryColor(prompt.category_id), 15),
                '--icon-color': getCategoryColor(prompt.category_id) 
              }"
            >
              <text class="cat-icon-text">{{ getCategoryIcon(prompt.category_id) }}</text>
            </view>
            <view class="card-title-wrap">
              <text class="card-title">{{ prompt.title }}</text>
              <text class="card-meta">{{ getCategoryName(prompt.category_id) }} · {{ formatTime(prompt.updated_at) }}</text>
            </view>
            <view 
              class="card-fav" 
              :class="{ active: prompt.is_favorite }"
              @click="handleFavorite(prompt.id)"
            >
              <text class="fav-icon">{{ prompt.is_favorite ? '❤️' : '🤍' }}</text>
            </view>
          </view>
          <text class="card-preview">{{ prompt.content }}</text>
          <view class="card-footer">
            <view class="card-tags">
              <view 
                v-for="(tag, index) in prompt.tags.slice(0, 2)" 
                :key="index"
                class="card-tag"
                :style="{ 
                  background: colorMix(getCategoryColor(prompt.category_id), 13),
                  color: colorMix(getCategoryColor(prompt.category_id), 80)
                }"
              >
                {{ tag }}
              </view>
            </view>
            <view class="card-copy" @click.stop="handleCopy(prompt.id, prompt.content)">
              <text class="copy-icon">📋</text>
              <text class="copy-text">{{ copyStates[prompt.id] || '复制' }}</text>
            </view>
          </view>
        </view>
      </view>

      <view v-if="promptStore.filteredPrompts.length === 0" class="empty-state">
        <text class="empty-icon">📭</text>
        <text class="empty-text">暂无提示词，快去添加吧</text>
        <view class="empty-btn" @click="goToEdit">添加提示词</view>
      </view>
    </scroll-view>

    <view class="fab" @click="goToEdit">
      <text class="fab-icon">+</text>
    </view>
  </view>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { usePromptStore } from '@/stores/prompt'
import { useCategoryStore } from '@/stores/category'
import type { Category } from '@/types'
import { isPC as checkPC, onResize } from '@/utils/device'

// PC端组件导入
import PcHeader from '@/components/pc/PcHeader.vue'
import PcSearch from '@/components/pc/PcSearch.vue'
import PcCategoryNav from '@/components/pc/PcCategoryNav.vue'
import PcPromptCard from '@/components/pc/PcPromptCard.vue'
import PcFooter from '@/components/pc/PcFooter.vue'

const promptStore = usePromptStore()
const categoryStore = useCategoryStore()
const copyStates = ref<Record<string, string>>({})
const localSearchQuery = ref('')

const isPC = ref(false)

// 流式加载相关
const pageSize = 40
const loadCount = ref(40)
const hasMore = ref(true)
const isLoadingMore = ref(false)
const loadMoreRef = ref<HTMLElement | null>(null)
let observer: IntersectionObserver | null = null

const allCategories = computed(() => [
  { id: 'all', name: '全部', color: '#5DC994' },
  ...categoryStore.categories,
])

const categoryCount = computed(() => categoryStore.categories.length)

const totalCount = computed(() => promptStore.filteredPrompts.length)

const displayedPrompts = computed(() => {
  return promptStore.filteredPrompts.slice(0, loadCount.value)
})

function setupInfiniteScroll() {
  observer = new IntersectionObserver(
    (entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting && hasMore.value && !isLoadingMore.value) {
          loadMore()
        }
      })
    },
    {
      rootMargin: '200px',
      threshold: 0.1
    }
  )
  
  if (loadMoreRef.value) {
    observer.observe(loadMoreRef.value)
  }
}

function loadMore() {
  if (isLoadingMore.value || !hasMore.value) return
  
  isLoadingMore.value = true
  setTimeout(() => {
    const newLoadCount = loadCount.value + pageSize
    if (newLoadCount >= totalCount.value) {
      loadCount.value = totalCount.value
      hasMore.value = false
    } else {
      loadCount.value = newLoadCount
    }
    isLoadingMore.value = false
  }, 300)
}

function resetLoadState() {
  loadCount.value = pageSize
  hasMore.value = true
}

onMounted(async () => {
  isPC.value = checkPC()
  await loadData()
  
  const cleanup = onResize((deviceType) => {
    isPC.value = deviceType === 'pc'
  })
  
  setupInfiniteScroll()
  
  onUnmounted(() => {
    cleanup()
    if (observer) {
      observer.disconnect()
    }
  })
})

async function loadData() {
  try {
    await Promise.all([
      categoryStore.loadCategories(),
      promptStore.loadPrompts(),
    ])
  } catch (error) {
    console.error('Failed to load data:', error)
    uni.showToast({ title: '加载失败', icon: 'none' })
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
    writing: '✍️',
    code: '💻',
    translate: '🌐',
    image: '🖼',
    analysis: '📊',
    chat: '💬',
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
  return `rgba(${hexToRgb(color)}, ${percent / 100})`
}

function hexToRgb(hex: string): string {
  const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex)
  return result 
    ? `${parseInt(result[1], 16)}, ${parseInt(result[2], 16)}, ${parseInt(result[3], 16)}`
    : '93, 201, 148'
}

function formatTime(timestamp: number | string | undefined): string {
  if (!timestamp) return '无'
  const date = new Date(typeof timestamp === 'string' ? timestamp : timestamp)
  
  const now = new Date()
  const diff = now.getTime() - date.getTime()
  
  if (diff < 60000) return '刚刚'
  if (diff < 3600000) return `${Math.floor(diff / 60000)}分钟前`
  if (diff < 86400000) return `${Math.floor(diff / 3600000)}小时前`
  if (diff < 604800000) return `${Math.floor(diff / 86400000)}天前`
  
  return `${date.getMonth() + 1}月${date.getDate()}日`
}

function handleLocalSearch(e: { detail: { value: string } }) {
  localSearchQuery.value = e.detail.value || ''
}

function handleSearchSubmit() {
  const query = localSearchQuery.value.trim()
  if (query) {
    uni.navigateTo({
      url: `/pages/list/list?keyword=${encodeURIComponent(query)}`,
    })
  } else {
    uni.showToast({ title: '请输入搜索关键词', icon: 'none' })
  }
}

function handleCategorySelect(id: string) {
  promptStore.setCategory(id)
  resetLoadState()
}

function handleFavorite(id: string) {
  promptStore.toggleFavorite(id)
}

function goToDetail(id: string) {
  uni.navigateTo({
    url: `/pages/detail/detail?id=${id}`,
  })
}

async function handleCopy(id: string, content: string) {
  await uni.setClipboardData({ data: content })
  copyStates.value[id] = '已复制'
  setTimeout(() => {
    copyStates.value[id] = '复制'
  }, 1500)
  uni.showToast({ title: '复制成功', icon: 'success' })
}

function goToEdit() {
  uni.navigateTo({ url: '/pages/edit/edit' })
}
</script>

<style lang="scss" scoped>
.page-container {
  min-height: 100vh;
  background: var(--seed-bg, #F4F7F5);
  display: flex;
  flex-direction: column;
}

.content {
  flex: 1;
  padding-bottom: 100px;
}

.app-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  gap: 12px;
}

.avatar-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
}

.avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: linear-gradient(135deg, #5DC994, #C9A0F5);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  font-weight: 700;
  color: #fff;
}

.greeting-block {
  display: flex;
  flex-direction: column;
}

.greeting-sub {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.greeting-name {
  font-size: 16px;
  font-weight: 700;
  color: var(--seed-fg, #1A1E1C);
}

.header-actions {
  display: flex;
  gap: 8px;
}

.icon-btn {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--seed-surface, #FFFFFF);
  border: 1px solid var(--seed-border, #E3EBE6);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
}

.icon-text {
  font-size: 16px;
}

.stats-row {
  display: flex;
  gap: 8px;
  padding: 0 16px;
}

.stat-chip {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 6px 12px;
  background: var(--seed-surface, #FFFFFF);
  border: 1px solid var(--seed-border, #E3EBE6);
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.stat-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.stat-value {
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.search-wrap {
  padding: 16px;
}

.search-bar {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  background: var(--seed-surface, #FFFFFF);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 24px;
  box-shadow: 0 4px 16px -4px rgba(0, 0, 0, 0.08), 0 1px 4px rgba(0, 0, 0, 0.04);
}

.search-icon {
  font-size: 16px;
}

.search-input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.search-btn {
  padding: 8px 16px;
  background: var(--seed-primary, #5DC994);
  border-radius: 16px;
}

.search-btn-text {
  font-size: 13px;
  font-weight: 600;
  color: #fff;
}

.tabs-scroll {
  display: flex;
  gap: 8px;
  padding: 0 16px;
  white-space: nowrap;
}

.tab-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 500;
  white-space: nowrap;
  background: var(--seed-surface, #FFFFFF);
  color: var(--seed-muted, #6B7A72);
  border: 1px solid var(--seed-border, #E3EBE6);
}

.tab-pill.active {
  background: var(--seed-primary, #5DC994);
  color: #fff;
  border: 1px solid transparent;
  box-shadow: 0 4px 12px -2px rgba(93, 201, 148, 0.35);
}

.tab-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.section-label {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
}

.section-title {
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 0.02em;
  text-transform: uppercase;
  color: var(--seed-muted, #6B7A72);
}

.section-action {
  font-size: 12px;
  font-weight: 500;
  color: var(--seed-primary, #5DC994);
}

.cards-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 0 16px;
}

.prompt-card {
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  padding: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  box-shadow: 0 2px 12px -2px rgba(0, 0, 0, 0.07), 0 1px 3px -1px rgba(0, 0, 0, 0.04);
  position: relative;
}

.prompt-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: var(--card-accent, #5DC994);
  border-radius: 16px 16px 0 0;
}

.card-top {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 12px;
}

.cat-icon {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.cat-icon-text {
  font-size: 18px;
}

.card-title-wrap {
  flex: 1;
  min-width: 0;
}

.card-title {
  font-size: 15px;
  font-weight: 700;
  color: var(--seed-fg, #1A1E1C);
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card-meta {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
  margin-top: 4px;
  display: block;
}

.card-fav {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  background: transparent;
}

.card-fav.active {
  background: rgba(255, 107, 138, 0.1);
}

.fav-icon {
  font-size: 16px;
}

.card-preview {
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
  line-height: 1.6;
  display: -webkit-box;
  -webkit-line-clamp: 6;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin-bottom: 12px;
}

.card-footer {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.card-tags {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}

.card-tag {
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.card-copy {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 6px 12px;
  border: 1.5px solid var(--seed-primary, #5DC994);
  border-radius: 20px;
}

.copy-icon {
  font-size: 14px;
}

.copy-text {
  font-size: 12px;
  font-weight: 600;
  color: var(--seed-primary, #5DC994);
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
}

.empty-icon {
  font-size: 64px;
  margin-bottom: 16px;
}

.empty-text {
  font-size: 16px;
  color: var(--seed-muted, #6B7A72);
  margin-bottom: 24px;
}

.empty-btn {
  padding: 12px 32px;
  background: linear-gradient(135deg, var(--seed-primary, #5DC994), #3dba74);
  color: #fff;
  border-radius: 24px;
  font-size: 14px;
  font-weight: 600;
}

.fab {
  position: fixed;
  right: 20px;
  bottom: 100px;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--seed-primary, #5DC994), #3dba74);
  box-shadow: 0 8px 24px -4px rgba(93, 201, 148, 0.35), 0 2px 8px -2px rgba(0, 0, 0, 0.14);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
}

.fab-icon {
  font-size: 28px;
  color: #fff;
  font-weight: 300;
}

.pc-load-more {
  display: flex;
  justify-content: center;
  align-items: center;
  margin-top: 32px;
  padding: 20px;
  border-top: 1px solid var(--pc-border-color, #E2E8F0);
  cursor: pointer;
  transition: all 0.3s ease;
  
  &:hover:not(.pc-loading-more):not(.pc-load-end) {
    background: var(--pc-bg-hover, #F8FAFC);
  }
  
  &.pc-loading-more {
    cursor: not-allowed;
  }
  
  &.pc-load-end {
    cursor: default;
    opacity: 0.7;
  }
}

.pc-load-more-content {
  display: flex;
  align-items: center;
  gap: 8px;
}

.pc-load-more-text {
  font-size: 14px;
  font-weight: 600;
  color: var(--pc-primary-color, #5DC994);
}

.pc-load-more-count {
  font-size: 12px;
  color: var(--pc-text-muted, #64748B);
}

.pc-loading-dots {
  display: flex;
  gap: 6px;
  margin-right: 10px;
}

.pc-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--pc-primary-color, #5DC994);
  animation: pcDotPulse 1.4s infinite ease-in-out;
  
  &:nth-child(1) { animation-delay: -0.32s; }
  &:nth-child(2) { animation-delay: -0.16s; }
  &:nth-child(3) { animation-delay: 0s; }
}

@keyframes pcDotPulse {
  0%, 80%, 100% {
    transform: scale(0);
    opacity: 0.5;
  }
  40% {
    transform: scale(1);
    opacity: 1;
  }
}

.pc-loading-text {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
}

.pc-end-text {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
  font-weight: 500;
}
</style>
