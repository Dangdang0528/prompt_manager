<template>
  <div class="prompt-list">
    <!-- 搜索筛选区域 -->
    <el-card class="filter-card">
      <el-form :inline="true" :model="filterForm" class="filter-form">
        <el-form-item label="关键词">
          <el-input
            v-model="filterForm.search"
            placeholder="搜索标题或内容"
            clearable
            @keyup.enter="handleFilter"
          />
        </el-form-item>
        
        <el-form-item label="分类">
          <el-select
            v-model="filterForm.category_id"
            placeholder="选择分类"
            clearable
            @change="handleFilter"
            style="width: 200px;"
          >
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
            v-model="filterForm.tag"
            placeholder="选择标签"
            clearable
            @change="handleFilter"
            style="width: 200px;"
          >
            <el-option
              v-for="tag in tags"
              :key="tag.name"
              :label="tag.name"
              :value="tag.name"
            />
          </el-select>
        </el-form-item>
        
        <el-form-item label="日期范围">
          <el-date-picker
            v-model="filterForm.dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
            @change="handleFilter"
          />
        </el-form-item>
        
        <el-form-item>
          <el-button type="primary" @click="handleFilter">搜索</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>
    
    <!-- 批量操作按钮 -->
    <div class="batch-actions">
      <el-checkbox v-model="checkAll" :indeterminate="isIndeterminate" @change="handleCheckAllChange">
        全选
      </el-checkbox>
      <el-button type="danger" :disabled="selectedIds.length === 0" @click="handleBatchDelete">
        批量删除
      </el-button>
      <el-button :disabled="selectedIds.length === 0" @click="handleBatchHide">
        批量隐藏
      </el-button>
      <el-button :disabled="selectedIds.length === 0" @click="handleBatchShow">
        批量显示
      </el-button>
      <span class="selected-count" v-if="selectedIds.length > 0">
        已选择 {{ selectedIds.length }} 项
      </span>
    </div>
    
    <!-- 数据表格 -->
    <el-card class="table-card">
      <el-table
        ref="tableRef"
        :data="promptList"
        @selection-change="handleSelectionChange"
        v-loading="loading"
      >
        <el-table-column type="selection" width="55" />
        
        <el-table-column prop="id" label="编号" width="100" />
        
        <el-table-column prop="created_at" label="创建时间" width="180">
          <template #default="{ row }">
            {{ formatDate(row.created_at) }}
          </template>
        </el-table-column>
        
        <el-table-column prop="title" label="标题" min-width="200" show-overflow-tooltip />
        
        <el-table-column prop="category" label="分类" width="120">
          <template #default="{ row }">
            {{ row.category_name || row.category || '未分类' }}
          </template>
        </el-table-column>
        
        <el-table-column prop="tags" label="标签" width="200">
          <template #default="{ row }">
            <el-tag
              v-for="tag in row.tags"
              :key="tag"
              size="small"
              style="margin-right: 5px;"
            >
              {{ tag }}
            </el-tag>
          </template>
        </el-table-column>
        
        <el-table-column prop="is_hidden" label="状态" width="80">
          <template #default="{ row }">
            <el-tag :type="row.is_hidden ? 'info' : 'success'" size="small">
              {{ row.is_hidden ? '已隐藏' : '正常' }}
            </el-tag>
          </template>
        </el-table-column>
        
        <el-table-column label="操作" width="200" fixed="right">
          <template #default="{ row }">
            <el-button link type="primary" @click="handleEdit(row)">编辑</el-button>
            <el-button link type="warning" @click="handleToggleHidden(row)">
              {{ row.is_hidden ? '显示' : '隐藏' }}
            </el-button>
            <el-button link type="danger" @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      
      <!-- 分页 -->
      <div class="pagination">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="handleSizeChange"
          @current-change="handlePageChange"
        />
      </div>
    </el-card>
    
    <!-- 编辑弹窗 -->
    <PromptEditDialog
      v-model="editDialogVisible"
      :prompt="currentPrompt"
      :categories="categories"
      @success="handleEditSuccess"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, computed } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
import PromptEditDialog from './components/PromptEditDialog.vue'
const loading = ref(false)
const editDialogVisible = ref(false)
const currentPrompt = ref<any>(null)
const promptList = ref([])
const categories = ref([])
const tags = ref([])
const selectedIds = ref<string[]>([])
const checkAll = ref(false)
const isIndeterminate = ref(false)
const tableRef = ref()

const filterForm = reactive({
  search: '',
  category_id: '',
  tag: '',
  dateRange: []
})

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0
})

// 获取提示词列表
const fetchPrompts = async () => {
  loading.value = true
  try {
    const params: any = {
      page: pagination.page,
      pageSize: pagination.pageSize
    }
    
    if (filterForm.search) params.search = filterForm.search
    if (filterForm.category_id) params.category_id = filterForm.category_id
    if (filterForm.tag) params.tag = filterForm.tag
    if (filterForm.dateRange?.length === 2) {
      params.start_date = filterForm.dateRange[0]
      params.end_date = filterForm.dateRange[1]
    }
    
    const response = await request.get('/prompts', { params })
    promptList.value = response.data.list || response.data
    pagination.total = response.data.total || response.data.length
  } catch (error) {
    ElMessage.error('获取提示词列表失败')
  } finally {
    loading.value = false
  }
}

// 获取分类列表
const fetchCategories = async () => {
  try {
    const response = await request.get('/categories')
    categories.value = response.data
  } catch (error) {
    console.error('获取分类列表失败', error)
  }
}

// 获取标签列表
const fetchTags = async () => {
  try {
    const response = await request.get('/tags')
    tags.value = response.data
  } catch (error) {
    console.error('获取标签列表失败', error)
  }
}

// 搜索筛选
const handleFilter = () => {
  pagination.page = 1
  fetchPrompts()
}

// 重置筛选
const handleReset = () => {
  filterForm.search = ''
  filterForm.category_id = ''
  filterForm.tag = ''
  filterForm.dateRange = []
  handleFilter()
}

// 分页
const handleSizeChange = () => {
  fetchPrompts()
}

const handlePageChange = () => {
  fetchPrompts()
}

// 全选
const handleCheckAllChange = (val: boolean) => {
  selectedIds.value = val ? promptList.value.map(p => p.id) : []
  isIndeterminate.value = false
}

const handleSelectionChange = (selection: any[]) => {
  selectedIds.value = selection.map(s => s.id)
  checkAll.value = selection.length === promptList.value.length
  isIndeterminate.value = selection.length > 0 && selection.length < promptList.value.length
}

// 编辑
const handleEdit = (row: any) => {
  currentPrompt.value = row
  editDialogVisible.value = true
}

const handleEditSuccess = () => {
  fetchPrompts()
}

// 删除
const handleDelete = async (row: any) => {
  try {
    await ElMessageBox.confirm(`确定要删除提示词"${row.title}"吗？`, '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
    
    await request.delete(`/prompts/${row.id}`)
    
    ElMessage.success('删除成功')
    fetchPrompts()
  } catch {
    // 取消操作
  }
}

// 切换隐藏状态
const handleToggleHidden = async (row: any) => {
  try {
    await request.put(`/prompts/${row.id}/toggle-hidden`)
    
    ElMessage.success(row.is_hidden ? '已显示' : '已隐藏')
    fetchPrompts()
  } catch (error) {
    ElMessage.error('操作失败')
  }
}

// 批量删除
const handleBatchDelete = async () => {
  try {
    await ElMessageBox.confirm(`确定要删除选中的 ${selectedIds.value.length} 条提示词吗？`, '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
    
    await request.post('/prompts/batch-delete', { ids: selectedIds.value })
    
    ElMessage.success('批量删除成功')
    selectedIds.value = []
    fetchPrompts()
  } catch {
    // 取消操作
  }
}

// 批量隐藏
const handleBatchHide = async () => {
  try {
    await request.post('/prompts/batch-toggle', { ids: selectedIds.value, action: 'hide' })
    
    ElMessage.success('批量隐藏成功')
    selectedIds.value = []
    fetchPrompts()
  } catch {
    ElMessage.error('操作失败')
  }
}

// 批量显示
const handleBatchShow = async () => {
  try {
    await request.post('/prompts/batch-toggle', { ids: selectedIds.value, action: 'show' })
    
    ElMessage.success('批量显示成功')
    selectedIds.value = []
    fetchPrompts()
  } catch {
    ElMessage.error('操作失败')
  }
}

// 格式化日期
const formatDate = (dateStr: string) => {
  const date = new Date(dateStr)
  return date.toLocaleString('zh-CN')
}

onMounted(() => {
  fetchPrompts()
  fetchCategories()
  fetchTags()
})
</script>

<style scoped lang="scss">
.prompt-list {
  .filter-card {
    margin-bottom: 20px;
  }
  
  .batch-actions {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    
    .selected-count {
      color: #999;
      font-size: 14px;
    }
  }
  
  .table-card {
    .pagination {
      margin-top: 20px;
      display: flex;
      justify-content: flex-end;
    }
  }
}
</style>
