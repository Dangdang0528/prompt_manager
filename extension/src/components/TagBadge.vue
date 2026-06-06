<template>
  <span class="tag-badge" :class="{ removable: removable }">
    {{ label }}
    <button v-if="removable" class="remove-btn" @click.stop="handleRemove">
      <X :size="14" />
    </button>
  </span>
</template>

<script setup lang="ts">
import { X } from 'lucide-vue-next'

defineProps<{
  label: string
  removable?: boolean
}>()

const emit = defineEmits<{
  remove: []
}>()

function handleRemove() {
  emit('remove')
}
</script>

<style scoped>
.tag-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  background: rgba(93, 201, 148, 0.15);
  color: #5DC994;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 500;
}

.tag-badge.removable {
  padding: 4px 6px 4px 10px;
}

.remove-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
  border: none;
  background: transparent;
  color: #6B7A72;
  cursor: pointer;
  border-radius: 50%;
  transition: background-color 0.2s;
}

.remove-btn:hover {
  background: rgba(0, 0, 0, 0.05);
}
</style>
