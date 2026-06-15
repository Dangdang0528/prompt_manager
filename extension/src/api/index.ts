import axios, { type AxiosInstance, type AxiosResponse } from 'axios'
import type { Prompt, Category } from '@/types'

const API_BASE_URL = 'https://prompt.dangdang.site'

class ApiClient {
  private axiosInstance: AxiosInstance

  constructor(baseURL: string = API_BASE_URL) {
    this.axiosInstance = axios.create({
      baseURL,
      timeout: 10000,
      headers: {
        'Content-Type': 'application/json'
      }
    })
  }

  async getCategories(): Promise<Category[]> {
    const response: AxiosResponse = await this.axiosInstance.get('/categories')
    return response.data.data || response.data
  }

  async getCategoryById(id: string): Promise<Category | null> {
    const response: AxiosResponse = await this.axiosInstance.get(`/categories/${id}`)
    return response.data.data || response.data || null
  }

  async createCategory(data: { name: string; color?: string }): Promise<Category> {
    const response: AxiosResponse = await this.axiosInstance.post('/categories', data)
    return response.data.data || response.data
  }

  async updateCategory(id: string, data: { name?: string; color?: string }): Promise<Category> {
    const response: AxiosResponse = await this.axiosInstance.put(`/categories/${id}`, data)
    return response.data.data || response.data
  }

  async deleteCategory(id: string): Promise<void> {
    await this.axiosInstance.delete(`/categories/${id}`)
  }

  async getPrompts(
    categoryId?: string,
    search?: string,
    favorites?: boolean,
    page: number = 1,
    pageSize: number = 40
  ): Promise<{ prompts: Prompt[]; total: number }> {
    const params: Record<string, string | number> = {
      page,
      pageSize
    }
    if (categoryId) params.category_id = categoryId
    if (search) params.search = search
    if (favorites) params.favorites = '1'

    const response: AxiosResponse = await this.axiosInstance.get('/prompts', { params })
    const data = response.data.data || response.data
    
    // 兼容分页格式和数组格式
    if (data && Array.isArray(data.list)) {
      return {
        prompts: data.list,
        total: data.total || 0
      }
    } else if (Array.isArray(data)) {
      return {
        prompts: data,
        total: data.length
      }
    }
    
    return {
      prompts: [],
      total: 0
    }
  }

  async getPromptById(id: string): Promise<Prompt | null> {
    const response: AxiosResponse = await this.axiosInstance.get(`/prompts/${id}`)
    return response.data.data || response.data || null
  }

  async createPrompt(data: {
    title: string
    content: string
    category_id: string
    tags?: string[]
    rating?: number
    rating_reason?: string
  }): Promise<{ id: string }> {
    const response: AxiosResponse = await this.axiosInstance.post('/prompts', data)
    return response.data.data || response.data
  }

  async updatePrompt(id: string, data: {
    title?: string
    content?: string
    category_id?: string
    tags?: string[]
    is_favorite?: boolean
    rating?: number
    rating_reason?: string
  }): Promise<Prompt> {
    const response: AxiosResponse = await this.axiosInstance.put(`/prompts/${id}`, data)
    return response.data.data || response.data
  }

  async deletePrompt(id: string): Promise<void> {
    await this.axiosInstance.delete(`/prompts/${id}`)
  }

  async toggleFavorite(id: string): Promise<Prompt> {
    const response: AxiosResponse = await this.axiosInstance.put(`/prompts/${id}`, {
      toggle_favorite: true
    })
    return response.data.data || response.data
  }
}

export const apiClient = new ApiClient()

export default ApiClient