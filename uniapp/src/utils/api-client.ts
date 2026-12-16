/**
 * API 客户端
 * 封装与后端API的交互
 */

// API 基础URL
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'https://prompt.dangdang.site'

interface ApiResponse<T = any> {
  success: boolean
  code: number
  message: string
  data: T
}

interface PaginationData {
  list: any[]
  pagination: {
    total: number
    page: number
    pageSize: number
    totalPages: number
  }
}

class ApiClient {
  private baseURL: string
  
  constructor(baseURL: string = API_BASE_URL) {
    this.baseURL = baseURL
  }
  
  private async request<T = any>(
    endpoint: string,
    options: RequestInit = {}
  ): Promise<T> {
    const url = `${this.baseURL}${endpoint}`
    
    const defaultOptions: RequestInit = {
      headers: {
        'Content-Type': 'application/json',
      },
    }
    
    const mergedOptions = { ...defaultOptions, ...options }
    
    try {
      console.log('📡 API Request:', url, mergedOptions)
      const response = await fetch(url, mergedOptions)
      
      console.log('📡 API Response Status:', response.status)
      
      // 先获取文本内容用于调试
      const responseText = await response.text()
      console.log('📡 API Raw Response:', responseText)
      
      if (!response.ok) {
        console.error('📡 API Error Response (non-ok):', responseText)
        throw new Error(`HTTP error! status: ${response.status}`)
      }
      
      // 尝试解析 JSON
      let result: ApiResponse<T>
      try {
        result = JSON.parse(responseText)
      } catch (parseError) {
        console.error('📡 JSON Parse Error:', parseError)
        console.error('📡 Response content that failed to parse:', responseText)
        throw new Error(`服务器返回了无效的 JSON: ${responseText.substring(0, 100)}...`)
      }
      
      console.log('📡 API Success Response:', result)
      
      if (!result.success) {
        throw new Error(result.message || '请求失败')
      }
      
      return result.data
    } catch (error) {
      console.error('📡 API request failed:', error)
      throw error
    }
  }
  
  // GET 请求
  async get<T = any>(endpoint: string, params?: Record<string, any>): Promise<T> {
    let url = endpoint
    if (params) {
      const searchParams = new URLSearchParams()
      Object.entries(params).forEach(([key, value]) => {
        if (value !== null && value !== undefined) {
          searchParams.append(key, String(value))
        }
      })
      const queryString = searchParams.toString()
      if (queryString) {
        url += `?${queryString}`
      }
    }
    return this.request<T>(url, { method: 'GET' })
  }
  
  // POST 请求
  async post<T = any>(endpoint: string, data?: any): Promise<T> {
    return this.request<T>(endpoint, {
      method: 'POST',
      body: data ? JSON.stringify(data) : undefined,
    })
  }
  
  // PUT 请求
  async put<T = any>(endpoint: string, data?: any): Promise<T> {
    return this.request<T>(endpoint, {
      method: 'PUT',
      body: data ? JSON.stringify(data) : undefined,
    })
  }
  
  // DELETE 请求
  async delete<T = any>(endpoint: string): Promise<T> {
    return this.request<T>(endpoint, { method: 'DELETE' })
  }
}

// 创建 API 客户端实例
const apiClient = new ApiClient()

// 提示词相关API
export const promptApi = {
  // 获取所有提示词（自动分页，拿全量）
  getAll: async (params?: { category_id?: string; search?: string; favorites?: boolean; pageSize?: number }) => {
    const pageSize = 100   // 后端硬上限 100，不能更大
    const mergedParams = { pageSize, ...(params || {}) }

    // — 循环分页，拿全量 —
    let allList: any[] = []
    let page = 1
    let total = 0

    while (true) {
      const pageResult = await apiClient.get<any>('/prompts', { ...mergedParams, page })
      if (pageResult && Array.isArray(pageResult.list)) {
        allList = allList.concat(pageResult.list)
        total = pageResult.total || 0
      } else if (Array.isArray(pageResult)) {
        // 如果后端直接返回数组（不分页）
        return pageResult
      } else {
        break
      }

      // 已经拿完了？
      if (allList.length >= total || pageResult.list.length < pageSize) break
      page++

      // 安全限制：最多 20 页，防止死循环
      if (page > 20) break
    }

    console.log(`📦 promptApi.getAll 拿全量: ${allList.length}/${total}`)
    return allList
  },
  
  // 获取单个提示词
  getById: (id: string) => {
    return apiClient.get<any>(`/prompts/${id}`)
  },
  
  // 创建提示词
  create: (data: {
    title: string
    content: string
    category_id?: string
    tags?: string[]
    is_favorite?: boolean
    rating?: number
    rating_reason?: string
  }) => {
    return apiClient.post<{ id: string }>('/prompts', data)
  },
  
  // 更新提示词
  update: (id: string, data: Partial<{
    title: string
    content: string
    category_id: string
    tags: string[]
    is_favorite: boolean
    rating: number
    rating_reason: string
  }>) => {
    return apiClient.put<any>(`/prompts/${id}`, data)
  },
  
  // 删除提示词
  delete: (id: string) => {
    return apiClient.delete<any>(`/prompts/${id}`)
  },
  
  // 切换收藏状态
  toggleFavorite: (id: string) => {
    return apiClient.put<any>(`/prompts/${id}`, { toggle_favorite: true })
  },
  
  // 搜索提示词
  search: (keyword: string) => {
    return apiClient.get<any[]>('/prompts', { search: keyword })
  },
  
  // 按分类获取提示词
  getByCategory: (categoryId: string) => {
    return apiClient.get<any[]>('/prompts', { category_id: categoryId })
  },
  
  // 获取历史记录列表
  getHistory: (promptId: string) => {
    return apiClient.get<any[]>(`/prompts/${promptId}/history`)
  },
  
  // 获取单条历史记录
  getHistoryById: (promptId: string, historyId: string) => {
    return apiClient.get<any>(`/prompts/${promptId}/history/${historyId}`)
  },
}

// 分类相关API
export const categoryApi = {
  // 获取所有分类
  getAll: () => {
    return apiClient.get<any[]>('/categories')
  },
  
  // 获取单个分类
  getById: (id: string) => {
    return apiClient.get<any>(`/categories/${id}`)
  },
  
  // 创建分类
  create: (data: { name: string; color?: string; sort_order?: number }) => {
    return apiClient.post<any>('/categories', data)
  },
  
  // 更新分类
  update: (id: string, data: Partial<{ name: string; color: string; sort_order: number }>) => {
    return apiClient.put<any>(`/categories/${id}`, data)
  },
  
  // 删除分类
  delete: (id: string) => {
    return apiClient.delete<any>(`/categories/${id}`)
  },
}

// 配置相关API
export const configApi = {
  // 获取所有配置
  getAll: () => {
    return apiClient.get<Record<string, string>>('/configs')
  },
  
  // 更新配置
  update: (configs: Record<string, string>) => {
    return apiClient.put<any>('/configs', configs)
  },
}

// 数据管理API
export const dataApi = {
  // 导出数据
  export: () => {
    return apiClient.post<{
      categories: any[]
      prompts: any[]
      exported_at: string
      version: string
    }>('/data')
  },
}

// 健康检查
export const healthApi = {
  check: () => {
    return apiClient.get<{ status: string; timestamp: number }>('/health')
  },
}

export default apiClient
