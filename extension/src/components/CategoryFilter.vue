<template>
  <div class="category-filter">
    <button
      class="filter-btn"
      :class="{ active: !selectedCategoryId && !showFavoritesOnly }"
      @click="selectCategory(null)"
    >
      <Layers :size="16" />
      <span>全部</span>
      <span class="category-count">({{ totalCount }})</span>
    </button>
    
    <button
      class="favorites-toggle"
      :class="{ active: showFavoritesOnly }"
      @click="$emit('toggleFavorites')"
    >
      <Star :size="14" />
      <span>收藏</span>
      <span class="category-count">({{ favoritesCount }})</span>
    </button>
    
    <button
      v-for="category in categories"
      :key="category.id"
      class="filter-btn"
      :class="{ active: selectedCategoryId === category.id && !showFavoritesOnly }"
      @click="selectCategory(category.id)"
    >
      <span 
        class="category-dot" 
        :style="{ backgroundColor: category.color }"
      ></span>
      <span>{{ category.name }}</span>
      <span class="category-count">({{ getCategoryCount(category.id) }})</span>
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { Layers, Star } from 'lucide-vue-next'
import type { Category, Prompt } from '@/types'

const props = defineProps<{
  categories: Category[]
  selectedCategoryId: string | null
  prompts: Prompt[]
  showFavoritesOnly: boolean
}>()

const emit = defineEmits<{
  'update:selectedCategoryId': [value: string | null]
  toggleFavorites: []
}>()

// 总数使用后端返回的 prompt_count 字段
const totalCount = computed(() => {
  return props.categories.reduce((sum, cat) => sum + (cat.prompt_count || 0), 0)
})

const favoritesCount = computed(() => {
  return props.prompts.filter(p => Boolean(p.is_favorite)).length
})

function getCategoryCount(categoryId: string): number {
  const category = props.categories.find(c => c.id === categoryId)
  return category?.prompt_count || 0
}

function selectCategory(categoryId: string | null) {
  emit('update:selectedCategoryId', categoryId)
}
</script>

<style scoped>
.category-filter {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 4px;
}

.filter-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  background: #F4F7F5;
  border: 1px solid #E3EBE6;
  border-radius: 20px;
  font-size: 12px;
  color: #6B7A72;
  cursor: pointer;
  transition: all 0.2s;
}

.filter-btn:hover {
  background: rgba(93, 201, 148, 0.1);
  border-color: #5DC994;
  color: #5DC994;
}

.filter-btn.active {
  background: rgba(93, 201, 148, 0.15);
  border-color: #5DC994;
  color: #5DC994;
}

.category-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.category-count {
  font-size: 11px;
  color: #9CA3AF;
  margin-left: 2px;
}

.favorites-toggle {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 6px 12px;
  background: #F4F7F5;
  border: 1px solid #E3EBE6;
  border-radius: 20px;
  font-size: 12px;
  color: #6B7A72;
  cursor: pointer;
  transition: all 0.2s;
}

.favorites-toggle:hover {
  background: rgba(244, 201, 74, 0.1);
  border-color: #F4C94A;
  color: #F4C94A;
}

.favorites-toggle.active {
  background: rgba(244, 201, 74, 0.15);
  border-color: #F4C94A;
  color: #F4C94A;
}
</style>
