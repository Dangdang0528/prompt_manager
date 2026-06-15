<template>
  <div class="dashboard">
    <!-- 统计卡片 -->
    <el-row :gutter="20" class="stats-row">
      <el-col :xs="24" :sm="12" :lg="6">
        <div class="stat-card stat-prompt">
          <div class="stat-icon">
            <el-icon><Document /></el-icon>
          </div>
          <div class="stat-content">
            <div class="stat-value">{{ stats.promptCount }}</div>
            <div class="stat-label">提示词总量</div>
          </div>
        </div>
      </el-col>
      
      <el-col :xs="24" :sm="12" :lg="6">
        <div class="stat-card stat-category">
          <div class="stat-icon">
            <el-icon><Folder /></el-icon>
          </div>
          <div class="stat-content">
            <div class="stat-value">{{ stats.categoryCount }}</div>
            <div class="stat-label">分类数量</div>
          </div>
        </div>
      </el-col>
      
      <el-col :xs="24" :sm="12" :lg="6">
        <div class="stat-card stat-tag">
          <div class="stat-icon">
            <el-icon><PriceTag /></el-icon>
          </div>
          <div class="stat-content">
            <div class="stat-value">{{ stats.tagCount }}</div>
            <div class="stat-label">标签数量</div>
          </div>
        </div>
      </el-col>
      
      <el-col :xs="24" :sm="12" :lg="6">
        <div class="stat-card stat-favorite">
          <div class="stat-icon">
            <el-icon><Star /></el-icon>
          </div>
          <div class="stat-content">
            <div class="stat-value">{{ stats.favoriteCount }}</div>
            <div class="stat-label">收藏数量</div>
          </div>
        </div>
      </el-col>
    </el-row>
    
    <!-- 图表区域 -->
    <el-row :gutter="20" class="charts-row">
      <el-col :xs="24" :lg="12">
        <el-card class="chart-card">
          <template #header>
            <div class="card-header">
              <span>提示词分类占比</span>
            </div>
          </template>
          <div class="chart-container">
            <v-chart :option="categoryChartOption" autoresize />
          </div>
        </el-card>
      </el-col>
      
      <el-col :xs="24" :lg="12">
        <el-card class="chart-card">
          <template #header>
            <div class="card-header">
              <span>标签使用频率 TOP 10</span>
            </div>
          </template>
          <div class="chart-container">
            <v-chart :option="tagChartOption" autoresize />
          </div>
        </el-card>
      </el-col>
    </el-row>
    
    <el-row :gutter="20" class="charts-row">
      <el-col :xs="24" :lg="12">
        <el-card class="chart-card">
          <template #header>
            <div class="card-header">
              <span>今日新增提示词</span>
            </div>
          </template>
          <div class="chart-container">
            <v-chart :option="todayChartOption" autoresize />
          </div>
        </el-card>
      </el-col>
      
      <el-col :xs="24" :lg="12">
        <el-card class="chart-card">
          <template #header>
            <div class="card-header">
              <span>本周新增趋势</span>
            </div>
          </template>
          <div class="chart-container">
            <v-chart :option="weekChartOption" autoresize />
          </div>
        </el-card>
      </el-col>
    </el-row>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { use } from 'echarts/core'
import { CanvasRenderer } from 'echarts/renderers'
import { PieChart, BarChart, LineChart } from 'echarts/charts'
import { TitleComponent, TooltipComponent, LegendComponent, GridComponent } from 'echarts/components'
import VChart from 'vue-echarts'
import request from '@/utils/request'

use([CanvasRenderer, PieChart, BarChart, LineChart, TitleComponent, TooltipComponent, LegendComponent, GridComponent])

const stats = reactive({
  promptCount: 0,
  categoryCount: 0,
  tagCount: 0,
  favoriteCount: 0
})

const categoryChartOption = ref({})
const tagChartOption = ref({})
const todayChartOption = ref({})
const weekChartOption = ref({})

// 获取统计数据
const fetchStats = async () => {
  try {
    const response = await request.get('/dashboard/stats')
    const data = response.data
    stats.promptCount = data.promptCount || 0
    stats.categoryCount = data.categoryCount || 0
    stats.tagCount = data.tagCount || 0
    stats.favoriteCount = data.favoriteCount || 0
  } catch (error) {
    console.error('获取统计数据失败:', error)
  }
}

// 获取分类统计
const fetchCategoryStats = async () => {
  try {
    const response = await request.get('/dashboard/category-stats')
    const data = response.data
    categoryChartOption.value = {
        tooltip: {
          trigger: 'item',
          formatter: '{b}: {c} ({d}%)'
        },
        legend: {
          orient: 'vertical',
          left: 'left'
        },
        series: [
          {
            type: 'pie',
            radius: ['40%', '70%'],
            avoidLabelOverlap: false,
            itemStyle: {
              borderRadius: 10,
              borderColor: '#fff',
              borderWidth: 2
            },
            label: {
              show: false,
              position: 'center'
            },
            emphasis: {
              label: {
                show: true,
                fontSize: 20,
                fontWeight: 'bold'
              }
            },
            labelLine: {
              show: false
            },
            data: data.map((item: any) => ({
              name: item.name,
              value: item.count
            }))
          }
        ]
      }
  } catch (error) {
    console.error('获取分类统计失败:', error)
  }
}

// 获取标签统计
const fetchTagStats = async () => {
  try {
    const response = await request.get('/dashboard/tag-stats')
    const data = response.data
    tagChartOption.value = {
        tooltip: {
          trigger: 'axis',
          axisPointer: {
            type: 'shadow'
          }
        },
        grid: {
          left: '3%',
          right: '4%',
          bottom: '3%',
          containLabel: true
        },
        xAxis: {
          type: 'value'
        },
        yAxis: {
          type: 'category',
          data: data.map((item: any) => item.tag).reverse()
        },
        series: [
          {
            type: 'bar',
            data: data.map((item: any) => item.count).reverse(),
            itemStyle: {
              color: '#409eff'
            }
          }
        ]
      }
  } catch (error) {
    console.error('获取标签统计失败:', error)
  }
}

// 获取每日统计
const fetchDailyStats = async () => {
  try {
    const response = await request.get('/dashboard/daily-stats')
    const data = response.data
      
      // 今日统计
      const todayData = data.today || []
      const todayHours = Array.from({ length: 24 }, (_, i) => i)
      const todayValues = todayHours.map(hour => {
        const item = todayData.find((d: any) => d.hour === hour)
        return item ? item.count : 0
      })
      
      todayChartOption.value = {
        tooltip: {
          trigger: 'axis'
        },
        grid: {
          left: '3%',
          right: '4%',
          bottom: '3%',
          containLabel: true
        },
        xAxis: {
          type: 'category',
          data: todayHours.map(h => `${h}:00`)
        },
        yAxis: {
          type: 'value'
        },
        series: [
          {
            name: '新增提示词',
            type: 'line',
            smooth: true,
            data: todayValues,
            areaStyle: {
              color: 'rgba(64, 158, 255, 0.2)'
            },
            itemStyle: {
              color: '#409eff'
            }
          }
        ]
      }
      
      // 本周统计
      const weekData = data.week || []
      const weekDays = ['周一', '周二', '周三', '周四', '周五', '周六', '周日']
      const weekValues = weekDays.map((day, index) => {
        const item = weekData.find((d: any) => d.day_of_week === index + 1)
        return item ? item.count : 0
      })
      
      weekChartOption.value = {
        tooltip: {
          trigger: 'axis'
        },
        grid: {
          left: '3%',
          right: '4%',
          bottom: '3%',
          containLabel: true
        },
        xAxis: {
          type: 'category',
          data: weekDays
        },
        yAxis: {
          type: 'value'
        },
        series: [
          {
            name: '新增提示词',
            type: 'line',
            smooth: true,
            data: weekValues,
            areaStyle: {
              color: 'rgba(103, 194, 58, 0.2)'
            },
            itemStyle: {
              color: '#67c23a'
            }
          }
        ]
      }
  } catch (error) {
    console.error('获取每日统计失败:', error)
  }
}

onMounted(() => {
  fetchStats()
  fetchCategoryStats()
  fetchTagStats()
  fetchDailyStats()
})
</script>

<style scoped lang="scss">
.dashboard {
  .stats-row {
    margin-bottom: 20px;
    
    .stat-card {
      background: white;
      border-radius: 8px;
      padding: 20px;
      display: flex;
      align-items: center;
      box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.1);
      
      .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-right: 20px;
      }
      
      .stat-content {
        flex: 1;
        
        .stat-value {
          font-size: 28px;
          font-weight: bold;
          color: #333;
          margin-bottom: 5px;
        }
        
        .stat-label {
          font-size: 14px;
          color: #999;
        }
      }
    }
    
    .stat-prompt .stat-icon {
      background: rgba(64, 158, 255, 0.1);
      color: #409eff;
    }
    
    .stat-category .stat-icon {
      background: rgba(103, 194, 58, 0.1);
      color: #67c23a;
    }
    
    .stat-tag .stat-icon {
      background: rgba(230, 162, 60, 0.1);
      color: #e6a23c;
    }
    
    .stat-favorite .stat-icon {
      background: rgba(245, 108, 108, 0.1);
      color: #f56c6c;
    }
  }
  
  .charts-row {
    margin-bottom: 20px;
    
    .chart-card {
      background: white;
      border-radius: 8px;
      box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.1);
      
      .card-header {
        font-size: 16px;
        font-weight: bold;
      }
      
      .chart-container {
        height: 300px;
      }
    }
  }
}
</style>
