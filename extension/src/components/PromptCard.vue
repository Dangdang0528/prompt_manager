<template>
  <div class="prompt-card">
    <div class="card-header">
      <div class="category-indicator" :style="{ backgroundColor: categoryColor }"></div>
      <h3 class="card-title">{{ prompt.title }}</h3>
      <button
        class="favorite-btn" 
        :class="{ active: prompt.is_favorite }"
        @click="handleFavorite"
      >
        <Star :size="16" />
      </button>
    </div>
    
    <div class="card-tags">
      <TagBadge 
        v-for="tag in prompt.tags.slice(0, 3)" 
        :key="tag" 
        :label="tag" 
      />
      <span v-if="prompt.tags.length > 3" class="more-tags">+{{ prompt.tags.length - 3 }}</span>
    </div>
    
    <p class="card-content">{{ displayContent }}</p>
    
    <button 
      v-if="shouldTruncate" 
      class="expand-btn"
      @click="toggleExpand"
    >
      {{ isExpanded ? '收起' : '显示' }}
    </button>
    
    <!-- 评分显示 -->
    <div v-if="prompt.rating && isExpanded" class="rating-display">
      <div class="rating-header">
        <span class="rating-icon">⭐</span>
        <span class="rating-label">AI 评分</span>
      </div>
      <div class="rating-stars">
        <span
          v-for="i in 5"
          :key="i"
          class="star"
          :class="{ filled: i <= prompt.rating }"
        >★</span>
        <span class="rating-score">{{ prompt.rating }} 星</span>
      </div>
      <p v-if="prompt.rating_reason" class="rating-reason">{{ prompt.rating_reason }}</p>
    </div>
    
    <div class="card-actions">
      <button class="action-btn copy-btn" @click="handleCopy">
        <Copy :size="16" />
        <span>{{ copied ? '已复制' : '复制' }}</span>
      </button>
      <button class="action-btn edit-btn" @click="$emit('edit', prompt)">
        <Edit :size="16" />
        <span>编辑</span>
      </button>
      <button class="action-btn delete-btn" @click="$emit('delete', prompt)">
        <Trash2 :size="16" />
        <span>删除</span>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { Star, Copy, Edit, Trash2 } from 'lucide-vue-next'
import type { Prompt, Category } from '@/types'
import { usePromptsStore } from '@/stores/prompts'
import TagBadge from './TagBadge.vue'

const props = defineProps<{
  prompt: Prompt
  category?: Category
}>()

defineEmits<{
  edit: [prompt: Prompt]
  delete: [prompt: Prompt]
}>()

const promptsStore = usePromptsStore()
const copied = ref(false)
const isExpanded = ref(false)

const categoryColor = computed(() => {
  return props.category?.color || '#5DC994'
})

const shouldTruncate = computed(() => {
  return props.prompt.content.length > 100
})

const displayContent = computed(() => {
  if (!shouldTruncate.value || isExpanded.value) {
    return props.prompt.content
  }
  return props.prompt.content.slice(0, 100) + '...'
})

async function handleCopy() {
  try {
    await navigator.clipboard.writeText(props.prompt.content)
    copied.value = true
    setTimeout(() => {
      copied.value = false
    }, 2000)
  } catch (error) {
    console.error('复制失败:', error)
  }
}

async function handleFavorite() {
  try {
    await promptsStore.toggleFavorite(props.prompt.id)
  } catch (error) {
    console.error('收藏操作失败:', error)
  }
}

function toggleExpand() {
  isExpanded.value = !isExpanded.value
}
</script>

<style scoped>
.prompt-card {
  background: #FFFFFF;
  border-radius: 12px;
  padding: 14px;
  border: 1px solid #E3EBE6;
  transition: box-shadow 0.2s, transform 0.2s;
}

.prompt-card:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  transform: translateY(-2px);
}

.card-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 10px;
}

.category-indicator {
  width: 4px;
  height: 20px;
  border-radius: 2px;
}

.favorite-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border: none;
  background: #F4F7F5;
  border-radius: 50%;
  color: #6B7A72;
  cursor: pointer;
  transition: all 0.2s;
}

.favorite-btn:hover {
  background: rgba(244, 201, 74, 0.1);
}

.favorite-btn.active {
  background: rgba(244, 201, 74, 0.15);
  color: #F4C94A;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
  color: #1A1E1C;
  margin: 0 0 8px 0;
  line-height: 1.4;
}

.card-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 10px;
}

.more-tags {
  font-size: 12px;
  color: #6B7A72;
  padding: 4px 8px;
}

.card-content {
  font-size: 13px;
  color: #6B7A72;
  line-height: 1.6;
  margin: 0 0 8px 0;
  white-space: pre-wrap;
  word-break: break-all;
}

.expand-btn {
  display: inline-block;
  padding: 4px 12px;
  margin: 0 0 12px 0;
  background: transparent;
  border: none;
  color: #5DC994;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: color 0.2s;
}

.expand-btn:hover {
  color: #3dba74;
}

.card-actions {
  display: flex;
  gap: 8px;
}

.action-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 8px;
  border: none;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: background-color 0.2s;
}

.copy-btn {
  background: rgba(93, 201, 148, 0.1);
  color: #5DC994;
}

.copy-btn:hover {
  background: rgba(93, 201, 148, 0.2);
}

.edit-btn {
  background: rgba(99, 102, 241, 0.1);
  color: #6366F1;
}

.edit-btn:hover {
  background: rgba(99, 102, 241, 0.2);
}

.delete-btn {
  background: rgba(239, 68, 68, 0.1);
  color: #EF4444;
}

.delete-btn:hover {
  background: rgba(239, 68, 68, 0.2);
}

/* 评分显示样式 */
.rating-display {
  margin-top: 12px;
  padding: 12px;
  background: #F4F7F5;
  border-radius: 8px;
}

.rating-header {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 8px;
}

.rating-icon {
  font-size: 14px;
}

.rating-label {
  font-size: 12px;
  font-weight: 500;
  color: #6B7A72;
}

.rating-stars {
  display: flex;
  align-items: center;
  gap: 4px;
}

.star {
  font-size: 16px;
  color: #E3EBE6;
}

.star.filled {
  color: #F4C94A;
}

.rating-score {
  margin-left: 8px;
  font-size: 14px;
  font-weight: 600;
  color: #F4C94A;
}

.rating-reason {
  margin-top: 8px;
  font-size: 12px;
  color: #6B7A72;
  line-height: 1.5;
}
</style>
