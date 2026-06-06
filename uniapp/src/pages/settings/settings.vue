<template>
  <view class="page-container">
    <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-left"></view>
      <text class="nav-title">设置</text>
      <view class="nav-right"></view>
    </view>

    <scroll-view class="content" scroll-y>
      <view class="profile-section">
        <view class="profile-bg"></view>
        <view class="profile-content">
          <view class="avatar-wrap">
            <view class="avatar">P</view>
          </view>
          <view class="profile-info">
            <text class="profile-name">提示词管理器</text>
            <text class="profile-desc">管理您的AI提示词库</text>
          </view>
        </view>
      </view>

      <view class="settings-section">
        <text class="section-title">功能设置</text>
        <view class="settings-list">
          <view class="settings-item" @click="goToApiConfig">
            <view class="item-left">
              <text class="item-icon">⚙️</text>
              <text class="item-label">API配置</text>
            </view>
            <view class="item-right">
              <text class="item-hint">配置大模型API密钥</text>
              <text class="item-arrow">›</text>
            </view>
          </view>
          <view class="settings-item">
            <view class="item-left">
              <text class="item-icon">🎨</text>
              <text class="item-label">主题模式</text>
            </view>
            <view class="item-right">
              <view class="theme-switch">
                <view 
                  v-for="theme in themes" 
                  :key="theme.value"
                  class="theme-option"
                  :class="{ active: themeStore.theme === theme.value }"
                  @click="themeStore.setTheme(theme.value)"
                >
                  <text class="theme-icon">{{ theme.icon }}</text>
                </view>
              </view>
            </view>
          </view>
        </view>
      </view>

      <view class="settings-section">
        <text class="section-title">数据管理</text>
        <view class="settings-list">
          <view class="settings-item" @click="exportData">
            <view class="item-left">
              <text class="item-icon">📤</text>
              <text class="item-label">导出数据</text>
            </view>
            <view class="item-right">
              <text class="item-hint">导出为JSON文件</text>
              <text class="item-arrow">›</text>
            </view>
          </view>
          <view class="settings-item" @click="importData">
            <view class="item-left">
              <text class="item-icon">📥</text>
              <text class="item-label">导入数据</text>
            </view>
            <view class="item-right">
              <text class="item-hint">从JSON文件导入</text>
              <text class="item-arrow">›</text>
            </view>
          </view>
        </view>
      </view>

      <view class="settings-section">
        <text class="section-title">关于</text>
        <view class="settings-list">
          <view class="settings-item">
            <view class="item-left">
              <text class="item-icon">📱</text>
              <text class="item-label">版本信息</text>
            </view>
            <view class="item-right">
              <text class="item-hint">v1.0.0</text>
            </view>
          </view>
          <view class="settings-item">
            <view class="item-left">
              <text class="item-icon">💡</text>
              <text class="item-label">使用帮助</text>
            </view>
            <view class="item-right">
              <text class="item-arrow">›</text>
            </view>
          </view>
          <view class="settings-item">
            <view class="item-left">
              <text class="item-icon">🔒</text>
              <text class="item-label">隐私政策</text>
            </view>
            <view class="item-right">
              <text class="item-arrow">›</text>
            </view>
          </view>
        </view>
      </view>

      <view class="footer">
        <text class="footer-text">提示词管理器 v1.0.0</text>
        <text class="footer-copyright">© 2024 All rights reserved</text>
      </view>
    </scroll-view>
  </view>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useThemeStore } from '@/stores/theme'
import { exportData, importData as dbImportData } from '@/utils/db'

const themeStore = useThemeStore()
const statusBarHeight = ref(44)

const themes = [
  { value: 'light' as const, icon: '☀️' },
  { value: 'dark' as const, icon: '🌙' },
  { value: 'lavender' as const, icon: '💜' },
]

onMounted(() => {
  const sysInfo = uni.getSystemInfoSync()
  statusBarHeight.value = sysInfo.statusBarHeight || 44
})

function goToApiConfig() {
  uni.navigateTo({ url: '/pages/api-config/api-config' })
}

async function exportData() {
  try {
    const data = await exportData()
    uni.showModal({
      title: '导出成功',
      content: '数据已复制到剪贴板，可以粘贴到文件中保存',
      showCancel: false,
    })
    await uni.setClipboardData({ data })
  } catch (error) {
    uni.showToast({ title: '导出失败', icon: 'none' })
  }
}

function importData() {
  uni.showModal({
    title: '导入数据',
    content: '请将JSON数据粘贴到输入框中',
    editable: true,
    placeholderText: '请粘贴JSON数据...',
    success: async (res) => {
      if (res.confirm && res.content) {
        try {
          await dbImportData(res.content)
          uni.showToast({ title: '导入成功', icon: 'success' })
        } catch (error) {
          uni.showToast({ title: '导入失败，请检查数据格式', icon: 'none' })
        }
      }
    }
  })
}
</script>

<style lang="scss" scoped>
.page-container {
  min-height: 100vh;
  background: var(--seed-bg, #F4F7F5);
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
  width: 44px;
}

.nav-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.content {
  height: calc(100vh - 44px - 44px - 60px);
  padding-bottom: 60px;
}

.profile-section {
  position: relative;
  padding: 32px 16px 20px;
  margin-bottom: 16px;
}

.profile-bg {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 120px;
  background: linear-gradient(135deg, var(--seed-primary, #5DC994), #C9A0F5);
  border-radius: 0 0 32px 32px;
}

.profile-content {
  position: relative;
  display: flex;
  align-items: center;
  gap: 16px;
}

.avatar-wrap {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: var(--seed-surface, #FFFFFF);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.avatar {
  font-size: 24px;
  font-weight: 700;
  color: var(--seed-primary, #5DC994);
}

.profile-info {
  display: flex;
  flex-direction: column;
}

.profile-name {
  font-size: 18px;
  font-weight: 700;
  color: var(--seed-fg, #1A1E1C);
}

.profile-desc {
  font-size: 13px;
  color: var(--seed-muted, #6B7A72);
  margin-top: 4px;
}

.settings-section {
  padding: 0 16px;
  margin-bottom: 20px;
}

.section-title {
  font-size: 12px;
  font-weight: 600;
  color: var(--seed-muted, #6B7A72);
  margin-bottom: 12px;
  display: block;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.settings-list {
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid var(--seed-border, #E3EBE6);
}

.settings-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  border-bottom: 1px solid var(--seed-border, #E3EBE6);
}

.settings-item:last-child {
  border-bottom: none;
}

.item-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.item-icon {
  font-size: 20px;
}

.item-label {
  font-size: 15px;
  font-weight: 500;
  color: var(--seed-fg, #1A1E1C);
}

.item-right {
  display: flex;
  align-items: center;
  gap: 8px;
}

.item-hint {
  font-size: 13px;
  color: var(--seed-muted, #6B7A72);
}

.item-arrow {
  font-size: 18px;
  color: var(--seed-muted, #6B7A72);
}

.theme-switch {
  display: flex;
  gap: 8px;
}

.theme-option {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--seed-bg, #F4F7F5);
}

.theme-option.active {
  background: var(--seed-primary, #5DC994);
}

.theme-icon {
  font-size: 16px;
}

.footer {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 32px 16px;
}

.footer-text {
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
}

.footer-copyright {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  opacity: 0.6;
  margin-top: 8px;
}
</style>
