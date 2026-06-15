import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { ExtensionSettings } from '@/types'
import { getSettings as getStoredSettings, saveSettings } from '@/utils/storage'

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

export const useSettingsStore = defineStore('settings', () => {
  const settings = ref<ExtensionSettings>({ ...DEFAULT_SETTINGS })
  const isLoading = ref(false)

  async function loadSettings() {
    isLoading.value = true
    try {
      const stored = await getStoredSettings()
      settings.value = { ...DEFAULT_SETTINGS, ...stored }
    } catch (error) {
      settings.value = { ...DEFAULT_SETTINGS }
    } finally {
      isLoading.value = false
    }
  }

  async function updateSettings(newSettings: Partial<ExtensionSettings>) {
    settings.value = { ...settings.value, ...newSettings }
    await saveSettings(settings.value)
  }

  async function resetSettings() {
    settings.value = { ...DEFAULT_SETTINGS }
    await saveSettings(settings.value)
  }

  return {
    settings,
    isLoading,
    loadSettings,
    updateSettings,
    resetSettings,
  }
})
