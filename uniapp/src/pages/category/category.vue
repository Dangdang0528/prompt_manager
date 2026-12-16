<template>
  <view class="page-container">
    <view v-if="!isPC" class="mobile-content">
      <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
        <view class="nav-left" @click="goBack">
          <text class="nav-icon">←</text>
        </view>
        <text class="nav-title">分类管理</text>
        <view class="nav-right" @click="showAddModal = true">
          <text class="nav-add">+ 添加</text>
        </view>
      </view>

      <scroll-view class="content" scroll-y>
        <view class="stats-card">
          <view class="stat-item">
            <text class="stat-value">{{ categories.length }}</text>
            <text class="stat-label">分类总数</text>
          </view>
          <view class="stat-divider"></view>
          <view class="stat-item">
            <text class="stat-value">{{ totalPromptCount }}</text>
            <text class="stat-label">提示词总数</text>
          </view>
        </view>

        <view class="list-header">
          <text class="list-title">所有分类</text>
          <text class="list-hint">点击编辑或查看</text>
        </view>

        <view class="category-list">
          <view 
            v-for="cat in categories" 
            :key="cat.id"
            class="category-item"
            @click="goToCategoryList(cat)"
          >
            <view class="cat-left">
              <view class="cat-dot" :style="{ background: cat.color }"></view>
              <text class="cat-name">{{ cat.name }}</text>
              <text class="cat-count">{{ cat.prompt_count || 0 }} 个提示词</text>
            </view>
            <view class="cat-right">
              <view class="cat-action" @click.stop="editCategory(cat)">
                <text class="action-icon">✏️</text>
              </view>
              <view v-if="false" class="cat-action" @click.stop="deleteCategoryAction(cat.id)">
                <text class="action-icon">🗑️</text>
              </view>
              <text class="cat-arrow">›</text>
            </view>
          </view>
        </view>

        <view v-if="categories.length === 0" class="empty-state">
          <text class="empty-icon">📁</text>
          <text class="empty-text">暂无分类，快去添加吧</text>
          <view class="empty-btn" @click="showAddModal = true">添加分类</view>
        </view>
      </scroll-view>

      <view v-if="showAddModal" class="modal-overlay" @click="closeModal">
        <view class="modal-content" @click.stop>
          <view class="modal-header">
            <text class="modal-title">{{ editingCategory ? '编辑分类' : '新建分类' }}</text>
            <text class="modal-close" @click="closeModal">×</text>
          </view>
          <view class="modal-body">
            <view class="form-group">
              <text class="form-label">分类名称</text>
              <input 
                class="form-input" 
                type="text" 
                placeholder="请输入分类名称"
                v-model="form.name"
              />
            </view>
            <view class="form-group">
              <text class="form-label">分类颜色</text>
              <view class="color-picker">
                <view 
                  v-for="color in colorOptions" 
                  :key="color"
                  class="color-item"
                  :class="{ selected: form.color === color }"
                  :style="{ background: color }"
                  @click="form.color = color"
                ></view>
              </view>
            </view>
          </view>
          <view class="modal-footer">
            <view class="modal-btn cancel-btn" @click="closeModal">取消</view>
            <view class="modal-btn confirm-btn" @click="saveCategory">保存</view>
          </view>
        </view>
      </view>
    </view>

    <view v-else class="pc-content">
      <PcHeader />
      <PcCategory />
      <PcFooter />
    </view>
  </view>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { categoryApi } from '@/utils/api-client'
import type { Category } from '@/types'
import { isPC as checkPC } from '@/utils/device'
import PcCategory from '@/components/pc/PcCategory.vue'
import PcHeader from '@/components/pc/PcHeader.vue'
import PcFooter from '@/components/pc/PcFooter.vue'

interface CategoryWithCount extends Category {
  prompt_count?: number
}

const isPC = ref(false)
const statusBarHeight = ref(14)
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
      color: cat.color || '#6B7280',
      sort_order: cat.sort_order || 0,
      prompt_count: cat.prompt_count || 0
    }))
    console.log('从 API 获取分类:', categories.value)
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

function goBack() {
  uni.navigateBack()
}
</script>

<style lang="scss" scoped>
.page-container {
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

.nav-left {
  justify-content: flex-start;
}

.nav-right {
  justify-content: flex-end;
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

.nav-add {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-primary, #5DC994);
}

.content {
  flex: 1;
  width: 100%;
  box-sizing: border-box;
  padding: 16px 24px;
  padding-bottom: 32px;
}

.stats-card {
  display: flex;
  align-items: center;
  justify-content: space-around;
  padding: 20px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 16px;
  border: 1px solid var(--seed-border, #E3EBE6);
  margin-bottom: 20px;
}

.stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.stat-value {
  font-size: 28px;
  font-weight: 700;
  color: var(--seed-primary, #5DC994);
  font-family: 'SF Mono', ui-monospace, Menlo, monospace;
}

.stat-label {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
  margin-top: 4px;
}

.stat-divider {
  width: 1px;
  height: 40px;
  background: var(--seed-border, #E3EBE6);
}

.list-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.list-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.list-hint {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.category-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.category-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 12px;
  border: 1px solid var(--seed-border, #E3EBE6);
}

.cat-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cat-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
}

.cat-name {
  font-size: 15px;
  font-weight: 600;
  color: var(--seed-fg, #1A1E1C);
}

.cat-count {
  font-size: 12px;
  color: var(--seed-muted, #6B7A72);
}

.cat-right {
  display: flex;
  gap: 12px;
}

.cat-action {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  background: rgba(0, 0, 0, 0.05);
}

.action-icon {
  font-size: 16px;
}

.cat-arrow {
  font-size: 20px;
  color: var(--seed-muted, #6B7A72);
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
}

.empty-icon {
  font-size: 64px;
  margin-bottom: 16px;
}

.empty-text {
  font-size: 16px;
  color: var(--seed-muted, #6B7A72);
  margin-bottom: 24px;
}

.empty-btn {
  padding: 12px 32px;
  background: linear-gradient(135deg, var(--seed-primary, #5DC994), #3dba74);
  color: #fff;
  border-radius: 24px;
  font-size: 14px;
  font-weight: 600;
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
  max-width: 360px;
  background: var(--seed-surface, #FFFFFF);
  border-radius: 20px;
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

.modal-body {
  padding: 20px;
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
  background: var(--seed-bg, #F4F7F5);
  border: 1.5px solid var(--seed-border, #E3EBE6);
  border-radius: 12px;
  font-size: 14px;
  color: var(--seed-fg, #1A1E1C);
}

.color-picker {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.color-item {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  cursor: pointer;
}

.color-item.selected {
  box-shadow: 0 0 0 3px var(--seed-primary, #5DC994);
}

.modal-footer {
  display: flex;
  gap: 12px;
  padding: 16px 20px;
  border-top: 1px solid var(--seed-border, #E3EBE6);
}

.modal-btn {
  flex: 1;
  padding: 14px;
  border-radius: 12px;
  text-align: center;
  font-size: 14px;
  font-weight: 600;
}

.cancel-btn {
  background: var(--seed-bg, #F4F7F5);
  color: var(--seed-muted, #6B7A72);
}

.confirm-btn {
  background: linear-gradient(135deg, var(--seed-primary, #5DC994), #3dba74);
  color: #fff;
}
</style>
