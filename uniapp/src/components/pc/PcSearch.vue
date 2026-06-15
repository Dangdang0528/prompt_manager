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
.pc-search-section {
  padding: 24px 0;
}

.search-wrapper {
  max-width: 900px;
  margin: 0 auto;
}

.search-bar {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px 24px;
  background: var(--pc-bg-surface, #FFFFFF);
  border: 2px solid var(--pc-border-color, #E2E8F0);
  border-radius: 16px;
  box-shadow: 0 8px 32px -8px rgba(0, 0, 0, 0.08);
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  
  &:focus-within {
    border-color: var(--pc-primary-color, #5DC994);
    box-shadow: 0 8px 32px -8px rgba(93, 201, 148, 0.2);
    transform: translateY(-2px);
  }
}

.search-icon {
  font-size: 20px;
  color: var(--pc-primary-color, #5DC994);
  flex-shrink: 0;
}

.search-input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 16px;
  color: var(--pc-text-primary, #1E293B);
  outline: none;
}

.search-input::placeholder {
  color: var(--pc-text-muted, #94A3B8);
  font-style: italic;
}

.search-btn {
  padding: 12px 28px;
  background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
  border: none;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(93, 201, 148, 0.25);
  
  &::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s ease;
  }
  
  &:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(93, 201, 148, 0.4);
    
    &::before {
      left: 100%;
    }
  }
}

.btn-text {
  font-size: 15px;
  font-weight: 600;
  color: #FFFFFF;
}

.search-stats {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 16px;
  padding: 0 24px;
}

.stats-text {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
}

.stats-count {
  font-weight: 700;
  color: var(--pc-primary-color, #5DC994);
  font-size: 16px;
}

.stats-hint {
  font-size: 13px;
  color: var(--pc-text-muted, #94A3B8);
}
</style>
