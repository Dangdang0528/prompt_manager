<template>
  <div class="quick-add-container">
    <div class="header">
      <h2>一键添加提示词</h2>
      <p class="hint">输入提示词内容，按 Ctrl+Enter 或点击按钮进行AI处理</p>
    </div>

    <!-- AI配置检查提示 -->
    <div v-if="!hasAiConfig" class="warning-box">
      <span class="warning-icon">⚠️</span>
      <span>本功能需要配置AI接口，请先在设置页面配置AI API密钥和端点</span>
      <button class="settings-btn" @click="openSettings">打开设置</button>
    </div>

    <!-- 输入区域 -->
    <div class="input-section">
      <textarea
        v-model="content"
        class="content-input"
        placeholder="请输入或粘贴提示词内容..."
        :disabled="isProcessing"
        @keydown="handleKeydown"
      ></textarea>
    </div>

    <!-- 操作按钮 -->
    <div class="action-buttons">
      <button
        class="process-btn"
        :disabled="!content.trim() || isProcessing || !hasAiConfig"
        @click="handleProcess"
      >
        <span v-if="isProcessing" class="loading">处理中...</span>
        <span v-else>AI 智能处理</span>
      </button>
    </div>

    <!-- 处理进度 -->
    <div v-if="isProcessing" class="progress-section">
      <div class="progress-item" :class="{ done: progress.title }">
        <span class="progress-icon">{{ progress.title ? '✅' : '⏳' }}</span>
        <span>生成标题</span>
      </div>
      <div class="progress-item" :class="{ done: progress.category }">
        <span class="progress-icon">{{ progress.category ? '✅' : '⏳' }}</span>
        <span>自动分类</span>
      </div>
      <div class="progress-item" :class="{ done: progress.tags }">
        <span class="progress-icon">{{ progress.tags ? '✅' : '⏳' }}</span>
        <span>生成标签</span>
      </div>
      <div class="progress-item" :class="{ done: progress.rating }">
        <span class="progress-icon">{{ progress.rating ? '✅' : '⏳' }}</span>
        <span>质量评分</span>
      </div>
    </div>

    <!-- 处理结果 -->
    <div v-if="result && !isProcessing" class="result-section">
      <div class="result-header">
        <span class="result-icon">✨</span>
        <span>AI 处理结果</span>
      </div>
      
      <div class="result-item">
        <label>标题：</label>
        <input v-model="result.title" type="text" class="result-input" />
      </div>
      
      <div class="result-item">
        <label>分类：</label>
        <select v-model="result.category_id" class="result-select">
          <option v-for="cat in categories" :key="cat.id" :value="cat.id">
            {{ cat.name }}
          </option>
        </select>
      </div>
      
      <div class="result-item">
        <label>标签：</label>
        <div class="tags-display">
          <span v-for="tag in result.tags" :key="tag" class="tag-badge">{{ tag }}</span>
        </div>
      </div>
      
      <div class="result-item rating-item">
        <label>评分：</label>
        <div class="rating-display">
          <span class="rating-stars">
            <span v-for="i in 5" :key="i" class="star" :class="{ filled: i <= result.rating.score }">★</span>
          </span>
          <span class="rating-score">{{ result.rating.score }} 星</span>
        </div>
        <p class="rating-reason">{{ result.rating.reason }}</p>
      </div>

      <div class="result-actions">
        <button class="save-btn" @click="handleSave">保存提示词</button>
        <button class="cancel-btn" @click="handleReset">重新输入</button>
      </div>
    </div>

    <!-- 保存成功提示 -->
    <div v-if="saveSuccess" class="success-message">
      <span class="success-icon">✅</span>
      <span>提示词已保存成功！</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, reactive } from 'vue'
import { quickProcessPrompt, checkAiConfig } from '@/utils/ai-api'
import { usePromptsStore } from '@/stores/prompts'
import { useCategoriesStore } from '@/stores/categories'
import { useSettingsStore } from '@/stores/settings'

const promptsStore = usePromptsStore()
const categoriesStore = useCategoriesStore()
const settingsStore = useSettingsStore()

const content = ref('')
const isProcessing = ref(false)
const hasAiConfig = ref(false)
const saveSuccess = ref(false)
const categories = ref<any[]>([])

const progress = reactive({
  title: false,
  category: false,
  tags: false,
  rating: false
})

const result = ref<{
  title: string
  category_id: string
  tags: string[]
  rating: { score: number; reason: string }
} | null>(null)

onMounted(async () => {
  await settingsStore.loadSettings()
  await categoriesStore.loadCategories()
  categories.value = categoriesStore.categories
  hasAiConfig.value = await checkAiConfig()
})

function handleKeydown(e: KeyboardEvent) {
  // Ctrl+Enter 或 Command+Enter 触发处理
  if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
    e.preventDefault()
    if (content.value.trim() && hasAiConfig.value) {
      handleProcess()
    }
  }
}

async function handleProcess() {
  if (!content.value.trim() || !hasAiConfig.value) return

  isProcessing.value = true
  result.value = null
  saveSuccess.value = false
  
  // 重置进度
  progress.title = false
  progress.category = false
  progress.tags = false
  progress.rating = false

  try {
    console.log('[一键添加] 开始AI处理...')
    
    // 模拟进度更新（实际处理是一次性完成的）
    progress.title = true
    progress.category = true
    progress.tags = true
    progress.rating = true

    const processResult = await quickProcessPrompt(content.value, categories.value)
    
    result.value = processResult
    console.log('[一键添加] AI处理完成:', processResult)
  } catch (error) {
    console.error('[一键添加] AI处理失败:', error)
    alert(error instanceof Error ? error.message : 'AI处理失败')
  } finally {
    isProcessing.value = false
  }
}

async function handleSave() {
  if (!result.value) return

  try {
    console.log('[一键添加] 保存提示词:', result.value)
    
    await promptsStore.addPrompt({
      title: result.value.title,
      content: content.value,
      category_id: result.value.category_id,
      tags: result.value.tags,
      rating: result.value.rating.score,
      rating_reason: result.value.rating.reason
    })

    saveSuccess.value = true
    console.log('[一键添加] 保存成功')
    
    // 2秒后关闭窗口
    setTimeout(() => {
      window.close()
    }, 2000)
  } catch (error) {
    console.error('[一键添加] 保存失败:', error)
    alert('保存失败：' + (error instanceof Error ? error.message : String(error)))
  }
}

function handleReset() {
  content.value = ''
  result.value = null
  saveSuccess.value = false
}

function openSettings() {
  chrome.runtime.openOptionsPage()
}
</script>

<style scoped>
.quick-add-container {
  padding: 20px;
  background: #F4F7F5;
  min-height: 100vh;
}

.header {
  text-align: center;
  margin-bottom: 20px;
}

.header h2 {
  font-size: 20px;
  font-weight: 600;
  color: #1A1E1C;
  margin: 0 0 8px 0;
}

.hint {
  font-size: 13px;
  color: #6B7A72;
  margin: 0;
}

.warning-box {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  background: #FEF3C7;
  border: 1px solid #F59E0B;
  border-radius: 8px;
  margin-bottom: 16px;
  font-size: 13px;
  color: #92400E;
}

.warning-icon {
  font-size: 16px;
}

.settings-btn {
  margin-left: auto;
  padding: 6px 12px;
  background: #F59E0B;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
}

.settings-btn:hover {
  background: #D97706;
}

.input-section {
  margin-bottom: 16px;
}

.content-input {
  width: 100%;
  height: 200px;
  padding: 16px;
  border: 1px solid #E3EBE6;
  border-radius: 12px;
  font-size: 14px;
  line-height: 1.6;
  resize: vertical;
  background: white;
  color: #1A1E1C;
}

.content-input:focus {
  outline: none;
  border-color: #5DC994;
}

.content-input::placeholder {
  color: #9CA3AF;
}

.action-buttons {
  display: flex;
  justify-content: center;
  margin-bottom: 20px;
}

.process-btn {
  padding: 12px 32px;
  background: linear-gradient(135deg, #5DC994, #3DBA74);
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.process-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(93, 201, 148, 0.3);
}

.process-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.loading {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.progress-section {
  display: flex;
  justify-content: center;
  gap: 20px;
  margin-bottom: 20px;
  padding: 16px;
  background: white;
  border-radius: 12px;
  border: 1px solid #E3EBE6;
}

.progress-item {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: #6B7A72;
}

.progress-item.done {
  color: #5DC994;
}

.progress-icon {
  font-size: 14px;
}

.result-section {
  background: white;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #E3EBE6;
}

.result-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 16px;
  font-size: 15px;
  font-weight: 600;
  color: #1A1E1C;
}

.result-icon {
  font-size: 18px;
}

.result-item {
  margin-bottom: 16px;
}

.result-item label {
  display: block;
  font-size: 13px;
  font-weight: 500;
  color: #6B7A72;
  margin-bottom: 6px;
}

.result-input,
.result-select {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #E3EBE6;
  border-radius: 8px;
  font-size: 14px;
  color: #1A1E1C;
}

.result-input:focus,
.result-select:focus {
  outline: none;
  border-color: #5DC994;
}

.tags-display {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.tag-badge {
  padding: 4px 10px;
  background: rgba(93, 201, 148, 0.1);
  color: #5DC994;
  border-radius: 12px;
  font-size: 12px;
}

.rating-item {
  background: #F4F7F5;
  padding: 12px;
  border-radius: 8px;
}

.rating-display {
  display: flex;
  align-items: center;
  gap: 12px;
}

.rating-stars {
  display: flex;
  gap: 4px;
}

.star {
  font-size: 20px;
  color: #E3EBE6;
}

.star.filled {
  color: #F4C94A;
}

.rating-score {
  font-size: 16px;
  font-weight: 600;
  color: #F4C94A;
}

.rating-reason {
  margin-top: 8px;
  font-size: 13px;
  color: #6B7A72;
  line-height: 1.5;
}

.result-actions {
  display: flex;
  gap: 12px;
  margin-top: 20px;
}

.save-btn,
.cancel-btn {
  flex: 1;
  padding: 12px;
  border: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.save-btn {
  background: linear-gradient(135deg, #5DC994, #3DBA74);
  color: white;
}

.save-btn:hover {
  transform: translateY(-1px);
}

.cancel-btn {
  background: #F4F7F5;
  color: #6B7A72;
}

.cancel-btn:hover {
  background: #E3EBE6;
}

.success-message {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 16px;
  background: rgba(93, 201, 148, 0.1);
  border: 1px solid #5DC994;
  border-radius: 12px;
  color: #5DC994;
  font-size: 15px;
  font-weight: 500;
  margin-top: 20px;
}

.success-icon {
  font-size: 20px;
}
</style>
