import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { Prompt, Category } from '@/types'
import { promptApi } from '@/utils/api-client'

export const usePromptStore = defineStore('prompt', () => {
  const prompts = ref<Prompt[]>([])
  const categories = ref<Category[]>([])
  const selectedCategoryId = ref<string>('all')
  const searchQuery = ref('')
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  const filteredPrompts = computed(() => {
    let result = prompts.value

    if (selectedCategoryId.value && selectedCategoryId.value !== 'all') {
      result = result.filter(p => p.category_id === selectedCategoryId.value)
    }

    if (searchQuery.value.trim()) {
      const query = searchQuery.value.toLowerCase()
      result = result.filter(p =>
        p.title.toLowerCase().includes(query) ||
        p.content.toLowerCase().includes(query) ||
        p.tags.some(tag => tag.toLowerCase().includes(query))
      )
    }

    return result.sort((a, b) => {
      const timeA = typeof a.updated_at === 'string' 
        ? new Date(a.updated_at).getTime() 
        : a.updated_at || 0
      const timeB = typeof b.updated_at === 'string' 
        ? new Date(b.updated_at).getTime() 
        : b.updated_at || 0
      return timeB - timeA
    })
  })

  const favoritePrompts = computed(() => {
    return prompts.value.filter(p => {
      if (typeof p.is_favorite === 'number') {
        return p.is_favorite === 1
      }
      return p.is_favorite === true
    })
  })

  async function loadPrompts() {
    isLoading.value = true
    error.value = null
    try {
      const data = await promptApi.getAll()
      prompts.value = data
    } catch (err) {
      console.error('Failed to load prompts:', err)
      error.value = (err as Error).message
      prompts.value = []
    } finally {
      isLoading.value = false
    }
  }

  async function loadCategories(catList: Category[]) {
    categories.value = catList
  }

  async function createPrompt(promptData: {
    title: string
    content: string
    category_id: string
    tags: string[]
    is_favorite?: boolean
    rating?: number
    rating_reason?: string
  }): Promise<string> {
    isLoading.value = true
    error.value = null
    try {
      const result = await promptApi.create(promptData)
      await loadPrompts()
      return result.id
    } catch (err) {
      console.error('Failed to create prompt:', err)
      error.value = (err as Error).message
      throw err
    } finally {
      isLoading.value = false
    }
  }

  async function editPrompt(id: string, updates: Partial<Prompt>) {
    isLoading.value = true
    error.value = null
    try {
      await promptApi.update(id, updates)
      await loadPrompts()
    } catch (err) {
      console.error('Failed to update prompt:', err)
      error.value = (err as Error).message
      throw err
    } finally {
      isLoading.value = false
    }
  }

  async function removePrompt(id: string) {
    isLoading.value = true
    error.value = null
    try {
      await promptApi.delete(id)
      await loadPrompts()
    } catch (err) {
      console.error('Failed to delete prompt:', err)
      error.value = (err as Error).message
      throw err
    } finally {
      isLoading.value = false
    }
  }

  async function toggleFavorite(id: string) {
    try {
      const prompt = prompts.value.find(p => p.id === id)
      if (prompt) {
        const newValue = typeof prompt.is_favorite === 'number' 
          ? (prompt.is_favorite === 1 ? 0 : 1)
          : !prompt.is_favorite
        
        await promptApi.toggleFavorite(id)
        
        // 更新本地数据
        if (typeof prompt.is_favorite === 'number') {
          prompt.is_favorite = newValue as number
        } else {
          prompt.is_favorite = newValue as boolean
        }
      }
    } catch (err) {
      console.error('Failed to toggle favorite:', err)
      throw err
    }
  }

  async function getPrompt(id: string): Promise<Prompt | null> {
    try {
      const prompt = await promptApi.getById(id)
      return prompt
    } catch (err) {
      console.error('Failed to get prompt:', err)
      return null
    }
  }

  async function getPromptHistory(promptId: string) {
    try {
      return await promptApi.getHistory(promptId)
    } catch (err) {
      console.error('Failed to get prompt history:', err)
      throw err
    }
  }

  function setCategory(categoryId: string) {
    selectedCategoryId.value = categoryId
  }

  function setSearch(query: string) {
    searchQuery.value = query
  }

  return {
    prompts,
    categories,
    selectedCategoryId,
    searchQuery,
    isLoading,
    error,
    filteredPrompts,
    favoritePrompts,
    loadPrompts,
    loadCategories,
    createPrompt,
    editPrompt,
    removePrompt,
    toggleFavorite,
    getPrompt,
    getPromptHistory,
    setCategory,
    setSearch,
  }
})
