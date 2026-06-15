import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { Prompt } from '@/types'
import { apiClient } from '@/api'
import { getPrompts as getStoredPrompts, savePrompts } from '@/utils/storage'
import { useSettingsStore } from './settings'

export const usePromptsStore = defineStore('prompts', () => {
  const prompts = ref<Prompt[]>([])
  const isLoading = ref(false)
  const isLoadingMore = ref(false)
  const searchQuery = ref('')
  const selectedCategoryId = ref<string | null>(null)
  const showFavoritesOnly = ref(false)
  const settingsStore = useSettingsStore()
  
  // 分页相关状态
  const currentPage = ref(1)
  const pageSize = ref(40)
  const total = ref(0)
  const hasMore = computed(() => prompts.value.length < total.value)

  const filteredPrompts = computed(() => {
    let result = [...prompts.value]

    if (showFavoritesOnly.value) {
      result = result.filter(p => Boolean(p.is_favorite))
    }

    if (selectedCategoryId.value) {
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
      const timeA = typeof a.created_at === 'string' ? new Date(a.created_at).getTime() : a.created_at
      const timeB = typeof b.created_at === 'string' ? new Date(b.created_at).getTime() : b.created_at
      return timeB - timeA
    })
  })

  async function loadPrompts(reset: boolean = true) {
    if (reset) {
      prompts.value = []
      currentPage.value = 1
      total.value = 0
    }
    
    isLoading.value = true
    try {
      if (settingsStore.settings.localMode) {
        // 本地模式：只从本地存储加载
        const storedPrompts = await getStoredPrompts()
        prompts.value = storedPrompts
        total.value = storedPrompts.length
      } else {
        // 正常模式：从服务器加载（支持分页）
        const data = await apiClient.getPrompts(
          selectedCategoryId.value || undefined,
          searchQuery.value || undefined,
          showFavoritesOnly.value,
          currentPage.value,
          pageSize.value
        )
        
        if (reset) {
          prompts.value = data.prompts
        } else {
          prompts.value = [...prompts.value, ...data.prompts]
        }
        total.value = data.total
        await savePrompts(prompts.value)
      }
    } catch (error) {
      // 出错时回退到本地存储
      console.error('[PromptsStore] 加载提示词失败:', error)
      prompts.value = await getStoredPrompts()
      total.value = prompts.value.length
    } finally {
      isLoading.value = false
    }
  }

  async function loadMore() {
    if (isLoadingMore.value || !hasMore.value) return
    
    isLoadingMore.value = true
    try {
      if (!settingsStore.settings.localMode) {
        currentPage.value++
        const data = await apiClient.getPrompts(
          selectedCategoryId.value || undefined,
          searchQuery.value || undefined,
          showFavoritesOnly.value,
          currentPage.value,
          pageSize.value
        )
        
        prompts.value = [...prompts.value, ...data.prompts]
        total.value = data.total
        await savePrompts(prompts.value)
      }
    } catch (error) {
      console.error('[PromptsStore] 加载更多失败:', error)
      currentPage.value--
    } finally {
      isLoadingMore.value = false
    }
  }

  async function addPrompt(data: { 
    title: string
    content: string
    category_id: string
    tags?: string[]
    rating?: number
    rating_reason?: string
  }) {
    try {
      let newPrompt: Prompt
      if (settingsStore.settings.localMode) {
        // 本地模式：直接添加到本地
        newPrompt = {
          id: Date.now().toString(),
          title: data.title,
          content: data.content,
          category_id: data.category_id,
          tags: data.tags || [],
          created_at: Date.now(),
          updated_at: Date.now(),
          is_favorite: false,
          // 保存评分数据
          rating: data.rating,
          rating_reason: data.rating_reason
        }
        prompts.value.unshift(newPrompt)
        await savePrompts(prompts.value)
        console.log('[PromptsStore] 本地模式添加提示词成功，评分:', data.rating)
        return { id: newPrompt.id }
      } else {
        // 正常模式：调用API
        const result = await apiClient.createPrompt(data)
        const promptFromApi = await apiClient.getPromptById(result.id)
        if (promptFromApi) {
          newPrompt = promptFromApi
          prompts.value.unshift(newPrompt)
          await savePrompts(prompts.value)
        }
        console.log('[PromptsStore] 服务器模式添加提示词成功，评分:', data.rating)
        return result
      }
    } catch (error) {
      throw error
    }
  }

  async function updatePrompt(id: string, data: {
    title?: string
    content?: string
    category_id?: string
    tags?: string[]
    rating?: number
    rating_reason?: string
  }) {
    try {
      const index = prompts.value.findIndex(p => p.id === id)
      if (index === -1) throw new Error('Prompt not found')

      let updatedPrompt: Prompt
      if (settingsStore.settings.localMode) {
        // 本地模式：直接更新本地
        updatedPrompt = {
          ...prompts.value[index],
          ...data,
          updated_at: Date.now()
        }
        prompts.value[index] = updatedPrompt
        await savePrompts(prompts.value)
        console.log('[PromptsStore] 本地模式更新提示词成功，评分:', data.rating)
      } else {
        // 正常模式：调用API
        updatedPrompt = await apiClient.updatePrompt(id, data)
        prompts.value[index] = { ...prompts.value[index], ...updatedPrompt }
        await savePrompts(prompts.value)
        console.log('[PromptsStore] 服务器模式更新提示词成功，评分:', data.rating)
      }
      return updatedPrompt
    } catch (error) {
      throw error
    }
  }

  async function deletePrompt(id: string) {
    try {
      if (!settingsStore.settings.localMode) {
        // 正常模式：调用API
        await apiClient.deletePrompt(id)
      }
      // 无论哪种模式，都要更新本地存储
      prompts.value = prompts.value.filter(p => p.id !== id)
      await savePrompts(prompts.value)
    } catch (error) {
      throw error
    }
  }

  async function toggleFavorite(id: string) {
    try {
      const index = prompts.value.findIndex(p => p.id === id)
      if (index === -1) throw new Error('Prompt not found')

      let updatedPrompt: Prompt
      if (settingsStore.settings.localMode) {
        // 本地模式：直接切换本地状态
        updatedPrompt = {
          ...prompts.value[index],
          is_favorite: !prompts.value[index].is_favorite,
          updated_at: Date.now()
        }
        prompts.value[index] = updatedPrompt
        await savePrompts(prompts.value)
      } else {
        // 正常模式：调用API
        updatedPrompt = await apiClient.toggleFavorite(id)
        prompts.value[index].is_favorite = updatedPrompt.is_favorite
        await savePrompts(prompts.value)
      }
      return updatedPrompt
    } catch (error) {
      throw error
    }
  }

  function setSearchQuery(query: string) {
    searchQuery.value = query
  }

  function setSelectedCategory(categoryId: string | null) {
    selectedCategoryId.value = categoryId
  }

  function setShowFavoritesOnly(show: boolean) {
    showFavoritesOnly.value = show
  }

  function resetFilters() {
    searchQuery.value = ''
    selectedCategoryId.value = null
    showFavoritesOnly.value = false
  }

  return {
    prompts,
    isLoading,
    isLoadingMore,
    searchQuery,
    selectedCategoryId,
    showFavoritesOnly,
    hasMore,
    filteredPrompts,
    loadPrompts,
    loadMore,
    addPrompt,
    updatePrompt,
    deletePrompt,
    toggleFavorite,
    setSearchQuery,
    setSelectedCategory,
    setShowFavoritesOnly,
    resetFilters
  }
})