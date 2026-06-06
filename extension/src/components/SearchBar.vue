<template>
  <div class="search-bar">
    <Search class="search-icon" :size="18" />
    <input
      type="text"
      class="search-input"
      :placeholder="placeholder"
      :value="modelValue"
      @input="handleInput"
      @keyup.enter="handleEnter"
    />
    <button
      v-if="modelValue"
      class="clear-btn"
      @click="handleClear"
    >
      <X :size="16" />
    </button>
  </div>
</template>

<script setup lang="ts">
import { Search, X } from 'lucide-vue-next'

defineProps<{
  modelValue: string
  placeholder?: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
  'search': [value: string]
}>()

function handleInput(event: Event) {
  const target = event.target as HTMLInputElement
  emit('update:modelValue', target.value)
}

function handleEnter(event: Event) {
  const target = event.target as HTMLInputElement
  emit('search', target.value)
}

function handleClear() {
  emit('update:modelValue', '')
}
</script>

<style scoped>
.search-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  background: #F4F7F5;
  border-radius: 10px;
  border: 1px solid #E3EBE6;
}

.search-icon {
  color: #6B7A72;
  flex-shrink: 0;
}

.search-input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 14px;
  color: #1A1E1C;
  outline: none;
}

.search-input::placeholder {
  color: #6B7A72;
}

.clear-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  border: none;
  background: transparent;
  color: #6B7A72;
  cursor: pointer;
  border-radius: 50%;
  transition: background-color 0.2s;
}

.clear-btn:hover {
  background: rgba(0, 0, 0, 0.05);
}
</style>
