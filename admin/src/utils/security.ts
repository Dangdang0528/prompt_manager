// 安全工具函数

// XSS 防护：转义 HTML 特殊字符
export const escapeHtml = (str: string): string => {
  const htmlEscapes: Record<string, string> = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }
  
  return str.replace(/[&<>"']/g, (chr) => htmlEscapes[chr])
}

// 验证输入：去除特殊字符
export const sanitizeInput = (str: string): string => {
  return str.replace(/[<>'"`;]/g, '')
}

// 防 XSS：富文本处理
export const sanitizeHtml = (html: string): string => {
  // 简单实现，实际项目中应使用 DOMPurify 等库
  return html
    .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
    .replace(/on\w+="[^"]*"/gi, '')
    .replace(/on\w+='[^']*'/gi, '')
}

// 请求频率限制（客户端简单实现）
const requestMap = new Map<string, number[]>()
const RATE_LIMIT_WINDOW = 60000 // 1分钟窗口
const RATE_LIMIT_MAX = 100 // 最多100次请求

export const checkRateLimit = (key: string): boolean => {
  const now = Date.now()
  const timestamps = requestMap.get(key) || []
  
  // 清理过期的请求记录
  const validTimestamps = timestamps.filter(ts => now - ts < RATE_LIMIT_WINDOW)
  
  if (validTimestamps.length >= RATE_LIMIT_MAX) {
    return false
  }
  
  validTimestamps.push(now)
  requestMap.set(key, validTimestamps)
  
  return true
}