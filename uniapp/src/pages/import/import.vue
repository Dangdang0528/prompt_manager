<template>
  <view class="import-page">
    <view v-if="!isPC" class="mobile-content">
      <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
        <view class="nav-left" @click="goBack">
          <text class="nav-icon">←</text>
        </view>
        <text class="nav-title">批量导入</text>
        <view class="nav-right"></view>
      </view>

      <scroll-view class="content" scroll-y>
        <view class="section">
          <view class="section-header">
            <text class="section-title">📥 批量导入提示词</text>
            <text class="section-hint">将提示词内容粘贴到下方文本框，每行一条</text>
          </view>

          <view class="form-group">
            <label class="form-label">提示词内容</label>
            <textarea
              v-model="promptContent"
              class="form-textarea"
              placeholder="请粘贴提示词内容，每条提示词之间用空白行分隔...&#10;&#10;例如：&#10;第一条提示词内容&#10;&#10;第二条提示词内容&#10;&#10;第三条提示词内容"
              :maxlength="200000"
            ></textarea>
            <view class="textarea-footer">
              <text class="char-count">{{ promptContent.length }}/200000</text>
              <text class="detect-count">已检测 {{ detectedCount }} 条</text>
            </view>
          </view>

          <view class="form-group">
            <label class="form-label">目标分类</label>
            <picker :value="categoryIndex" :range="categoryNames" @change="onCategoryChange">
              <view class="picker-content">
                <text>{{ categoryIndex >= 0 ? categoryNames[categoryIndex] : '请选择分类（可选）' }}</text>
                <text class="picker-arrow">›</text>
              </view>
            </picker>
          </view>

          <view class="form-group">
            <label class="form-label">标签（用逗号分隔）</label>
            <input
              v-model="tagsInput"
              class="form-input"
              placeholder="例如：待分类, 导入, AI"
            />
            <text class="form-hint">留空则使用默认标签：待分类、导入</text>
          </view>

          <view class="form-group">
            <button
              class="import-btn"
              :class="{ loading: isImporting }"
              :disabled="isImporting || !canImport"
              @click="handleImport"
            >
              <text v-if="isImporting">⏳ 导入中...</text>
              <text v-else>🚀 开始导入</text>
            </button>
          </view>

          <view v-if="importResult" class="result-panel" :class="importResult.success ? 'success' : 'error'">
            <view class="result-header">
              <text class="result-icon">{{ importResult.success ? '✅' : '❌' }}</text>
              <text class="result-title">{{ importResult.success ? '导入完成' : '导入失败' }}</text>
            </view>
            <view v-if="importResult.data" class="result-stats">
              <view class="stat-row">
                <text class="stat-label">总数</text>
                <text class="stat-value total">{{ importResult.data.total }}</text>
              </view>
              <view class="stat-row">
                <text class="stat-label">成功</text>
                <text class="stat-value success">{{ importResult.data.success }}</text>
              </view>
              <view class="stat-row">
                <text class="stat-label">失败</text>
                <text class="stat-value failed">{{ importResult.data.failed }}</text>
              </view>
            </view>
            <view v-if="importResult.data?.fail_messages?.length" class="result-errors">
              <text class="errors-title">失败详情：</text>
              <scroll-view class="errors-list" scroll-y>
                <text v-for="(msg, index) in importResult.data.fail_messages.slice(0, 10)" :key="index" class="error-item">
                  {{ msg }}
                </text>
                <text v-if="importResult.data.fail_messages.length > 10" class="error-more">
                  还有 {{ importResult.data.fail_messages.length - 10 }} 条失败记录...
                </text>
              </scroll-view>
            </view>
          </view>

          <view class="tips-card">
            <text class="tips-title">💡 使用提示</text>
            <view class="tips-list">
              <text class="tip-item">• 每条提示词之间请用空行分隔</text>
              <text class="tip-item">• 系统会自动从内容提取前50字作为标题</text>
              <text class="tip-item">• 建议每次导入不超过200条，避免超时</text>
              <text class="tip-item">• 内容过长（超过50000字符）的提示词会被跳过</text>
            </view>
          </view>
        </view>
      </scroll-view>
    </view>

    <view v-else class="pc-content">
      <PcHeader />
      <div class="pc-import-container">
        <div class="pc-page-header">
          <h1 class="pc-page-title">📥 批量导入提示词</h1>
          <p class="pc-page-subtitle">将提示词内容粘贴到下方文本框，系统会自动解析并导入</p>
        </div>

        <div class="pc-form-card">
          <div class="pc-form-group">
            <label class="pc-form-label">提示词内容</label>
            <textarea
              v-model="promptContent"
              class="pc-form-textarea"
              placeholder="请粘贴提示词内容，每条提示词之间用空白行分隔...&#10;&#10;例如：&#10;第一条提示词内容&#10;&#10;第二条提示词内容&#10;&#10;第三条提示词内容"
              :maxlength="200000"
            ></textarea>
            <div class="pc-textarea-footer">
              <span class="pc-char-count">{{ promptContent.length }}/200000 字符</span>
              <span class="pc-detect-count">已检测 {{ detectedCount }} 条提示词</span>
            </div>
          </div>

          <div class="pc-form-row">
            <div class="pc-form-group pc-form-group-half">
              <label class="pc-form-label">目标分类</label>
              <select v-model="selectedCategoryId" class="pc-form-select">
                <option value="">请选择分类（可选）</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                  {{ cat.name }}
                </option>
              </select>
            </div>

            <div class="pc-form-group pc-form-group-half">
              <label class="pc-form-label">标签（用逗号分隔）</label>
              <input
                v-model="tagsInput"
                class="pc-form-input" style="height: 44px;"
                placeholder="例如：待分类, 导入, AI"
              />
            </div>
          </div>

          <div class="pc-form-actions">
            <button
              class="pc-import-btn"
              :class="{ loading: isImporting }"
              :disabled="isImporting || !canImport"
              @click="handleImport"
            >
              <span v-if="isImporting">⏳ 导入中...</span>
              <span v-else>🚀 开始导入（{{ detectedCount }}条）</span>
            </button>
            <button class="pc-reset-btn" @click="resetForm">
              🔄 重置
            </button>
          </div>
        </div>

        <div v-if="importResult" class="pc-result-card" :class="importResult.success ? 'success' : 'error'">
          <div class="pc-result-header">
            <span class="pc-result-icon">{{ importResult.success ? '✅' : '❌' }}</span>
            <h3 class="pc-result-title">{{ importResult.success ? '导入完成' : '导入失败' }}</h3>
          </div>
          
          <div v-if="importResult.data" class="pc-result-stats">
            <div class="pc-stat-item">
              <span class="pc-stat-label">总数</span>
              <span class="pc-stat-value pc-stat-total">{{ importResult.data.total }}</span>
            </div>
            <div class="pc-stat-item">
              <span class="pc-stat-label">成功</span>
              <span class="pc-stat-value pc-stat-success">{{ importResult.data.success }}</span>
            </div>
            <div class="pc-stat-item">
              <span class="pc-stat-label">失败</span>
              <span class="pc-stat-value pc-stat-failed">{{ importResult.data.failed }}</span>
            </div>
          </div>

          <div v-if="importResult.data?.fail_messages?.length" class="pc-result-errors">
            <h4 class="pc-errors-title">失败详情：</h4>
            <div class="pc-errors-list">
              <p v-for="(msg, index) in importResult.data.fail_messages.slice(0, 10)" :key="index" class="pc-error-item">
                {{ msg }}
              </p>
              <p v-if="importResult.data.fail_messages.length > 10" class="pc-error-more">
                还有 {{ importResult.data.fail_messages.length - 10 }} 条失败记录...
              </p>
            </div>
          </div>
        </div>

        <div class="pc-tips-card">
          <h3 class="pc-tips-title">💡 使用提示</h3>
          <ul class="pc-tips-list">
            <li>每条提示词之间请用空行分隔</li>
            <li>系统会自动从内容提取前50字作为标题</li>
            <li>建议每次导入不超过200条，避免超时</li>
            <li>内容过长（超过50000字符）的提示词会被跳过</li>
            <li>HTML标签会被自动过滤，确保安全性</li>
          </ul>
        </div>
      </div>
      <PcFooter />
    </view>
  </view>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { isPC as checkPC } from '@/utils/device'
import PcHeader from '@/components/pc/PcHeader.vue'
import PcFooter from '@/components/pc/PcFooter.vue'
import { categoryApi } from '@/utils/api-client'
import apiClient from '@/utils/api-client'
import type { Category } from '@/types'

const isPC = ref(false)
const statusBarHeight = ref(14)
const promptContent = ref('')
const tagsInput = ref('')
const selectedCategoryId = ref('')
const categoryIndex = ref(-1)
const categories = ref<Category[]>([])
const isImporting = ref(false)
const importResult = ref<{
  success: boolean
  message: string
  data?: {
    total: number
    success: number
    failed: number
    fail_messages: string[]
  }
} | null>(null)

const categoryNames = computed(() => {
  return categories.value.map(c => c.name)
})

const detectedCount = computed(() => {
  if (!promptContent.value.trim()) return 0
  const content = promptContent.value.replace(/\r\n/g, '\n').replace(/\r/g, '\n')
  const lines = content.split('\n\n')
  return lines.filter(line => line.trim()).length
})

const canImport = computed(() => {
  return detectedCount.value > 0 && !isImporting.value
})

onMounted(async () => {
  isPC.value = checkPC()
  const sysInfo = uni.getSystemInfoSync()
  statusBarHeight.value = sysInfo.statusBarHeight || 14
  await loadCategories()
})

async function loadCategories() {
  try {
    const data = await categoryApi.getAll()
    categories.value = data.map((cat: any) => ({
      id: cat.id,
      name: cat.name,
      color: cat.color,
      sort_order: cat.sort_order || 0
    }))
  } catch (error) {
    console.error('获取分类失败:', error)
  }
}

function onCategoryChange(e: any) {
  categoryIndex.value = e.detail.value
  if (categoryIndex.value >= 0) {
    selectedCategoryId.value = categories.value[categoryIndex.value]?.id || ''
  } else {
    selectedCategoryId.value = ''
  }
}

function parseTags(): string[] {
  if (!tagsInput.value.trim()) {
    return ['待分类', '导入']
  }
  return tagsInput.value.split(/[,，]/).map(tag => tag.trim()).filter(tag => tag)
}

async function handleImport() {
  if (!canImport.value) return

  isImporting.value = true
  importResult.value = null

  try {
    const response = await apiClient.put('/data', {
      content: promptContent.value,
      category_id: selectedCategoryId.value,
      tags: parseTags()
    })

    importResult.value = {
      success: true,
      message: '导入完成',
      data: response
    }
  } catch (error: any) {
    importResult.value = {
      success: false,
      message: error.message || '导入失败'
    }
  } finally {
    isImporting.value = false
  }
}

function resetForm() {
  promptContent.value = ''
  tagsInput.value = ''
  selectedCategoryId.value = ''
  categoryIndex.value = -1
  importResult.value = null
}

function goBack() {
  uni.navigateBack()
}
</script>

<style lang="scss" scoped>
.import-page {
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

.nav-left { justify-content: flex-start; }
.nav-right { justify-content: flex-end; }

.nav-icon { font-size: 20px; color: var(--seed-fg, #1A1E1C); }
.nav-title { font-size: 16px; font-weight: 600; color: var(--seed-fg, #1A1E1C); }

.content {
  flex: 1;
  width: 100%;
  box-sizing: border-box;
  padding: 16px;
}

.section {
  margin-bottom: 24px;
}

.section-header {
  margin-bottom: 16px;
}

.section-title {
  font-size: 18px;
  font-weight: 700;
  color: var(--seed-fg, #1A1E1C);
  display: block;
  margin-bottom: 4px;
}

.section-hint {
  font-size: 13px;
  color: var(--seed-muted, #6B7A72);
}

.form-group {
  margin-bottom: 16px;
}

.form-label {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
  margin-bottom: 8px;
  display: block;
}

.form-hint {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  margin-top: 6px;
  display: block;
}

.form-input {
  width: 100%;
  padding: 12px 14px;
  background: var(--seed-bg, #F4F7F5);
  border: 1px solid var(--seed-border, #E3EBE6);
  border-radius: 10px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
  box-sizing: border-box;
}

.form-textarea {
  width: 100%;
  height: 300px;
  padding: 14px;
  background: var(--seed-bg, #F4F7F5);
  border: 1px solid var(--seed-border, #E3EBE6);
  border-radius: 12px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
  box-sizing: border-box;
  resize: none;
}

.textarea-footer {
  display: flex;
  justify-content: space-between;
  margin-top: 8px;
}

.char-count, .detect-count {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.picker-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 14px;
  background: var(--seed-bg, #F4F7F5);
  border: 1px solid var(--seed-border, #E3EBE6);
  border-radius: 10px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.picker-arrow {
  font-size: 18px;
  color: var(--seed-muted, #6B7A72);
}

.import-btn {
  width: 100%;
  padding: 14px;
  background: linear-gradient(135deg, var(--seed-primary, #5DC994), #3dba74);
  color: #fff;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  
  &:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }
  
  &.loading {
    opacity: 0.8;
  }
}

.result-panel {
  margin-top: 16px;
  padding: 16px;
  border-radius: 12px;
  
  &.success {
    background: rgba(93, 201, 148, 0.1);
    border: 1px solid rgba(93, 201, 148, 0.3);
  }
  
  &.error {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
  }
}

.result-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}

.result-icon { font-size: 20px; }

.result-title {
  font-size: 16px;
  font-weight: 600;
  
  .success & { color: var(--seed-primary, #5DC994); }
  .error & { color: #EF4444; }
}

.result-stats {
  display: flex;
  gap: 24px;
  margin-bottom: 12px;
}

.stat-row {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.stat-label {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.stat-value {
  font-size: 20px;
  font-weight: 700;
  
  &.total { color: var(--seed-fg, #1A1E1C); }
  &.success { color: var(--seed-primary, #5DC994); }
  &.failed { color: #EF4444; }
}

.result-errors {
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px dashed var(--seed-border, #E3EBE6);
}

.errors-title {
  font-size: 13px;
  font-weight: 600;
  color: #EF4444;
  display: block;
  margin-bottom: 8px;
}

.errors-list {
  max-height: 150px;
}

.error-item {
  font-size: 12px;
  color: #EF4444;
  display: block;
  margin-bottom: 4px;
}

.error-more {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.tips-card {
  background: var(--seed-surface, #FFFFFF);
  border-radius: 12px;
  padding: 16px;
  margin-top: 24px;
}

.tips-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
  display: block;
  margin-bottom: 12px;
}

.tips-list {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.tip-item {
  font-size: 13px;
  color: var(--seed-muted, #6B7A72);
}

/* PC端样式 */
.pc-content {
  min-height: 100vh;
  background: var(--pc-bg-primary, #F8FAFC);
}

.pc-import-container {
  max-width: 800px;
  margin: 0 auto;
  padding: 96px 24px 48px;
}

.pc-page-header {
  margin-bottom: 32px;
}

.pc-page-title {
  font-size: 32px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 8px;
}

.pc-page-subtitle {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  margin: 0;
}

.pc-form-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  padding: 28px;
  box-shadow: var(--pc-shadow-sm, 0 2px 8px -2px rgba(0, 0, 0, 0.04));
  margin-bottom: 24px;
}

.pc-form-group {
  margin-bottom: 20px;
}

.pc-form-group-half {
  flex: 1;
}

.pc-form-row {
  display: flex;
  gap: 16px;
}

.pc-form-label {
  font-size: 14px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin-bottom: 8px;
  display: block;
}

.pc-form-input {
  width: 100%;
  padding: 12px 14px;
  background: var(--pc-bg-primary, #F8FAFC);
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  border-radius: 10px;
  font-size: 14px;
  color: var(--pc-text-primary, #1E293B);
  box-sizing: border-box;
  
  &:focus {
    border-color: var(--pc-primary-color, #5DC994);
  }
}

.pc-form-select {
  width: 100%;
  padding: 12px 14px;
  background: var(--pc-bg-primary, #F8FAFC);
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  border-radius: 10px;
  font-size: 14px;
  color: var(--pc-text-primary, #1E293B);
  cursor: pointer;
  
  &:focus {
    border-color: var(--pc-primary-color, #5DC994);
  }
}

.pc-form-textarea {
  width: 100%;
  height: 250px;
  padding: 14px;
  background: var(--pc-bg-primary, #F8FAFC);
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  border-radius: 12px;
  font-size: 14px;
  color: var(--pc-text-primary, #1E293B);
  box-sizing: border-box;
  resize: vertical;
  font-family: inherit;
  
  &:focus {
    border-color: var(--pc-primary-color, #5DC994);
  }
}

.pc-textarea-footer {
  display: flex;
  justify-content: space-between;
  margin-top: 8px;
}

.pc-char-count, .pc-detect-count {
  font-size: 12px;
  color: var(--pc-text-muted, #64748B);
}

.pc-form-actions {
  display: flex;
  gap: 12px;
  margin-top: 24px;
}

.pc-import-btn {
  flex: 1;
  padding: 14px 24px;
  background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
  color: #FFFFFF;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: transform 0.25s, background-color 0.25s, box-shadow 0.25s;
  box-shadow: 0 2px 8px rgba(93, 201, 148, 0.25);
  
  &:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(93, 201, 148, 0.4);
  }
  
  &:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }
  
  &.loading {
    opacity: 0.8;
  }
}

.pc-reset-btn {
  padding: 14px 24px;
  background: var(--pc-bg-surface, #FFFFFF);
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  border-radius: 12px;
  font-size: 14px;
  font-weight: 500;
  color: var(--pc-text-primary, #1E293B);
  cursor: pointer;
  transition: transform 0.25s, background-color 0.25s, box-shadow 0.25s;
  
  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
    border-color: var(--pc-primary-color, #5DC994);
  }
}

.pc-result-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  padding: 24px;
  margin-bottom: 24px;
  
  &.success {
    border: 1.5px solid rgba(93, 201, 148, 0.3);
    background: linear-gradient(135deg, rgba(93, 201, 148, 0.05), rgba(93, 201, 148, 0.02));
  }
  
  &.error {
    border: 1.5px solid rgba(239, 68, 68, 0.3);
    background: rgba(239, 68, 68, 0.05);
  }
}

.pc-result-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 20px;
}

.pc-result-icon {
  font-size: 24px;
}

.pc-result-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin: 0;
}

.pc-result-stats {
  display: flex;
  gap: 40px;
  margin-bottom: 20px;
}

.pc-stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.pc-stat-label {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
  margin-bottom: 4px;
}

.pc-stat-value {
  font-size: 28px;
  font-weight: 700;
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.pc-stat-total { color: var(--pc-text-primary, #1E293B); }
.pc-stat-success { color: var(--pc-primary-color, #5DC994); }
.pc-stat-failed { color: #EF4444; }

.pc-result-errors {
  padding-top: 20px;
  border-top: 1px dashed var(--pc-border-color, #E2E8F0);
}

.pc-errors-title {
  font-size: 14px;
  font-weight: 600;
  color: #EF4444;
  margin: 0 0 12px;
}

.pc-errors-list {
  max-height: 200px;
  overflow-y: auto;
}

.pc-error-item {
  font-size: 13px;
  color: #EF4444;
  margin-bottom: 6px;
}

.pc-error-more {
  font-size: 12px;
  color: var(--pc-text-muted, #64748B);
}

.pc-tips-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  padding: 24px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
}

.pc-tips-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 16px;
}

.pc-tips-list {
  margin: 0;
  padding-left: 20px;
}

.pc-tips-list li {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  margin-bottom: 8px;
  
  &:last-child {
    margin-bottom: 0;
  }
}
</style>