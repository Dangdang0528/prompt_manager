<template>
  <!-- #ifdef H5 -->
  <view v-if="isPC" class="pc-container">
    <PcHeader />
    <PcPromptDetail />
    <PcFooter />
  </view>
  <!-- #endif -->

  <!-- 移动端界面 -->
  <view v-else class="page-container">
    <view class="navbar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-content">
        <text class="nav-back" @tap="goBack">←</text>
        <text class="nav-title">{{ isEditMode ? '编辑提示词' : '提示词详情' }}</text>
        <view class="nav-right">
          <text v-if="false && !isEditMode" class="nav-delete" @tap="showDeleteConfirm = true">删除</text>
          <text class="nav-action" @tap="toggleEditMode">
            {{ isEditMode ? '取消' : '编辑' }}
          </text>
        </view>
      </view>
    </view>

    <scroll-view class="content" scroll-y>
      <view class="card">
        <view class="card-header">
          <text class="card-title">{{ isEditMode ? '编辑信息' : '基本信息' }}</text>
        </view>

        <view class="form-item">
          <text class="form-label">标题</text>
          <input
            v-if="isEditMode"
            v-model="form.title"
            class="form-input"
            placeholder="请输入标题"
          />
          <text v-else class="form-value">{{ prompt?.title || '无' }}</text>
        </view>

        <view class="form-item">
          <text class="form-label">分类</text>
          <view v-if="isEditMode" class="category-selector" @tap="showCategoryModal = true">
            <text>{{ selectedCategoryName }}</text>
            <text class="selector-arrow">›</text>
          </view>
          <view v-else class="category-tag" :style="{ backgroundColor: getCategoryColor() }">
            {{ getCategoryName() }}
          </view>
        </view>

        <view class="form-item">
          <text class="form-label">内容</text>
          <textarea
            v-if="isEditMode"
            v-model="form.content"
            class="form-textarea"
            placeholder="请输入提示词内容"
            :maxlength="5000"
          />
          <view v-else class="content-box">
            <text class="content-text">{{ prompt?.content || '无' }}</text>
            <view class="copy-btn" @tap="copyContent">
              <text>复制内容</text>
            </view>
          </view>
        </view>

        <view class="form-item">
          <text class="form-label">标签</text>
          <view v-if="isEditMode" class="tags-container">
            <view class="tags-list">
              <view v-for="(tag, index) in form.tags" :key="index" class="tag-item">
                <text>{{ tag }}</text>
                <text class="tag-remove" @tap="removeTag(index)">×</text>
              </view>
            </view>
            <view class="tag-input-wrapper">
              <input
                v-model="newTag"
                class="tag-input"
                placeholder="添加标签"
                @confirm="addTag"
              />
              <view class="add-tag-btn" @tap="addTag">
                <text>添加</text>
              </view>
            </view>
          </view>
          <view v-else class="tags-list">
            <text v-for="(tag, index) in prompt?.tags" :key="index" class="tag-item">
              {{ tag }}
            </text>
            <text v-if="!prompt?.tags || prompt.tags.length === 0">无</text>
          </view>
        </view>

        <view v-if="prompt?.rating && prompt.rating > 0" class="form-item">
          <text class="form-label">评分</text>
          <view class="rating-display">
            <text v-for="i in 5" :key="i" class="star" :class="{ active: i <= (prompt?.rating || 0) }">★</text>
            <text v-if="prompt?.rating_reason" class="rating-reason">{{ prompt.rating_reason }}</text>
          </view>
        </view>

        <view class="form-item">
          <text class="form-label">创建时间</text>
          <text class="form-value time-text">{{ formatTime(prompt?.created_at) }}</text>
        </view>

        <view class="form-item">
          <text class="form-label">更新时间</text>
          <text class="form-value time-text">{{ formatTime(prompt?.updated_at) }}</text>
        </view>
      </view>

      <view class="card">
        <view class="card-header">
          <text class="card-title">历史记录</text>
          <text class="history-count">{{ historyList.length }} 条</text>
        </view>

        <view v-if="historyList.length > 0" class="history-list">
          <view
            v-for="(history, index) in historyList"
            :key="history.id"
            class="history-item"
            @tap="viewHistoryDetail(history)"
          >
            <view class="history-info">
              <text class="history-time">{{ formatTime(history.created_at) }}</text>
              <text class="history-summary">{{ history.change_summary }}</text>
            </view>
            <text class="history-arrow">›</text>
          </view>
        </view>
        <view v-else class="empty-history">
          <text>暂无历史记录</text>
        </view>
      </view>

      <view class="action-buttons">
        <view v-if="!isEditMode" class="btn-row">
          <view class="btn btn-secondary" @tap="toggleFavorite">
            <text>{{ getIsFavorite() ? '取消收藏' : '收藏' }}</text>
          </view>
          <view class="btn btn-primary" @tap="goToEdit">
            <text>编辑提示词</text>
          </view>
        </view>

        <view v-if="isEditMode" class="btn-row">
          <view class="btn btn-primary full-width" @tap="savePrompt">
            <text>保存修改</text>
          </view>
        </view>
      </view>
    </scroll-view>

    <view v-if="showCategoryModal" class="modal-overlay" @tap="showCategoryModal = false">
      <view class="modal-content" @tap.stop>
        <view class="modal-header">
          <text class="modal-title">选择分类</text>
          <text class="modal-close" @tap="showCategoryModal = false">×</text>
        </view>
        <scroll-view class="modal-scroll" scroll-y>
          <view
            v-for="cat in categories"
            :key="cat.id"
            class="category-option"
            :class="{ selected: form.category_id === cat.id }"
            @tap="selectCategory(cat)"
          >
            <view class="cat-dot" :style="{ backgroundColor: cat.color }"></view>
            <text>{{ cat.name }}</text>
          </view>
        </scroll-view>
      </view>
    </view>

    <view v-if="showHistoryModal" class="modal-overlay" @tap="showHistoryModal = false">
      <view class="modal-content history-modal" @tap.stop>
        <view class="modal-header">
          <text class="modal-title">历史版本详情</text>
          <text class="modal-close" @tap="showHistoryModal = false">×</text>
        </view>
        <scroll-view class="modal-scroll" scroll-y>
          <view class="history-detail">
            <view class="detail-item">
              <text class="detail-label">时间</text>
              <text class="detail-value">{{ formatTime(selectedHistory?.created_at) }}</text>
            </view>
            <view class="detail-item">
              <text class="detail-label">标题</text>
              <text class="detail-value">{{ selectedHistory?.title }}</text>
            </view>
            <view class="detail-item">
              <text class="detail-label">内容</text>
              <text class="detail-value content-history">{{ selectedHistory?.content }}</text>
            </view>
            <view v-if="selectedHistory?.tags?.length > 0" class="detail-item">
              <text class="detail-label">标签</text>
              <view class="tags-list">
                <text v-for="(tag, index) in selectedHistory.tags" :key="index" class="tag-item">
                  {{ tag }}
                </text>
              </view>
            </view>
          </view>
        </scroll-view>
      </view>
    </view>

    <view v-if="showDeleteConfirm" class="modal-overlay" @tap="showDeleteConfirm = false">
      <view class="confirm-modal" @tap.stop>
        <view class="confirm-header">
          <text class="confirm-icon">⚠️</text>
          <text class="confirm-title">确认删除</text>
        </view>
        <text class="confirm-text">确定要删除这个提示词吗？此操作不可恢复。</text>
        <view class="confirm-buttons">
          <view class="confirm-btn cancel-btn" @tap="showDeleteConfirm = false">取消</view>
          <view class="confirm-btn delete-btn" @tap="deletePrompt">删除</view>
        </view>
      </view>
    </view>
  </view>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { usePromptStore } from '@/stores/prompt'
import { useCategoryStore } from '@/stores/category'
import type { Prompt, Category } from '@/types'

// PC端组件导入
import PcPromptDetail from '@/components/pc/PcPromptDetail.vue'
import PcHeader from '@/components/pc/PcHeader.vue'
import PcFooter from '@/components/pc/PcFooter.vue'
import { isPC as checkPC, onResize } from '@/utils/device'

const promptStore = usePromptStore()
const categoryStore = useCategoryStore()

const isPC = ref(false)
const statusBarHeight = ref(44)
const prompt = ref<Prompt | null>(null)
const historyList = ref<any[]>([])
const categories = ref<Category[]>([])
const isEditMode = ref(false)
const showCategoryModal = ref(false)
const showHistoryModal = ref(false)
const showDeleteConfirm = ref(false)
const selectedHistory = ref<any | null>(null)

const form = ref({
  title: '',
  content: '',
  category_id: '',
  tags: [] as string[],
})

const newTag = ref('')

const selectedCategoryName = computed(() => {
  const category = categories.value.find(c => c.id === form.value.category_id)
  return category?.name || '请选择分类'
})

onMounted(() => {
  isPC.value = checkPC()
  
  const sysInfo = uni.getSystemInfoSync()
  statusBarHeight.value = sysInfo.statusBarHeight || 44
  
  const cleanup = onResize((deviceType) => {
    isPC.value = deviceType === 'pc'
  })
  
  onUnmounted(() => {
    cleanup()
  })
  
  loadData()
})

async function loadData() {
  try {
    const pages = getCurrentPages()
    const currentPage = pages[pages.length - 1]
    const options = (currentPage as any)?.options || {}
    const promptId = options.id

    if (promptId) {
      prompt.value = await promptStore.getPrompt(promptId)
      if (prompt.value) {
        form.value = {
          title: prompt.value.title,
          content: prompt.value.content,
          category_id: prompt.value.category_id,
          tags: [...(prompt.value.tags || [])],
        }
        historyList.value = await promptStore.getPromptHistory(promptId)
      }
    }

    await categoryStore.loadCategories()
    categories.value = categoryStore.categories
  } catch (error) {
    console.error('Failed to load data:', error)
    uni.showToast({ title: '加载失败', icon: 'none' })
  }
}

function getCategoryColor(): string {
  if (!prompt.value?.category_id) return '#5DC994'
  const category = categoryStore.getCategoryById(prompt.value.category_id)
  return category?.color || '#5DC994'
}

function getCategoryName(): string {
  if (!prompt.value?.category_id) return '未分类'
  const category = categoryStore.getCategoryById(prompt.value.category_id)
  return category?.name || '未分类'
}

function getIsFavorite(): boolean {
  if (!prompt.value) return false
  if (typeof prompt.value.is_favorite === 'number') {
    return prompt.value.is_favorite === 1
  }
  return prompt.value.is_favorite === true
}

function toggleEditMode() {
  if (isEditMode.value) {
    if (prompt.value) {
      form.value = {
        title: prompt.value.title,
        content: prompt.value.content,
        category_id: prompt.value.category_id,
        tags: [...(prompt.value.tags || [])],
      }
    }
  }
  isEditMode.value = !isEditMode.value
}

function goToEdit() {
  isEditMode.value = true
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

  try {
    const pages = getCurrentPages()
    const currentPage = pages[pages.length - 1]
    const options = (currentPage as any)?.options || {}
    const promptId = options.id

    await promptStore.editPrompt(promptId, form.value)

    uni.showToast({ title: '保存成功', icon: 'success' })
    isEditMode.value = false
    await loadData()
  } catch (error) {
    uni.showToast({ title: '保存失败', icon: 'none' })
  }
}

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

async function toggleFavorite() {
  if (!prompt.value) return
  try {
    await promptStore.toggleFavorite(prompt.value.id)
    await loadData()
    uni.showToast({
      title: getIsFavorite() ? '已取消收藏' : '已收藏',
      icon: 'success',
    })
  } catch (error) {
    uni.showToast({ title: '操作失败', icon: 'none' })
  }
}

function copyContent() {
  if (!prompt.value?.content) return
  uni.setClipboardData({
    data: prompt.value.content,
    success: () => {
      uni.showToast({ title: '已复制', icon: 'success' })
    },
  })
}

function viewHistoryDetail(history: any) {
  selectedHistory.value = history
  showHistoryModal.value = true
}

function formatTime(timestamp: number | string | undefined): string {
  if (!timestamp) return '无'
  const date = new Date(typeof timestamp === 'string' ? timestamp : timestamp)
  return date.toLocaleString('zh-CN')
}

async function deletePrompt() {
  if (!prompt.value) {
    uni.showToast({ title: '无法删除', icon: 'none' })
    return
  }

  try {
    await promptStore.removePrompt(prompt.value.id)
    uni.showToast({ title: '删除成功', icon: 'success' })
    setTimeout(() => {
      uni.navigateBack()
    }, 1500)
  } catch (error) {
    console.error('删除失败:', error)
    uni.showToast({ title: '删除失败', icon: 'none' })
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
}

.navbar {
  background: var(--seed-surface, #FFFFFF);
  border-bottom: 1px solid var(--seed-border, #E3EBE6);
}

.nav-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 44px;
  padding: 0 16px;
}

.nav-back {
  font-size: 24px;
  color: var(--seed-fg, #1A1E1C);
}

.nav-right {
  display: flex;
  gap: 16px;
  align-items: center;
}

.nav-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.nav-action {
  font-size: 14px;
  color: var(--seed-primary, #5DC994);
}

.nav-delete {
  font-size: 14px;
  color: #FF6B6B;
}

.content {
  padding: 16px;
}

.card {
  background: var(--seed-surface, #FFFFFF);
  border-radius: 12px;
  padding: 16px;
  margin-bottom: 16px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.card-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.history-count {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.form-item {
  margin-bottom: 16px;
}

.form-label {
  display: block;
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
  margin-bottom: 8px;
}

.form-value {
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.form-input {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid var(--seed-border, #E3EBE6);
  border-radius: 8px;
  font-size: 14px;
  background: var(--seed-bg, #F4F7F5);
}

.form-textarea {
  width: 100%;
  min-height: 150px;
  padding: 10px 12px;
  border: 1px solid var(--seed-border, #E3EBE6);
  border-radius: 8px;
  font-size: 14px;
  background: var(--seed-bg, #F4F7F5);
  resize: vertical;
}

.category-selector {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  border: 1px solid var(--seed-border, #E3EBE6);
  border-radius: 8px;
  background: var(--seed-bg, #F4F7F5);
}

.category-tag {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 16px;
  color: white;
  font-size: 12px;
}

.content-box {
  background: var(--seed-bg, #F4F7F5);
  border-radius: 8px;
  padding: 12px;
}

.content-text {
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
  line-height: 1.6;
  white-space: pre-wrap;
}

.copy-btn {
  margin-top: 12px;
  padding: 8px 16px;
  background: var(--seed-primary, #5DC994);
  border-radius: 6px;
  text-align: center;
  color: white;
  font-size: 12px;
}

.tags-container {
  background: var(--seed-bg, #F4F7F5);
  border-radius: 8px;
  padding: 8px;
}

.tags-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.tag-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 12px;
  background: var(--seed-primary-light, rgba(93, 201, 148, 0.2));
  color: var(--seed-primary, #5DC994);
  border-radius: 16px;
  font-size: 12px;
}

.tag-remove {
  font-size: 16px;
  line-height: 1;
}

.tag-input-wrapper {
  margin-top: 8px;
  display: flex;
  gap: 8px;
  align-items: center;
}

.tag-input {
  flex: 1;
  padding: 6px 8px;
  border: 1px solid var(--seed-border, #E3EBE6);
  border-radius: 4px;
  font-size: 12px;
}

.add-tag-btn {
  padding: 6px 16px;
  background: var(--seed-primary, #5DC994);
  color: white;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 500;
}

.rating-display {
  display: flex;
  align-items: center;
  gap: 4px;
}

.star {
  font-size: 20px;
  color: var(--seed-border, #E3EBE6);
}

.star.active {
  color: #F4C94A;
}

.rating-reason {
  margin-left: 12px;
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.time-text {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.history-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.history-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px;
  background: var(--seed-bg, #F4F7F5);
  border-radius: 8px;
}

.history-info {
  flex: 1;
}

.history-time {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.history-summary {
  display: block;
  margin-top: 4px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.history-arrow {
  font-size: 20px;
  color: var(--seed-muted, #6B7A72);
}

.empty-history {
  text-align: center;
  padding: 24px;
  color: var(--seed-muted, #6B7A72);
  font-size: 14px;
}

.action-buttons {
  margin-top: 24px;
}

.btn-row {
  display: flex;
  gap: 12px;
}

.btn {
  flex: 1;
  padding: 14px 20px;
  border-radius: 10px;
  text-align: center;
  font-size: 14px;
  font-weight: 500;
}

.btn-primary {
  background: var(--seed-primary, #5DC994);
  color: white;
}

.btn-secondary {
  background: var(--seed-bg, #F4F7F5);
  color: var(--seed-fg, #1A1E1C);
}

.full-width {
  flex: none;
  width: 100%;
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

.history-modal {
  max-height: 80vh;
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

.category-option {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 20px;
}

.category-option.selected {
  background: var(--seed-bg, #F4F7F5);
}

.cat-dot {
  width: 12px;
  height: 12px;
  border-radius: 50%;
}

.history-detail {
  padding: 16px 20px;
}

.detail-item {
  margin-bottom: 16px;
}

.detail-label {
  display: block;
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  margin-bottom: 4px;
}

.detail-value {
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.content-history {
  white-space: pre-wrap;
  line-height: 1.6;
}

.confirm-modal {
  width: 100%;
  max-width: 320px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 20px;
  padding: 24px;
  margin: 20px;
}

.confirm-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  margin-bottom: 16px;
}

.confirm-icon {
  font-size: 40px;
  margin-bottom: 8px;
}

.confirm-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.confirm-text {
  font-size: 14px;
  color: var(--seed-muted, #6B7A72);
  text-align: center;
  line-height: 1.5;
  margin-bottom: 24px;
}

.confirm-buttons {
  display: flex;
  gap: 12px;
}

.confirm-btn {
  flex: 1;
  padding: 14px;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  text-align: center;
}

.cancel-btn {
  background: var(--seed-bg, #F4F7F5);
  color: var(--seed-fg, #1A1E1C);
}

.delete-btn {
  background: #FF6B6B;
  color: white;
}
</style>
