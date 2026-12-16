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
/* ===========================================================
   Category Nav — Linear 风格 chip
   - 8px 方角 (不是大药丸)
   - active = 深色中性 fill #111827 (不是分类彩色)
   - 分类色 → 左侧 6px 圆点 marker (::before)
   =========================================================== */
.pc-category-nav { padding: 0 0 20px; }

.category-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;   /* 与 pc.scss 4/8/12/16/24 spacing 对齐 */
}

.category-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 14px 7px 12px;   /* 左侧多留 2px 给圆点 */
  border-radius: 8px;
  border: 1px solid var(--pc-border-color, #E5E7EB);
  background: var(--pc-bg-surface, #FFFFFF);
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;

  /* — 分类色小圆点 marker (active 时隐藏) — */
  &::before {
    content: '';
    width: 6px; height: 6px;
    border-radius: 50%;
    background: var(--cat-color, #5DC994);
    flex-shrink: 0;
    transition: opacity 0.15s ease;
  }

  &:hover {
    background: var(--pc-bg-hover, #F3F4F6);
    border-color: var(--pc-border-color, #E5E7EB);
  }

  /* — Active: Linear 深色中性 fill (不是分类彩色!) — */
  &.active {
    background: var(--pc-text-primary, #111827);
    border-color: var(--pc-text-primary, #111827);

    .btn-label { color: #FFFFFF; }
    &::before { opacity: 0; }   /* active 态圆点隐藏，让深色 fill 更干净 */
  }
}

.btn-label {
  font-size: 13px;
  font-weight: 500;
  color: var(--pc-text-primary, #111827);
  letter-spacing: -0.1px;
  transition: color 0.15s ease;
}
</style>
