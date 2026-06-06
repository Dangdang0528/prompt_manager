<template>
  <view class="page-container">
    <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-left" @click="goBack">
        <text class="nav-icon">←</text>
      </view>
      <text class="nav-title">API配置</text>
      <view class="nav-right"></view>
    </view>

    <scroll-view class="content" scroll-y>
      <view class="config-card">
        <view class="card-header">
          <text class="card-icon">🔑</text>
          <text class="card-title">大模型API配置</text>
        </view>
        <view class="card-body">
          <view class="form-group">
            <text class="form-label">API密钥</text>
            <view class="input-wrapper">
              <input 
                class="form-input" 
                type="text" 
                placeholder="请输入API密钥"
                v-model="form.api_key"
                :password="showApiKey === false"
              />
              <text class="input-action" @click="toggleShowKey">
                {{ showApiKey ? '🙈' : '👁️' }}
              </text>
            </view>
          </view>

          <view class="form-group">
            <text class="form-label">API端点URL</text>
            <input 
              class="form-input" 
              type="text" 
              placeholder="https://api.openai.com/v1/chat/completions"
              v-model="form.api_url"
            />
          </view>

          <view class="form-group">
            <text class="form-label">API提供商</text>
            <view class="provider-options">
              <view 
                v-for="provider in providers" 
                :key="provider.value"
                class="provider-option"
                :class="{ active: form.api_provider === provider.value }"
                @click="selectProvider(provider.value)"
              >
                <text class="provider-icon">{{ provider.icon }}</text>
                <text class="provider-name">{{ provider.name }}</text>
              </view>
            </view>
          </view>
        </view>
      </view>

      <view class="tips-card">
        <view class="tips-header">
          <text class="tips-icon">💡</text>
          <text class="tips-title">使用说明</text>
        </view>
        <view class="tips-content">
          <view class="tip-item">
            <text class="tip-number">1</text>
            <text class="tip-text">在您选择的AI平台获取API密钥</text>
          </view>
          <view class="tip-item">
            <text class="tip-number">2</text>
            <text class="tip-text">根据平台要求设置正确的API端点URL</text>
          </view>
          <view class="tip-item">
            <text class="tip-number">3</text>
            <text class="tip-text">配置完成后即可使用打分和润色功能</text>
          </view>
        </view>
      </view>

      <view class="test-section">
        <view class="test-btn" :class="{ loading: isTesting }" @click="testApi">
          <text class="test-icon">{{ isTesting ? '⏳' : '✅' }}</text>
          <text class="test-text">{{ isTesting ? '测试中...' : '测试连接' }}</text>
        </view>
        <view v-if="testResult" class="test-result" :class="testResult.success ? 'success' : 'error'">
          <text class="result-icon">{{ testResult.success ? '✓' : '✗' }}</text>
          <text class="result-text">{{ testResult.message }}</text>
        </view>
      </view>
    </scroll-view>

    <view class="bottom-bar">
      <view class="save-btn" @click="saveConfig">
        <text class="save-text">保存配置</text>
      </view>
    </view>
  </view>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useApiStore } from '@/stores/api'
import type { ApiConfig } from '@/types'

const apiStore = useApiStore()
const statusBarHeight = ref(44)
const showApiKey = ref(false)
const isTesting = ref(false)
const testResult = ref<{ success: boolean; message: string } | null>(null)

const providers = [
  { value: 'openai', name: 'OpenAI', icon: '🤖', defaultUrl: 'https://api.openai.com/v1/chat/completions' },
  { value: 'zhipu', name: '智谱AI', icon: '🧠', defaultUrl: 'https://open.bigmodel.cn/api/paas/v4/chat/completions' },
  { value: 'deepseek', name: 'DeepSeek', icon: '🔍', defaultUrl: 'https://api.deepseek.com/chat/completions' },
  { value: 'custom', name: '自定义', icon: '⚙️', defaultUrl: '' },
]

const form = reactive<ApiConfig>({
  api_key: '',
  api_url: '',
  api_provider: 'custom',
})

onMounted(async () => {
  const sysInfo = uni.getSystemInfoSync()
  statusBarHeight.value = sysInfo.statusBarHeight || 44
  
  await apiStore.loadConfig()
  form.api_key = apiStore.apiKey
  form.api_url = apiStore.apiUrl
  form.api_provider = apiStore.apiProvider
})

function toggleShowKey() {
  showApiKey.value = !showApiKey.value
}

function selectProvider(providerValue: string) {
  form.api_provider = providerValue
  const provider = providers.find(p => p.value === providerValue)
  if (provider && provider.defaultUrl) {
    form.api_url = provider.defaultUrl
  }
}

async function testApi() {
  if (!form.api_key || !form.api_url) {
    uni.showToast({ title: '请先填写配置', icon: 'none' })
    return
  }

  isTesting.value = true
  testResult.value = null

  try {
    const response = await fetch(form.api_url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${form.api_key}`,
      },
      body: JSON.stringify({
        model: 'deepseek-v4-flash',
        messages: [{ role: 'user', content: 'Hello' }],
        max_tokens: 10,
      }),
    })

    if (response.ok) {
      testResult.value = { success: true, message: '连接成功！API配置正确' }
    } else {
      testResult.value = { success: false, message: '连接失败：' + response.statusText }
    }
  } catch (error) {
    testResult.value = { success: false, message: '连接失败：' + (error as Error).message }
  } finally {
    isTesting.value = false
  }
}

async function saveConfig() {
  if (!form.api_key || !form.api_url) {
    uni.showToast({ title: '请填写完整配置', icon: 'none' })
    return
  }

  try {
    await apiStore.saveConfig(form)
    uni.showToast({ title: '保存成功', icon: 'success' })
    setTimeout(() => {
      uni.navigateBack()
    }, 1500)
  } catch (error) {
    uni.showToast({ title: '保存失败', icon: 'none' })
  }
}

function goBack() {
  uni.navigateBack()
}
</script>

<style lang="scss" scoped>
.page-container {
  min-height: 100vh;
  background: var(--seed-bg, #F4F7F5);
  display: flex;
  flex-direction: column;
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
  height: 44px;
  display: flex;
  align-items: center;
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
  padding: 16px;
  padding-bottom: 100px;
}

.config-card {
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  margin-bottom: 16px;
}

.card-header {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 16px;
  border-bottom: 1px solid var(--seed-border, #E3EBE6);
}

.card-icon {
  font-size: 20px;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.card-body {
  padding: 16px;
}

.form-group {
  margin-bottom: 20px;
}

.form-group:last-child {
  margin-bottom: 0;
}

.form-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
  margin-bottom: 8px;
  display: block;
}

.input-wrapper {
  display: flex;
  align-items: center;
  background: var(--seed-bg, #F4F7F5);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 12px;
  padding-right: 12px;
}

.form-input {
  flex: 1;
  padding: 12px 16px;
  background: transparent;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.input-action {
  font-size: 16px;
  cursor: pointer;
}

.provider-options {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 8px;
}

.provider-option {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 12px 8px;
  background: var(--seed-bg, #F4F7F5);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 12px;
}

.provider-option.active {
  background: rgba(93, 201, 148, 0.1);
  border-color: var(--seed-primary, #5DC994);
}

.provider-icon {
  font-size: 20px;
}

.provider-name {
  font-size: 12px;
  color: var(--seed-fg, #1A1E1C);
}

.tips-card {
  background: linear-gradient(135deg, rgba(93, 201, 148, 0.1), rgba(155, 122, 240, 0.1));
  border-radius: 16px;
  padding: 16px;
  margin-bottom: 16px;
}

.tips-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}

.tips-icon {
  font-size: 18px;
}

.tips-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.tips-content {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.tip-item {
  display: flex;
  gap: 10px;
}

.tip-number {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: var(--seed-primary, #5DC994);
  color: #fff;
  font-size: 12px;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.tip-text {
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
  line-height: 1.5;
}

.test-section {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.test-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 14px;
  background: var(--seed-surface, #FFFFFF);
  border: 1.5px solid var(--seed-primary, #5DC994);
  border-radius: 12px;
}

.test-btn.loading {
  opacity: 0.7;
}

.test-icon {
  font-size: 18px;
}

.test-text {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-primary, #5DC994);
}

.test-result {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-radius: 12px;
}

.test-result.success {
  background: rgba(93, 201, 148, 0.15);
}

.test-result.error {
  background: rgba(239, 68, 68, 0.15);
}

.result-icon {
  font-size: 18px;
  font-weight: 700;
}

.test-result.success .result-icon {
  color: var(--seed-primary, #5DC994);
}

.test-result.error .result-icon {
  color: #EF4444;
}

.result-text {
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.bottom-bar {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border-top: 1px solid var(--seed-border, #E3EBE6);
  padding-bottom: calc(16px + env(safe-area-inset-bottom));
}

.save-btn {
  padding: 16px;
  background: linear-gradient(135deg, var(--seed-primary, #5DC994), #3dba74);
  border-radius: 16px;
  text-align: center;
}

.save-text {
  font-size: 15px;
  font-weight: 600;
  color: #fff;
}
</style>
