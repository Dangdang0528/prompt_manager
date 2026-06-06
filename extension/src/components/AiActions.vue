<template>
  <div class="ai-actions">
    <div class="action-header">
      <span class="action-icon">✨</span>
      <span class="action-title">AI 辅助</span>
    </div>
    <div class="action-buttons">
      <button
        class="action-btn rate-btn"
        :class="{ loading: isRating }"
        :disabled="isRating || !enableRating"
        @click="$emit('rate')"
      >
        <span v-if="isRating" class="loading-spinner">⏳</span>
        <template v-else>
          <span class="btn-icon">⭐</span>
          <span class="btn-text">打分</span>
        </template>
      </button>
      <button
        class="action-btn polish-btn"
        :class="{ loading: isPolishing }"
        :disabled="isPolishing || !enablePolish"
        @click="$emit('polish')"
      >
        <span v-if="isPolishing" class="loading-spinner">⏳</span>
        <template v-else>
          <span class="btn-icon">✨</span>
          <span class="btn-text">润色</span>
        </template>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  isRating: boolean
  isPolishing: boolean
  enableRating: boolean
  enablePolish: boolean
}>()

defineEmits<{
  rate: []
  polish: []
}>()
</script>

<style scoped>
.ai-actions {
  padding: 12px;
  background: #FFFFFF;
  border-radius: 12px;
  border: 1px solid #E3EBE6;
  margin-bottom: 12px;
}

.action-header {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 10px;
}

.action-icon {
  font-size: 14px;
}

.action-title {
  font-size: 13px;
  font-weight: 600;
  color: #1A1E1C;
}

.action-buttons {
  display: flex;
  gap: 10px;
}

.action-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 10px;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.action-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.rate-btn {
  background: linear-gradient(135deg, #F4C94A, #F0B823);
  color: white;
}

.rate-btn:hover:not(:disabled) {
  opacity: 0.9;
}

.polish-btn {
  background: linear-gradient(135deg, #9B7AF0, #7B5AF0);
  color: white;
}

.polish-btn:hover:not(:disabled) {
  opacity: 0.9;
}

.btn-icon {
  font-size: 14px;
}

.btn-text {
  font-size: 13px;
}

.loading-spinner {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>
