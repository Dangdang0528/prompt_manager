import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { Category } from '@/types'
import { apiClient } from '@/api'
import { getCategories as getStoredCategories, saveCategories } from '@/utils/storage'

export const useCategoriesStore = defineStore('categories', () => {
  const categories = ref<Category[]>([])
  const isLoading = ref(false)

  const sortedCategories = computed(() => {
    return [...categories.value].sort((a, b) => (a.sort_order || 0) - (b.sort_order || 0))
  })

  async function loadCategories() {
    isLoading.value = true
    try {
      const data = await apiClient.getCategories()
      categories.value = data
      await saveCategories(data)
    } catch (error) {
      categories.value = await getStoredCategories()
    } finally {
      isLoading.value = false
    }
  }

  async function addCategory(data: { name: string; color?: string }) {
    try {
      const result = await apiClient.createCategory(data)
      categories.value.push(result)
      await saveCategories(categories.value)
      return result
    } catch (error) {
      throw error
    }
  }

  async function updateCategory(id: string, data: { name?: string; color?: string }) {
    try {
      const updated = await apiClient.updateCategory(id, data)
      const index = categories.value.findIndex(c => c.id === id)
      if (index !== -1) {
        categories.value[index] = { ...categories.value[index], ...updated }
        await saveCategories(categories.value)
      }
      return updated
    } catch (error) {
      throw error
    }
  }

  async function deleteCategory(id: string) {
    try {
      await apiClient.deleteCategory(id)
      categories.value = categories.value.filter(c => c.id !== id)
      await saveCategories(categories.value)
    } catch (error) {
      throw error
    }
  }

  function getCategoryById(id: string): Category | undefined {
    return categories.value.find(c => c.id === id)
  }

  return {
    categories,
    isLoading,
    sortedCategories,
    loadCategories,
    addCategory,
    updateCategory,
    deleteCategory,
    getCategoryById
  }
})