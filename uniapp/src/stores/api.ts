import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { ApiConfig, RatingResult, PolishResult } from '@/types'
import { getConfig, setConfig } from '@/utils/db'
import { ratePrompt, polishPrompt } from '@/utils/api'

export const useApiStore = defineStore('api', () => {
  const apiKey = ref('')
  const apiUrl = ref('')
  const apiProvider = ref('custom')
  const isRating = ref(false)
  const isPolishing = ref(false)

  async function loadConfig() {
    apiKey.value = await getConfig('api_key') || ''
    apiUrl.value = await getConfig('api_url') || 'https://api.openai.com/v1/chat/completions'
    apiProvider.value = await getConfig('api_provider') || 'custom'
  }

  async function saveConfig(config: ApiConfig) {
    await setConfig('api_key', config.api_key)
    await setConfig('api_url', config.api_url)
    await setConfig('api_provider', config.api_provider)
    apiKey.value = config.api_key
    apiUrl.value = config.api_url
    apiProvider.value = config.api_provider
  }

  async function rate(content: string): Promise<RatingResult> {
    isRating.value = true
    try {
      const result = await ratePrompt(content)
      return result
    } finally {
      isRating.value = false
    }
  }

  async function polish(content: string): Promise<PolishResult> {
    isPolishing.value = true
    try {
      const result = await polishPrompt(content)
      return result
    } finally {
      isPolishing.value = false
    }
  }

  return {
    apiKey,
    apiUrl,
    apiProvider,
    isRating,
    isPolishing,
    loadConfig,
    saveConfig,
    rate,
    polish,
  }
})
