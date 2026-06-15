<template>
  <div class="options-container">
    <header class="options-header">
      <div class="logo-section">
        <Wand :size="28" class="logo-icon" />
        <h1 class="app-title">提示词管理器</h1>
      </div>
      <span class="version-badge">v1.1.0</span>
    </header>

    <main class="options-content">
      <!-- AI API 配置区域 -->
      <section class="settings-section">
        <h2 class="section-title">
          <Key :size="18" />
          <span>AI 接口配置</span>
        </h2>

        <div class="form-group">
          <label class="form-label">API 提供商</label>
          <div class="provider-options">
            <button
              v-for="provider in providers"
              :key="provider.value"
              class="provider-btn"
              :class="{ active: aiProvider === provider.value }"
              @click="selectProvider(provider)"
            >
              <span class="provider-icon">{{ provider.icon }}</span>
              <span class="provider-name">{{ provider.name }}</span>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">API 密钥</label>
          <div class="input-wrapper">
            <input
              v-model="aiApiKey"
              :type="showApiKey ? 'text' : 'password'"
              class="form-input"
              placeholder="请输入 API 密钥"
            />
            <button class="toggle-btn" @click="showApiKey = !showApiKey">
              {{ showApiKey ? '🙈' : '👁️' }}
            </button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">API 端点 URL</label>
          <input
            v-model="aiApiUrl"
            type="text"
            class="form-input"
            :placeholder="providerPlaceholder"
          />
        </div>

        <div class="form-group">
          <label class="form-label">API 模型</label>
          <input
            v-model="aiApiModel"
            type="text"
            class="form-input"
            :placeholder="modelPlaceholder"
          />
          <p class="form-hint">当前提供商默认模型：{{ modelPlaceholder }}</p>
        </div>

        <div class="form-group">
          <button
            class="test-btn"
            :class="{ loading: isTesting }"
            :disabled="isTesting"
            @click="testConnection"
          >
            <span v-if="isTesting">⏳ 测试中...</span>
            <span v-else>✅ 测试连接</span>
          </button>
          <div v-if="testResult" class="test-result" :class="testResult.success ? 'success' : 'error'">
            {{ testResult.message }}
          </div>
        </div>
      </section>

      <!-- 功能开关区域 -->
      <section class="settings-section">
        <h2 class="section-title">
          <ToggleLeft :size="18" />
          <span>功能开关</span>
        </h2>

        <div class="toggle-item">
          <div class="toggle-info">
            <span class="toggle-icon">⭐</span>
            <div class="toggle-text">
              <span class="toggle-label">提示词打分</span>
              <span class="toggle-desc">使用 AI 对提示词进行 1-5 星质量评分</span>
            </div>
          </div>
          <button
            class="toggle-btn-switch"
            :class="{ active: enableRating }"
            @click="enableRating = !enableRating"
          >
            <span class="toggle-slider"></span>
          </button>
        </div>

        <div class="toggle-item">
          <div class="toggle-info">
            <span class="toggle-icon">✨</span>
            <div class="toggle-text">
              <span class="toggle-label">提示词润色</span>
              <span class="toggle-desc">使用 AI 优化和改进提示词内容</span>
            </div>
          </div>
          <button
            class="toggle-btn-switch"
            :class="{ active: enablePolish }"
            @click="enablePolish = !enablePolish"
          >
            <span class="toggle-slider"></span>
          </button>
        </div>
      </section>

      <!-- 快捷键配置区域 -->
      <section class="settings-section">
        <h2 class="section-title">
          <Keyboard :size="18" />
          <span>快捷键</span>
        </h2>

        <div class="form-group">
          <label class="form-label">快速打开插件</label>
          <div class="hotkey-info">
            <div class="hotkey-display">
              <span class="hotkey-text">Ctrl+Shift+P</span>
              <span class="hotkey-sub">（Mac: Command+Shift+P）</span>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">一键添加提示词</label>
          <div class="hotkey-info">
            <div class="hotkey-display">
              <span class="hotkey-text">Ctrl+Shift+A</span>
              <span class="hotkey-sub">（Mac: Command+Shift+A）</span>
            </div>
            <p class="form-hint hotkey-hint">
              使用此快捷键可快速打开添加窗口，AI将自动处理提示词
            </p>
          </div>
        </div>

        <p class="form-hint">
          如需修改快捷键，请打开
          <a href="chrome://extensions/shortcuts" class="chrome-link" target="_blank">
            chrome://extensions/shortcuts
          </a>
          页面进行设置
        </p>
      </section>

      <!-- 数据管理区域 -->
      <section class="settings-section">
        <h2 class="section-title">
          <Database :size="18" />
          <span>数据管理</span>
        </h2>

        <div class="toggle-item">
          <div class="toggle-info">
            <span class="toggle-icon">📱</span>
            <div class="toggle-text">
              <span class="toggle-label">本地模式</span>
              <span class="toggle-desc">仅使用本地存储，不与服务器同步</span>
            </div>
          </div>
          <button
            class="toggle-btn-switch"
            :class="{ active: localMode }"
            @click="localMode = !localMode"
          >
            <span class="toggle-slider"></span>
          </button>
        </div>

        <div class="form-group" v-if="!localMode">
          <label class="form-label">服务器接口</label>
          <input
            v-model="apiUrl"
            type="text"
            class="form-input"
            placeholder="https://prompt.dangdang.site"
          />
        </div>

        <div class="action-buttons">
          <button class="action-btn primary" @click="exportPrompts">
            <Download :size="16" />
            <span>导出提示词</span>
          </button>
          <button class="action-btn" @click="triggerImport">
            <Upload :size="16" />
            <span>导入提示词</span>
          </button>
          <input
            ref="fileInput"
            type="file"
            accept=".json"
            style="display: none"
            @change="handleImport"
          />
        </div>

        <div class="action-buttons" style="margin-top: 12px;">
          <button class="action-btn danger" @click="clearCache">
            <Trash2 :size="16" />
            <span>清除本地缓存</span>
          </button>
          <button class="action-btn" @click="resetSettings">
            <RotateCcw :size="16" />
            <span>重置所有设置</span>
          </button>
        </div>
      </section>

      <!-- 关于区域 -->
      <section class="settings-section">
        <h2 class="section-title">
          <Info :size="18" />
          <span>关于</span>
        </h2>

        <div class="about-info">
          <div class="about-item">
            <span class="about-label">版本</span>
            <span class="about-value">1.1.0</span>
          </div>
          <div class="about-item">
            <span class="about-label">数据同步</span>
            <span class="about-value">{{ localMode ? '不同步' : '自动同步' }}</span>
          </div>
        </div>
      </section>
    </main>

    <footer class="options-footer">
      <button class="save-btn" @click="saveSettings">
        <Save :size="18" />
        <span>保存设置</span>
      </button>
    </footer>

    <!-- Toast 提示 -->
    <Transition name="fade">
      <div v-if="showToast" class="toast" :class="toastType">
        {{ toastMessage }}
      </div>
    </Transition>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { Wand, Key, ToggleLeft, Keyboard, Database, Trash2, RotateCcw, Info, Save, Download, Upload } from 'lucide-vue-next'
import { useSettingsStore } from '@/stores/settings'
import { clearAllData, getPrompts, savePrompts } from '@/utils/storage'
import { testApiConnection, API_PROVIDERS } from '@/utils/ai-api'
import { apiClient } from '@/api'
import type { TestResult, Prompt } from '@/types'

const settingsStore = useSettingsStore()

// AI API 配置
const aiApiKey = ref('')
const aiApiUrl = ref('')
const aiProvider = ref('deepseek')
const aiApiModel = ref('')
const showApiKey = ref(false)
const isTesting = ref(false)
const testResult = ref<TestResult | null>(null)

const providers = API_PROVIDERS

const providerPlaceholder = computed(() => {
  const provider = providers.find(p => p.value === aiProvider.value)
  return provider?.defaultUrl || 'https://api.example.com/v1/chat/completions'
})

const modelPlaceholder = computed(() => {
  const provider = providers.find(p => p.value === aiProvider.value)
  return provider?.model || '请输入模型名称'
})

// 功能开关
const enableRating = ref(true)
const enablePolish = ref(true)

// API 地址
const apiUrl = ref('')
const localMode = ref(false)

// 文件输入引用
const fileInput = ref<HTMLInputElement | null>(null)

// Toast
const showToast = ref(false)
const toastMessage = ref('')
const toastType = ref<'success' | 'error'>('success')

function selectProvider(provider: typeof providers[0]) {
  aiProvider.value = provider.value
  if (provider.defaultUrl) {
    aiApiUrl.value = provider.defaultUrl
  }
  if (provider.model) {
    aiApiModel.value = provider.model
  }
}

async function testConnection() {
  if (!aiApiKey.value || !aiApiUrl.value) {
    testResult.value = { success: false, message: '请先填写完整的 API 配置' }
    return
  }

  isTesting.value = true
  testResult.value = null

  try {
    testResult.value = await testApiConnection({
      api_key: aiApiKey.value,
      api_url: aiApiUrl.value,
      api_provider: aiProvider.value,
      api_model: aiApiModel.value,
    })
  } catch (error) {
    testResult.value = {
      success: false,
      message: `测试失败: ${error instanceof Error ? error.message : String(error)}`,
    }
  } finally {
    isTesting.value = false
  }
}

async function clearCache() {
  try {
    await clearAllData()
    showToastMessage('本地缓存已清除', 'success')
  } catch (error) {
    showToastMessage('清除失败', 'error')
  }
}

async function resetSettings() {
  if (confirm('确定要重置所有设置吗？此操作不可恢复。')) {
    await settingsStore.resetSettings()
    await loadSettings()
    showToastMessage('设置已重置', 'success')
  }
}

async function saveSettings() {
  try {
    await settingsStore.updateSettings({
      aiApiKey: aiApiKey.value,
      aiApiUrl: aiApiUrl.value,
      aiApiProvider: aiProvider.value,
      aiApiModel: aiApiModel.value,
      enableRating: enableRating.value,
      enablePolish: enablePolish.value,
      apiUrl: apiUrl.value,
      localMode: localMode.value,
    })
    showToastMessage('设置已保存', 'success')
  } catch (error) {
    showToastMessage('保存失败', 'error')
  }
}

async function loadSettings() {
  await settingsStore.loadSettings()
  const settings = settingsStore.settings

  aiApiKey.value = settings.aiApiKey
  aiApiUrl.value = settings.aiApiUrl
  aiProvider.value = settings.aiApiProvider
  aiApiModel.value = settings.aiApiModel
  enableRating.value = settings.enableRating
  enablePolish.value = settings.enablePolish
  apiUrl.value = settings.apiUrl
  localMode.value = settings.localMode
}

function showToastMessage(message: string, type: 'success' | 'error') {
  toastMessage.value = message
  toastType.value = type
  showToast.value = true
  setTimeout(() => {
    showToast.value = false
  }, 2000)
}

// 导出提示词
async function exportPrompts() {
  try {
    const prompts = await getPrompts()
    const dataStr = JSON.stringify(prompts, null, 2)
    const dataBlob = new Blob([dataStr], { type: 'application/json' })
    const url = URL.createObjectURL(dataBlob)
    const link = document.createElement('a')
    link.href = url
    link.download = `prompts_export_${new Date().toISOString().slice(0, 10)}.json`
    link.click()
    URL.revokeObjectURL(url)
    showToastMessage('导出成功', 'success')
  } catch (error) {
    showToastMessage('导出失败', 'error')
  }
}

// 触发导入
function triggerImport() {
  fileInput.value?.click()
}

// 处理导入
async function handleImport(event: Event) {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  if (!file) return

  try {
    const text = await file.text()
    
    // 移除UTF-8 BOM标记（Windows系统创建的文件可能包含）
    const cleanText = text.replace(/^\uFEFF/, '')
    
    // 解析JSON
    const importedPrompts = JSON.parse(cleanText) as Prompt[]
    
    // 验证数据格式
    if (!Array.isArray(importedPrompts)) {
      throw new Error('JSON根节点必须是数组')
    }

    if (importedPrompts.length === 0) {
      throw new Error('导入文件为空')
    }

    // 验证每个提示词的必填字段
    const invalidItems = importedPrompts.filter(item => 
      !item.id || !item.title || !item.content || !item.category_id
    )
    
    if (invalidItems.length > 0) {
      throw new Error(`发现 ${invalidItems.length} 条数据缺少必填字段（id/title/content/category_id）`)
    }

    // 确认导入
    const confirmed = confirm(`确定要导入 ${importedPrompts.length} 个提示词吗？这将合并到现有数据中。`)
    if (!confirmed) {
      target.value = ''
      return
    }

    // 获取现有提示词并合并
    const existingPrompts = await getPrompts()
    const existingIds = new Set(existingPrompts.map(p => p.id))
    const newPrompts = importedPrompts.filter(p => !existingIds.has(p.id))
    const mergedPrompts = [...existingPrompts, ...newPrompts]
    
    // 保存到本地存储
    await savePrompts(mergedPrompts)
    
    // 如果不是本地模式，同步到服务器
    if (!settingsStore.settings.localMode) {
      console.log(`[导入同步] 开始将 ${newPrompts.length} 个新提示词同步到服务器...`)
      
      // 逐个创建到服务器
      let syncedCount = 0
      let failedCount = 0
      const failedPrompts: string[] = []
      
      for (let i = 0; i < newPrompts.length; i++) {
        const prompt = newPrompts[i]
        const progress = `${i + 1}/${newPrompts.length}`
        
        try {
          console.log(`[导入同步] [${progress}] 正在同步提示词: "${prompt.title}" (ID: ${prompt.id})`)
          
          const response = await apiClient.createPrompt({
            title: prompt.title,
            content: prompt.content,
            category_id: prompt.category_id,
            tags: prompt.tags || []
          })
          
          syncedCount++
          console.log(`[导入同步] [${progress}] ✅ 成功: "${prompt.title}" (服务器ID: ${response.id || 'N/A'})`)
        } catch (e: any) {
          failedCount++
          const errorMsg = e.message || e.toString()
          failedPrompts.push(prompt.title)
          console.error(`[导入同步] [${progress}] ❌ 失败: "${prompt.title}" - ${errorMsg}`)
        }
      }
      
      console.log(`[导入同步] 同步完成！成功: ${syncedCount}, 失败: ${failedCount}`)
      if (failedPrompts.length > 0) {
        console.log(`[导入同步] 失败的提示词列表:`, failedPrompts)
      }
      
      showToastMessage(`成功导入 ${newPrompts.length} 个提示词，其中 ${syncedCount} 个已同步到服务器`, 'success')
    } else {
      console.log(`[导入] 本地模式，跳过服务器同步，成功导入 ${newPrompts.length} 个提示词`)
      showToastMessage(`成功导入 ${newPrompts.length} 个提示词`, 'success')
    }
  } catch (error) {
    // 提供更详细的错误信息
    let message = '导入失败'
    if (error instanceof SyntaxError) {
      message = `JSON解析错误：${error.message}`
    } else if (error instanceof Error) {
      message = `导入失败：${error.message}`
    }
    showToastMessage(message, 'error');
    console.error(error);
  } finally {
    if (target) {
      target.value = ''
    }
  }
}

onMounted(async () => {
  await loadSettings()
})
</script>

<style scoped>
.options-container {
  min-height: 100vh;
  background: #F4F7F5;
  display: flex;
  flex-direction: column;
}

.options-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20px 24px;
  background: #FFFFFF;
  border-bottom: 1px solid #E3EBE6;
}

.logo-section {
  display: flex;
  align-items: center;
  gap: 10px;
}

.logo-icon {
  color: #5DC994;
}

.app-title {
  font-size: 20px;
  font-weight: 700;
  color: #1A1E1C;
  margin: 0;
}

.version-badge {
  padding: 4px 10px;
  background: #F4F7F5;
  border-radius: 12px;
  font-size: 12px;
  color: #6B7A72;
}

.options-content {
  flex: 1;
  padding: 24px;
  max-width: 700px;
  margin: 0 auto;
  width: 100%;
}

.settings-section {
  background: #FFFFFF;
  border-radius: 16px;
  padding: 20px;
  margin-bottom: 20px;
}

.section-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 16px;
  font-weight: 600;
  color: #1A1E1C;
  margin: 0 0 20px 0;
  padding-bottom: 12px;
  border-bottom: 1px solid #E3EBE6;
}

.form-group {
  margin-bottom: 16px;
}

.form-group:last-child {
  margin-bottom: 0;
}

.form-label {
  display: block;
  font-size: 14px;
  font-weight: 600;
  color: #1A1E1C;
  margin-bottom: 8px;
}

.form-hint {
  font-size: 12px;
  color: #6B7A72;
  margin-top: 6px;
}

.chrome-link {
  color: #5DC994;
  text-decoration: underline;
  cursor: pointer;
}

.chrome-link:hover {
  color: #3dba74;
}

.form-input {
  width: 100%;
  padding: 12px 14px;
  border: 1px solid #E3EBE6;
  border-radius: 10px;
  font-size: 14px;
  color: #1A1E1C;
  background: #F4F7F5;
  outline: none;
  transition: border-color 0.2s;
}

.form-input:focus {
  border-color: #5DC994;
}

.input-wrapper {
  display: flex;
  align-items: center;
  background: #F4F7F5;
  border: 1px solid #E3EBE6;
  border-radius: 10px;
  overflow: hidden;
}

.input-wrapper .form-input {
  border: none;
  background: transparent;
  flex: 1;
}

.toggle-btn {
  padding: 12px;
  background: transparent;
  border: none;
  cursor: pointer;
  font-size: 16px;
}

.provider-options {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 10px;
}

.provider-btn {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 14px 8px;
  background: #F4F7F5;
  border: 2px solid #E3EBE6;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.2s;
}

.provider-btn:hover {
  border-color: #5DC994;
}

.provider-btn.active {
  background: rgba(93, 201, 148, 0.1);
  border-color: #5DC994;
}

.provider-icon {
  font-size: 20px;
}

.provider-name {
  font-size: 12px;
  font-weight: 500;
  color: #1A1E1C;
}

.test-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 12px 24px;
  background: linear-gradient(135deg, #5DC994, #3dba74);
  color: white;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.2s;
}

.test-btn:hover {
  opacity: 0.9;
}

.test-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.test-result {
  margin-top: 12px;
  padding: 12px;
  border-radius: 8px;
  font-size: 13px;
}

.test-result.success {
  background: rgba(93, 201, 148, 0.15);
  color: #5DC994;
}

.test-result.error {
  background: rgba(239, 68, 68, 0.15);
  color: #EF4444;
}

.toggle-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px;
  background: #F4F7F5;
  border-radius: 12px;
  margin-bottom: 12px;
}

.toggle-item:last-child {
  margin-bottom: 0;
}

.toggle-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.toggle-icon {
  font-size: 20px;
}

.toggle-text {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.toggle-label {
  font-size: 14px;
  font-weight: 600;
  color: #1A1E1C;
}

.toggle-desc {
  font-size: 12px;
  color: #6B7A72;
}

.toggle-btn-switch {
  position: relative;
  width: 48px;
  height: 26px;
  background: #E3EBE6;
  border: none;
  border-radius: 13px;
  cursor: pointer;
  transition: background-color 0.2s;
}

.toggle-btn-switch.active {
  background: #5DC994;
}

.toggle-slider {
  position: absolute;
  top: 3px;
  left: 3px;
  width: 20px;
  height: 20px;
  background: white;
  border-radius: 50%;
  transition: transform 0.2s;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.toggle-btn-switch.active .toggle-slider {
  transform: translateX(22px);
}

.hotkey-info {
  padding: 12px 16px;
  background: rgba(93, 201, 148, 0.08);
  border: 1px solid rgba(93, 201, 148, 0.2);
  border-radius: 10px;
}

.hotkey-display {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-bottom: 8px;
}

.hotkey-text {
  font-size: 16px;
  font-weight: 600;
  color: #1A1E1C;
}

.hotkey-sub {
  font-size: 13px;
  color: #6B7A72;
}

.action-buttons {
  display: flex;
  gap: 12px;
}

.action-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px;
  background: #F4F7F5;
  border: 1px solid #E3EBE6;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 500;
  color: #1A1E1C;
  cursor: pointer;
  transition: all 0.2s;
}

.action-btn:hover {
  background: #E3EBE6;
}

.action-btn.primary {
  background: linear-gradient(135deg, #5DC994, #3dba74);
  border-color: #5DC994;
  color: white;
}

.action-btn.primary:hover {
  opacity: 0.9;
}

.action-btn.danger {
  background: rgba(239, 68, 68, 0.1);
  border-color: rgba(239, 68, 68, 0.3);
  color: #EF4444;
}

.action-btn.danger:hover {
  background: rgba(239, 68, 68, 0.15);
}

.about-info {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.about-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 14px;
  background: #F4F7F5;
  border-radius: 10px;
}

.about-label {
  font-size: 14px;
  color: #6B7A72;
}

.about-value {
  font-size: 14px;
  font-weight: 600;
  color: #1A1E1C;
}

.options-footer {
  padding: 16px 24px;
  background: #FFFFFF;
  border-top: 1px solid #E3EBE6;
}

.save-btn {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 14px;
  background: linear-gradient(135deg, #5DC994, #3dba74);
  color: white;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.2s;
}

.save-btn:hover {
  opacity: 0.9;
}

.toast {
  position: fixed;
  bottom: 100px;
  left: 50%;
  transform: translateX(-50%);
  padding: 14px 24px;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 500;
  color: white;
  z-index: 1000;
}

.toast.success {
  background: #5DC994;
}

.toast.error {
  background: #EF4444;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
