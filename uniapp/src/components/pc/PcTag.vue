<template>
  <div class="pc-tag-container">
    <div class="page-header">
      <h1 class="page-title">标签管理</h1>
      <p class="page-subtitle">浏览和管理提示词标签</p>
    </div>

    <div class="stats-section">
      <div class="stat-card">
        <text class="stat-icon">🏷️</text>
        <div class="stat-info">
          <text class="stat-value">{{ tags.length }}</text>
          <text class="stat-label">标签总数</text>
        </div>
      </div>
      <div class="stat-card">
        <text class="stat-icon">📊</text>
        <div class="stat-info">
          <text class="stat-value">{{ totalPromptCount }}</text>
          <text class="stat-label">关联提示词</text>
        </div>
      </div>
    </div>

    <div class="view-toggle">
      <button 
        class="toggle-btn" 
        :class="{ active: viewMode === 'list' }"
        @click="viewMode = 'list'"
      >
        <text class="toggle-icon">📋</text>
        <text class="toggle-text">列表视图</text>
      </button>
      <button 
        class="toggle-btn" 
        :class="{ active: viewMode === 'cloud' }"
        @click="viewMode = 'cloud'"
      >
        <text class="toggle-icon">☁️</text>
        <text class="toggle-text">标签云</text>
      </button>
    </div>

    <div v-if="viewMode === 'list'" class="tag-list">
      <div 
        v-for="tag in sortedTags" 
        :key="tag.name"
        class="tag-item"
        @click="goToTagList(tag.name)"
      >
        <div class="tag-left">
          <div class="tag-icon">🏷️</div>
          <div class="tag-info">
            <text class="tag-name">{{ tag.name }}</text>
            <text class="tag-desc">关联 {{ tag.count }} 个提示词</text>
          </div>
        </div>
        <div class="tag-right">
          <div class="tag-bar-bg">
            <div 
              class="tag-bar-fill" 
              :style="{ width: getTagPercentage(tag.count) + '%' }"
            ></div>
          </div>
          <text class="tag-count">{{ tag.count }}</text>
        </div>
      </div>
    </div>

    <div v-else class="tag-cloud">
      <button 
        v-for="tag in sortedTags" 
        :key="tag.name"
        class="cloud-tag"
        :style="{ fontSize: getTagFontSize(tag.count) + 'px' }"
        @click="goToTagList(tag.name)"
      >
        <text class="tag-text">{{ tag.name }}</text>
        <text class="tag-badge">{{ tag.count }}</text>
      </button>
    </div>

    <view v-if="tags.length === 0" class="empty-state">
      <text class="empty-icon">🏷️</text>
      <text class="empty-text">暂无标签</text>
      <text class="empty-hint">添加提示词时可以添加标签</text>
    </view>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { promptApi } from '@/utils/api-client'

interface TagInfo {
  name: string
  count: number
}

const viewMode = ref<'list' | 'cloud'>('list')
const tags = ref<TagInfo[]>([])

const sortedTags = computed(() => {
  return [...tags.value].sort((a, b) => b.count - a.count)
})

const totalPromptCount = computed(() => {
  return tags.value.reduce((sum, tag) => sum + tag.count, 0)
})

onMounted(async () => {
  await loadTags()
})

async function loadTags() {
  try {
    const data = await promptApi.getAll()
    const tagMap: Record<string, number> = {}
    
    data.forEach((prompt: any) => {
      if (prompt.tags && Array.isArray(prompt.tags)) {
        prompt.tags.forEach((tag: string) => {
          tagMap[tag] = (tagMap[tag] || 0) + 1
        })
      }
    })
    
    tags.value = Object.entries(tagMap).map(([name, count]) => ({
      name,
      count
    }))
  } catch (error) {
    console.error('获取标签失败:', error)
    uni.showToast({ title: '获取标签失败', icon: 'none' })
  }
}

function getTagPercentage(count: number): number {
  const maxCount = Math.max(...tags.value.map(t => t.count), 1)
  return (count / maxCount) * 100
}

function getTagFontSize(count: number): number {
  const minSize = 14
  const maxSize = 28
  const maxCount = Math.max(...tags.value.map(t => t.count), 1)
  return minSize + ((count / maxCount) * (maxSize - minSize))
}

function goToTagList(tagName: string) {
  uni.navigateTo({
    url: `/pages/list/list?tag=${encodeURIComponent(tagName)}`,
  })
}
</script>

<style lang="scss" scoped>
.pc-tag-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 24px 24px 48px;
}

.page-header {
  margin-bottom: 32px;
}

.page-title {
  font-size: 32px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 8px;
}

.page-subtitle {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  margin: 0;
}

.stats-section {
  display: flex;
  gap: 20px;
  margin-bottom: 24px;
}

.stat-card {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 24px;
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  box-shadow: var(--pc-shadow-sm, 0 2px 8px -2px rgba(0, 0, 0, 0.04));
}

.stat-icon {
  font-size: 32px;
}

.stat-info {
  display: flex;
  flex-direction: column;
}

.stat-value {
  font-size: 28px;
  font-weight: 700;
  color: var(--pc-primary-color, #5DC994);
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.stat-label {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
  margin-top: 4px;
}

.view-toggle {
  display: flex;
  gap: 12px;
  margin-bottom: 24px;
}

.toggle-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 20px;
  background: var(--pc-bg-surface, #FFFFFF);
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  border-radius: 10px;
  cursor: pointer;
  transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1);

  &:hover {
    border-color: var(--pc-primary-color, #5DC994);
    background: rgba(93, 201, 148, 0.05);
  }

  &.active {
    background: rgba(93, 201, 148, 0.1);
    border-color: var(--pc-primary-color, #5DC994);

    .toggle-text {
      color: var(--pc-primary-color, #5DC994);
      font-weight: 600;
    }
  }
}

.toggle-icon {
  font-size: 16px;
}

.toggle-text {
  font-size: 14px;
  color: var(--pc-text-primary, #1E293B);
}

.tag-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.tag-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px;
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 14px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  cursor: pointer;
  transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1);

  &:hover {
    transform: translateX(4px);
    box-shadow: var(--pc-shadow-sm, 0 2px 8px -2px rgba(0, 0, 0, 0.04));
    border-color: var(--pc-primary-color, #5DC994);
  }
}

.tag-left {
  display: flex;
  align-items: center;
  gap: 14px;
}

.tag-icon {
  width: 44px;
  height: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(93, 201, 148, 0.1);
  border-radius: 12px;
  font-size: 20px;
}

.tag-info {
  display: flex;
  flex-direction: column;
}

.tag-name {
  font-size: 16px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
}

.tag-desc {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
  margin-top: 4px;
}

.tag-right {
  display: flex;
  align-items: center;
  gap: 16px;
}

.tag-bar-bg {
  width: 120px;
  height: 8px;
  background: var(--pc-bg-hover, #F1F5F9);
  border-radius: 4px;
  overflow: hidden;
}

.tag-bar-fill {
  height: 100%;
  background: linear-gradient(90deg, var(--pc-primary-color, #5DC994), #4BB884);
  border-radius: 4px;
  transition: width 0.5s ease;
}

.tag-count {
  font-size: 14px;
  font-weight: 600;
  color: var(--pc-text-muted, #64748B);
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
  min-width: 36px;
  text-align: right;
}

.tag-cloud {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  padding: 24px;
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
}

.cloud-tag {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 10px 16px;
  background: linear-gradient(135deg, rgba(93, 201, 148, 0.1), rgba(93, 201, 148, 0.05));
  border: 1px solid rgba(93, 201, 148, 0.2);
  border-radius: 24px;
  cursor: pointer;
  transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  color: var(--pc-text-primary, #1E293B);

  &:hover {
    transform: translateY(-2px) scale(1.05);
    background: rgba(93, 201, 148, 0.2);
    box-shadow: 0 4px 12px rgba(93, 201, 148, 0.2);
  }
}

.tag-text {
  font-weight: 500;
}

.tag-badge {
  padding: 2px 8px;
  background: var(--pc-primary-color, #5DC994);
  color: #FFFFFF;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 600;
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 80px 20px;
}

.empty-icon {
  font-size: 80px;
  margin-bottom: 20px;
}

.empty-text {
  font-size: 18px;
  color: var(--pc-text-primary, #1E293B);
  margin-bottom: 8px;
}

.empty-hint {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
}
</style>