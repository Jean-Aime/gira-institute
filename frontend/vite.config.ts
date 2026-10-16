import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { VitePWA } from 'vite-plugin-pwa'
import path from 'path'

export default defineConfig({
  plugins: [
    react(),
    VitePWA({
      registerType: 'autoUpdate',
      includeAssets: ['icon-192.svg', 'icon-512.svg'],
      manifest: {
        name: 'GIRA Institute',
        short_name: 'GIRA',
        description: 'Global Institute of Research & Advisory — E-Learning Platform',
        theme_color: '#0f172a',
        background_color: '#0f172a',
        display: 'standalone',
        start_url: '/',
        icons: [
          { src: 'icon-192.svg', sizes: '192x192', type: 'image/svg+xml' },
          { src: 'icon-512.svg', sizes: '512x512', type: 'image/svg+xml', purpose: 'any maskable' },
        ],
      },
      workbox: {
        globPatterns: ['**/*.{js,css,html,svg}'],
        runtimeCaching: [
          {
            urlPattern: /^https?:\/\/localhost\/gira-institute\/backend\/api\//,
            handler: 'NetworkFirst',
            options: {
              cacheName: 'api-cache',
              expiration: { maxEntries: 50, maxAgeSeconds: 300 },
            },
          },
        ],
      },
    }),
  ],
  resolve: {
    alias: { '@': path.resolve(__dirname, './src') },
  },
  server: {
    port: 5177,
    proxy: {
      // Local XAMPP aliases /gira-institute/ → backend/, so strip the extra
      // /backend segment while the frontend keeps using its canonical
      // /gira-institute/backend/... base paths (production layout unchanged).
      '/gira-institute/backend': {
        target: 'http://localhost',
        changeOrigin: false,
        rewrite: p => p.replace(/^\/gira-institute\/backend/, '/gira-institute'),
      },
    },
  },
  build: {
    outDir: 'dist',
    sourcemap: false,
    rollupOptions: {
      output: {
        manualChunks: {
          'vendor-router': ['react-router-dom'],
          'pages-public':  [
            './src/pages/CoursesPage',
            './src/pages/CourseDetailPage',
            './src/pages/LoginPage',
            './src/pages/RegisterPage',
          ],
          'pages-student': [
            './src/pages/DashboardPage',
            './src/pages/MyCoursesPage',
            './src/pages/ProfilePage',
            './src/pages/CertificatesPage',
            './src/pages/CheckoutPage',
            './src/pages/StudentOrdersPage',
          ],
          'pages-admin': [
            './src/pages/admin/AdminDashboardPage',
            './src/pages/admin/AdminOrdersPage',
          ],
          'pages-manager': [
            './src/pages/manager/ManagerDashboardPage',
            './src/pages/manager/ManagerOrdersPage',
            './src/pages/manager/ManagerStudentsPage',
          ],
        },
      },
    },
  },
})
