<template>
  <header class="pc-header">
    <div class="header-inner">
      <div class="brand-section">
        <div class="logo">
          <text class="logo-icon">💡</text>
          <text class="logo-text">铛铛的提示词库</text>
        </div>
      </div>
      
      <nav class="nav-section">
        <ul class="nav-list">
          <li 
            v-for="item in navItems" 
            :key="item.key"
            class="nav-item"
            :class="{ active: activeNav === item.key }"
            @click="handleNavClick(item.key)"
          >
            <text class="nav-text">{{ item.label }}</text>
            <text v-if="item.hasDropdown" class="dropdown-arrow">▼</text>
          </li>
        </ul>
      </nav>
      
      <div class="actions-section">
        <button class="action-btn primary" @click="handleSubmit">
          <text class="btn-icon">+</text>
          <text class="btn-text">提交提示词</text>
        </button>
        <button class="action-btn secondary" @click="handleFavorites">
          <text class="btn-icon">⭐</text>
          <text class="btn-text">我的收藏</text>
        </button>
        <button class="theme-switch" @click="toggleTheme">
          <text class="theme-icon">{{ isDark ? '☀️' : '🌙' }}</text>
        </button>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useThemeStore } from '@/stores/theme'

const themeStore = useThemeStore()

const activeNav = ref('home')

const isDark = computed(() => themeStore.theme === 'dark')

const navItems = [
  { key: 'home', label: '首页', hasDropdown: false },
  { key: 'category', label: '分类', hasDropdown: true },
  { key: 'tags', label: '标签', hasDropdown: false },
  { key: 'import', label: '批量导入', hasDropdown: false },
  { key: 'about', label: '关于', hasDropdown: false },
]

// 根据路由路径判断 activeNav
function getActiveNavFromRoute(): string {
  const pages = getCurrentPages()
  if (pages.length === 0) return 'home'
  
  const currentPage = pages[pages.length - 1]
  const route = currentPage.route || ''
  
  if (route.includes('pages/index/index')) return 'home'
  if (route.includes('pages/category/category')) return 'category'
  if (route.includes('pages/tag/tag')) return 'tags'
  if (route.includes('pages/import/import')) return 'import'
  if (route.includes('pages/about/about')) return 'about'
  return 'home'
}

// 初始化时同步状态
onMounted(() => {
  activeNav.value = getActiveNavFromRoute()
})

function handleNavClick(key: string) {
  activeNav.value = key
  if (key === 'home') {
    uni.switchTab({ url: '/pages/index/index' })
  } else if (key === 'category') {
    uni.switchTab({ url: '/pages/category/category' })
  } else if (key === 'tags') {
    uni.navigateTo({ url: '/pages/tag/tag' })
  } else if (key === 'import') {
    uni.navigateTo({ url: '/pages/import/import' })
  } else if (key === 'about') {
    uni.navigateTo({ url: '/pages/about/about' })
  }
}

function toggleTheme() {
  const newTheme = themeStore.theme === 'dark' ? 'light' : 'dark'
  themeStore.setTheme(newTheme)
}

function handleSubmit() {
  uni.navigateTo({ url: '/pages/edit/edit' })
}

function handleFavorites() {
  uni.showToast({ title: '收藏功能', icon: 'none' })
}
</script>

<style lang="scss" scoped>
.pc-header {
  position: fixed;
  top: 0; left: 0; right: 0;
  z-index: 1000;
  background: var(--pc-bg-surface, #FFFFFF);
  border-bottom: 1px solid var(--pc-border-color, #E2E8F0);
  transition: background-color 0.2s ease, border-color 0.2s ease;
}
.header-inner {
  max-width: 1440px;
  margin: 0 auto;
  padding: 0 28px;
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.brand-section { flex-shrink: 0; }
.logo { display: flex; align-items: center; gap: 10px; cursor: pointer; }
.logo-icon { font-size: 22px; line-height: 1; }
.logo-text { font-size: 15px; font-weight: 600; color: var(--pc-text-primary, #1E293B); letter-spacing: -0.1px; }
.nav-section { flex: 1; display: flex; justify-content: center; }
.nav-list { display: flex; gap: 2px; list-style: none; padding: 0; margin: 0; }
.nav-item {
  display: flex; align-items: center; gap: 4px;
  padding: 6px 14px; border-radius: 6px; cursor: pointer;
  position: relative;
  transition: background-color 0.15s ease, color 0.15s ease;
  &::after {
    content: ''; position: absolute; bottom: -18px; left: 14px; right: 14px;
    height: 2px; background: transparent; border-radius: 1px;
    transition: background-color 0.15s ease;
  }
  &:hover {
    .nav-text { color: var(--pc-text-primary, #1E293B); }
    &::after { background: var(--pc-border-color, #E2E8F0); }
  }
  &.active {
    .nav-text { color: var(--pc-primary-color, #5DC994); font-weight: 600; }
    &::after { background: var(--pc-primary-color, #5DC994); }
  }
}
.nav-text { font-size: 14px; font-weight: 500; color: var(--pc-text-muted, #64748B); transition: color 0.15s ease, font-weight 0.15s ease; }
.dropdown-arrow { font-size: 10px; color: inherit; transition: transform 0.15s ease; }
.actions-section { display: flex; align-items: center; gap: 8px; }
.action-btn {
  display: flex; align-items: center; gap: 6px;
  padding: 6px 14px; border-radius: 8px; border: 1px solid transparent;
  cursor: pointer; font-size: 13px; font-weight: 500;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
  &.primary {
    background: var(--pc-text-primary, #1E293B);
    .btn-icon, .btn-text { color: #fff; }
    &:hover { background: var(--pc-bg-hover, #F1F5F9); border-color: var(--pc-border-color, #E2E8F0); .btn-icon, .btn-text { color: var(--pc-text-primary, #1E293B); } }
  }
  &.secondary {
    background: transparent;
    .btn-icon, .btn-text { color: var(--pc-text-muted, #64748B); }
    &:hover { background: var(--pc-bg-hover, #F1F5F9); border-color: var(--pc-border-color, #E2E8F0); .btn-icon, .btn-text { color: var(--pc-text-primary, #1E293B); } }
  }
}
.btn-icon { font-size: 14px; }
.btn-text { font-size: 13px; }
.theme-switch {
  width: 34px; height: 34px; border-radius: 8px; border: none;
  background: transparent; display: flex; align-items: center; justify-content: center;
  cursor: pointer; transition: background-color 0.15s ease;
  &:hover { background: var(--pc-bg-hover, #F1F5F9); }
}
.theme-icon { font-size: 16px; }
</style>
