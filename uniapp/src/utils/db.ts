import type { Prompt, Category, SystemConfig } from '@/types'

const DB_NAME = 'prompt_manager_db'
const DB_VERSION = 1

let db: IDBDatabase | null = null

async function openDatabase(): Promise<IDBDatabase> {
  if (db) return db
  
  return new Promise((resolve, reject) => {
    const request = indexedDB.open(DB_NAME, DB_VERSION)
    
    request.onerror = () => reject(request.error)
    request.onsuccess = () => {
      db = request.result
      resolve(db)
    }
    
    request.onupgradeneeded = (event) => {
      const database = (event.target as IDBOpenDBRequest).result
      
      if (!database.objectStoreNames.contains('prompts')) {
        const promptStore = database.createObjectStore('prompts', { keyPath: 'id' })
        promptStore.createIndex('category_id', 'category_id', { unique: false })
        promptStore.createIndex('is_favorite', 'is_favorite', { unique: false })
        promptStore.createIndex('created_at', 'created_at', { unique: false })
      }
      
      if (!database.objectStoreNames.contains('categories')) {
        const categoryStore = database.createObjectStore('categories', { keyPath: 'id' })
        categoryStore.createIndex('sort_order', 'sort_order', { unique: false })
      }
      
      if (!database.objectStoreNames.contains('configs')) {
        const configStore = database.createObjectStore('configs', { keyPath: 'key' })
      }
    }
  })
}

async function transaction(storeName: string, mode: 'readonly' | 'readwrite'): Promise<IDBObjectStore> {
  const database = await openDatabase()
  return new Promise((resolve, reject) => {
    const tx = database.transaction([storeName], mode)
    const store = tx.objectStore(storeName)
    tx.onerror = () => reject(tx.error)
    tx.oncomplete = () => resolve(store)
    resolve(store)
  })
}

export async function initDefaultCategories(): Promise<void> {
  const store = await transaction('categories', 'readwrite')
  const count = await new Promise<number>((resolve) => {
    const request = store.count()
    request.onsuccess = () => resolve(request.result)
  })
  
  if (count === 0) {
    const defaultCategories: Omit<Category, 'id'>[] = [
      { name: '写作创作', sort_order: 1, color: '#5DC994' },
      { name: '代码开发', sort_order: 2, color: '#7B9CF4' },
      { name: '翻译润色', sort_order: 3, color: '#FF9A7B' },
      { name: '图像生成', sort_order: 4, color: '#F4C94A' },
      { name: '数据分析', sort_order: 5, color: '#C9A0F5' },
      { name: '对话助手', sort_order: 6, color: '#6EC6D8' },
    ]
    
    return new Promise((resolve, reject) => {
      const tx = db!.transaction(['categories'], 'readwrite')
      tx.onerror = () => reject(tx.error)
      tx.oncomplete = () => resolve()
      
      const catStore = tx.objectStore('categories')
      defaultCategories.forEach((cat, index) => {
        catStore.add({ ...cat, id: `cat_${Date.now()}_${index}` })
      })
    })
  }
}

export async function getCategories(): Promise<Category[]> {
  const store = await transaction('categories', 'readonly')
  return new Promise((resolve) => {
    const request = store.getAll()
    request.onsuccess = () => {
      const categories = request.result.sort((a: Category, b: Category) => a.sort_order - b.sort_order)
      resolve(categories)
    }
  })
}

export async function addCategory(category: Omit<Category, 'id'>): Promise<string> {
  const id = `cat_${Date.now()}`
  return new Promise((resolve, reject) => {
    const tx = db!.transaction(['categories'], 'readwrite')
    tx.onerror = () => reject(tx.error)
    
    const store = tx.objectStore('categories')
    const request = store.add({ ...category, id })
    request.onsuccess = () => resolve(id)
    request.onerror = () => reject(request.error)
  })
}

export async function updateCategory(id: string, updates: Partial<Category>): Promise<void> {
  return new Promise((resolve, reject) => {
    const tx = db!.transaction(['categories'], 'readwrite')
    tx.onerror = () => reject(tx.error)
    
    const store = tx.objectStore('categories')
    const getRequest = store.get(id)
    getRequest.onsuccess = () => {
      const category = getRequest.result
      if (category) {
        const updated = { ...category, ...updates, id }
        const updateRequest = store.put(updated)
        updateRequest.onsuccess = () => resolve()
        updateRequest.onerror = () => reject(updateRequest.error)
      } else {
        reject(new Error('Category not found'))
      }
    }
  })
}

export async function deleteCategory(id: string): Promise<void> {
  return new Promise((resolve, reject) => {
    const tx = db!.transaction(['categories'], 'readwrite')
    tx.onerror = () => reject(tx.error)
    
    const store = tx.objectStore('categories')
    const request = store.delete(id)
    request.onsuccess = () => resolve()
    request.onerror = () => reject(request.error)
  })
}

export async function getPrompts(categoryId?: string, searchQuery?: string): Promise<Prompt[]> {
  const store = await transaction('prompts', 'readonly')
  return new Promise((resolve) => {
    const request = store.getAll()
    request.onsuccess = () => {
      let prompts = request.result.sort((a: Prompt, b: Prompt) => b.created_at - a.created_at)
      
      if (categoryId && categoryId !== 'all') {
        prompts = prompts.filter((p: Prompt) => p.category_id === categoryId)
      }
      
      if (searchQuery) {
        const query = searchQuery.toLowerCase()
        prompts = prompts.filter((p: Prompt) => 
          p.title.toLowerCase().includes(query) ||
          p.content.toLowerCase().includes(query) ||
          p.tags.some((tag) => tag.toLowerCase().includes(query))
        )
      }
      
      resolve(prompts)
    }
  })
}

export async function getPromptById(id: string): Promise<Prompt | null> {
  const store = await transaction('prompts', 'readonly')
  return new Promise((resolve) => {
    const request = store.get(id)
    request.onsuccess = () => resolve(request.result || null)
  })
}

export async function addPrompt(prompt: Omit<Prompt, 'id' | 'created_at' | 'updated_at'>): Promise<string> {
  const id = `prompt_${Date.now()}`
  return new Promise((resolve, reject) => {
    const tx = db!.transaction(['prompts'], 'readwrite')
    tx.onerror = () => reject(tx.error)
    
    const store = tx.objectStore('prompts')
    const request = store.add({
      ...prompt,
      id,
      created_at: Date.now(),
      updated_at: Date.now(),
    })
    request.onsuccess = () => resolve(id)
    request.onerror = () => reject(request.error)
  })
}

export async function updatePrompt(id: string, updates: Partial<Prompt>): Promise<void> {
  return new Promise((resolve, reject) => {
    const tx = db!.transaction(['prompts'], 'readwrite')
    tx.onerror = () => reject(tx.error)
    
    const store = tx.objectStore('prompts')
    const getRequest = store.get(id)
    getRequest.onsuccess = () => {
      const prompt = getRequest.result
      if (prompt) {
        const updated = { ...prompt, ...updates, id, updated_at: Date.now() }
        const updateRequest = store.put(updated)
        updateRequest.onsuccess = () => resolve()
        updateRequest.onerror = () => reject(updateRequest.error)
      } else {
        reject(new Error('Prompt not found'))
      }
    }
  })
}

export async function deletePrompt(id: string): Promise<void> {
  return new Promise((resolve, reject) => {
    const tx = db!.transaction(['prompts'], 'readwrite')
    tx.onerror = () => reject(tx.error)
    
    const store = tx.objectStore('prompts')
    const request = store.delete(id)
    request.onsuccess = () => resolve()
    request.onerror = () => reject(request.error)
  })
}

export async function getConfig(key: string): Promise<string | null> {
  const store = await transaction('configs', 'readonly')
  return new Promise((resolve) => {
    const request = store.get(key)
    request.onsuccess = () => resolve(request.result?.value || null)
  })
}

export async function setConfig(key: string, value: string): Promise<void> {
  return new Promise((resolve, reject) => {
    const tx = db!.transaction(['configs'], 'readwrite')
    tx.onerror = () => reject(tx.error)
    
    const store = tx.objectStore('configs')
    const request = store.put({ key, value })
    request.onsuccess = () => resolve()
    request.onerror = () => reject(request.error)
  })
}

export async function exportData(): Promise<string> {
  const categories = await getCategories()
  const prompts = await getPrompts()
  return JSON.stringify({ categories, prompts }, null, 2)
}

export async function importData(jsonString: string): Promise<void> {
  const data = JSON.parse(jsonString)
  
  return new Promise((resolve, reject) => {
    const tx = db!.transaction(['categories', 'prompts'], 'readwrite')
    tx.onerror = () => reject(tx.error)
    tx.oncomplete = () => resolve()
    
    if (data.categories) {
      const categoryStore = tx.objectStore('categories')
      categoryStore.clear()
      data.categories.forEach((cat: Category) => {
        categoryStore.add(cat)
      })
    }
    
    if (data.prompts) {
      const promptStore = tx.objectStore('prompts')
      promptStore.clear()
      data.prompts.forEach((prompt: Prompt) => {
        promptStore.add(prompt)
      })
    }
  })
}
