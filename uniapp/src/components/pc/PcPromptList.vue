<template>
  <div class="pc-list-container">
    <div class="list-header">
      <div class="header-left">
        <h1 class="page-title">{{ pageTitle }}</h1>
        <p class="page-subtitle">共 {{ totalCount }} 个提示词</p>
      </div>
    </div>

    <div class="search-section">
      <div class="search-bar">
        <text class="search-icon">🔍</text>
        <input 
          class="search-input" 
          type="text" 
          placeholder="搜索提示词、关键词、描述..."
          :value="searchQuery"
          @input="handleSearchInput"
          @keyup.enter="handleSearch"
        />
        <button class="search-btn" @click="handleSearch">
          <text>搜索</text>
        </button>
      </div>
      
      <div class="filter-tags">
        <button 
          v-for="cat in allCategories" 
          :key="cat.id"
          class="filter-tag"
          :class="{ active: selectedCategory === cat.id }"
          :style="cat.id !== 'all' ? { '--tag-color': cat.color } : {}"
          @click="selectCategory(cat.id)"
        >
          <text>{{ cat.name }}</text>
          <span v-if="cat.id !== 'all'" class="tag-count">{{ getCategoryCount(cat.id) }}</span>
        </button>
      </div>
    </div>

    <div v-if="isLoading" class="loading-state">
      <div class="loading-spinner"></div>
      <text class="loading-text">加载中...</text>
    </div>

    <div v-else-if="filteredPrompts.length === 0" class="empty-state">
      <text class="empty-icon">📭</text>
      <text class="empty-title">暂无提示词</text>
      <text class="empty-text">{{ emptyText }}</text>
      <button class="empty-btn" @click="goToAdd">添加第一个提示词</button>
    </div>

    <div v-else class="prompt-grid">
      <div 
        v-for="prompt in filteredPrompts" 
        :key="prompt.id"
        class="prompt-card"
        :style="{ '--card-accent': getCategoryColor(prompt.category_id) }"
        @click="goToDetail(prompt.id)"
      >
        <div class="card-header">
          <div 
            class="cat-icon" 
            :style="{ background: colorMix(getCategoryColor(prompt.category_id), 15) }"
          >
            <text>{{ getCategoryIcon(prompt.category_id) }}</text>
          </div>
          <div class="header-content">
            <text class="card-title">{{ prompt.title }}</text>
            <div class="card-meta">
              <span class="meta-tag" :style="{ color: getCategoryColor(prompt.category_id) }">
                {{ getCategoryName(prompt.category_id) }}
              </span>
              <span class="meta-dot">·</span>
              <span class="meta-time">{{ formatTime(prompt.updated_at) }}</span>
            </div>
          </div>
          <button 
            class="favorite-btn" 
            :class="{ active: prompt.is_favorite }"
            @click.stop="handleFavorite(prompt.id)"
          >
            <text>{{ prompt.is_favorite ? '⭐' : '☆' }}</text>
          </button>
        </div>
        
        <text class="card-content">{{ prompt.content }}</text>
        
        <div class="card-footer">
          <div class="card-tags">
            <span 
              v-for="(tag, index) in prompt.tags.slice(0, 3)" 
              :key="index"
              class="tag-item"
              :style="{ 
                background: colorMix(getCategoryColor(prompt.category_id), 10),
                color: colorMix(getCategoryColor(prompt.category_id), 70)
              }"
            >
              {{ tag }}
            </span>
            <span v-if="prompt.tags.length > 3" class="tag-more">+{{ prompt.tags.length - 3 }}</span>
          </div>
          <button class="copy-btn" @click.stop="handleCopy(prompt.content)">
            <text>📋</text>
          </button>
        </div>
      </div>
    </div>

    <div 
      v-if="!isLoading && filteredPrompts.length > 0 && hasMore" 
      ref="loadMoreRef"
      class="load-more"
    >
      <div class="load-more-content">
        <text class="load-more-text">加载更多</text>
        <span class="load-more-count">（还有 {{ totalCount - loadCount }} 条）</span>
      </div>
    </div>
    
    <div 
      v-if="isLoading && filteredPrompts.length > 0" 
      class="load-more loading"
    >
      <div class="loading-dots">
        <span class="dot"></span>
        <span class="dot"></span>
        <span class="dot"></span>
      </div>
      <text class="loading-text">加载中...</text>
    </div>
    
    <div 
      v-if="!isLoading && filteredPrompts.length > 0 && !hasMore" 
      class="load-more end"
    >
      <text class="end-text">已加载全部 {{ totalCount }} 条提示词</text>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { usePromptStore } from '@/stores/prompt'
import { useCategoryStore } from '@/stores/category'
import type { Category } from '@/types'

const promptStore = usePromptStore()
const categoryStore = useCategoryStore()

const searchQuery = ref('')
const selectedCategory = ref('all')
const loadCount = ref(40)
const pageSize = 40
const isLoading = ref(false)
const hasMore = ref(true)
const loadMoreRef = ref<HTMLElement | null>(null)
let observer: IntersectionObserver | null = null

onMounted(() => {
  const pages = getCurrentPages()
  const currentPageInstance = pages[pages.length - 1]
  const options = (currentPageInstance as any)?.options || {}
  if (options.keyword) {
    searchQuery.value = decodeURIComponent(options.keyword)
  }
  
  setupInfiniteScroll()
})

onUnmounted(() => {
  if (observer) {
    observer.disconnect()
  }
})

const allCategories = computed(() => [
  { id: 'all', name: '全部', color: '#5DC994' },
  ...categoryStore.categories,
] as (Category & { id: string })[])

const allFilteredPrompts = computed(() => {
  let result = [...promptStore.prompts]
  
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    result = result.filter(p => 
      p.title.toLowerCase().includes(query) ||
      p.content.toLowerCase().includes(query) ||
      p.tags.some(tag => tag.toLowerCase().includes(query))
    )
  }
  
  if (selectedCategory.value !== 'all') {
    result = result.filter(p => p.category_id === selectedCategory.value)
  }
  
  result.sort((a, b) => {
    const timeA = typeof a.updated_at === 'string' 
      ? new Date(a.updated_at).getTime() 
      : a.updated_at || 0
    const timeB = typeof b.updated_at === 'string' 
      ? new Date(b.updated_at).getTime() 
      : b.updated_at || 0
    return timeB - timeA
  })
  
  return result
})

const filteredPrompts = computed(() => {
  return allFilteredPrompts.value.slice(0, loadCount.value)
})

const totalCount = computed(() => {
  return allFilteredPrompts.value.length
})

const totalPages = computed(() => {
  return Math.ceil(totalCount.value / pageSize)
})

const pageTitle = computed(() => {
  if (selectedCategory.value !== 'all') {
    const cat = allCategories.value.find(c => c.id === selectedCategory.value)
    return cat?.name || '提示词列表'
  }
  if (searchQuery.value) {
    return `搜索结果: ${searchQuery.value}`
  }
  return '提示词列表'
})

const emptyText = computed(() => {
  if (searchQuery.value) return `未找到包含 "${searchQuery.value}" 的提示词`
  if (selectedCategory.value !== 'all') {
    const cat = allCategories.value.find(c => c.id === selectedCategory.value)
    return `${cat?.name || '该分类'} 下暂无提示词`
  }
  return '快去添加您的第一个提示词吧'
})

function setupInfiniteScroll() {
  observer = new IntersectionObserver(
    (entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting && hasMore.value && !isLoading.value) {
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
  if (isLoading.value || !hasMore.value) return
  
  isLoading.value = true
  setTimeout(() => {
    const newLoadCount = loadCount.value + pageSize
    if (newLoadCount >= totalCount.value) {
      loadCount.value = totalCount.value
      hasMore.value = false
    } else {
      loadCount.value = newLoadCount
    }
    isLoading.value = false
  }, 300)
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

function getCategoryCount(categoryId: string): number {
  return promptStore.prompts.filter(p => p.category_id === categoryId).length
}

function colorMix(color: string, percent: number): string {
  const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(color)
  if (!result) return `rgba(93, 201, 148, ${percent / 100})`
  return `rgba(${parseInt(result[1], 16)}, ${parseInt(result[2], 16)}, ${parseInt(result[3], 16)}, ${percent / 100})`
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

function handleSearchInput(e: { detail: { value: string } }) {
  searchQuery.value = e.detail.value || ''
  resetLoadState()
}

function handleSearch() {
  resetLoadState()
}

function selectCategory(id: string) {
  selectedCategory.value = id
  resetLoadState()
}

function resetLoadState() {
  loadCount.value = pageSize
  hasMore.value = true
}

function handleFavorite(id: string) {
  promptStore.toggleFavorite(id)
}

async function handleCopy(content: string) {
  await uni.setClipboardData({ data: content })
  uni.showToast({ title: '已复制', icon: 'success' })
}

function goToDetail(id: string) {
  uni.navigateTo({ url: `/pages/detail/detail?id=${id}` })
}

function goToAdd() {
  uni.navigateTo({ url: '/pages/edit/edit' })
}

function prevPage() {
  if (currentPage.value > 1) {
    currentPage.value--
  }
}

function nextPage() {
  if (currentPage.value < totalPages.value) {
    currentPage.value++
  }
}
</script>

<style lang="scss" scoped>
.pc-list-container {
  padding: 104px 24px 48px;
  max-width: 1600px;
  margin: 0 auto;
  min-height: calc(100vh - 152px);
}

.list-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 32px;
  padding-bottom: 20px;
  border-bottom: 2px solid var(--pc-border-color, #E2E8F0);
  position: relative;
  
  &::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 80px;
    height: 2px;
    background: var(--pc-primary-color, #5DC994);
    border-radius: 2px;
  }
}

.header-left {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.page-title {
  font-size: 28px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  margin: 0;
  letter-spacing: -0.5px;
}

.page-subtitle {
  font-size: 15px;
  color: var(--pc-text-muted, #64748B);
  margin: 0;
}

.search-section {
  margin-bottom: 28px;
}

.search-bar {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px 24px;
  background: var(--pc-bg-surface, #FFFFFF);
  border: 2px solid var(--pc-border-color, #E2E8F0);
  border-radius: 16px;
  box-shadow: 0 8px 32px -8px rgba(0, 0, 0, 0.08);
  margin-bottom: 24px;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  
  &::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    border-radius: 16px;
    background: linear-gradient(135deg, rgba(93, 201, 148, 0.03) 0%, transparent 50%);
    opacity: 0;
    transition: opacity 0.3s ease;
  }
  
  &:focus-within {
    border-color: var(--pc-primary-color, #5DC994);
    box-shadow: 0 8px 32px -8px rgba(93, 201, 148, 0.2);
    transform: translateY(-2px);
    
    &::before {
      opacity: 1;
    }
  }
}

.search-icon {
  font-size: 19px;
  color: var(--pc-primary-color, #5DC994);
}

.search-input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 15px;
  color: var(--pc-text-primary, #1E293B);
  outline: none;
}

.search-input::placeholder {
  color: var(--pc-text-muted, #94A3B8);
}

.search-btn {
  padding: 11px 26px;
  background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
  border: none;
  border-radius: 10px;
  cursor: pointer;
  color: #FFFFFF;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 2px 8px rgba(93, 201, 148, 0.25);
  
  &:hover {
    transform: translateY(-1px);
    box-shadow: 0 5px 16px rgba(93, 201, 148, 0.35);
  }
}

.filter-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.filter-tag {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 11px 20px;
  border-radius: 28px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  background: var(--pc-bg-surface, #FFFFFF);
  cursor: pointer;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  font-size: 14px;
  color: var(--pc-text-primary, #1E293B);
  
  &:hover {
    border-color: var(--pc-primary-color, #5DC994);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(93, 201, 148, 0.15);
  }
  
  &.active {
    border-color: var(--tag-color, #5DC994);
    background: linear-gradient(135deg, var(--tag-color, #5DC994), color-mix(in srgb, var(--tag-color, #5DC994) 80%, white));
    color: #FFFFFF;
    box-shadow: 0 4px 16px rgba(93, 201, 148, 0.3);
    
    .tag-count {
      background: rgba(255, 255, 255, 0.2);
      color: #FFFFFF;
    }
  }
}

.tag-count {
  padding: 3px 10px;
  background: var(--pc-bg-hover, #F1F5F9);
  border-radius: 12px;
  font-size: 12px;
  font-weight: 600;
}

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 100px 20px;
}

.loading-spinner {
  width: 52px;
  height: 52px;
  border: 4px solid var(--pc-border-color, #E2E8F0);
  border-top-color: var(--pc-primary-color, #5DC994);
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.loading-text {
  font-size: 16px;
  color: var(--pc-text-muted, #64748B);
  margin-top: 20px;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 100px 20px;
}

.empty-icon {
  font-size: 90px;
  margin-bottom: 24px;
  opacity: 0.8;
}

.empty-title {
  font-size: 22px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  margin-bottom: 10px;
}

.empty-text {
  font-size: 15px;
  color: var(--pc-text-muted, #64748B);
  margin-bottom: 36px;
}

.empty-btn {
  padding: 14px 44px;
  background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
  border: none;
  border-radius: 14px;
  color: #FFFFFF;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 4px 16px rgba(93, 201, 148, 0.3);
  
  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 28px rgba(93, 201, 148, 0.4);
  }
}

.prompt-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
}

@media screen and (min-width: 1280px) {
  .prompt-grid {
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
  }
}

@media screen and (min-width: 1440px) {
  .prompt-grid {
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
  }
}

@media screen and (min-width: 1920px) {
  .prompt-grid {
    grid-template-columns: repeat(5, 1fr);
    gap: 26px;
  }
}

.prompt-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 20px;
  padding: 24px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  cursor: pointer;
  transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  overflow: hidden;
  
  &::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--card-accent, #5DC994), var(--card-accent, #5DC994) 70%, rgba(93, 201, 148, 0.3));
    transform-origin: left;
    transform: scaleX(0);
    transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
  }
  
  &::after {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle, rgba(93, 201, 148, 0.08) 0%, transparent 70%);
    opacity: 0;
    transition: opacity 0.35s ease;
  }
  
  &:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: 0 20px 48px -12px rgba(0, 0, 0, 0.16);
    border-color: var(--card-accent, #5DC994);
    
    &::before {
      transform: scaleX(1);
    }
    
    &::after {
      opacity: 1;
    }
  }
}

.card-header {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  margin-bottom: 16px;
}

.cat-icon {
  width: 46px;
  height: 46px;
  border-radius: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 21px;
  transition: transform 0.2s ease;
}

.prompt-card:hover .cat-icon {
  transform: scale(1.1);
}

.header-content {
  flex: 1;
  min-width: 0;
}

.card-title {
  font-size: 16px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  letter-spacing: -0.2px;
}

.card-meta {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 6px;
}

.meta-tag {
  font-size: 12px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 6px;
  background: rgba(93, 201, 148, 0.08);
}

.meta-dot {
  font-size: 12px;
  color: var(--pc-text-muted, #94A3B8);
}

.meta-time {
  font-size: 12px;
  color: var(--pc-text-muted, #94A3B8);
}

.favorite-btn {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  border: none;
  background: transparent;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  font-size: 19px;
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    transform: scale(1.1);
  }
  
  &.active {
    background: rgba(251, 191, 36, 0.15);
    animation: pulse 0.4s ease;
  }
}

@keyframes pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.2); }
}

.card-content {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  line-height: 1.8;
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin-bottom: 18px;
  padding: 16px;
  background: linear-gradient(135deg, var(--pc-bg-hover, #F8FAFC) 0%, rgba(93, 201, 148, 0.03) 100%);
  border-radius: 12px;
  border-left: 4px solid var(--card-accent, #5DC994);
  position: relative;
  
  &::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 24px;
    height: 24px;
    background: linear-gradient(135deg, var(--card-accent, #5DC994) 0%, transparent 50%);
    opacity: 0.08;
    border-radius: 0 12px 0 0;
  }
}

.card-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 14px;
  border-top: 1px solid var(--pc-border-color, #E2E8F0);
}

.card-tags {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}

.tag-item {
  padding: 5px 12px;
  border-radius: 14px;
  font-size: 12px;
  font-weight: 500;
}

.tag-more {
  padding: 5px 12px;
  border-radius: 14px;
  font-size: 12px;
  font-weight: 500;
  background: var(--pc-bg-hover, #F1F5F9);
  color: var(--pc-text-muted, #64748B);
}

.copy-btn {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  border: 1.5px solid var(--pc-primary-color, #5DC994);
  background: transparent;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  font-size: 15px;
  
  &:hover {
    background: rgba(93, 201, 148, 0.1);
    transform: translateY(-1px);
  }
}

.load-more {
  display: flex;
  justify-content: center;
  align-items: center;
  margin-top: 48px;
  padding: 24px;
  border-top: 1.5px solid var(--pc-border-color, #E2E8F0);
  cursor: pointer;
  transition: all 0.3s ease;
  
  &:hover:not(.loading):not(.end) {
    background: var(--pc-bg-hover, #F8FAFC);
  }
  
  &.loading {
    cursor: not-allowed;
  }
  
  &.end {
    cursor: default;
    opacity: 0.7;
  }
}

.load-more-content {
  display: flex;
  align-items: center;
  gap: 8px;
}

.load-more-text {
  font-size: 15px;
  font-weight: 600;
  color: var(--pc-primary-color, #5DC994);
  transition: color 0.3s ease;
}

.load-more-count {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
}

.loading-dots {
  display: flex;
  gap: 6px;
  margin-right: 12px;
}

.dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--pc-primary-color, #5DC994);
  animation: dotPulse 1.4s infinite ease-in-out;
  
  &:nth-child(1) { animation-delay: -0.32s; }
  &:nth-child(2) { animation-delay: -0.16s; }
  &:nth-child(3) { animation-delay: 0s; }
}

@keyframes dotPulse {
  0%, 80%, 100% {
    transform: scale(0);
    opacity: 0.5;
  }
  40% {
    transform: scale(1);
    opacity: 1;
  }
}

.loading-text {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
}

.end-text {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  font-weight: 500;
}
</style>
