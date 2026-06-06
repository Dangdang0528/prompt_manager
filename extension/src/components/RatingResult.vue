<template>
  <div class="rating-result">
    <div class="result-header">
      <span class="result-icon">⭐</span>
      <span class="result-title">评分结果</span>
      <button class="close-btn" @click="$emit('close')">×</button>
    </div>
    <div class="rating-stars">
      <span
        v-for="i in 5"
        :key="i"
        class="star"
        :class="{ filled: i <= result.score }"
      >★</span>
    </div>
    <div class="rating-score">{{ result.score }} 星</div>
    <div class="rating-reason">{{ result.reason }}</div>
  </div>
</template>

<script setup lang="ts">
import type { RatingResult } from '@/types'

defineProps<{
  result: RatingResult
}>()

defineEmits<{
  close: []
}>()
</script>

<style scoped>
.rating-result {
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

.rating-stars {
  display: flex;
  gap: 4px;
  margin-bottom: 8px;
}

.star {
  font-size: 20px;
  color: #E3EBE6;
}

.star.filled {
  color: #F4C94A;
}

.rating-score {
  font-size: 18px;
  font-weight: 700;
  color: #F4C94A;
  margin-bottom: 8px;
}

.rating-reason {
  font-size: 13px;
  color: #6B7A72;
  line-height: 1.5;
}
</style>
