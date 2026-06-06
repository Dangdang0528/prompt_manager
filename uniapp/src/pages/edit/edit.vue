<template>
  <view class="page-container">
    <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-left" @click="goBack">
        <text class="nav-icon">←</text>
      </view>
      <text class="nav-title">{{ isEdit ? '编辑提示词' : '新建提示词' }}</text>
      <view class="nav-right" @click="savePrompt">
        <text class="nav-save">保存</text>
      </view>
    </view>

    <scroll-view class="content" scroll-y>
      <view class="form-group">
        <text class="form-label">标题</text>
        <input 
          class="form-input" 
          type="text" 
          placeholder="请输入提示词标题"
          v-model="form.title"
        />
      </view>

      <view class="form-group">
        <text class="form-label">分类</text>
        <view class="category-picker" @click="showCategoryModal = true">
          <text class="picker-value">{{ selectedCategoryName }}</text>
          <text class="picker-arrow">▼</text>
        </view>
      </view>

      <view class="form-group">
        <text class="form-label">标签</text>
        <view class="tags-container">
          <view 
            v-for="(tag, index) in form.tags" 
            :key="index"
            class="tag-item"
          >
            <text class="tag-text">{{ tag }}</text>
            <text class="tag-remove" @click="removeTag(index)">×</text>
          </view>
          <view class="tag-input-wrapper">
            <input 
              class="tag-input" 
              type="text" 
              placeholder="添加标签"
              v-model="newTag"
              @confirm="addTag"
            />
            <view class="add-tag-btn" @click="addTag">
              <text>添加</text>
            </view>
          </view>
        </view>
      </view>

      <view class="form-group">
        <text class="form-label">提示词内容</text>
        <textarea 
          class="content-textarea" 
          placeholder="请输入提示词内容..."
          v-model="form.content"
          :auto-height="true"
          :maxlength="-1"
        />
      </view>

      <view class="ai-actions">
        <view class="action-title">
          <text class="action-icon">✨</text>
          <text class="action-text">AI 辅助功能</text>
        </view>
        <view class="action-buttons">
          <view 
            class="action-btn rate-btn" 
            :class="{ loading: apiStore.isRating }"
            @click="handleRate"
          >
            <text class="action-btn-icon">⭐</text>
            <text class="action-btn-text">{{ apiStore.isRating ? '评分中...' : '打分' }}</text>
          </view>
          <view 
            class="action-btn polish-btn" 
            :class="{ loading: apiStore.isPolishing }"
            @click="handlePolish"
          >
            <text class="action-btn-icon">✨</text>
            <text class="action-btn-text">{{ apiStore.isPolishing ? '润色中...' : '润色' }}</text>
          </view>
        </view>
      </view>

      <view v-if="ratingResult" class="rating-result">
        <view class="result-header">
          <text class="result-icon">⭐</text>
          <text class="result-title">评分结果</text>
        </view>
        <view class="rating-stars">
          <text 
            v-for="i in 5" 
            :key="i" 
            class="star"
            :class="{ filled: i <= ratingResult.score }"
          >★</text>
        </view>
        <text class="rating-score">{{ ratingResult.score }} 星</text>
        <text class="rating-reason">{{ ratingResult.reason }}</text>
      </view>

      <view v-if="polishResult" class="polish-result">
        <view class="result-header">
          <text class="result-icon">✨</text>
          <text class="result-title">润色结果</text>
          <view class="apply-btn" @click="applyPolish">应用</view>
        </view>
        <textarea 
          class="polish-content" 
          :value="polishResult.content"
          readonly
        />
        <view v-if="polishResult.suggestions.length" class="suggestions">
          <text class="suggestions-title">改进建议：</text>
          <view 
            v-for="(suggestion, index) in polishResult.suggestions" 
            :key="index"
            class="suggestion-item"
          >
            <text class="suggestion-number">{{ index + 1 }}.</text>
            <text class="suggestion-text">{{ suggestion }}</text>
          </view>
        </view>
      </view>

      <view class="preview-section">
        <view class="preview-header">
          <text class="preview-icon">👁️</text>
          <text class="preview-title">预览</text>
        </view>
        <view class="preview-content">
          <text class="preview-title-text">{{ form.title }}</text>
          <text class="preview-body">{{ form.content }}</text>
        </view>
      </view>
    </scroll-view>

    <view v-if="showCategoryModal" class="modal-overlay" @click="showCategoryModal = false">
      <view class="modal-content" @click.stop>
        <view class="modal-header">
          <text class="modal-title">选择分类</text>
          <text class="modal-close" @click="showCategoryModal = false">×</text>
        </view>
        <scroll-view class="modal-scroll" scroll-y>
          <view 
            v-for="cat in categories" 
            :key="cat.id"
            class="modal-item"
            :class="{ selected: form.category_id === cat.id }"
            @click="selectCategory(cat)"
          >
            <view class="modal-item-dot" :style="{ background: cat.color }"></view>
            <text class="modal-item-name">{{ cat.name }}</text>
          </view>
        </scroll-view>
      </view>
    </view>
  </view>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { usePromptStore } from '@/stores/prompt'
import { useApiStore } from '@/stores/api'
import { categoryApi } from '@/utils/api-client'
import type { Category, Prompt, RatingResult, PolishResult } from '@/types'

const promptStore = usePromptStore()
const apiStore = useApiStore()

const statusBarHeight = ref(14)
const isEdit = ref(false)
const promptId = ref('')
const showCategoryModal = ref(false)
const newTag = ref('')
const categories = ref<Category[]>([])

const form = ref<Omit<Prompt, 'id' | 'created_at' | 'updated_at'>>({
  title: '',
  content: '',
  category_id: '',
  tags: [],
  is_favorite: false,
})

const ratingResult = ref<RatingResult | null>(null)
const polishResult = ref<PolishResult | null>(null)

const selectedCategoryName = computed(() => {
  const category = categories.value.find(c => c.id === form.value.category_id)
  return category?.name || '请选择分类'
})

onMounted(async () => {
  const sysInfo = uni.getSystemInfoSync()
  statusBarHeight.value = sysInfo.statusBarHeight || 14
  
  // 从后端 API 获取分类列表
  try {
    const data = await categoryApi.getAll()
    categories.value = data.map((cat: any) => ({
      id: cat.id,
      name: cat.name,
      color: cat.color || '#6B7280',
      sort_order: cat.sort_order || 0
    }))
    console.log('从 API 获取分类:', categories.value)
  } catch (error) {
    console.error('获取分类失败:', error)
    uni.showToast({ title: '获取分类失败', icon: 'none' })
  }
})

onLoad(async (options) => {
  if (options?.id) {
    isEdit.value = true
    promptId.value = options.id
    const prompt = await promptStore.getPrompt(options.id)
    if (prompt) {
      form.value = {
        title: prompt.title,
        content: prompt.content,
        category_id: prompt.category_id,
        tags: prompt.tags,
        is_favorite: prompt.is_favorite,
      }
    }
  }
})

function selectCategory(cat: Category) {
  form.value.category_id = cat.id
  showCategoryModal.value = false
}

function addTag() {
  const tag = newTag.value.trim()
  if (tag && !form.value.tags.includes(tag)) {
    form.value.tags.push(tag)
  }
  newTag.value = ''
}

function removeTag(index: number) {
  form.value.tags.splice(index, 1)
}

async function handleRate() {
  if (!form.value.content.trim()) {
    uni.showToast({ title: '请先输入提示词内容', icon: 'none' })
    return
  }
  
  try {
    const result = await apiStore.rate(form.value.content)
    ratingResult.value = result
    polishResult.value = null
  } catch (error) {
    uni.showToast({ title: (error as Error).message, icon: 'none' })
  }
}

async function handlePolish() {
  if (!form.value.content.trim()) {
    uni.showToast({ title: '请先输入提示词内容', icon: 'none' })
    return
  }
  
  try {
    const result = await apiStore.polish(form.value.content)
    polishResult.value = result
    ratingResult.value = null
  } catch (error) {
    uni.showToast({ title: (error as Error).message, icon: 'none' })
  }
}

function applyPolish() {
  if (polishResult.value) {
    form.value.content = polishResult.value.content
  }
}

async function savePrompt() {
  if (!form.value.title.trim()) {
    uni.showToast({ title: '请输入标题', icon: 'none' })
    return
  }
  if (!form.value.content.trim()) {
    uni.showToast({ title: '请输入内容', icon: 'none' })
    return
  }
  if (!form.value.category_id) {
    uni.showToast({ title: '请选择分类', icon: 'none' })
    return
  }
  
  try {
    console.log('开始保存提示词:', JSON.stringify(form.value))
    const plainForm = {
      ...form.value,
      tags: [...form.value.tags]
    }
    console.log('转换后的普通对象:', JSON.stringify(plainForm))
    if (isEdit.value) {
      console.log('执行编辑操作，ID:', promptId.value)
      await promptStore.editPrompt(promptId.value, plainForm)
    } else {
      console.log('执行创建操作')
      await promptStore.createPrompt(plainForm)
    }
    uni.showToast({ title: isEdit.value ? '更新成功' : '创建成功', icon: 'success' })
    setTimeout(() => {
      uni.navigateBack()
    }, 1500)
  } catch (error) {
    console.error('保存失败:', error)
    console.error('错误详情:', error instanceof Error ? error.message : JSON.stringify(error))
    console.error('错误堆栈:', error instanceof Error ? error.stack : 'N/A')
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
  justify-content: center;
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

.nav-save {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-primary, #5DC994);
}

.content {
  flex: 1;
  margin:16px;
  padding-bottom: 32px;
}

.form-group {
  margin-bottom: 20px;
}

.form-label {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
  margin-bottom: 8px;
  display: block;
}

.form-input {
  width: 100%;
  padding: 12px 16px;
  background: var(--seed-surface, #FFFFFF);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 12px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.category-picker {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  background: var(--seed-surface, #FFFFFF);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 12px;
}

.picker-value {
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.picker-arrow {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.tags-container {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 12px;
  background: var(--seed-surface, #FFFFFF);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 12px;
}

.tag-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 6px 12px;
  background: rgba(93, 201, 148, 0.15);
  border-radius: 20px;
  margin-right: 8px;
  margin-bottom: 4px;
}

.tag-text {
  font-size: 12px;
  font-weight: 600;
  color: var(--seed-primary, #5DC994);
}

.tag-remove {
  font-size: 16px;
  color: var(--seed-muted, #6B7A72);
  cursor: pointer;
}

.tag-input-wrapper {
  display: flex;
  gap: 8px;
  align-items: center;
  width: 100%;
}

.tag-input {
  flex: 1;
  padding: 10px 12px;
  border: 1.5px solid var(--seed-border, #E3EBE6);
  background: var(--seed-bg, #F4F7F5);
  border-radius: 8px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.add-tag-btn {
  padding: 10px 20px;
  background: var(--seed-primary, #5DC994);
  color: white;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  white-space: nowrap;
}

.content-textarea {
  width: 100%;
  min-height: 200px;
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 12px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
  line-height: 1.6;
}

.ai-actions {
  margin-top: 24px;
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
}

.action-title {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 16px;
}

.action-icon {
  font-size: 18px;
}

.action-text {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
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
  padding: 14px;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 600;
}

.rate-btn {
  background: linear-gradient(135deg, #F4C94A, #F0B823);
  color: #fff;
}

.polish-btn {
  background: linear-gradient(135deg, #9B7AF0, #7B5AF0);
  color: #fff;
}

.action-btn.loading {
  opacity: 0.7;
}

.action-btn-icon {
  font-size: 16px;
}

.action-btn-text {
  font-size: 14px;
}

.rating-result, .polish-result {
  margin-top: 20px;
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
}

.result-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 16px;
}

.result-icon {
  font-size: 18px;
}

.result-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.apply-btn {
  margin-left: auto;
  padding: 6px 16px;
  background: var(--seed-primary, #5DC994);
  color: #fff;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.rating-stars {
  display: flex;
  gap: 4px;
  margin-bottom: 8px;
}

.star {
  font-size: 24px;
  color: #E3EBE6;
}

.star.filled {
  color: #F4C94A;
}

.rating-score {
  font-size: 20px;
  font-weight: 700;
  color: #F4C94A;
  display: block;
  margin-bottom: 8px;
}

.rating-reason {
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
  line-height: 1.5;
}

.polish-content {
  width: 100%;
  min-height: 120px;
  padding: 12px;
  background: rgba(155, 122, 240, 0.1);
  border-radius: 12px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
  line-height: 1.6;
  margin-bottom: 16px;
}

.suggestions-title {
  font-size: 13px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
  display: block;
  margin-bottom: 8px;
}

.suggestions {
  padding: 12px;
  background: rgba(155, 122, 240, 0.08);
  border-radius: 12px;
}

.suggestion-item {
  display: flex;
  gap: 8px;
  margin-bottom: 8px;
}

.suggestion-item:last-child {
  margin-bottom: 0;
}

.suggestion-number {
  font-size: 14px;
  font-weight: 600;
  color: #9B7AF0;
}

.suggestion-text {
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
}

.preview-section {
  margin-top: 24px;
}

.preview-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}

.preview-icon {
  font-size: 16px;
}

.preview-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.preview-content {
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 12px;
  border: 1px solid var(--seed-border, #E3EBE6);
}

.preview-title-text {
  font-size: 15px;
  font-weight: 700;
  color: var(--seed-fg, #1A1E1C);
  display: block;
  margin-bottom: 8px;
}

.preview-body {
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
  line-height: 1.6;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: flex-end;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  width: 100%;
  max-width: 400px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 20px 20px 0 0;
  max-height: 70vh;
  overflow: hidden;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid var(--seed-border, #E3EBE6);
}

.modal-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.modal-close {
  font-size: 24px;
  color: var(--seed-muted, #6B7A72);
  line-height: 1;
}

.modal-scroll {
  max-height: calc(70vh - 60px);
  padding: 8px 0;
  overflow-y: auto;
}

.modal-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 20px;
}

.modal-item.selected {
  background: rgba(93, 201, 148, 0.1);
}

.modal-item-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.modal-item-name {
  font-size: 15px;
  color: var(--seed-fg, #1A1E1C);
}
</style>
