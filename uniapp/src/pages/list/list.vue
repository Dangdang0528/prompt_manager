<template>
  <!-- #ifdef H5 -->
  <view v-if="isPC" class="pc-container">
    <PcHeader />
    <PcPromptList />
  </view>
  <!-- #endif -->

  <!-- 移动端界面 -->
  <view v-else class="page-container">
    <view class="navbar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-content">
        <text class="nav-back" @tap="goBack">←</text>
        <text class="nav-title">{{ pageTitle }}</text>
        <view class="nav-right">
          <text v-if="keyword" class="nav-clear" @tap="clearFilter">清除</text>
        </view>
      </view>
    </view>

    <view class="search-bar-wrap" v-if="!keyword">
      <view class="search-bar">
        <text class="search-icon">🔍</text>
        <input 
          class="search-input" 
          type="text" 
          placeholder="搜索提示词..."
          :value="searchQuery"
          @input="handleSearch"
          @confirm="handleSearchSubmit"
        />
        <view class="search-btn" @click="handleSearchSubmit">
          <text class="search-btn-text">搜索</text>
        </view>
      </view>
    </view>

    <scroll-view class="content" scroll-y>
      <view v-if="isLoading" class="loading-state">
        <text class="loading-icon">⏳</text>
        <text class="loading-text">加载中...</text>
      </view>

      <view v-else-if="prompts.length === 0" class="empty-state">
        <text class="empty-icon">📭</text>
        <text class="empty-text">{{ emptyText }}</text>
        <view v-if="keyword || categoryId" class="empty-btn" @click="goBack">返回</view>
      </view>

      <view v-else class="list-container">
        <view class="list-header">
          <text class="result-count">共 {{ prompts.length }} 条结果</text>
        </view>

        <view class="prompt-list">
          <view 
            v-for="prompt in prompts" 
            :key="prompt.id"
            class="prompt-item"
            :style="{ '--item-accent': getCategoryColor(prompt.category_id) }"
            @click="goToDetail(prompt.id)"
          >
            <view class="item-left">
              <view 
                class="item-icon" 
                :style="{ background: colorMix(getCategoryColor(prompt.category_id), 15) }"
              >
                <text>{{ getCategoryIcon(prompt.category_id) }}</text>
              </view>
              <view class="item-content">
                <text class="item-title">{{ prompt.title }}</text>
                <text class="item-meta">{{ getCategoryName(prompt.category_id) }} · {{ formatTime(prompt.updated_at) }}</text>
                <text class="item-preview">{{ prompt.content }}</text>
              </view>
            </view>
            <view 
              class="item-fav" 
              :class="{ active: isFavorite(prompt.is_favorite) }"
              @click="handleFavorite(prompt.id)"
            >
              <text>{{ isFavorite(prompt.is_favorite) ? '❤️' : '🤍' }}</text>
            </view>
          </view>
        </view>
      </view>
    </scroll-view>
  </view>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { usePromptStore } from '@/stores/prompt'
import { useCategoryStore } from '@/stores/category'
import type { Prompt } from '@/types'

// PC端组件导入
import PcHeader from '@/components/pc/PcHeader.vue'
import PcPromptList from '@/components/pc/PcPromptList.vue'
import { isPC as checkPC, onResize } from '@/utils/device'

const promptStore = usePromptStore()
const categoryStore = useCategoryStore()

const isPC = ref(false)
const statusBarHeight = ref(44)
const isLoading = ref(false)
const keyword = ref('')
const categoryId = ref('')
const categoryName = ref('')
const searchQuery = ref('')

const prompts = computed(() => {
  let result = promptStore.prompts
  
  if (keyword.value) {
    const query = keyword.value.toLowerCase()
    result = result.filter(p => 
      p.title.toLowerCase().includes(query) ||
      p.content.toLowerCase().includes(query) ||
      p.tags.some(tag => tag.toLowerCase().includes(query))
    )
  }
  
  if (categoryId.value) {
    result = result.filter(p => p.category_id === categoryId.value)
  }
  
  return result.sort((a, b) => {
    const timeA = typeof a.updated_at === 'string' 
      ? new Date(a.updated_at).getTime() 
      : a.updated_at || 0
    const timeB = typeof b.updated_at === 'string' 
      ? new Date(b.updated_at).getTime() 
      : b.updated_at || 0
    return timeB - timeA
  })
})

const pageTitle = computed(() => {
  if (keyword.value) return `搜索结果: ${keyword.value}`
  if (categoryName.value) return categoryName.value
  return '提示词列表'
})

const emptyText = computed(() => {
  if (keyword.value) return `未找到包含 "${keyword.value}" 的提示词`
  if (categoryName.value) return `${categoryName.value} 下暂无提示词`
  return '暂无提示词，快去添加吧'
})

onMounted(() => {
  isPC.value = checkPC()
  
  const sysInfo = uni.getSystemInfoSync()
  statusBarHeight.value = sysInfo.statusBarHeight || 44
  
  const cleanup = onResize((deviceType) => {
    isPC.value = deviceType === 'pc'
  })
  
  onUnmounted(() => {
    cleanup()
  })
})

onLoad(async (options) => {
  if (options?.keyword) {
    keyword.value = decodeURIComponent(options.keyword)
  }
  if (options?.category) {
    categoryId.value = options.category
    categoryName.value = options.categoryName || '分类'
  }
  
  await loadData()
})

async function loadData() {
  isLoading.value = true
  try {
    await Promise.all([
      categoryStore.loadCategories(),
      promptStore.loadPrompts(),
    ])
  } catch (error) {
    console.error('Failed to load data:', error)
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
  const rgb = result 
    ? `${parseInt(result[1], 16)}, ${parseInt(result[2], 16)}, ${parseInt(result[3], 16)}`
    : '93, 201, 148'
  return `rgba(${rgb}, ${percent / 100})`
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

function isFavorite(value: boolean | number): boolean {
  if (typeof value === 'number') return value === 1
  return value === true
}

function handleSearch(e: { detail: { value: string } }) {
  searchQuery.value = e.detail.value || ''
}

function handleSearchSubmit() {
  const query = searchQuery.value.trim()
  if (query) {
    keyword.value = query
    categoryId.value = ''
    categoryName.value = ''
  }
}

function clearFilter() {
  keyword.value = ''
  categoryId.value = ''
  categoryName.value = ''
  searchQuery.value = ''
}

function handleFavorite(id: string) {
  promptStore.toggleFavorite(id)
}

function goToDetail(id: string) {
  uni.navigateTo({
    url: `/pages/detail/detail?id=${id}`,
  })
}

function goBack() {
  uni.navigateBack()
}
</script>

<style lang="scss" scoped>
.page-container {
  min-height: 100vh;
  background: var(--seed-bg, #F4F7F5);
  display: flex;
  flex-direction: column;
}

.navbar {
  background: var(--seed-surface, #FFFFFF);
  border-bottom: 1px solid var(--seed-border, #E3EBE6);
}

.nav-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 44px;
  padding: 0 16px;
}

.nav-back {
  font-size: 24px;
  color: var(--seed-fg, #1A1E1C);
}

.nav-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.nav-right {
  width: 60px;
  text-align: right;
}

.nav-clear {
  font-size: 14px;
  color: var(--seed-primary, #5DC994);
}

.search-bar-wrap {
  padding: 12px 16px;
  background: var(--seed-bg, #F4F7F5);
}

.search-bar {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  background: var(--seed-surface, #FFFFFF);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 20px;
}

.search-icon {
  font-size: 14px;
}

.search-input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.search-btn {
  padding: 6px 14px;
  background: var(--seed-primary, #5DC994);
  border-radius: 14px;
}

.search-btn-text {
  font-size: 12px;
  font-weight: 600;
  color: #fff;
}

.content {
  flex: 1;
  padding: 0 16px;
}

.loading-state, .empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
}

.loading-icon, .empty-icon {
  font-size: 48px;
  margin-bottom: 16px;
}

.loading-text, .empty-text {
  font-size: 16px;
  color: var(--seed-muted, #6B7A72);
}

.empty-btn {
  margin-top: 24px;
  padding: 12px 32px;
  background: var(--seed-primary, #5DC994);
  color: #fff;
  border-radius: 24px;
  font-size: 14px;
  font-weight: 600;
}

.list-container {
  padding: 16px 0;
}

.list-header {
  margin-bottom: 16px;
}

.result-count {
  font-size: 13px;
  color: var(--seed-muted, #6B7A72);
}

.prompt-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.prompt-item {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  box-shadow: 0 2px 12px -2px rgba(0, 0, 0, 0.07);
  position: relative;
}

.prompt-item::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: var(--item-accent, #5DC994);
  border-radius: 16px 16px 0 0;
}

.item-left {
  display: flex;
  gap: 12px;
  flex: 1;
  min-width: 0;
}

.item-icon {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 18px;
}

.item-content {
  flex: 1;
  min-width: 0;
}

.item-title {
  font-size: 15px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.item-meta {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  margin-top: 4px;
  display: block;
}

.item-preview {
  font-size: 13px;
  color: var(--seed-muted, #6B7A72);
  line-height: 1.5;
  margin-top: 8px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  display: block;
}

.item-fav {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  background: transparent;
  flex-shrink: 0;
}

.item-fav.active {
  background: rgba(255, 107, 138, 0.1);
}
</style>
