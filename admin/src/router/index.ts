import { createRouter, createWebHistory, RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes: RouteRecordRaw[] = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/login/LoginView.vue'),
    meta: { requiresAuth: false, title: '登录' }
  },
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    redirect: '/dashboard',
    meta: { requiresAuth: true },
    children: [
      {
        path: 'dashboard',
        name: 'Dashboard',
        component: () => import('@/views/dashboard/DashboardView.vue'),
        meta: { title: '仪表盘', icon: 'Odometer' }
      },
      {
        path: 'prompts',
        name: 'PromptList',
        component: () => import('@/views/prompt/PromptListView.vue'),
        meta: { title: '提示词管理', icon: 'Document' }
      },
      {
        path: 'categories',
        name: 'Category',
        component: () => import('@/views/category/CategoryView.vue'),
        meta: { title: '分类管理', icon: 'Folder' }
      },
      {
        path: 'tags',
        name: 'Tag',
        component: () => import('@/views/tag/TagView.vue'),
        meta: { title: '标签管理', icon: 'PriceTag' }
      },
      {
        path: 'members',
        name: 'Member',
        component: () => import('@/views/member/MemberView.vue'),
        meta: { title: '会员管理', icon: 'User' }
      },
      {
        path: 'favorites',
        name: 'Favorite',
        component: () => import('@/views/favorite/FavoriteView.vue'),
        meta: { title: '收藏管理', icon: 'Star' }
      },
      {
        path: 'logs',
        name: 'AccessLog',
        component: () => import('@/views/log/AccessLogView.vue'),
        meta: { title: '访问日志', icon: 'Clock' }
      },
      {
        path: 'heatmap',
        name: 'Heatmap',
        component: () => import('@/views/heatmap/HeatmapView.vue'),
        meta: { title: '热度分析', icon: 'TrendCharts' }
      }
    ]
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/dashboard'
  }
]

const router = createRouter({
  history: createWebHistory('/admin/'),
  routes
})

// 路由守卫
router.beforeEach((to, from, next) => {
  const authStore = useAuthStore()
  
  // 设置页面标题
  if (to.meta.title) {
    document.title = `${to.meta.title} - 提示词管理后台`
  }
  
  // 检查是否需要认证
  if (to.meta.requiresAuth !== false) {
    if (!authStore.isLoggedIn) {
      next('/login')
      return
    }
  }
  
  // 如果已登录访问登录页，跳转到首页
  if (to.path === '/login' && authStore.isLoggedIn) {
    next('/dashboard')
    return
  }
  
  next()
})

export default router