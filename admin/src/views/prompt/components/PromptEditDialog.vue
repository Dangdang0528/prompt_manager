<template>
  <el-dialog
    v-model="visible"
    title="编辑提示词"
    width="800px"
    @close="handleClose"
  >
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="80px"
    >
      <el-form-item label="标题" prop="title">
        <el-input v-model="form.title" placeholder="请输入提示词标题" />
      </el-form-item>
      
      <el-form-item label="内容" prop="content">
        <el-input
          v-model="form.content"
          type="textarea"
          :rows="10"
          placeholder="请输入提示词内容"
        />
      </el-form-item>
      
      <el-form-item label="分类" prop="category_id">
        <el-select v-model="form.category_id" placeholder="选择分类" style="width: 100%">
          <el-option
            v-for="cat in categories"
            :key="cat.id"
            :label="cat.name"
            :value="cat.id"
          />
        </el-select>
      </el-form-item>
      
      <el-form-item label="标签">
        <el-select
          v-model="form.tags"
          multiple
          filterable
          allow-create
          default-first-option
          placeholder="输入或选择标签"
          style="width: 100%"
        >
          <el-option
            v-for="tag in allTags"
            :key="tag.name"
            :label="tag.name"
            :value="tag.name"
          />
        </el-select>
      </el-form-item>
    </el-form>
    
    <template #footer>
      <el-button @click="handleClose">取消</el-button>
      <el-button type="primary" :loading="saving" @click="handleSave">保存</el-button>
    </template>
  </el-dialog>
</template>

<script setup lang="ts">
import { ref, reactive, watch } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  prompt: any
  categories: any[]
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
  (e: 'success'): void
}>()
const visible = ref(false)
const formRef = ref()
const saving = ref(false)
const allTags = ref([])

const form = reactive({
  title: '',
  content: '',
  category_id: '',
  tags: [] as string[]
})

const rules = {
  title: [
    { required: true, message: '请输入标题', trigger: 'blur' },
    { min: 2, max: 100, message: '标题长度在 2-100 个字符', trigger: 'blur' }
  ],
  content: [
    { required: true, message: '请输入内容', trigger: 'blur' }
  ]
}

watch(() => props.modelValue, (val) => {
  visible.value = val
  if (val && props.prompt) {
    form.title = props.prompt.title
    form.content = props.prompt.content
    form.category_id = props.prompt.category_id || ''
    form.tags = props.prompt.tags || []
  }
})

watch(visible, (val) => {
  emit('update:modelValue', val)
})

const fetchTags = async () => {
  try {
    const response = await request.get('/tags')
    allTags.value = response.data
  } catch (error) {
    console.error('获取标签列表失败', error)
  }
}

const handleSave = async () => {
  if (!formRef.value) return
  
  await formRef.value.validate(async (valid) => {
    if (valid) {
      saving.value = true
      try {
        await request.put(`/prompts/${props.prompt.id}`, {
          title: form.title,
          content: form.content,
          category_id: form.category_id || null,
          tags: form.tags
        })
        
        ElMessage.success('保存成功')
        emit('success')
        handleClose()
      } catch (error) {
        ElMessage.error('保存失败')
      } finally {
        saving.value = false
      }
    }
  })
}

const handleClose = () => {
  visible.value = false
  formRef.value?.resetFields()
}

fetchTags()
</script>
