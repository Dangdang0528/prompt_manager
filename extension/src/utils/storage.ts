import type { Prompt, Category, ExtensionSettings } from '@/types'

const STORAGE_KEYS = {
  PROMPTS: 'prompt_manager_prompts',
  CATEGORIES: 'prompt_manager_categories',
  SETTINGS: 'prompt_manager_settings',
  LAST_SYNC: 'prompt_manager_last_sync'
}

const DEFAULT_SETTINGS: ExtensionSettings = {
  // 基础设置
  apiUrl: 'https://prompt.dangdang.site',
  theme: 'light',
  hotkey: 'Ctrl+Shift+P',

  // AI API 配置
  aiApiKey: '',
  aiApiUrl: '',
  aiApiProvider: 'deepseek',
  aiApiModel: 'deepseek-chat',

  // 功能开关
  enableRating: true,
  enablePolish: true,

  // 数据管理
  localMode: false,
}

export async function getPrompts(): Promise<Prompt[]> {
  try {
    const result = await chrome.storage.local.get(STORAGE_KEYS.PROMPTS)
    return result[STORAGE_KEYS.PROMPTS] || []
  } catch {
    return []
  }
}

export async function savePrompts(prompts: Prompt[]): Promise<void> {
  await chrome.storage.local.set({ [STORAGE_KEYS.PROMPTS]: prompts })
}

export async function getCategories(): Promise<Category[]> {
  try {
    const result = await chrome.storage.local.get(STORAGE_KEYS.CATEGORIES)
    return result[STORAGE_KEYS.CATEGORIES] || []
  } catch {
    return []
  }
}

export async function saveCategories(categories: Category[]): Promise<void> {
  await chrome.storage.local.set({ [STORAGE_KEYS.CATEGORIES]: categories })
}

export async function getSettings(): Promise<ExtensionSettings> {
  try {
    const result = await chrome.storage.local.get(STORAGE_KEYS.SETTINGS)
    return { ...DEFAULT_SETTINGS, ...result[STORAGE_KEYS.SETTINGS] }
  } catch {
    return DEFAULT_SETTINGS
  }
}

export async function saveSettings(settings: ExtensionSettings): Promise<void> {
  await chrome.storage.local.set({ [STORAGE_KEYS.SETTINGS]: settings })
}

export async function getLastSyncTime(): Promise<number> {
  try {
    const result = await chrome.storage.local.get(STORAGE_KEYS.LAST_SYNC)
    return result[STORAGE_KEYS.LAST_SYNC] || 0
  } catch {
    return 0
  }
}

export async function setLastSyncTime(timestamp: number): Promise<void> {
  await chrome.storage.local.set({ [STORAGE_KEYS.LAST_SYNC]: timestamp })
}

export async function clearAllData(): Promise<void> {
  await chrome.storage.local.remove([
    STORAGE_KEYS.PROMPTS,
    STORAGE_KEYS.CATEGORIES,
    STORAGE_KEYS.LAST_SYNC
  ])
}

export function generateId(): string {
  return crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(36).substr(2, 9)}`
}
