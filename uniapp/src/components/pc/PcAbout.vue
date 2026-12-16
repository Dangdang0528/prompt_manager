<template>
  <div class="pc-about-container">
    <div class="hero-section">
      <div class="hero-content">
        <div class="logo-wrapper">
          <div class="logo-circle">
            <text class="logo-icon">✨</text>
          </div>
        </div>
        <h1 class="app-title">Prompt Manager</h1>
        <p class="app-subtitle">您的智能提示词管理平台</p>
        <p class="app-description">
          Prompt Manager 是一款专为AI提示词爱好者打造的管理工具，帮助您高效收集、整理和使用各类提示词。
        </p>
        <div class="stats-row">
          <div class="stat-item">
            <text class="stat-value">{{ stats.prompts }}</text>
            <text class="stat-label">精选提示词</text>
          </div>
          <div class="stat-item">
            <text class="stat-value">{{ stats.categories }}</text>
            <text class="stat-label">分类</text>
          </div>
          <div class="stat-item">
            <text class="stat-value">{{ stats.tags }}</text>
            <text class="stat-label">标签</text>
          </div>
        </div>
      </div>
    </div>

    <div class="features-section">
      <h2 class="section-title">功能特色</h2>
      <div class="features-grid">
        <div class="feature-card">
          <div class="feature-icon">📚</div>
          <h3 class="feature-title">智能分类</h3>
          <p class="feature-desc">支持多级分类管理，让您的提示词井井有条</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon">🔍</div>
          <h3 class="feature-title">快速搜索</h3>
          <p class="feature-desc">强大的搜索功能，秒速找到所需提示词</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon">🏷️</div>
          <h3 class="feature-title">标签系统</h3>
          <p class="feature-desc">灵活的标签管理，轻松归类和筛选</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon">⭐</div>
          <h3 class="feature-title">收藏功能</h3>
          <p class="feature-desc">收藏喜爱的提示词，方便快速访问</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon">📋</div>
          <h3 class="feature-title">一键复制</h3>
          <p class="feature-desc">一键复制提示词，快速应用到AI工具</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon">🌙</div>
          <h3 class="feature-title">主题切换</h3>
          <p class="feature-desc">支持明暗主题，保护您的眼睛</p>
        </div>
      </div>
    </div>

    <div class="about-section">
      <h2 class="section-title">关于我们</h2>
      <div class="about-content">
        <p class="about-text">
          Prompt Manager 诞生于对AI提示词管理的热爱。我们相信，一个好的提示词可以激发无限创意，而一个高效的管理工具能让这份创意更加闪耀。
        </p>
        <p class="about-text">
          我们致力于打造最易用、最强大的提示词管理平台，帮助每一位创作者释放想象力，让AI成为您最得力的助手。
        </p>
      </div>
    </div>

    <div class="team-section">
      <h2 class="section-title">开发团队</h2>
      <div class="team-card">
        <div class="team-avatar">👨‍💻</div>
        <div class="team-info">
          <text class="team-name">Prompt Manager Team</text>
          <text class="team-role">专注于AI工具开发的小团队</text>
        </div>
      </div>
    </div>

    <div class="footer-section">
      <div class="footer-content">
        <text class="copyright">© 2024 Prompt Manager. All rights reserved.</text>
        <text class="version">Version 1.0.0</text>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { promptApi } from '@/utils/api-client'
import { useCategoryStore } from '@/stores/category'

const stats = ref({
  prompts: 0,
  categories: 0,
  tags: 0
})

const categoryStore = useCategoryStore()

onMounted(async () => {
  await loadStats()
})

async function loadStats() {
  try {
    // — promptApi.getAll 现在会拿全量 (api-client 里加了 pageSize=9999) —
    const prompts = await promptApi.getAll()
    stats.value.prompts = prompts.length
    
    // — categoryStore 没有 getAll()，正确调用方式：先 load，再读 categories.value —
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
</script>

<style lang="scss" scoped>
.pc-about-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 24px 24px 48px;
}

.hero-section {
  text-align: center;
  padding: 48px 0;
  background: linear-gradient(135deg, rgba(93, 201, 148, 0.1), rgba(93, 201, 148, 0.05));
  border-radius: 24px;
  margin-bottom: 48px;
}

.hero-content {
  max-width: 600px;
  margin: 0 auto;
}

.logo-wrapper {
  margin-bottom: 24px;
}

.logo-circle {
  width: 100px;
  height: 100px;
  background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
  box-shadow: 0 8px 32px rgba(93, 201, 148, 0.3);
  animation: float 3s ease-in-out infinite;
}

@keyframes float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-10px); }
}

.logo-icon {
  font-size: 48px;
}

.app-title {
  font-size: 42px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 12px;
}

.app-subtitle {
  font-size: 18px;
  color: var(--pc-primary-color, #5DC994);
  font-weight: 600;
  margin: 0 0 16px;
}

.app-description {
  font-size: 15px;
  color: var(--pc-text-muted, #64748B);
  line-height: 1.8;
  margin: 0 0 32px;
}

.stats-row {
  display: flex;
  justify-content: center;
  gap: 48px;
}

.stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.stat-value {
  font-size: 36px;
  font-weight: 700;
  color: var(--pc-primary-color, #5DC994);
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.stat-label {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
  margin-top: 4px;
}

.features-section, .about-section, .team-section {
  margin-bottom: 48px;
}

.section-title {
  font-size: 24px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 24px;
  text-align: center;
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
}

.feature-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  padding: 28px;
  text-align: center;
  transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.3s cubic-bezier(0.4, 0, 0.2, 1);

  &:hover {
    transform: translateY(-4px);
    box-shadow: var(--pc-shadow-md, 0 4px 16px -4px rgba(0, 0, 0, 0.06));
    border-color: var(--pc-primary-color, #5DC994);
  }
}

.feature-icon {
  font-size: 40px;
  margin-bottom: 16px;
}

.feature-title {
  font-size: 17px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 8px;
}

.feature-desc {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  line-height: 1.6;
  margin: 0;
}

.about-content {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  padding: 32px;
}

.about-text {
  font-size: 15px;
  color: var(--pc-text-primary, #1E293B);
  line-height: 1.8;
  margin: 0 0 16px;

  &:last-child {
    margin-bottom: 0;
  }
}

.team-card {
  display: flex;
  align-items: center;
  gap: 20px;
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  padding: 28px;
}

.team-avatar {
  width: 72px;
  height: 72px;
  background: linear-gradient(135deg, rgba(93, 201, 148, 0.1), rgba(93, 201, 148, 0.05));
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 32px;
}

.team-info {
  display: flex;
  flex-direction: column;
}

.team-name {
  font-size: 17px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
}

.team-role {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  margin-top: 4px;
}

.footer-section {
  margin-top: 48px;
  padding-top: 32px;
  border-top: 1px solid var(--pc-border-color, #E2E8F0);
}

.footer-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.copyright {
  font-size: 13px;
  color: var(--pc-text-muted, #94A3B8);
}

.version {
  font-size: 13px;
  color: var(--pc-text-muted, #94A3B8);
}
</style>