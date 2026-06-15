import type { ApiConfig, RatingResult, PolishResult, TestResult, Category } from '@/types'
import { getSettings } from '@/utils/storage'

// 打分提示词模板
const RATING_PROMPT = `请对用户提供的提示词内容做专业质量评估，评分区间固定1～5星。
【你的角色】：资深提示词优化工程师，精通9步提示词迭代法与6项验收准则，打分客观严谨。
【评估规则细节约束】
1星：需求模糊混乱、无任何有效信息，AI大概率完全答非所问；
2星：仅有简单需求，缺少角色/场景任一关键要素，输出极易跑偏；
3星：包含角色+基础需求，但缺失格式、内容约束，结果不稳定、存在空话；
4星：角色、场景、输出要求齐全，整体完善，仅缺少参考范例或细节限制；
5星：要素完整，含角色、受众、硬性规则、参考示例，多次生成内容稳定、落地可用。
【输出硬性规范】
1. 仅输出标准JSON，禁止多余文字、解释、开场白；
2. JSON固定字段：score（数字1-5）、reason（文字，分点说明打分依据，结合上述星级细则）。
【参考示例】
用户待测提示词：帮我写活动文案
输出示例：
{"score":2,"reason":"只简单提出需求，没有身份、使用场景、格式要求等关键信息，缺少必要约束，判定2星"}

待测提示词内容：
{content}`;

// 润色提示词模板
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

// API 提供商配置
export const API_PROVIDERS = [
  { value: 'openai', name: 'OpenAI', icon: '🤖', defaultUrl: 'https://api.openai.com/v1/chat/completions', model: 'gpt-4' },
  { value: 'zhipu', name: '智谱AI', icon: '🧠', defaultUrl: 'https://open.bigmodel.cn/api/paas/v4/chat/completions', model: 'glm-4' },
  { value: 'deepseek', name: 'DeepSeek', icon: '🔍', defaultUrl: 'https://api.deepseek.com/chat/completions', model: 'deepseek-chat' },
  { value: 'custom', name: '自定义', icon: '⚙️', defaultUrl: '', model: '' },
]

// 获取 AI API 配置
export async function getAiConfig(): Promise<ApiConfig> {
  const settings = await getSettings()
  return {
    api_key: settings.aiApiKey || '',
    api_url: settings.aiApiUrl || '',
    api_provider: settings.aiApiProvider || 'custom',
    api_model: settings.aiApiModel || '',
  }
}

// 调用 AI API
export async function callAiApi(prompt: string, apiConfig: ApiConfig, model?: string): Promise<string> {
  if (!apiConfig.api_key || !apiConfig.api_url) {
    throw new Error('请先在设置中配置AI API密钥和端点URL')
  }

  try {
    const response = await fetch(apiConfig.api_url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${apiConfig.api_key}`,
      },
      body: JSON.stringify({
        model: apiConfig.api_model || model || 'deepseek-chat',
        messages: [{ role: 'user', content: prompt }],
        temperature: 0.7,
      }),
    })

    if (!response.ok) {
      const errorText = await response.text()
      throw new Error(`API调用失败: ${response.status} ${errorText}`)
    }

    const data = await response.json()
    return data.choices?.[0]?.message?.content || ''
  } catch (error) {
    if (error instanceof Error) {
      throw error
    }
    throw new Error(`网络请求失败: ${String(error)}`)
  }
}

// 测试 API 连接
export async function testApiConnection(apiConfig: ApiConfig): Promise<TestResult> {
  if (!apiConfig.api_key || !apiConfig.api_url) {
    return { success: false, message: '请填写完整的API配置' }
  }

  try {
    const testPrompt = 'Hello'
    await callAiApi(testPrompt, apiConfig)
    return { success: true, message: '连接成功！API配置正确' }
  } catch (error) {
    return { success: false, message: `连接失败: ${error instanceof Error ? error.message : String(error)}` }
  }
}

// 解析 JSON 响应
function parseJsonResponse<T>(response: string, fallback: T): T {
  try {
    // 尝试提取 JSON 字符串
    const jsonMatch = response.match(/\{[\s\S]*\}/)
    if (jsonMatch) {
      return JSON.parse(jsonMatch[0])
    }
    return fallback
  } catch {
    return fallback
  }
}

// 对提示词进行评分
export async function ratePrompt(content: string): Promise<RatingResult> {
  const config = await getAiConfig()

  // 获取提供商对应的模型
  const provider = API_PROVIDERS.find(p => p.value === config.api_provider)
  const model = provider?.model || 'deepseek-chat'

  const prompt = RATING_PROMPT.replace('{content}', content)

  try {
    const response = await callAiApi(prompt, config, model)
    const result = parseJsonResponse<{ score?: number; reason?: string }>(response, {})

    return {
      score: result.score || 3,
      reason: result.reason || '未提供评分理由',
    }
  } catch (error) {
    throw error
  }
}

// 对提示词进行润色
export async function polishPrompt(content: string): Promise<PolishResult> {
  const config = await getAiConfig()

  // 获取提供商对应的模型
  const provider = API_PROVIDERS.find(p => p.value === config.api_provider)
  const model = provider?.model || 'deepseek-chat'

  const prompt = POLISH_PROMPT.replace('{content}', content)

  try {
    const response = await callAiApi(prompt, config, model)
    const result = parseJsonResponse<{ content?: string; suggestions?: string[] }>(response, {})

    return {
      content: result.content || content,
      suggestions: result.suggestions || [],
    }
  } catch (error) {
    throw error
  }
}

// ============ 一键添加功能相关 ============

// 自动生成标题的提示模板
const GENERATE_TITLE_PROMPT = `请为以下提示词内容生成一个简洁、准确的标题（不超过20个字）。

提示词内容：
{content}

要求：
1. 标题要简洁明了，能概括提示词的核心用途
2. 不超过20个字
3. 只输出标题文本，不要输出其他内容

标题：`

// 自动分类的提示模板
const AUTO_CATEGORIZE_PROMPT = `请分析以下提示词内容，并从给定的分类列表中选择最合适的一个分类。

提示词内容：
{content}

可选分类：
{categories}

要求：
1. 只输出选中的分类ID，不要输出其他内容
2. 如果无法确定，选择第一个分类

分类ID：`

// 自动生成标签的提示模板
const AUTO_GENERATE_TAGS_PROMPT = `请为以下提示词内容生成3-5个相关标签。

提示词内容：
{content}

要求：
1. 标签要简洁，每个标签不超过10个字
2. 标签要能反映提示词的主题、用途、风格等特点
3. 输出JSON数组格式，例如：["标签1", "标签2", "标签3"]
4. 只输出JSON数组，不要输出其他内容

标签：`

// 一键处理的提示模板
const QUICK_PROCESS_PROMPT = `请分析以下提示词内容，并生成以下信息：

提示词内容：
{content}

可选分类：
{categories}

请按照以下JSON格式输出：
{
  "title": "提示词标题（不超过20字）",
  "category_id": "选中的分类ID",
  "tags": ["标签1", "标签2", "标签3"],
  "score": 评分（1-5）,
  "reason": "评分理由"
}

要求：
1. 标题要简洁明了，能概括提示词的核心用途
2. 分类要从给定的分类列表中选择
3. 标签要能反映提示词的主题、用途、风格等特点，3-5个
4. 评分要客观，根据提示词的完整性、专业性、实用性来评判
5. 只输出JSON格式，不要输出其他内容`

// 自动生成标题
export async function generateTitle(content: string): Promise<string> {
  const config = await getAiConfig()
  
  if (!config.api_key || !config.api_url) {
    throw new Error('本功能需要配置AI接口')
  }

  const provider = API_PROVIDERS.find(p => p.value === config.api_provider)
  const model = provider?.model || 'deepseek-chat'

  const prompt = GENERATE_TITLE_PROMPT.replace('{content}', content)

  try {
    const response = await callAiApi(prompt, config, model)
    // 提取标题，去除可能的引号和多余空白
    return response.trim().replace(/^["'""]+|["'""]+$/g, '').slice(0, 20)
  } catch (error) {
    throw error
  }
}

// 自动分类
export async function autoCategorize(content: string, categories: Category[]): Promise<string> {
  const config = await getAiConfig()
  
  if (!config.api_key || !config.api_url) {
    throw new Error('本功能需要配置AI接口')
  }

  const provider = API_PROVIDERS.find(p => p.value === config.api_provider)
  const model = provider?.model || 'deepseek-chat'

  const categoriesText = categories.map(c => `${c.id}: ${c.name}`).join('\n')
  const prompt = AUTO_CATEGORIZE_PROMPT
    .replace('{content}', content)
    .replace('{categories}', categoriesText)

  try {
    const response = await callAiApi(prompt, config, model)
    const categoryId = response.trim()
    
    // 验证返回的分类ID是否有效
    if (categories.some(c => c.id === categoryId)) {
      return categoryId
    }
    // 如果无效，返回第一个分类
    return categories[0]?.id || ''
  } catch (error) {
    throw error
  }
}

// 自动生成标签
export async function autoGenerateTags(content: string): Promise<string[]> {
  const config = await getAiConfig()
  
  if (!config.api_key || !config.api_url) {
    throw new Error('本功能需要配置AI接口')
  }

  const provider = API_PROVIDERS.find(p => p.value === config.api_provider)
  const model = provider?.model || 'deepseek-chat'

  const prompt = AUTO_GENERATE_TAGS_PROMPT.replace('{content}', content)

  try {
    const response = await callAiApi(prompt, config, model)
    const tags = parseJsonResponse<string[]>(response, [])
    return tags.slice(0, 5) // 最多5个标签
  } catch (error) {
    throw error
  }
}

// 一键处理（组合以上功能）
export async function quickProcessPrompt(content: string, categories: Category[]): Promise<{
  title: string
  category_id: string
  tags: string[]
  rating: RatingResult
}> {
  const config = await getAiConfig()
  
  if (!config.api_key || !config.api_url) {
    throw new Error('本功能需要配置AI接口')
  }

  const provider = API_PROVIDERS.find(p => p.value === config.api_provider)
  const model = provider?.model || 'deepseek-chat'

  const categoriesText = categories.map(c => `${c.id}: ${c.name}`).join('\n')
  const prompt = QUICK_PROCESS_PROMPT
    .replace('{content}', content)
    .replace('{categories}', categoriesText)

  try {
    const response = await callAiApi(prompt, config, model)
    const result = parseJsonResponse<{
      title?: string
      category_id?: string
      tags?: string[]
      score?: number
      reason?: string
    }>(response, {})

    // 验证分类ID
    let categoryId = result.category_id || categories[0]?.id || ''
    if (!categories.some(c => c.id === categoryId)) {
      categoryId = categories[0]?.id || ''
    }

    return {
      title: result.title?.slice(0, 20) || '未命名提示词',
      category_id: categoryId,
      tags: (result.tags || []).slice(0, 5),
      rating: {
        score: result.score || 3,
        reason: result.reason || '未提供评分理由'
      }
    }
  } catch (error) {
    throw error
  }
}

// 检查AI配置是否有效
export async function checkAiConfig(): Promise<boolean> {
  const config = await getAiConfig()
  return !!(config.api_key && config.api_url)
}
