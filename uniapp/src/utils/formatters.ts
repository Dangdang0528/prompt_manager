/**
 * UI 辅助工具函数 — 统一管理各组件中重复的逻辑
 */

const ICON_MAP: Record<string, string> = {
  writing: '✍️',
  code: '💻',
  translate: '🌐',
  image: '🖼',
  analysis: '📊',
  chat: '💬',
}

/**
 * 根据分类名称获取 emoji 图标
 */
export function getCategoryIcon(categoryName: string | undefined): string {
  if (!categoryName) return '📝'
  const name = categoryName.toLowerCase()
  if (name.includes('写作') || name.includes('文案')) return ICON_MAP.writing
  if (name.includes('代码') || name.includes('编程')) return ICON_MAP.code
  if (name.includes('翻译')) return ICON_MAP.translate
  if (name.includes('图像') || name.includes('设计')) return ICON_MAP.image
  if (name.includes('分析')) return ICON_MAP.analysis
  if (name.includes('对话')) return ICON_MAP.chat
  return '📝'
}

/**
 * 时间友好格式化（相对时间）
 */
export function formatTime(timestamp: number | string | undefined): string {
  if (!timestamp) return '无'
  const date = new Date(typeof timestamp === 'string' ? timestamp : timestamp)

  // 使用 Intl API 替代硬编码 —— 国际化友好
  const now = new Date()
  const diff = now.getTime() - date.getTime()

  if (diff < 60000) return '刚刚'
  if (diff < 3600000) return `${Math.floor(diff / 60000)}分钟前`
  if (diff < 86400000) return `${Math.floor(diff / 3600000)}小时前`
  if (diff < 604800000) return `${Math.floor(diff / 86400000)}天前`

  // 使用 Intl.DateTimeFormat 本地化日期
  try {
    return new Intl.DateTimeFormat('zh-CN', {
      month: 'numeric',
      day: 'numeric',
    }).format(date)
  } catch {
    return `${date.getMonth() + 1}月${date.getDate()}日`
  }
}

/**
 * 完整日期时间格式化
 */
export function formatDateTime(timestamp: number | string | undefined): string {
  if (!timestamp) return '无'
  const date = new Date(typeof timestamp === 'string' ? timestamp : timestamp)
  try {
    return new Intl.DateTimeFormat('zh-CN', {
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    }).format(date)
  } catch {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`
  }
}

/**
 * HEX 颜色与透明度混合 → rgba()
 */
export function colorMix(hex: string, percent: number): string {
  const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex)
  if (!result) {
    return `rgba(93, 201, 148, ${percent / 100})`
  }
  const r = parseInt(result[1], 16)
  const g = parseInt(result[2], 16)
  const b = parseInt(result[3], 16)
  return `rgba(${r}, ${g}, ${b}, ${percent / 100})`
}

/**
 * 数字格式化（千分位）
 */
export function formatNumber(num: number): string {
  try {
    return new Intl.NumberFormat('zh-CN').format(num)
  } catch {
    return num.toLocaleString()
  }
}
