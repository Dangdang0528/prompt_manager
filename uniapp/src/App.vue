<script setup lang="ts">
import { onLaunch, onShow, onHide } from '@dcloudio/uni-app'
import { useThemeStore } from '@/stores/theme'

const themeStore = useThemeStore()

onLaunch(() => {
  themeStore.loadTheme()
})

onShow(() => {})

onHide(() => {})
</script>

<style lang="scss">
@import './styles/global.scss';
</style>
<style>
/* 直接针对 uni-scroll-view 标签进行全局样式重置 */
uni-scroll-view {
  width: auto !important;
}
</style>