<template>
  <div class="tag-view">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>标签管理</span>
        </div>
      </template>
      
      <el-table :data="tagList" v-loading="loading">
        <el-table-column prop="name" label="标签名称" />
        <el-table-column prop="count" label="使用次数" width="120" sortable />
        <el-table-column label="操作" width="200">
          <template #default="{ row }">
            <el-button link type="primary" @click="handleEdit(row)">重命名</el-button>
            <el-button link type="danger" @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>
    
    <!-- 重命名弹窗 -->
    <el-dialog v-model="dialogVisible" title="重命名标签" width="400px">
      <el-form ref="formRef" :model="form" :rules="rules" label-width="80px">
        <el-form-item label="标签名称" prop="name">
          <el-input v-model="form.name" placeholder="请输入新名称" />
        </el-form-item>
      </el-form>
      
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="handleSave">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
const loading = ref(false)
const saving = ref(false)
const dialogVisible = ref(false)
const formRef = ref()
const tagList = ref([])

const form = reactive({
  oldName: '',
  name: ''
})

const rules = {
  name: [
    { required: true, message: '请输入标签名称', trigger: 'blur' },
    { min: 1, max: 50, message: '长度在 1-50 个字符', trigger: 'blur' }
  ]
}

const fetchTags = async () => {
  loading.value = true
  try {
    const response = await request.get('/tags')
    tagList.value = response.data
  } catch (error) {
    ElMessage.error('获取标签列表失败')
  } finally {
    loading.value = false
  }
}

const handleEdit = (row: any) => {
  form.oldName = row.name
  form.name = row.name
  dialogVisible.value = true
}

const handleSave = async () => {
  if (!formRef.value) return
  
  await formRef.value.validate(async (valid) => {
    if (valid) {
      saving.value = true
      try {
        await request.put(`/tags/${encodeURIComponent(form.oldName)}`, { name: form.name })
        
        ElMessage.success('更新成功')
        dialogVisible.value = false
        fetchTags()
      } catch (error) {
        ElMessage.error('更新失败')
      } finally {
        saving.value = false
      }
    }
  })
}

const handleDelete = async (row: any) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除标签"${row.name}"吗？该标签已被 ${row.count} 条提示词使用，删除后将从所有提示词中移除。`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )
    
    await request.delete(`/tags/${encodeURIComponent(row.name)}`)
    
    ElMessage.success('删除成功')
    fetchTags()
  } catch (error: any) {
    if (error !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

onMounted(() => {
  fetchTags()
})
</script>

<style scoped lang="scss">
.tag-view {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
}
</style>
