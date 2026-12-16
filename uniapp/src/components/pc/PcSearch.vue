<template>
  <div class="pc-search-section">
    <div class="search-wrapper">
      <div class="search-bar">
        <text class="search-icon">🔍</text>
        <input 
          class="search-input" 
          type="text" 
          placeholder="搜索提示词、关键词、描述..."
          :value="searchQuery"
          @input="handleInput"
          @confirm="handleSearch"
          @keyup.enter.stop="handleSearch"
        />
        <button class="search-btn" @click="handleSearch">
          <text class="btn-text">搜索</text>
        </button>
      </div>
      
      <div class="search-stats">
        <text class="stats-text">当前共有 <span class="stats-count">{{ totalCount }}</span> 个优质提示词</text>
        <text class="stats-hint">支持关键词、分类快速检索</text>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'

defineProps<{
  totalCount?: number
}>()

const searchQuery = ref('')

function handleInput(e: { detail: { value: string } }) {
  searchQuery.value = e.detail.value || ''
}

function handleSearch() {
  const query = searchQuery.value.trim()
  if (query) {
    uni.navigateTo({
      url: `/pages/list/list?keyword=${encodeURIComponent(query)}`,
    })
  } else {
    uni.showToast({ title: '请输入搜索关键词', icon: 'none' })
  }
}
</script>

<style lang="scss" scoped>
.pc-search-section { padding: 32px 0 24px; }
.search-wrapper { max-width: 720px; margin: 0 auto; }
.search-bar {
  display: flex; align-items: center;
  padding: 0 4px 0 14px;   /* 左侧留空间给图标，右侧只留 4px 给按钮圆角 */
  height: 44px;
  background: var(--pc-bg-surface, #FFFFFF);
  border: 1px solid var(--pc-border-color, #E5E7EB);
  border-radius: 10px;
  transition: border-color 0.15s ease;
  &:focus-within { border-color: var(--pc-text-primary, #111827); }
}
.search-icon { font-size: 15px; color: var(--pc-text-muted, #6B7280); flex-shrink: 0; margin-right: 8px; }
.search-input { flex: 1; border: none; background: transparent; font-size: 14px; font-weight: 400; color: var(--pc-text-primary, #111827); min-width: 0; &::placeholder { color: var(--pc-text-light, #9CA3AF); } }
.search-btn {
  flex-shrink: 0;
  margin-left: 8px;
  height: 100%;              /* 关键：严格跟随父容器 44px */
  box-sizing: border-box;
  padding: 0 18px;           /* 去掉上下 padding，由 height:100% 控制 */
  background: var(--pc-text-primary, #111827);
  border: none;
  border-radius: 7px;
  cursor: pointer;
  line-height: 1;            /* 重置 uni-button 默认 line-height:46px */
  transition: background-color 0.15s ease;
  &:hover { background: #0F172A; }
  /* 覆盖 uni-app uni-button 内置样式 */
  font-size: 14px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  color: #FFFFFF !important;
  &::after { border: none; } /* 去掉 uni-app 默认的 1px border after 伪元素 */
}
.btn-text { font-size: 13px; font-weight: 500; color: #FFFFFF; white-space: nowrap; }
.search-stats { display: flex; justify-content: space-between; align-items: baseline; margin-top: 12px; padding: 0 4px; }
.stats-text { font-size: 13px; color: var(--pc-text-muted, #64748B); font-weight: 400; }
.stats-count { font-weight: 600; color: var(--pc-text-primary, #1E293B); font-size: 13px; font-variant-numeric: tabular-nums; }
.stats-hint { font-size: 12px; color: var(--pc-text-light, #94A3B8); }
</style>
