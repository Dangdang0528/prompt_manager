<template>
  <div class="heatmap-view">
    <el-row :gutter="20">
      <!-- 热度排行榜 -->
      <el-col :xs="24" :lg="12">
        <el-card>
          <template #header>
            <div class="card-header">
              <span>热门提示词 TOP 10</span>
            </div>
          </template>
          
          <el-table :data="topPrompts" v-loading="loading">
            <el-table-column type="index" label="排名" width="60" />
            <el-table-column prop="title" label="标题" min-width="200" show-overflow-tooltip />
            <el-table-column prop="total_views" label="总浏览" width="100" sortable />
            <el-table-column prop="unique_viewers" label="独立访客" width="100" />
          </el-table>
        </el-card>
      </el-col>
      
      <!-- 访问趋势图 -->
      <el-col :xs="24" :lg="12">
        <el-card>
          <template #header>
            <div class="card-header">
              <span>访问趋势（最近7天）</span>
            </div>
          </template>
          
          <div class="chart-container">
            <v-chart :option="trendChartOption" autoresize v-loading="loading" />
          </div>
        </el-card>
      </el-col>
    </el-row>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { use } from 'echarts/core'
import { CanvasRenderer } from 'echarts/renderers'
import { LineChart } from 'echarts/charts'
import { TitleComponent, TooltipComponent, GridComponent } from 'echarts/components'
import VChart from 'vue-echarts'
import request from '@/utils/request'

use([CanvasRenderer, LineChart, TitleComponent, TooltipComponent, GridComponent])
const loading = ref(false)
const topPrompts = ref([])
const trendData = ref([])

const trendChartOption = ref({})

const fetchStats = async () => {
  loading.value = true
  try {
    const response = await request.get('/logs/prompt-stats')
    
    const data = response.data
    topPrompts.value = data.top_prompts || []
    trendData.value = data.trend || []
      
      // 渲染趋势图
      trendChartOption.value = {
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
          data: trendData.value.map(d => d.date)
        },
        yAxis: {
          type: 'value'
        },
        series: [
          {
            name: '浏览量',
            type: 'line',
            smooth: true,
            data: trendData.value.map(d => d.count),
            areaStyle: {
              color: 'rgba(64, 158, 255, 0.2)'
            },
            itemStyle: {
              color: '#409eff'
            }
          }
        ]
      }
  } catch (error) {
    ElMessage.error('获取热度统计数据失败')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchStats()
})
</script>

<style scoped lang="scss">
.heatmap-view {
  .chart-container {
    height: 300px;
  }
}
</style>
