<template>
  <div class="popup-container">
    <header class="popup-header">
      <div class="logo-section">
        <Wand :size="24" class="logo-icon" />
        <h1 class="app-title">提示词管理器</h1>
      </div>
      <button class="settings-btn" @click="openOptions">
        <Settings :size="18" />
      </button>
    </header>

    <SearchBar
      v-model="searchQuery"
      placeholder="搜索提示词..."
    />

    <div class="filter-section">
      <CategoryFilter
        :categories="categories"
        :selectedCategoryId="selectedCategoryId"
        :prompts="promptsStore.prompts"
        :showFavoritesOnly="showFavoritesOnly"
        @update:selectedCategoryId="handleCategoryChange"
        @toggleFavorites="toggleFavorites"
      />
    </div>

    <div class="prompts-list" ref="promptsListRef">
      <div v-if="isLoading" class="loading-state">
        <Loader2 :size="24" class="loading-icon" />
        <span>加载中...</span>
      </div>
      <div v-else-if="filteredPrompts.length === 0" class="empty-state">
        <FileText :size="48" class="empty-icon" />
        <p>暂无提示词</p>
        <button class="add-prompt-btn" @click="openAddModal">
          <Plus :size="16" />
          <span>添加第一个提示词</span>
        </button>
      </div>
      <template v-else>
        <PromptCard
          v-for="prompt in filteredPrompts"
          :key="prompt.id"
          :prompt="prompt"
          :category="getCategoryById(prompt.category_id)"
          @edit="openEditModal"
          @delete="handleDelete"
          @copy="copyPrompt"
        />
        <div v-if="promptsStore.hasMore" class="loading-more">
          <Loader2 :size="16" class="loading-more-icon" />
          <span>加载更多...</span>
        </div>
      </template>
    </div>

    <div class="popup-footer">
      <button class="add-btn" @click="openAddModal">
        <Plus :size="20" />
        <span>添加提示词</span>
      </button>
    </div>

    <!-- 添加/编辑提示词弹窗 -->
    <Modal
      :visible="showFormModal"
      :title="editingPrompt ? '编辑提示词' : '添加提示词'"
      @close="closeFormModal"
    >
      <PromptForm
        :categories="categories"
        :prompt="editingPrompt"
        :enableRating="enableRating"
        :enablePolish="enablePolish"
        :isRating="isRating"
        :isPolishing="isPolishing"
        :ratingResult="ratingResult"
        :polishResult="polishResult"
        @save="handleSave"
        @cancel="closeFormModal"
        @rate="handleRate"
        @polish="handlePolish"
        @closeRating="ratingResult = null"
        @closePolish="polishResult = null"
      />
    </Modal>

    <!-- 删除确认弹窗 -->
    <Modal
      :visible="showDeleteConfirm"
      title="确认删除"
      @close="showDeleteConfirm = false"
    >
      <div class="delete-confirm">
        <AlertCircle :size="48" class="alert-icon" />
        <p>确定要删除这个提示词吗？</p>
        <p class="delete-hint">此操作不可恢复。</p>
        <div class="confirm-actions">
          <button class="confirm-btn cancel" @click="showDeleteConfirm = false">取消</button>
          <button class="confirm-btn delete" @click="confirmDelete">删除</button>
        </div>
      </div>
    </Modal>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, nextTick } from 'vue'
import { Wand, Settings, Loader2, FileText, Plus, AlertCircle } from 'lucide-vue-next'
import type { Prompt, Category, RatingResult, PolishResult } from '@/types'
import { usePromptsStore } from '@/stores/prompts'
import { useCategoriesStore } from '@/stores/categories'
import { useSettingsStore } from '@/stores/settings'
import { ratePrompt, polishPrompt } from '@/utils/ai-api'
import SearchBar from '@/components/SearchBar.vue'
import CategoryFilter from '@/components/CategoryFilter.vue'
import PromptCard from '@/components/PromptCard.vue'
import PromptForm from '@/components/PromptForm.vue'
import Modal from '@/components/Modal.vue'

const promptsStore = usePromptsStore()
const categoriesStore = useCategoriesStore()
const settingsStore = useSettingsStore()

const searchQuery = ref('')
const selectedCategoryId = ref<string | null>(null)
const showFavoritesOnly = ref(false)

const showFormModal = ref(false)
const showDeleteConfirm = ref(false)
const editingPrompt = ref<Prompt | null>(null)
const deletingPromptId = ref<string | null>(null)

const categories = ref<Category[]>([])
const isLoading = ref(false)
const filteredPrompts = ref<Prompt[]>([])
const promptsListRef = ref<HTMLDivElement | null>(null)

// 功能开关
const enableRating = ref(true)
const enablePolish = ref(true)

// AI 功能状态
const isRating = ref(false)
const isPolishing = ref(false)
const ratingResult = ref<RatingResult | null>(null)
const polishResult = ref<PolishResult | null>(null)

watch([searchQuery, selectedCategoryId, showFavoritesOnly], async () => {
  promptsStore.setSearchQuery(searchQuery.value)
  promptsStore.setSelectedCategory(selectedCategoryId.value)
  promptsStore.setShowFavoritesOnly(showFavoritesOnly.value)
})

watch(() => promptsStore.filteredPrompts, (newPrompts) => {
  filteredPrompts.value = newPrompts
})

function getCategoryById(categoryId: string): Category | undefined {
  return categories.value.find(c => c.id === categoryId)
}

function handleCategoryChange(categoryId: string | null) {
  selectedCategoryId.value = categoryId
}

function toggleFavorites() {
  showFavoritesOnly.value = !showFavoritesOnly.value
}

function openAddModal() {
  editingPrompt.value = null
  ratingResult.value = null
  polishResult.value = null
  showFormModal.value = true
}

function openEditModal(prompt: Prompt) {
  editingPrompt.value = prompt
  ratingResult.value = null
  polishResult.value = null
  showFormModal.value = true
}

function closeFormModal() {
  showFormModal.value = false
  editingPrompt.value = null
  ratingResult.value = null
  polishResult.value = null
}

function handleDelete(prompt: Prompt) {
  deletingPromptId.value = prompt.id
  showDeleteConfirm.value = true
}

async function confirmDelete() {
  if (deletingPromptId.value) {
    try {
      await promptsStore.deletePrompt(deletingPromptId.value)
      showDeleteConfirm.value = false
      deletingPromptId.value = null
    } catch (error) {
      console.error('删除失败:', error)
    }
  }
}

async function handleSave(data: { title: string; content: string; category_id: string; tags: string[] }) {
  try {
    if (editingPrompt.value) {
      await promptsStore.updatePrompt(editingPrompt.value.id, data)
    } else {
      await promptsStore.addPrompt(data)
    }
    closeFormModal()
  } catch (error) {
    console.error('保存失败:', error)
  }
}

async function copyPrompt(prompt: Prompt) {
  try {
    await navigator.clipboard.writeText(prompt.content)
    // 可以添加一个临时提示
  } catch (error) {
    console.error('复制失败:', error)
  }
}

async function handleRate(content: string) {
  isRating.value = true
  ratingResult.value = null
  try {
    ratingResult.value = await ratePrompt(content)
  } catch (error) {
    console.error('评分失败:', error)
  } finally {
    isRating.value = false
  }
}

async function handlePolish(content: string) {
  isPolishing.value = true
  polishResult.value = null
  try {
    polishResult.value = await polishPrompt(content)
  } catch (error) {
    console.error('润色失败:', error)
  } finally {
    isPolishing.value = false
  }
}

function handleApplyPolish(content: string) {
  // 这个功能由 PromptForm 组件处理
}

function openOptions() {
  chrome.runtime.openOptionsPage()
}

// 懒加载 - 滚动到底部加载更多
function handleScroll() {
  if (!promptsListRef.value) return
  
  const container = promptsListRef.value
  const scrollTop = container.scrollTop
  const scrollHeight = container.scrollHeight
  const clientHeight = container.clientHeight
  
  // 距离底部 50px 时触发加载更多
  if (scrollHeight - scrollTop - clientHeight < 50) {
    if (promptsStore.hasMore && !promptsStore.isLoadingMore) {
      promptsStore.loadMore()
    }
  }
}

// 重新加载时重置分页
watch([searchQuery, selectedCategoryId, showFavoritesOnly], async () => {
  promptsStore.setSearchQuery(searchQuery.value)
  promptsStore.setSelectedCategory(selectedCategoryId.value)
  promptsStore.setShowFavoritesOnly(showFavoritesOnly.value)
  // 筛选条件变化时重新加载第一页
  nextTick(() => {
    promptsStore.loadPrompts(true)
  })
})

async function loadData() {
  isLoading.value = true
  try {
    // 加载设置
    await settingsStore.loadSettings()
    enableRating.value = settingsStore.settings.enableRating
    enablePolish.value = settingsStore.settings.enablePolish

    // 加载数据
    await Promise.all([
      promptsStore.loadPrompts(),
      categoriesStore.loadCategories()
    ])
    categories.value = categoriesStore.sortedCategories
  } catch (error) {
    console.error('加载数据失败:', error)
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  loadData()
  
  // 添加滚动监听实现懒加载
  nextTick(() => {
    if (promptsListRef.value) {
      promptsListRef.value.addEventListener('scroll', handleScroll)
    }
  })
  
  // 监听存储变化，当在其他页面（如设置页面）导入/修改数据时自动刷新
  chrome.storage.onChanged.addListener((changes, areaName) => {
    if (areaName === 'local' && changes.prompt_manager_prompts) {
      // 提示词数据已变化，重新加载
      promptsStore.loadPrompts(true)
    }
  })
})
</script>

<style scoped>
.popup-container {
  width: 420px;
  max-height: 600px;
  display: flex;
  flex-direction: column;
  background: #F4F7F5;
}

.popup-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px;
  background: #FFFFFF;
  border-bottom: 1px solid #E3EBE6;
}

.logo-section {
  display: flex;
  align-items: center;
  gap: 8px;
}

.logo-icon {
  color: #5DC994;
}

.app-title {
  font-size: 16px;
  font-weight: 700;
  color: #1A1E1C;
  margin: 0;
}

.settings-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border: none;
  background: #F4F7F5;
  border-radius: 8px;
  color: #6B7A72;
  cursor: pointer;
  transition: background-color 0.2s;
}

.settings-btn:hover {
  background: #E3EBE6;
}

.filter-section {
  padding: 12px 16px;
  background: #FFFFFF;
  border-bottom: 1px solid #E3EBE6;
}

.prompts-list {
  flex: 1;
  overflow-y: auto;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.loading-state,
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 40px 20px;
}

.loading-icon {
  color: #5DC994;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.empty-icon {
  color: #E3EBE6;
  margin-bottom: 12px;
}

.empty-state p {
  color: #6B7A72;
  margin: 0 0 16px 0;
}

.add-prompt-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 10px 20px;
  background: #5DC994;
  color: white;
  border: none;
  border-radius: 20px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.loading-more {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px;
  color: #6B7A72;
  font-size: 13px;
}

.loading-more-icon {
  color: #5DC994;
  animation: spin 1s linear infinite;
}

.popup-footer {
  padding: 12px 16px;
  background: #FFFFFF;
  border-top: 1px solid #E3EBE6;
}

.add-btn {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 14px;
  background: #5DC994;
  color: white;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.2s;
}

.add-btn:hover {
  opacity: 0.9;
}

.delete-confirm {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.alert-icon {
  color: #F4C94A;
  margin-bottom: 16px;
}

.delete-confirm p {
  color: #1A1E1C;
  margin: 0 0 8px 0;
  font-size: 15px;
}

.delete-hint {
  color: #6B7A72 !important;
  font-size: 13px !important;
}

.confirm-actions {
  display: flex;
  gap: 12px;
  margin-top: 20px;
  width: 100%;
}

.confirm-btn {
  flex: 1;
  padding: 12px;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.confirm-btn.cancel {
  background: #F4F7F5;
  color: #1A1E1C;
}

.confirm-btn.delete {
  background: #EF4444;
  color: white;
}
</style>
