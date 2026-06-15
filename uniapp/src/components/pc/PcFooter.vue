<template>
  <footer class="pc-footer">
    <div class="footer-inner">
      <div class="footer-main">
        <div class="footer-brand">
          <div class="brand-logo">
            <text class="logo-icon">💡</text>
            <text class="logo-text">铛铛的提示词库</text>
          </div>
          <p class="brand-desc">
            Prompt Manager 是一款专为AI提示词爱好者打造的管理工具，帮助您高效收集、整理和使用各类提示词。
          </p>
        </div>
        
        <div class="footer-links">
          <div class="link-group">
            <h4 class="link-title">快速链接</h4>
            <ul class="link-list">
              <li class="link-item" @click="navigateTo('/pages/index/index')">首页</li>
              <li class="link-item" @click="navigateTo('/pages/category/category')">分类</li>
              <li class="link-item" @click="navigateTo('/pages/tag/tag')">标签</li>
              <li class="link-item" @click="navigateTo('/pages/import/import')">批量导入</li>
            </ul>
          </div>
          
          <div class="link-group">
            <h4 class="link-title">关于我们</h4>
            <ul class="link-list">
              <li class="link-item" @click="navigateTo('/pages/about/about')">关于</li>
              <li class="link-item">使用指南</li>
              <li class="link-item">隐私政策</li>
            </ul>
          </div>
          
          <div class="link-group">
            <h4 class="link-title">联系方式</h4>
            <ul class="link-list">
              <li class="link-item">📧 contact@example.com</li>
              <li class="link-item">🌐 prompt_api.dangdang.site</li>
            </ul>
          </div>
        </div>
      </div>
      
      <div class="footer-bottom">
        <div class="copyright">
          <text>© 2024 Prompt Manager. All rights reserved.</text>
        </div>
        <div class="tech-info">
          <text>Version 1.0.0 | Vue 3 + TypeScript + UniApp</text>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
function navigateTo(url: string) {
  if (url.includes('index/index') || url.includes('category/category')) {
    uni.switchTab({ url })
  } else {
    uni.navigateTo({ url })
  }
}
</script>

<style lang="scss" scoped>
.pc-footer {
  background: var(--pc-bg-surface, #FFFFFF);
  border-top: 1px solid var(--pc-border-color, #E2E8F0);
  margin-top: 48px;
  transition: background 0.3s ease, border-color 0.3s ease;
}

.footer-inner {
  max-width: 1200px;
  margin: 0 auto;
  padding: 40px 24px 24px;
}

.footer-main {
  display: flex;
  justify-content: space-between;
  gap: 48px;
  margin-bottom: 32px;
}

.footer-brand {
  max-width: 320px;
}

.brand-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 16px;
}

.logo-icon {
  font-size: 24px;
  filter: drop-shadow(0 2px 4px rgba(93, 201, 148, 0.3));
}

.logo-text {
  font-size: 18px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
}

.brand-desc {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  line-height: 1.7;
  margin: 0;
}

.footer-links {
  display: flex;
  gap: 48px;
}

.link-group {
  min-width: 120px;
}

.link-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 16px;
}

.link-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.link-item {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
  margin-bottom: 10px;
  cursor: pointer;
  transition: color 0.2s ease;
  
  &:hover {
    color: var(--pc-primary-color, #5DC994);
  }
  
  &:last-child {
    margin-bottom: 0;
  }
}

.footer-bottom {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 24px;
  border-top: 1px solid var(--pc-border-color, #E2E8F0);
}

.copyright {
  font-size: 13px;
  color: var(--pc-text-muted, #94A3B8);
}

.tech-info {
  font-size: 12px;
  color: var(--pc-text-muted, #94A3B8);
}

@media screen and (max-width: 768px) {
  .footer-main {
    flex-direction: column;
    gap: 32px;
  }
  
  .footer-links {
    flex-wrap: wrap;
    gap: 24px;
  }
  
  .footer-bottom {
    flex-direction: column;
    gap: 8px;
    text-align: center;
  }
}
</style>