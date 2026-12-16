<template>
  <div class="pc-category-container">
    <div class="page-header">
      <h1 class="page-title">分类管理</h1>
      <p class="page-subtitle">管理和组织您的提示词分类</p>
    </div>

    <div class="stats-section">
      <div class="stat-card">
        <text class="stat-icon">📁</text>
        <div class="stat-info">
          <text class="stat-value">{{ categories.length }}</text>
          <text class="stat-label">分类总数</text>
        </div>
      </div>
      <div class="stat-card">
        <text class="stat-icon">📝</text>
        <div class="stat-info">
          <text class="stat-value">{{ totalPromptCount }}</text>
          <text class="stat-label">提示词总数</text>
        </div>
      </div>
    </div>

    <div class="action-bar">
      <button class="add-btn" @click="showAddModal = true">
        <text class="btn-icon">+</text>
        <text class="btn-text">添加分类</text>
      </button>
    </div>

    <div class="category-grid">
      <div 
        v-for="cat in categories" 
        :key="cat.id"
        class="category-card"
        :style="{ '--cat-color': cat.color }"
      >
        <div class="card-header">
          <div class="color-indicator" :style="{ background: cat.color }"></div>
          <text class="cat-name">{{ cat.name }}</text>
        </div>
        <div class="card-body">
          <text class="prompt-count">{{ cat.prompt_count || 0 }} 个提示词</text>
        </div>
        <div class="card-footer">
          <button class="action-btn edit" @click="editCategory(cat)">
            <text>✏️ 编辑</text>
          </button>
          <button v-if="false" class="action-btn delete" @click="deleteCategoryAction(cat.id)">
            <text>🗑️ 删除</text>
          </button>
          <button class="action-btn view" @click="goToCategoryList(cat)">
            <text>👀 查看</text>
          </button>
        </div>
      </div>
    </div>

    <view v-if="categories.length === 0" class="empty-state">
      <text class="empty-icon">📁</text>
      <text class="empty-text">暂无分类，快去添加吧</text>
      <button class="empty-btn" @click="showAddModal = true">添加分类</button>
    </view>

    <div v-if="showAddModal" class="modal-overlay" @click="closeModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <text class="modal-title">{{ editingCategory ? '编辑分类' : '新建分类' }}</text>
          <button class="modal-close" @click="closeModal">×</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <text class="form-label">分类名称</text>
            <input 
              class="form-input" 
              type="text" 
              placeholder="请输入分类名称"
              v-model="form.name"
            />
          </div>
          <div class="form-group">
            <text class="form-label">分类颜色</text>
            <div class="color-picker">
              <view 
                v-for="color in colorOptions" 
                :key="color"
                class="color-item"
                :class="{ selected: form.color === color }"
                :style="{ background: color }"
                @click="form.color = color"
              ></view>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="modal-btn cancel-btn" @click="closeModal">取消</button>
          <button class="modal-btn confirm-btn" @click="saveCategory">保存</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { categoryApi } from '@/utils/api-client'
import type { Category } from '@/types'

interface CategoryWithCount extends Category {
  prompt_count?: number
}

const showAddModal = ref(false)
const editingCategory = ref<Category | null>(null)
const categories = ref<CategoryWithCount[]>([])

const form = ref({
  name: '',
  color: '#5DC994',
})

const colorOptions = [
  '#5DC994', '#7B9CF4', '#FF9A7B', '#F4C94A', '#C9A0F5', '#6EC6D8',
  '#FF6B8A', '#8B5CF6', '#EC4899', '#14B8A6', '#F59E0B', '#EF4444',
]

const totalPromptCount = computed(() => {
  return categories.value.reduce((sum, cat) => sum + (cat.prompt_count || 0), 0)
})

onMounted(async () => {
  await loadCategories()
})

async function loadCategories() {
  try {
    const data = await categoryApi.getAll()
    categories.value = data.map((cat: any) => ({
      id: cat.id,
      name: cat.name,
      color: cat.color || '#6B7280',
      sort_order: cat.sort_order || 0,
      prompt_count: cat.prompt_count || 0
    }))
  } catch (error) {
    console.error('获取分类失败:', error)
    uni.showToast({ title: '获取分类失败', icon: 'none' })
  }
}

function goToCategoryList(cat: CategoryWithCount) {
  uni.navigateTo({
    url: `/pages/list/list?category=${cat.id}&categoryName=${encodeURIComponent(cat.name)}`,
  })
}

function editCategory(cat: CategoryWithCount) {
  editingCategory.value = cat
  form.value = {
    name: cat.name,
    color: cat.color,
  }
  showAddModal.value = true
}

async function deleteCategoryAction(id: string) {
  uni.showModal({
    title: '确认删除',
    content: '删除分类后，该分类下的提示词将变为未分类状态，确定要删除吗？',
    success: async (res) => {
      if (res.confirm) {
        try {
          await categoryApi.delete(id)
          uni.showToast({ title: '删除成功', icon: 'success' })
          await loadCategories()
        } catch (error) {
          console.error('删除分类失败:', error)
          uni.showToast({ title: '删除失败', icon: 'none' })
        }
      }
    }
  })
}

function closeModal() {
  showAddModal.value = false
  editingCategory.value = null
  form.value = {
    name: '',
    color: '#5DC994',
  }
}

async function saveCategory() {
  if (!form.value.name.trim()) {
    uni.showToast({ title: '请输入分类名称', icon: 'none' })
    return
  }

  try {
    if (editingCategory.value) {
      await categoryApi.update(editingCategory.value.id, {
        name: form.value.name,
        color: form.value.color
      })
      uni.showToast({ title: '更新成功', icon: 'success' })
    } else {
      await categoryApi.create({
        name: form.value.name,
        color: form.value.color
      })
      uni.showToast({ title: '创建成功', icon: 'success' })
    }
    closeModal()
    await loadCategories()
  } catch (error) {
    console.error('保存分类失败:', error)
    uni.showToast({ title: '保存失败', icon: 'none' })
  }
}
</script>

<style lang="scss" scoped>
.pc-category-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 24px 24px 48px;
}

.page-header {
  margin-bottom: 32px;
}

.page-title {
  font-size: 32px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
  margin: 0 0 8px;
}

.page-subtitle {
  font-size: 14px;
  color: var(--pc-text-muted, #64748B);
  margin: 0;
}

.stats-section {
  display: flex;
  gap: 20px;
  margin-bottom: 24px;
}

.stat-card {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 24px;
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--pc-border-color, #E2E8F0);
  box-shadow: var(--pc-shadow-sm, 0 2px 8px -2px rgba(0, 0, 0, 0.04));
}

.stat-icon {
  font-size: 32px;
}

.stat-info {
  display: flex;
  flex-direction: column;
}

.stat-value {
  font-size: 28px;
  font-weight: 700;
  color: var(--pc-primary-color, #5DC994);
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.stat-label {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
  margin-top: 4px;
}

.action-bar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 24px;
}

.add-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 24px;
  background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
  border: none;
  border-radius: 12px;
  cursor: pointer;
  transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 2px 8px rgba(93, 201, 148, 0.25);

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(93, 201, 148, 0.4);
  }
}

.btn-icon {
  font-size: 18px;
  color: #FFFFFF;
}

.btn-text {
  font-size: 14px;
  font-weight: 600;
  color: #FFFFFF;
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
}

.category-card {
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 16px;
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  padding: 24px;
  transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.3s cubic-bezier(0.4, 0, 0.2, 1);

  &:hover {
    transform: translateY(-4px);
    box-shadow: var(--pc-shadow-md, 0 4px 16px -4px rgba(0, 0, 0, 0.06));
    border-color: var(--cat-color, #5DC994);
  }
}

.card-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.color-indicator {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  flex-shrink: 0;
}

.cat-name {
  font-size: 18px;
  font-weight: 700;
  color: var(--pc-text-primary, #1E293B);
}

.card-body {
  margin-bottom: 16px;
}

.prompt-count {
  font-size: 13px;
  color: var(--pc-text-muted, #64748B);
}

.card-footer {
  display: flex;
  gap: 8px;
}

.action-btn {
  flex: 1;
  padding: 8px 12px;
  border: none;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: transform 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;

  &.edit {
    background: rgba(93, 201, 148, 0.1);
    color: var(--pc-primary-color, #5DC994);

    &:hover {
      background: rgba(93, 201, 148, 0.2);
    }
  }

  &.delete {
    background: rgba(239, 68, 68, 0.1);
    color: #EF4444;

    &:hover {
      background: rgba(239, 68, 68, 0.2);
    }
  }

  &.view {
    background: rgba(99, 102, 241, 0.1);
    color: #6366F1;

    &:hover {
      background: rgba(99, 102, 241, 0.2);
    }
  }
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 80px 20px;
}

.empty-icon {
  font-size: 80px;
  margin-bottom: 20px;
}

.empty-text {
  font-size: 16px;
  color: var(--pc-text-muted, #64748B);
  margin-bottom: 24px;
}

.empty-btn {
  padding: 14px 32px;
  background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
  color: #fff;
  border: none;
  border-radius: 24px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1);

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(93, 201, 148, 0.3);
  }
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  width: 90%;
  max-width: 420px;
  background: var(--pc-bg-surface, #FFFFFF);
  border-radius: 20px;
  box-shadow: var(--pc-shadow-xl, 0 16px 48px -12px rgba(0, 0, 0, 0.12));
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20px 24px;
  border-bottom: 1px solid var(--pc-border-color, #E2E8F0);
}

.modal-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
}

.modal-close {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: none;
  background: transparent;
  font-size: 28px;
  color: var(--pc-text-muted, #94A3B8);
  cursor: pointer;
  border-radius: 8px;
  transition: transform 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;

  &:hover {
    background: var(--pc-bg-hover, #F1F5F9);
  }
}

.modal-body {
  padding: 24px;
}

.form-group {
  margin-bottom: 24px;
}

.form-label {
  font-size: 14px;
  font-weight: 600;
  color: var(--pc-text-primary, #1E293B);
  margin-bottom: 8px;
  display: block;
}

.form-input {
  width: 100%;
  padding: 14px 16px;
  background: var(--pc-bg-primary, #F8FAFC);
  border: 1.5px solid var(--pc-border-color, #E2E8F0);
  border-radius: 12px;
  font-size: 14px;
  color: var(--pc-text-primary, #1E293B);
  box-sizing: border-box;

  &:focus {
    border-color: var(--pc-primary-color, #5DC994);
  }
}

.color-picker {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.color-item {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  cursor: pointer;
  transition: transform 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;

  &:hover {
    transform: scale(1.1);
  }

  &.selected {
    box-shadow: 0 0 0 3px var(--pc-primary-color, #5DC994), 0 0 0 4px rgba(93, 201, 148, 0.2);
  }
}

.modal-footer {
  display: flex;
  gap: 12px;
  padding: 20px 24px;
  border-top: 1px solid var(--pc-border-color, #E2E8F0);
}

.modal-btn {
  flex: 1;
  padding: 14px;
  border-radius: 12px;
  text-align: center;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: transform 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
  border: none;
}

.cancel-btn {
  background: var(--pc-bg-hover, #F1F5F9);
  color: var(--pc-text-muted, #64748B);

  &:hover {
    background: var(--pc-bg-active, #E2E8F0);
  }
}

.confirm-btn {
  background: linear-gradient(135deg, var(--pc-primary-color, #5DC994), #4BB884);
  color: #fff;

  &:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(93, 201, 148, 0.3);
  }
}
</style>