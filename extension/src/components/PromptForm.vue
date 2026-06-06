<template>
  <form class="prompt-form" @submit.prevent="handleSubmit">
    <div class="form-group">
      <label class="form-label">标题 *</label>
      <input
        v-model="form.title"
        type="text"
        class="form-input"
        placeholder="请输入提示词标题"
        required
      />
    </div>

    <div class="form-group">
      <label class="form-label">分类 *</label>
      <select v-model="form.category_id" class="form-select" required>
        <option value="" disabled>请选择分类</option>
        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
          {{ cat.name }}
        </option>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label">标签</label>
      <div class="tags-container">
        <TagBadge
          v-for="(tag, index) in form.tags"
          :key="tag"
          :label="tag"
          :removable="true"
          @remove="form.tags.splice(index, 1)"
        />
      </div>
      <div class="tag-input-wrapper">
        <input
          v-model="newTag"
          type="text"
          class="tag-input"
          placeholder="添加标签"
          @keyup.enter="addTag"
        />
        <button type="button" class="add-tag-btn" @click="addTag">添加</button>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">内容 *</label>
      <textarea
        v-model="form.content"
        class="form-textarea"
        placeholder="请输入提示词内容..."
        rows="6"
        required
      ></textarea>
    </div>

    <!-- AI 辅助功能 -->
    <div class="ai-actions">
      <div class="action-header">
        <span class="action-icon">✨</span>
        <span class="action-title">AI 辅助</span>
      </div>
      <div class="action-buttons">
        <button
          type="button"
          class="action-btn rate-btn"
          :class="{ loading: isRating }"
          :disabled="isRating || !enableRating || !form.content.trim()"
          @click="$emit('rate', form.content)"
        >
          <span v-if="isRating" class="loading-spinner">⏳</span>
          <template v-else>
            <span class="btn-icon">⭐</span>
            <span class="btn-text">打分</span>
          </template>
        </button>
        <button
          type="button"
          class="action-btn polish-btn"
          :class="{ loading: isPolishing }"
          :disabled="isPolishing || !enablePolish || !form.content.trim()"
          @click="$emit('polish', form.content)"
        >
          <span v-if="isPolishing" class="loading-spinner">⏳</span>
          <template v-else>
            <span class="btn-icon">✨</span>
            <span class="btn-text">润色</span>
          </template>
        </button>
      </div>
    </div>

    <!-- 评分结果 -->
    <div v-if="ratingResult" class="rating-result">
      <div class="result-header">
        <span class="result-icon">⭐</span>
        <span class="result-title">评分结果</span>
        <button type="button" class="close-btn" @click="$emit('closeRating')">×</button>
      </div>
      <div class="rating-stars">
        <span
          v-for="i in 5"
          :key="i"
          class="star"
          :class="{ filled: i <= ratingResult.score }"
        >★</span>
      </div>
      <div class="rating-score">{{ ratingResult.score }} 星</div>
      <div class="rating-reason">{{ ratingResult.reason }}</div>
    </div>

    <!-- 润色结果 -->
    <div v-if="polishResult" class="polish-result">
      <div class="result-header">
        <span class="result-icon">✨</span>
        <span class="result-title">润色结果</span>
        <button type="button" class="close-btn" @click="$emit('closePolish')">×</button>
      </div>
      <div class="polish-content">
        <textarea
          :value="polishResult.content"
          readonly
          class="polish-text"
        ></textarea>
        <button type="button" class="copy-btn" @click="copyPolishContent">
          {{ copied ? '已复制' : '复制' }}
        </button>
      </div>
      <div v-if="polishResult.suggestions.length" class="suggestions">
        <div class="suggestions-title">改进建议：</div>
        <div
          v-for="(suggestion, index) in polishResult.suggestions"
          :key="index"
          class="suggestion-item"
        >
          <span class="suggestion-number">{{ index + 1 }}.</span>
          <span class="suggestion-text">{{ suggestion }}</span>
        </div>
      </div>
      <div class="result-actions">
        <button type="button" class="apply-btn" @click="applyPolishContent">
          应用润色结果
        </button>
      </div>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-secondary" @click="$emit('cancel')">
        取消
      </button>
      <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
        {{ isSubmitting ? '保存中...' : '保存' }}
      </button>
    </div>
  </form>
</template>

<script setup lang="ts">
import { ref, reactive, watch } from 'vue'
import type { Prompt, Category, RatingResult, PolishResult } from '@/types'
import TagBadge from './TagBadge.vue'

const props = defineProps<{
  categories: Category[]
  prompt?: Prompt | null
  enableRating: boolean
  enablePolish: boolean
  isRating: boolean
  isPolishing: boolean
  ratingResult: RatingResult | null
  polishResult: PolishResult | null
}>()

const emit = defineEmits<{
  save: [data: { 
    title: string
    content: string
    category_id: string
    tags: string[]
    rating?: number
    rating_reason?: string
  }]
  cancel: []
  rate: [content: string]
  polish: [content: string]
  closeRating: []
  closePolish: []
}>()

const isSubmitting = ref(false)
const newTag = ref('')
const copied = ref(false)

const form = reactive({
  title: '',
  content: '',
  category_id: '',
  tags: [] as string[]
})

watch(() => props.prompt, (newPrompt) => {
  if (newPrompt) {
    form.title = newPrompt.title
    form.content = newPrompt.content
    form.category_id = newPrompt.category_id
    form.tags = [...newPrompt.tags]
  } else {
    resetForm()
  }
}, { immediate: true })

function resetForm() {
  form.title = ''
  form.content = ''
  form.category_id = ''
  form.tags = []
}

function addTag() {
  const tag = newTag.value.trim()
  if (tag && !form.tags.includes(tag)) {
    form.tags.push(tag)
  }
  newTag.value = ''
}

function applyPolishContent() {
  if (props.polishResult) {
    form.content = props.polishResult.content
  }
}

async function copyPolishContent() {
  try {
    if (props.polishResult) {
      await navigator.clipboard.writeText(props.polishResult.content)
      copied.value = true
      setTimeout(() => {
        copied.value = false
      }, 2000)
    }
  } catch (error) {
    console.error('复制失败:', error)
  }
}

async function handleSubmit() {
  isSubmitting.value = true
  try {
    console.log('[PromptForm] 提交表单，评分结果:', props.ratingResult)
    
    emit('save', {
      title: form.title.trim(),
      content: form.content.trim(),
      category_id: form.category_id,
      tags: [...form.tags],
      // 保存评分数据
      rating: props.ratingResult?.score,
      rating_reason: props.ratingResult?.reason
    })
  } finally {
    isSubmitting.value = false
  }
}
</script>

<style scoped>
.prompt-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-label {
  font-size: 14px;
  font-weight: 600;
  color: #1A1E1C;
}

.form-input,
.form-select {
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

.form-input:focus,
.form-select:focus {
  border-color: #5DC994;
}

.form-textarea {
  width: 100%;
  padding: 12px 14px;
  border: 1px solid #E3EBE6;
  border-radius: 10px;
  font-size: 14px;
  color: #1A1E1C;
  background: #F4F7F5;
  outline: none;
  resize: vertical;
  transition: border-color 0.2s;
}

.form-textarea:focus {
  border-color: #5DC994;
}

.tags-container {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  min-height: 32px;
}

.tag-input-wrapper {
  display: flex;
  gap: 8px;
  margin-top: 8px;
}

.tag-input {
  flex: 1;
  padding: 8px 12px;
  border: 1px solid #E3EBE6;
  border-radius: 8px;
  font-size: 13px;
  background: #F4F7F5;
  outline: none;
}

.add-tag-btn {
  padding: 8px 16px;
  background: #5DC994;
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

/* AI 辅助功能 */
.ai-actions {
  padding: 12px;
  background: #F4F7F5;
  border-radius: 10px;
  border: 1px solid #E3EBE6;
}

.action-header {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 10px;
}

.action-icon {
  font-size: 14px;
}

.action-title {
  font-size: 13px;
  font-weight: 600;
  color: #1A1E1C;
}

.action-buttons {
  display: flex;
  gap: 10px;
}

.action-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 10px;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.action-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.rate-btn {
  background: linear-gradient(135deg, #F4C94A, #F0B823);
  color: white;
}

.rate-btn:hover:not(:disabled) {
  opacity: 0.9;
}

.polish-btn {
  background: linear-gradient(135deg, #9B7AF0, #7B5AF0);
  color: white;
}

.polish-btn:hover:not(:disabled) {
  opacity: 0.9;
}

.btn-icon {
  font-size: 14px;
}

.btn-text {
  font-size: 13px;
}

.loading-spinner {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

/* 评分结果 */
.rating-result {
  padding: 14px;
  background: #FFFFFF;
  border-radius: 10px;
  border: 1px solid #E3EBE6;
}

.result-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}

.result-icon {
  font-size: 16px;
}

.result-title {
  font-size: 14px;
  font-weight: 600;
  color: #1A1E1C;
  flex: 1;
}

.close-btn {
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  border: none;
  font-size: 18px;
  color: #6B7A72;
  cursor: pointer;
  border-radius: 4px;
}

.close-btn:hover {
  background: #F4F7F5;
}

.rating-stars {
  display: flex;
  gap: 4px;
  margin-bottom: 8px;
}

.star {
  font-size: 20px;
  color: #E3EBE6;
}

.star.filled {
  color: #F4C94A;
}

.rating-score {
  font-size: 18px;
  font-weight: 700;
  color: #F4C94A;
  margin-bottom: 8px;
}

.rating-reason {
  font-size: 13px;
  color: #6B7A72;
  line-height: 1.5;
}

/* 润色结果 */
.polish-result {
  padding: 14px;
  background: #FFFFFF;
  border-radius: 10px;
  border: 1px solid #E3EBE6;
}

.polish-content {
  position: relative;
  margin-bottom: 12px;
}

.polish-text {
  width: 100%;
  min-height: 100px;
  padding: 12px;
  background: rgba(155, 122, 240, 0.1);
  border: 1px solid rgba(155, 122, 240, 0.2);
  border-radius: 8px;
  font-size: 13px;
  color: #1A1E1C;
  line-height: 1.5;
  resize: vertical;
}

.copy-btn {
  position: absolute;
  top: 8px;
  right: 8px;
  padding: 4px 12px;
  background: #9B7AF0;
  color: white;
  border: none;
  border-radius: 6px;
  font-size: 12px;
  cursor: pointer;
}

.copy-btn:hover {
  opacity: 0.9;
}

.suggestions {
  padding: 10px;
  background: rgba(155, 122, 240, 0.08);
  border-radius: 8px;
  margin-bottom: 12px;
}

.suggestions-title {
  font-size: 12px;
  font-weight: 600;
  color: #1A1E1C;
  margin-bottom: 8px;
}

.suggestion-item {
  display: flex;
  gap: 6px;
  margin-bottom: 6px;
  font-size: 12px;
}

.suggestion-item:last-child {
  margin-bottom: 0;
}

.suggestion-number {
  font-weight: 600;
  color: #9B7AF0;
}

.suggestion-text {
  color: #6B7A72;
  line-height: 1.4;
}

.result-actions {
  display: flex;
  gap: 10px;
}

.apply-btn {
  flex: 1;
  padding: 10px;
  background: #5DC994;
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.apply-btn:hover {
  opacity: 0.9;
}

.form-actions {
  display: flex;
  gap: 12px;
  margin-top: 8px;
}

.btn {
  flex: 1;
  padding: 12px;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.2s;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-primary {
  background: #5DC994;
  color: white;
}

.btn-secondary {
  background: #F4F7F5;
  color: #1A1E1C;
}
</style>
