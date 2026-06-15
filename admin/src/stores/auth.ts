import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useAuthStore = defineStore('auth', () => {
  const accessToken = ref(localStorage.getItem('access_token') || '')
  const refreshToken = ref(localStorage.getItem('refresh_token') || '')
  const userInfo = ref(JSON.parse(localStorage.getItem('user_info') || '{}'))
  
  const isLoggedIn = computed(() => !!accessToken.value)
  
  const setTokens = (access: string, refresh: string) => {
    accessToken.value = access
    refreshToken.value = refresh
    localStorage.setItem('access_token', access)
    localStorage.setItem('refresh_token', refresh)
  }
  
  const setUserInfo = (info: any) => {
    userInfo.value = info
    localStorage.setItem('user_info', JSON.stringify(info))
  }
  
  const logout = () => {
    accessToken.value = ''
    refreshToken.value = ''
    userInfo.value = {}
    localStorage.removeItem('access_token')
    localStorage.removeItem('refresh_token')
    localStorage.removeItem('user_info')
  }
  
  return {
    accessToken,
    refreshToken,
    userInfo,
    isLoggedIn,
    setTokens,
    setUserInfo,
    logout
  }
})
