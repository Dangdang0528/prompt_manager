<template>
  <div class="access-log-view">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>访问日志</span>
        </div>
      </template>
      
      <!-- 筛选条件 -->
      <div class="filter-form">
        <el-form :inline="true" :model="filterForm">
          <el-form-item label="用户ID">
            <el-input v-model="filterForm.member_id" placeholder="输入用户ID" clearable @change="fetchLogs" />
          </el-form-item>
          <el-form-item label="日期范围">
            <el-date-picker
              v-model="filterForm.dateRange"
              type="daterange"
              range-separator="至"
              start-placeholder="开始日期"
              end-placeholder="结束日期"
              value-format="YYYY-MM-DD"
              @change="fetchLogs"
            />
          </el-form-item>
        </el-form>
      </div>
      
      <el-table :data="logList" v-loading="loading">
        <el-table-column prop="id" label="日志ID" width="100" />
        <el-table-column prop="member_name" label="用户" width="120">
          <template #default="{ row }">
            {{ row.member_name || '游客' }}
          </template>
        </el-table-column>
        <el-table-column prop="page_path" label="页面路径" min-width="200" show-overflow-tooltip />
        <el-table-column prop="stay_duration" label="停留时长" width="100">
          <template #default="{ row }">
            {{ row.stay_duration }}秒
          </template>
        </el-table-column>
        <el-table-column prop="ip_address" label="IP地址" width="130" />
        <el-table-column prop="created_at" label="访问时间" width="180">
          <template #default="{ row }">
            {{ formatDate(row.created_at) }}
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
          @size-change="fetchLogs"
          @current-change="fetchLogs"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'
const loading = ref(false)
const logList = ref([])

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0
})

const filterForm = reactive({
  member_id: '',
  dateRange: []
})

const fetchLogs = async () => {
  loading.value = true
  try {
    const params: any = {
      page: pagination.page,
      pageSize: pagination.pageSize
    }
    
    if (filterForm.member_id) params.member_id = filterForm.member_id
    if (filterForm.dateRange?.length === 2) {
      params.start_date = filterForm.dateRange[0]
      params.end_date = filterForm.dateRange[1]
    }
    
    const response = await request.get('/logs/access', { params })
    
    logList.value = response.data.list
    pagination.total = response.data.pagination.total
  } catch (error) {
    ElMessage.error('获取日志列表失败')
  } finally {
    loading.value = false
  }
}

const formatDate = (dateStr: string) => {
  return new Date(dateStr).toLocaleString('zh-CN')
}

onMounted(() => {
  fetchLogs()
})
</script>

<style scoped lang="scss">
.access-log-view {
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
