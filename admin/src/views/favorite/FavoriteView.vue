<template>
  <div class="favorite-view">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>收藏管理</span>
        </div>
      </template>
      
      <!-- 筛选条件 -->
      <div class="filter-form">
        <el-form :inline="true" :model="filterForm">
          <el-form-item label="用户ID">
            <el-input v-model="filterForm.member_id" placeholder="输入用户ID" clearable @change="fetchFavorites" />
          </el-form-item>
          <el-form-item label="提示词ID">
            <el-input v-model="filterForm.prompt_id" placeholder="输入提示词ID" clearable @change="fetchFavorites" />
          </el-form-item>
          <el-form-item label="日期范围">
            <el-date-picker
              v-model="filterForm.dateRange"
              type="daterange"
              range-separator="至"
              start-placeholder="开始日期"
              end-placeholder="结束日期"
              value-format="YYYY-MM-DD"
              @change="fetchFavorites"
            />
          </el-form-item>
        </el-form>
      </div>
      
      <el-table :data="favoriteList" v-loading="loading">
        <el-table-column prop="id" label="收藏ID" width="100" />
        <el-table-column prop="member_name" label="用户" width="120" />
        <el-table-column prop="prompt_title" label="提示词" min-width="200" show-overflow-tooltip />
        <el-table-column prop="created_at" label="收藏时间" width="180">
          <template #default="{ row }">
            {{ formatDate(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="100">
          <template #default="{ row }">
            <el-button link type="danger" @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      
      <div class="pagination">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next"
          @size-change="fetchFavorites"
          @current-change="fetchFavorites"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
const loading = ref(false)
const favoriteList = ref([])

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0
})

const filterForm = reactive({
  member_id: '',
  prompt_id: '',
  dateRange: []
})

const fetchFavorites = async () => {
  loading.value = true
  try {
    const params: any = {
      page: pagination.page,
      pageSize: pagination.pageSize
    }
    
    if (filterForm.member_id) params.member_id = filterForm.member_id
    if (filterForm.prompt_id) params.prompt_id = filterForm.prompt_id
    if (filterForm.dateRange?.length === 2) {
      params.start_date = filterForm.dateRange[0]
      params.end_date = filterForm.dateRange[1]
    }
    
    const response = await request.get('/favorites', { params })
    
    favoriteList.value = response.data.list
    pagination.total = response.data.pagination.total
  } catch (error) {
    ElMessage.error('获取收藏列表失败')
  } finally {
    loading.value = false
  }
}

const handleDelete = async (row: any) => {
  try {
    await ElMessageBox.confirm('确定要删除这条收藏记录吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
    
    await axios.delete(`${import.meta.env.VITE_API_BASE_URL}/favorites/${row.id}`, {
      headers: {
        Authorization: `Bearer ${authStore.accessToken}`
      }
    })
    
    ElMessage.success('删除成功')
    fetchFavorites()
  } catch (error: any) {
    if (error !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

const formatDate = (dateStr: string) => {
  return new Date(dateStr).toLocaleString('zh-CN')
}

onMounted(() => {
  fetchFavorites()
})
</script>

<style scoped lang="scss">
.favorite-view {
  .filter-form {
    margin-bottom: 20px;
  }
  
  .pagination {
    margin-top: 20px;
    display: flex;
    justify-content: flex-end;
  }
}
</style>
