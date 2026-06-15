export interface Prompt {
  id: string
  title: string
  content: string
  category_id: string
  tags: string[]
  created_at: number | string
  updated_at: number | string
  is_favorite: boolean | number
  rating?: number
  rating_reason?: string
}

export interface Category {
  id: string
  name: string
  sort_order: number
  color: string
  prompt_count?: number
}

export interface SystemConfig {
  key: string
  value: string
}

export interface ApiConfig {
  api_key: string
  api_url: string
  api_provider: string
  api_model?: string
}

export interface ExtensionSettings {
  // 基础设置
  apiUrl: string
  theme: 'light' | 'dark'
  hotkey: string

  // AI API 配置
  aiApiKey: string
  aiApiUrl: string
  aiApiProvider: string
  aiApiModel: string

  // 功能开关
  enableRating: boolean
  enablePolish: boolean

  // 数据管理
  localMode: boolean
}

export interface RatingResult {
  score: number
  reason: string
}

export interface PolishResult {
  content: string
  suggestions: string[]
}

export interface TestResult {
  success: boolean
  message: string
}
