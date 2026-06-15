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
  top: 0;
  left: 0;
  right: 0;
  z-index: 1000;
  background: var(--pc-bg-surface, #FFFFFF);
  border-bottom: 1px solid var(--pc-border-color, #E2E8F0);
  box-shadow: var(--pc-shadow-sm, 0 2px 8px -2px rgba(0, 0, 0, 0.04));
  transition: background 0.3s ease, border-color 0.3s ease;
}

.header-inner {
  max-width: 1440px;
  margin: 0 auto;
  padding: 0 24px;
  height: 72px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.brand-section {
  flex-shrink: 0;
}

.logo {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  transition: transform 0.2s ease;
  
  &:hover {
    transform: scale(1.02);
  }
}

.logo-icon {
  font-size: 28px;
  filter: drop-shadow(0 2px 4px rgba(93, 201, 148, 0.3));
}

.logo-text {
  font-size: 20px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  letter-spacing: -0.3px;
}

.nav-section {
  flex: 1;
  display: flex;
  justify-content: center;
}

.nav-list {
  display: flex;
  gap: 8px;
  list-style: none;
  padding: 0;
  margin: 0;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 10px 20px;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  
  &::before {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 2px;
    background: var(--pc-primary-color, #5DC994);
    transform: translateX(-50%);
    transition: width 0.25s ease;
  }
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    transform: translateY(-1px);
    
    &::before {
      width: 60%;
    }
  }
  
  &.active {
    background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
    box-shadow: 0 4px 16px -4px rgba(93, 201, 148, 0.35);
    
    .nav-text {
      color: #FFFFFF;
    }
    
    .dropdown-arrow {
      color: rgba(255, 255, 255, 0.85);
    }
    
    &::before {
      width: 0;
    }
  }
}

.nav-text {
  font-size: 15px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
}

.dropdown-arrow {
  font-size: 11px;
  color: var(--pc-text-muted, #64748B);
  transition: transform 0.2s ease;
}

.nav-item:hover .dropdown-arrow {
  transform: rotate(180deg);
}

.actions-section {
  display: flex;
  align-items: center;
  gap: 10px;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 11px 20px;
  border-radius: 10px;
  border: none;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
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
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s ease;
  }
  
  &:hover::before {
    left: 100%;
  }
  
  &.primary {
    background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
    box-shadow: 0 2px 8px rgba(93, 201, 148, 0.2);
    
    .btn-icon, .btn-text {
      color: #FFFFFF;
    }
    
    &:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(93, 201, 148, 0.4);
    }
  }
  
  &.secondary {
    background: var(--pc-bg-surface, #FFFFFF);
    border: 1.5px solid var(--pc-border-color, #E2E8F0);
    
    .btn-icon, .btn-text {
      color: var(--pc-text-primary, #1E293B);
    }
    
    &:hover {
      background: var(--pc-bg-hover, #F1F5F9);
      border-color: var(--pc-primary-color, #5DC994);
      transform: translateY(-1px);
    }
  }
}

.btn-icon {
  font-size: 17px;
}

.btn-text {
  font-size: 14px;
}

.theme-switch {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  background: var(--pc-bg-surface, #FFFFFF);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    border-color: var(--pc-primary-color, #5DC994);
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(93, 201, 148, 0.2);
  }
}

.theme-icon {
  font-size: 20px;
}
</style>
