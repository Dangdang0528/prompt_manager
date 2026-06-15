<template>
  <div class="pc-category-nav">
    <div class="category-list">
      <button 
        v-for="cat in allCategories" 
        :key="cat.id"
        class="category-btn"
        :class="{ active: selectedId === cat.id }"
        :style="cat.id === 'all' ? {} : { '--cat-color': cat.color }"
        @click="handleSelect(cat.id)"
      >
        <text class="btn-label">{{ cat.name }}</text>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useCategoryStore } from '@/stores/category'
import type { Category } from '@/types'

const categoryStore = useCategoryStore()

defineProps<{
  selectedId: string
}>()

const emit = defineEmits<{
  (e: 'select', id: string): void
}>()

const allCategories = computed(() => [
  { id: 'all', name: '全部', color: '#5DC994' },
  ...categoryStore.categories,
] as (Category & { id: string })[])

function handleSelect(id: string) {
  emit('select', id)
}
</script>

<style lang="scss" scoped>
.pc-category-nav {
  padding: 0 0 20px;
}

.category-list {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.category-btn {
  padding: 10px 20px;
  border-radius: 24px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  background: var(--pc-bg-surface, #FFFFFF);
  cursor: pointer;
  transition: all 0.2s ease;
  
  &:hover {
    border-color: var(--pc-primary-color, #5DC994);
    background: rgba(93, 201, 148, 0.05);
  }
  
  &.active {
    border-color: var(--cat-color, #5DC994);
    background: var(--cat-color, #5DC994);
    
    .btn-label {
      color: #FFFFFF;
    }
  }
}

.btn-label {
  font-size: 14px;
  font-weight: 500;
  color: var(--pc-text-primary, #1E293B);
}
</style>
