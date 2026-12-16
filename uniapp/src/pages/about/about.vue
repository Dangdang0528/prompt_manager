<template>
  <view class="about-page">
    <view v-if="!isPC" class="mobile-content">
      <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
        <view class="nav-left" @click="goBack">
          <text class="nav-icon">←</text>
        </view>
        <text class="nav-title">关于</text>
        <view class="nav-right"></view>
      </view>

      <scroll-view class="content" scroll-y>
        <view class="hero-section">
          <div class="logo-wrapper">
            <div class="logo-circle">
              <text class="logo-icon">✨</text>
            </div>
          </div>
          <text class="app-title">Prompt Manager</text>
          <text class="app-subtitle">您的智能提示词管理平台</text>
        </view>

        <view class="stats-card">
          <view class="stat-item">
            <text class="stat-value">{{ stats.prompts }}</text>
            <text class="stat-label">精选提示词</text>
          </view>
          <view class="stat-divider"></view>
          <view class="stat-item">
            <text class="stat-value">{{ stats.categories }}</text>
            <text class="stat-label">分类</text>
          </view>
          <view class="stat-divider"></view>
          <view class="stat-item">
            <text class="stat-value">{{ stats.tags }}</text>
            <text class="stat-label">标签</text>
          </view>
        </view>

        <view class="section">
          <text class="section-title">功能特色</text>
          <view class="features-list">
            <view class="feature-item">
              <text class="feature-icon">📚</text>
              <view class="feature-info">
                <text class="feature-title">智能分类</text>
                <text class="feature-desc">支持多级分类管理，让您的提示词井井有条</text>
              </view>
            </view>
            <view class="feature-item">
              <text class="feature-icon">🔍</text>
              <view class="feature-info">
                <text class="feature-title">快速搜索</text>
                <text class="feature-desc">强大的搜索功能，秒速找到所需提示词</text>
              </view>
            </view>
            <view class="feature-item">
              <text class="feature-icon">🏷️</text>
              <view class="feature-info">
                <text class="feature-title">标签系统</text>
                <text class="feature-desc">灵活的标签管理，轻松归类和筛选</text>
              </view>
            </view>
            <view class="feature-item">
              <text class="feature-icon">⭐</text>
              <view class="feature-info">
                <text class="feature-title">收藏功能</text>
                <text class="feature-desc">收藏喜爱的提示词，方便快速访问</text>
              </view>
            </view>
            <view class="feature-item">
              <text class="feature-icon">📋</text>
              <view class="feature-info">
                <text class="feature-title">一键复制</text>
                <text class="feature-desc">一键复制提示词，快速应用到AI工具</text>
              </view>
            </view>
          </view>
        </view>

        <view class="section">
          <text class="section-title">关于我们</text>
          <view class="about-content">
            <text class="about-text">
              Prompt Manager 诞生于对AI提示词管理的热爱。我们相信，一个好的提示词可以激发无限创意，而一个高效的管理工具能让这份创意更加闪耀。
            </text>
            <text class="about-text">
              我们致力于打造最易用、最强大的提示词管理平台，帮助每一位创作者释放想象力，让AI成为您最得力的助手。
            </text>
          </view>
        </view>

        <view class="section">
          <text class="section-title">开发团队</text>
          <view class="team-card">
            <text class="team-avatar">👨‍💻</text>
            <view class="team-info">
              <text class="team-name">Prompt Manager Team</text>
              <text class="team-role">专注于AI工具开发的小团队</text>
            </view>
          </view>
        </view>

        <view class="footer">
          <text class="copyright">© 2024 Prompt Manager. All rights reserved.</text>
          <text class="version">Version 1.0.0</text>
        </view>
      </scroll-view>
    </view>

    <view v-else class="pc-content">
      <PcHeader />
      <PcAbout />
      <PcFooter />
    </view>
  </view>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { promptApi } from '@/utils/api-client'
import { useCategoryStore } from '@/stores/category'
import { isPC as checkPC } from '@/utils/device'
import PcAbout from '@/components/pc/PcAbout.vue'
import PcHeader from '@/components/pc/PcHeader.vue'
import PcFooter from '@/components/pc/PcFooter.vue'

const isPC = ref(false)
const statusBarHeight = ref(14)

const stats = ref({
  prompts: 0,
  categories: 0,
  tags: 0
})

const categoryStore = useCategoryStore()

onMounted(async () => {
  isPC.value = checkPC()
  const sysInfo = uni.getSystemInfoSync()
  statusBarHeight.value = sysInfo.statusBarHeight || 14
  await loadStats()
})

async function loadStats() {
  try {
    const prompts = await promptApi.getAll()
    stats.value.prompts = prompts.length
    
    // — categoryStore 没有 getAll()，正确调用方式：先 load，再读 categories —
    await categoryStore.loadCategories()
    stats.value.categories = categoryStore.categories.length
    
    const tagSet = new Set<string>()
    prompts.forEach((prompt: any) => {
      if (prompt.tags && Array.isArray(prompt.tags)) {
        prompt.tags.forEach((tag: string) => tagSet.add(tag))
      }
    })
    stats.value.tags = tagSet.size
  } catch (error) {
    console.error('加载统计数据失败:', error)
  }
}

function goBack() {
  uni.navigateBack()
}
</script>

<style lang="scss" scoped>
.about-page {
  min-height: 100vh;
  background: var(--seed-bg, #F4F7F5);
}

.mobile-content {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

.nav-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 16px;
  background: var(--seed-surface, #FFFFFF);
  border-bottom: 1px solid var(--seed-border, #E3EBE6);
}

.nav-left, .nav-right {
  width: 60px;
  height: 44px;
  display: flex;
  align-items: center;
}

.nav-left {
  justify-content: flex-start;
}

.nav-right {
  justify-content: flex-end;
}

.nav-icon {
  font-size: 20px;
  color: var(--seed-fg, #1A1E1C);
}

.nav-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.content {
  flex: 1;
  width: 100%;
  box-sizing: border-box;
  padding: 16px;
}

.hero-section {
  text-align: center;
  padding: 32px 0;
  background: linear-gradient(135deg, rgba(93, 201, 148, 0.1), rgba(93, 201, 148, 0.05));
  border-radius: 20px;
  margin-bottom: 20px;
}

.logo-wrapper {
  margin-bottom: 16px;
}

.logo-circle {
  width: 80px;
  height: 80px;
  background: linear-gradient(135deg, var(--seed-primary, #5DC994), #4BB884);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
}

.logo-icon {
  font-size: 36px;
}

.app-title {
  font-size: 28px;
  font-weight: 700;
  color: var(--seed-fg, #1A1E1C);
  display: block;
  margin-bottom: 8px;
}

.app-subtitle {
  font-size: 14px;
  color: var(--seed-primary, #5DC994);
  font-weight: 600;
}

.stats-card {
  display: flex;
  align-items: center;
  justify-content: space-around;
  padding: 20px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  margin-bottom: 20px;
}

.stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  flex: 1;
}

.stat-value {
  font-size: 24px;
  font-weight: 700;
  color: var(--seed-primary, #5DC994);
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.stat-label {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  margin-top: 4px;
}

.stat-divider {
  width: 1px;
  height: 32px;
  background: var(--seed-border, #E3EBE6);
}

.section {
  margin-bottom: 20px;
}

.section-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
  margin-bottom: 12px;
  display: block;
}

.features-list {
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  overflow: hidden;
}

.feature-item {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px;
  border-bottom: 1px solid var(--seed-border, #E3EBE6);

  &:last-child {
    border-bottom: none;
  }
}

.feature-icon {
  font-size: 24px;
}

.feature-info {
  display: flex;
  flex-direction: column;
  flex: 1;
}

.feature-title {
  font-size: 15px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.feature-desc {
  font-size: 13px;
  color: var(--seed-muted, #6B7A72);
  margin-top: 4px;
}

.about-content {
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  padding: 20px;
}

.about-text {
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
  line-height: 1.7;
  margin-bottom: 12px;
  display: block;

  &:last-child {
    margin-bottom: 0;
  }
}

.team-card {
  display: flex;
  align-items: center;
  gap: 14px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  padding: 20px;
}

.team-avatar {
  width: 56px;
  height: 56px;
  background: rgba(93, 201, 148, 0.1);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 28px;
}

.team-info {
  display: flex;
  flex-direction: column;
}

.team-name {
  font-size: 15px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.team-role {
  font-size: 13px;
  color: var(--seed-muted, #6B7A72);
  margin-top: 4px;
}

.footer {
  text-align: center;
  padding: 32px 0;
}

.copyright {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  display: block;
  margin-bottom: 8px;
}

.version {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}
</style>