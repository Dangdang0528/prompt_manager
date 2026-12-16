<template>
  <article
    class="pc-prompt-card"
    :style="{ '--card-accent': accentColor }"
    :aria-label="`提示词：${prompt.title}`"
    @click="handleClick"
  >
    <div class="card-header">
      <div 
        class="cat-icon" 
        role="img"
        :aria-label="`分类：${categoryName}`"
        :style="{ 
          background: colorMix(accentColor, 15),
          '--icon-color': accentColor 
        }"
      >
        <text class="icon-text" aria-hidden="true">{{ categoryIcon }}</text>
      </div>
      <div class="header-content">
        <text class="card-title">{{ prompt.title }}</text>
        <div class="card-meta">
          <text class="meta-tag" :style="{ color: accentColor }">{{ categoryName }}</text>
          <text class="meta-dot" aria-hidden="true">·</text>
          <text class="meta-time">{{ formatTime(prompt.updated_at) }}</text>
        </div>
      </div>
      <button 
        class="favorite-btn" 
        :class="{ active: prompt.is_favorite }"
        :aria-label="prompt.is_favorite ? '取消收藏' : '收藏'"
        :aria-pressed="prompt.is_favorite"
        @click.stop="handleFavorite"
      >
        <text class="favorite-icon" aria-hidden="true">{{ prompt.is_favorite ? '⭐' : '☆' }}</text>
      </button>
    </div>
    
    <text class="card-content">{{ prompt.content }}</text>
    
    <div class="card-footer">
      <div class="card-tags" aria-label="标签">
        <span 
          v-for="(tag, index) in prompt.tags.slice(0, 3)" 
          :key="index"
          class="tag-item"
        >
          {{ tag }}
        </span>
        <span v-if="prompt.tags.length > 3" class="tag-more">
          +{{ prompt.tags.length - 3 }}
        </span>
      </div>
      <button 
        class="copy-btn" 
        :aria-label="copyText === '已复制' ? '已复制' : '复制提示词内容'"
        @click.stop="handleCopy"
      >
        <text class="copy-icon" aria-hidden="true">📋</text>
        <text class="copy-text">{{ copyText }}</text>
      </button>
    </div>
  </article>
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
/* — Prompt Card: Linear-style — 轻边框、hover 只提亮、无阴影 */
.pc-prompt-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 8px;
  padding: 20px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  cursor: pointer;
  position: relative;
  overflow: hidden;
  transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.15s ease;

  &:hover {
    border-color: var(--pc-border-light, #E5E7EB);
    background: #FAFBFC;
    transform: translateY(-1px);   /* B方案: 1px 极轻微上移，hover 反馈更明确 */
  }

  /* 顶部 accent bar — 3px 纯色 */
  &::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: var(--card-accent, #5DC994);
    opacity: 0.5;
  }
}

.card-header {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 14px;
}

.cat-icon {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 18px;
}

.icon-text { font-size: 18px; }

.header-content { flex: 1; min-width: 0; }

.card-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  letter-spacing: -0.1px;
}

.card-meta {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 4px;
}

.meta-tag { font-size: 11px; font-weight: 500; color: var(--card-accent, #5DC994); }
.meta-dot, .meta-time { font-size: 11px; color: var(--pc-text-light, #94A3B8); }

.favorite-btn {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  border: none;
  background: transparent;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  transition: background-color 0.15s ease;

  &:hover { background: var(--pc-bg-hover, #F1F5F9); }
  &.active { color: #FBBF24; }
}

.favorite-icon { font-size: 15px; }

.card-content {
  font-size: 13px;
  font-weight: 400;
  color: var(--pc-text-muted, #64748B);
  line-height: 1.65;
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin-bottom: 14px;
}

.card-footer {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding-top: 12px;
  border-top: 1px solid var(--pc-border-color, #E2E8F0);
}

.card-tags { display: flex; gap: 4px; flex-wrap: wrap; }

.tag-item {
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 500;
  background: var(--pc-bg-hover, #F1F5F9);
  color: var(--pc-text-muted, #64748B);
}

.tag-more {
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 500;
  background: transparent;
  color: var(--pc-text-light, #94A3B8);
}

.copy-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 6px 12px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  border-radius: 6px;
  background: transparent;
  cursor: pointer;
  font-size: 12px;
  font-weight: 500;
  color: var(--pc-text-muted, #64748B);
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;

  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    border-color: var(--pc-text-primary, #1E293B);
    color: var(--pc-text-primary, #1E293B);
  }
}

.copy-icon { font-size: 12px; }
.copy-text { font-size: 12px; }
</style>
