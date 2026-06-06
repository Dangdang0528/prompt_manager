<template>
  <div class="polish-result">
    <div class="result-header">
      <span class="result-icon">✨</span>
      <span class="result-title">润色结果</span>
      <button class="close-btn" @click="$emit('close')">×</button>
    </div>
    <div class="polish-content">
      <textarea
        :value="result.content"
        readonly
        class="polish-text"
      ></textarea>
      <button class="copy-btn" @click="copyContent">
        {{ copied ? '已复制' : '复制' }}
      </button>
    </div>
    <div v-if="result.suggestions.length" class="suggestions">
      <div class="suggestions-title">改进建议：</div>
      <div
        v-for="(suggestion, index) in result.suggestions"
        :key="index"
        class="suggestion-item"
      >
        <span class="suggestion-number">{{ index + 1 }}.</span>
        <span class="suggestion-text">{{ suggestion }}</span>
      </div>
    </div>
    <div class="result-actions">
      <button class="apply-btn" @click="$emit('apply', result.content)">
        应用润色结果
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import type { PolishResult } from '@/types'

defineProps<{
  result: PolishResult
}>()

const emit = defineEmits<{
  close: []
  apply: [content: string]
}>()

const copied = ref(false)

async function copyContent() {
  try {
    await navigator.clipboard.writeText(copied.value ? '' : '')
    // 实际复制在下面处理
    const textarea = document.querySelector('.polish-text') as HTMLTextAreaElement
    if (textarea) {
      await navigator.clipboard.writeText(textarea.value)
      copied.value = true
      setTimeout(() => {
        copied.value = false
      }, 2000)
    }
  } catch (error) {
    console.error('复制失败:', error)
  }
}
</script>

<style scoped>
.polish-result {
  padding: 14px;
  background: #FFFFFF;
  border-radius: 12px;
  border: 1px solid #E3EBE6;
  margin-bottom: 12px;
}

.result-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}

.result-icon {
  font-size: 16px;
}

.result-title {
  font-size: 14px;
  font-weight: 600;
  color: #1A1E1C;
  flex: 1;
}

.close-btn {
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  border: none;
  font-size: 18px;
  color: #6B7A72;
  cursor: pointer;
  border-radius: 4px;
}

.close-btn:hover {
  background: #F4F7F5;
}

.polish-content {
  position: relative;
  margin-bottom: 12px;
}

.polish-text {
  width: 100%;
  min-height: 100px;
  padding: 12px;
  background: rgba(155, 122, 240, 0.1);
  border: 1px solid rgba(155, 122, 240, 0.2);
  border-radius: 8px;
  font-size: 13px;
  color: #1A1E1C;
  line-height: 1.5;
  resize: vertical;
}

.copy-btn {
  position: absolute;
  top: 8px;
  right: 8px;
  padding: 4px 12px;
  background: #9B7AF0;
  color: white;
  border: none;
  border-radius: 6px;
  font-size: 12px;
  cursor: pointer;
}

.copy-btn:hover {
  opacity: 0.9;
}

.suggestions {
  padding: 10px;
  background: rgba(155, 122, 240, 0.08);
  border-radius: 8px;
  margin-bottom: 12px;
}

.suggestions-title {
  font-size: 12px;
  font-weight: 600;
  color: #1A1E1C;
  margin-bottom: 8px;
}

.suggestion-item {
  display: flex;
  gap: 6px;
  margin-bottom: 6px;
  font-size: 12px;
}

.suggestion-item:last-child {
  margin-bottom: 0;
}

.suggestion-number {
  font-weight: 600;
  color: #9B7AF0;
}

.suggestion-text {
  color: #6B7A72;
  line-height: 1.4;
}

.result-actions {
  display: flex;
  gap: 10px;
}

.apply-btn {
  flex: 1;
  padding: 10px;
  background: #5DC994;
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.apply-btn:hover {
  opacity: 0.9;
}
</style>
