import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { Category } from '@/types'
import { categoryApi } from '@/utils/api-client'

export const useCategoryStore = defineStore('category', () => {
  const categories = ref<Category[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  async function loadCategories() {
    isLoading.value = true
    error.value = null
    try {
      categories.value = await categoryApi.getAll()
    } catch (err) {
      console.error('Failed to load categories:', err)
      error.value = (err as Error).message
      categories.value = []
    } finally {
      isLoading.value = false
    }
  }

  async function createCategory(data: { name: string; color?: string; sort_order?: number }): Promise<string> {
    isLoading.value = true
    error.value = null
    try {
      await categoryApi.create(data)
      await loadCategories()
      return '创建成功'
    } catch (err) {
      console.error('Failed to create category:', err)
      error.value = (err as Error).message
      throw err
    } finally {
      isLoading.value = false
    }
  }

  async function updateCategory(id: string, data: Partial<{ name: string; color: string; sort_order: number }>) {
    isLoading.value = true
    error.value = null
    try {
      await categoryApi.update(id, data)
      await loadCategories()
    } catch (err) {
      console.error('Failed to update category:', err)
      error.value = (err as Error).message
      throw err
    } finally {
      isLoading.value = false
    }
  }

  async function deleteCategory(id: string) {
    isLoading.value = true
    error.value = null
    try {
      await categoryApi.delete(id)
      await loadCategories()
    } catch (err) {
      console.error('Failed to delete category:', err)
      error.value = (err as Error).message
      throw err
    } finally {
      isLoading.value = false
    }
  }

  function getCategoryById(id: string): Category | undefined {
    return categories.value.find(c => c.id === id)
  }

  return {
    categories,
    isLoading,
    error,
    loadCategories,
    createCategory,
    updateCategory,
    deleteCategory,
    getCategoryById,
  }
})
