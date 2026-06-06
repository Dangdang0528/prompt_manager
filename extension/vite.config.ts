import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { resolve } from 'path'
import { copyFileSync, mkdirSync, existsSync } from 'fs'

export default defineConfig({
  plugins: [
    vue(),
    {
      name: 'copy-manifest',
      closeBundle() {
        const distDir = resolve(__dirname, 'dist')
        
        // 复制 manifest.json
        copyFileSync(
          resolve(__dirname, 'manifest.json'),
          resolve(distDir, 'manifest.json')
        )
        
        // 复制 background.js (如果存在)
        const bgSrc = resolve(__dirname, 'public', 'background.js')
        if (existsSync(bgSrc)) {
          copyFileSync(bgSrc, resolve(distDir, 'background.js'))
        }
        
        // 复制图标目录
        const iconsSrc = resolve(__dirname, 'public', 'icons')
        const iconsDest = resolve(distDir, 'icons')
        if (existsSync(iconsSrc)) {
          mkdirSync(iconsDest, { recursive: true })
          const icons = ['icon16.png', 'icon48.png', 'icon128.png', 'icon512.png']
          icons.forEach(icon => {
            const srcPath = resolve(iconsSrc, icon)
            if (existsSync(srcPath)) {
              copyFileSync(srcPath, resolve(iconsDest, icon))
            }
          })
        }
        
        console.log('✓ Manifest, background script and icons copied to dist')
      }
    }
  ],
  resolve: {
    alias: {
      '@': resolve(__dirname, 'src')
    }
  },
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    rollupOptions: {
      input: {
        popup: resolve(__dirname, 'popup.html'),
        options: resolve(__dirname, 'options.html'),
        'quick-add': resolve(__dirname, 'quick-add.html')
      }
    }
  }
})
