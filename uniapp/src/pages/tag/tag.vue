<template>
  <view class="tag-page">
    <view v-if="!isPC" class="mobile-content">
      <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
        <view class="nav-left" @click="goBack">
          <text class="nav-icon">←</text>
        </view>
        <text class="nav-title">标签</text>
        <view class="nav-right"></view>
      </view>

      <scroll-view class="content" scroll-y>
        <view class="stats-card">
          <view class="stat-item">
            <text class="stat-value">{{ tags.length }}</text>
            <text class="stat-label">标签总数</text>
          </view>
          <view class="stat-divider"></view>
          <view class="stat-item">
            <text class="stat-value">{{ totalPromptCount }}</text>
            <text class="stat-label">关联提示词</text>
          </view>
        </view>

        <view class="view-toggle">
          <button 
            class="toggle-btn" 
            :class="{ active: viewMode === 'list' }"
            @click="viewMode = 'list'"
          >
            <text>📋 列表</text>
          </button>
          <button 
            class="toggle-btn" 
            :class="{ active: viewMode === 'cloud' }"
            @click="viewMode = 'cloud'"
          >
            <text>☁️ 标签云</text>
          </button>
        </view>

        <view v-if="viewMode === 'list'" class="tag-list">
          <view 
            v-for="tag in sortedTags" 
            :key="tag.name"
            class="tag-item"
            @click="goToTagList(tag.name)"
          >
            <view class="tag-left">
              <text class="tag-icon">🏷️</text>
              <text class="tag-name">{{ tag.name }}</text>
            </view>
            <view class="tag-right">
              <text class="tag-count">{{ tag.count }}</text>
            </view>
          </view>
        </view>

        <view v-else class="tag-cloud">
          <view 
            v-for="tag in sortedTags" 
            :key="tag.name"
            class="cloud-tag"
            :style="{ fontSize: getTagFontSize(tag.count) + 'px' }"
            @click="goToTagList(tag.name)"
          >
            <text>{{ tag.name }}</text>
            <text class="tag-badge">{{ tag.count }}</text>
          </view>
        </view>

        <view v-if="tags.length === 0" class="empty-state">
          <text class="empty-icon">🏷️</text>
          <text class="empty-text">暂无标签</text>
          <text class="empty-hint">添加提示词时可以添加标签</text>
        </view>
      </scroll-view>
    </view>

    <view v-else class="pc-content">
      <PcHeader />
      <PcTag />
      <PcFooter />
    </view>
  </view>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { promptApi } from '@/utils/api-client'
import { isPC as checkPC } from '@/utils/device'
import PcTag from '@/components/pc/PcTag.vue'
import PcHeader from '@/components/pc/PcHeader.vue'
import PcFooter from '@/components/pc/PcFooter.vue'

interface TagInfo {
  name: string
  count: number
}

const isPC = ref(false)
const statusBarHeight = ref(14)
const viewMode = ref<'list' | 'cloud'>('list')
const tags = ref<TagInfo[]>([])

const sortedTags = computed(() => {
  return [...tags.value].sort((a, b) => b.count - a.count)
})

const totalPromptCount = computed(() => {
  return tags.value.reduce((sum, tag) => sum + tag.count, 0)
})

onMounted(async () => {
  isPC.value = checkPC()
  const sysInfo = uni.getSystemInfoSync()
  statusBarHeight.value = sysInfo.statusBarHeight || 14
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

function getTagFontSize(count: number): number {
  const minSize = 14
  const maxSize = 24
  const maxCount = Math.max(...tags.value.map(t => t.count), 1)
  return minSize + ((count / maxCount) * (maxSize - minSize))
}

function goToTagList(tagName: string) {
  uni.navigateTo({
    url: `/pages/list/list?tag=${encodeURIComponent(tagName)}`,
  })
}

function goBack() {
  uni.navigateBack()
}
</script>

<style lang="scss" scoped>
.tag-page {
  min-height: 100vh;
  background: var(--seed-bg, #F4F7F5);
}

.mobile-content {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

.nav-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 16px;
  background: var(--seed-surface, #FFFFFF);
  border-bottom: 1px solid var(--seed-border, #E3EBE6);
}

.nav-left, .nav-right {
  width: 60px;
  height: 44px;
  display: flex;
  align-items: center;
}

.nav-left {
  justify-content: flex-start;
}

.nav-right {
  justify-content: flex-end;
}

.nav-icon {
  font-size: 20px;
  color: var(--seed-fg, #1A1E1C);
}

.nav-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.content {
  flex: 1;
  width: 100%;
  box-sizing: border-box;
  padding: 16px;
}

.stats-card {
  display: flex;
  align-items: center;
  justify-content: space-around;
  padding: 20px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  margin-bottom: 16px;
}

.stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.stat-value {
  font-size: 28px;
  font-weight: 700;
  color: var(--seed-primary, #5DC994);
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.stat-label {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  margin-top: 4px;
}

.stat-divider {
  width: 1px;
  height: 40px;
  background: var(--seed-border, #E3EBE6);
}

.view-toggle {
  display: flex;
  gap: 12px;
  margin-bottom: 16px;
}

.toggle-btn {
  flex: 1;
  padding: 12px;
  background: var(--seed-surface, #FFFFFF);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 10px;
  font-size: 14px;
  font-weight: 500;
  color: var(--seed-fg, #1A1E1C);

  &.active {
    background: rgba(93, 201, 148, 0.1);
    border-color: var(--seed-primary, #5DC994);
    color: var(--seed-primary, #5DC994);
  }
}

.tag-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.tag-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 12px;
  border: 1px solid var(--seed-border, #E3EBE6);
}

.tag-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.tag-icon {
  font-size: 18px;
}

.tag-name {
  font-size: 15px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.tag-right {
  display: flex;
  align-items: center;
}

.tag-count {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-muted, #6B7A72);
}

.tag-cloud {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
}

.cloud-tag {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 14px;
  background: rgba(93, 201, 148, 0.1);
  border-radius: 20px;
  color: var(--seed-fg, #1A1E1C);
}

.tag-badge {
  padding: 2px 8px;
  background: var(--seed-primary, #5DC994);
  color: #fff;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 600;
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
  color: var(--seed-fg, #1A1E1C);
  margin-bottom: 8px;
}

.empty-hint {
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
}
</style>