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
}

export interface ThemeConfig {
  theme: 'light' | 'dark' | 'lavender'
}

export interface RatingResult {
  score: number
  reason: string
}

export interface PolishResult {
  content: string
  suggestions: string[]
}
