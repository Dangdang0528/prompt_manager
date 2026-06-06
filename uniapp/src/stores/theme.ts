import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { ThemeConfig } from '@/types'
import { getConfig, setConfig } from '@/utils/db'

export const useThemeStore = defineStore('theme', () => {
  const theme = ref<'light' | 'dark' | 'lavender'>('light')

  async function loadTheme() {
    const savedTheme = await getConfig('theme')
    if (savedTheme && ['light', 'dark', 'lavender'].includes(savedTheme)) {
      theme.value = savedTheme as 'light' | 'dark' | 'lavender'
    }
    applyTheme()
  }

  async function setTheme(newTheme: 'light' | 'dark' | 'lavender') {
    theme.value = newTheme
    await setConfig('theme', newTheme)
    applyTheme()
  }

  function applyTheme() {
    const page = document.querySelector('.page-container')
    if (page) {
      page.classList.remove('theme-dark', 'theme-lavender')
      if (theme.value === 'dark') {
        page.classList.add('theme-dark')
      } else if (theme.value === 'lavender') {
        page.classList.add('theme-lavender')
      }
    }
  }

  return {
    theme,
    loadTheme,
    setTheme,
  }
})
