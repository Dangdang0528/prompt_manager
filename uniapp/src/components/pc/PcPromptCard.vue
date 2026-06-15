<template>
  <div 
    class="pc-prompt-card"
    :style="{ '--card-accent': accentColor }"
    @click="handleClick"
  >
    <div class="card-header">
      <div 
        class="cat-icon" 
        :style="{ 
          background: colorMix(accentColor, 15),
          '--icon-color': accentColor 
        }"
      >
        <text class="icon-text">{{ categoryIcon }}</text>
      </div>
      <div class="header-content">
        <text class="card-title">{{ prompt.title }}</text>
        <div class="card-meta">
          <text class="meta-tag" :style="{ color: accentColor }">{{ categoryName }}</text>
          <text class="meta-dot">·</text>
          <text class="meta-time">{{ formatTime(prompt.updated_at) }}</text>
        </div>
      </div>
      <button 
        class="favorite-btn" 
        :class="{ active: prompt.is_favorite }"
        @click.stop="handleFavorite"
      >
        <text class="favorite-icon">{{ prompt.is_favorite ? '⭐' : '☆' }}</text>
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
            background: colorMix(accentColor, 10),
            color: colorMix(accentColor, 70)
          }"
        >
          {{ tag }}
        </span>
        <span v-if="prompt.tags.length > 3" class="tag-more">
          +{{ prompt.tags.length - 3 }}
        </span>
      </div>
      <button class="copy-btn" @click.stop="handleCopy">
        <text class="copy-icon">📋</text>
        <text class="copy-text">{{ copyText }}</text>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useCategoryStore } from '@/stores/category'
import { usePromptStore } from '@/stores/prompt'
import type { Prompt } from '@/types'

const props = defineProps<{
  prompt: Prompt
}>()

const categoryStore = useCategoryStore()
const promptStore = usePromptStore()

const copyText = ref('一键复制')

const accentColor = computed(() => {
  const category = categoryStore.getCategoryById(props.prompt.category_id)
  return category?.color || '#5DC994'
})

const categoryName = computed(() => {
  const category = categoryStore.getCategoryById(props.prompt.category_id)
  return category?.name || '未分类'
})

const categoryIcon = computed(() => {
  const icons: Record<string, string> = {
    writing: '✍️',
    code: '💻',
    translate: '🌐',
    image: '🖼',
    analysis: '📊',
    chat: '💬',
  }
  const name = categoryName.value || ''
  if (name.includes('写作') || name.includes('文案')) return icons.writing
  if (name.includes('代码') || name.includes('编程')) return icons.code
  if (name.includes('翻译')) return icons.translate
  if (name.includes('图像') || name.includes('设计')) return icons.image
  if (name.includes('分析')) return icons.analysis
  if (name.includes('对话')) return icons.chat
  return '📝'
})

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

function handleClick() {
  uni.navigateTo({
    url: `/pages/detail/detail?id=${props.prompt.id}`,
  })
}

function handleFavorite() {
  promptStore.toggleFavorite(props.prompt.id)
}

async function handleCopy() {
  await uni.setClipboardData({ data: props.prompt.content })
  copyText.value = '已复制'
  setTimeout(() => {
    copyText.value = '一键复制'
  }, 1500)
  uni.showToast({ title: '复制成功', icon: 'success' })
}
</script>

<style lang="scss" scoped>
.pc-prompt-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  padding: 24px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  overflow: hidden;
  
  &::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--card-accent, #5DC994), var(--card-accent, #5DC994) 50%, rgba(93, 201, 148, 0.5));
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
    transition: opacity 0.3s ease;
  }
  
  &:hover {
    transform: translateY(-4px) scale(1.01);
    box-shadow: 0 16px 40px -8px rgba(0, 0, 0, 0.14);
    border-color: var(--card-accent, #5DC994);
    
    &::after {
      opacity: 1;
    }
  }
}

.card-header {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  margin-bottom: 18px;
}

.cat-icon {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: transform 0.2s ease;
}

.pc-prompt-card:hover .cat-icon {
  transform: scale(1.1);
}

.icon-text {
  font-size: 22px;
}

.header-content {
  flex: 1;
  min-width: 0;
}

.card-title {
  font-size: 17px;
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
  margin-top: 8px;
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
  width: 36px;
  height: 36px;
  border-radius: 10px;
  border: none;
  background: transparent;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    transform: scale(1.1);
  }
  
  &.active {
    background: rgba(251, 191, 36, 0.15);
    animation: pulse 0.4s ease;
    
    .favorite-icon {
      filter: drop-shadow(0 0 6px rgba(251, 191, 36, 0.5));
    }
  }
}

@keyframes pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.2); }
}

.favorite-icon {
  font-size: 20px;
}

.card-content {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  line-height: 1.7;
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin-bottom: 18px;
  padding: 14px;
  background: var(--pc-bg-hover, #F8FAFC);
  border-radius: 10px;
  border-left: 3px solid var(--card-accent, #5DC994);
}

.card-footer {
  display: flex;
  flex-direction: column;
  gap: 12px;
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
  transition: all 0.2s ease;
  
  &:hover {
    transform: translateY(-1px);
  }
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
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 8px 14px;
  border: 1.5px solid var(--pc-primary-color, #5DC994);
  border-radius: 10px;
  background: transparent;
  cursor: pointer;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  overflow: hidden;
  
  &::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(93, 201, 148, 0.1), transparent);
    transition: left 0.4s ease;
  }
  
  &:hover {
    background: rgba(93, 201, 148, 0.1);
    transform: translateY(-1px);
    
    &::before {
      left: 100%;
    }
  }
}

.copy-icon {
  font-size: 15px;
}

.copy-text {
  font-size: 12px;
  font-weight: 600;
  color: var(--pc-primary-color, #5DC994);
}
</style>
