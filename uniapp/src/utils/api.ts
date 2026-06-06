import type { ApiConfig, RatingResult, PolishResult } from '@/types'
import { getConfig } from './db'

const RATING_PROMPT = `请对以下提示词进行质量评估，评分范围1-5星：

提示词内容：
{content}

请按照以下格式输出JSON：
{
  "score": 评分(1-5),
  "reason": "评分理由，说明为什么给这个分数"
}

注意：只输出JSON格式，不要输出其他内容。`

const POLISH_PROMPT = `请对以下提示词进行优化润色：

原始提示词：
{content}

优化要求：
1. 使提示词更加清晰明确
2. 添加必要的上下文和约束条件
3. 提高提示词的专业性和有效性
4. 保持原意不变

请按照以下格式输出JSON：
{
  "content": "优化后的提示词内容",
  "suggestions": ["改进点1", "改进点2", ...]
}

注意：只输出JSON格式，不要输出其他内容。`

export async function getApiConfig(): Promise<ApiConfig> {
  const apiKey = await getConfig('api_key') || ''
  const apiUrl = await getConfig('api_url') || 'https://api.example.com/v1/chat/completions'
  const apiProvider = await getConfig('api_provider') || 'custom'
  
  return { api_key: apiKey, api_url: apiUrl, api_provider: apiProvider }
}

export async function callApi(prompt: string, apiConfig: ApiConfig): Promise<string> {
  if (!apiConfig.api_key || !apiConfig.api_url) {
    throw new Error('请先配置API密钥和端点URL')
  }
  
  try {
    const response = await fetch(apiConfig.api_url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${apiConfig.api_key}`,
      },
      body: JSON.stringify({
        model: 'deepseek-v4-flash',
        messages: [{ role: 'user', content: prompt }],
        temperature: 0.7,
      }),
    })
    
    if (!response.ok) {
      const errorText = await response.text()
      throw new Error(`API调用失败: ${errorText}`)
    }
    
    const data = await response.json()
    return data.choices?.[0]?.message?.content || ''
  } catch (error) {
    throw new Error(`网络请求失败: ${(error as Error).message}`)
  }
}

export async function ratePrompt(content: string): Promise<RatingResult> {
  const config = await getApiConfig()
  const prompt = RATING_PROMPT.replace('{content}', content)
  
  try {
    const response = await callApi(prompt, config)
    const result = JSON.parse(response)
    return {
      score: result.score || 3,
      reason: result.reason || '未提供评分理由',
    }
  } catch (error) {
    throw error
  }
}

export async function polishPrompt(content: string): Promise<PolishResult> {
  const config = await getApiConfig()
  const prompt = POLISH_PROMPT.replace('{content}', content)
  
  try {
    const response = await callApi(prompt, config)
    const result = JSON.parse(response)
    return {
      content: result.content || content,
      suggestions: result.suggestions || [],
    }
  } catch (error) {
    throw error
  }
}
