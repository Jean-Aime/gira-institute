import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { VitePWA } from 'vite-plugin-pwa'
import path from 'path'

/**
 * Deployment profiles (see docs/react-migration-audit-2026-10-20.md, B1):
 *
 *   - domain root:         the app sits at / and the PHP tree in /backend/ —
 *     the defaults below work with no extra configuration.
 *   - subdirectory:        VITE_BASE=/gira-institute
 *     VITE_BACKEND_BASE=/gira-institute  (the Apache alias serves backend/)
 *
 * The dev server proxies /backend → http://localhost/gira-institute (XAMPP
 * aliases /gira-institute/ to the backend/ directory), so development uses
 * the same API paths as a domain-root deployment.
 */
const base = (process.env.VITE_BASE ?? '/').replace(/\/?$/, '/')

export default defineConfig({
  base,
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
        start_url: base,
        scope: base,
        icons: [
          { src: 'icon-192.svg', sizes: '192x192', type: 'image/svg+xml' },
          { src: 'icon-512.svg', sizes: '512x512', type: 'image/svg+xml', purpose: 'any maskable' },
        ],
      },
      workbox: {
        // Precache static assets only. API responses are intentionally NOT
        // cached: course data, invoices and dashboards are per-user, and a
        // cache keyed only by URL would leak one account's data into another
        // on shared browsers.
        globPatterns: ['**/*.{js,css,html,svg}'],
        // The PDF engine (and its worker) is only fetched when an admin opens
        // the PDF importer. Precaching it would make every visitor download it.
        globIgnores: ['**/pdf-*.js', '**/pdf.worker*.mjs'],
      },
    }),
  ],
  resolve: {
    alias: { '@': path.resolve(__dirname, './src') },
  },
  server: {
    port: 5177,
    proxy: {
      // Local XAMPP aliases /gira-institute/ → backend/, so /backend/api/...
      // maps onto http://localhost/gira-institute/api/... (the alias root is
      // the backend directory itself).
      '/backend': {
        target: 'http://localhost',
        changeOrigin: false,
        rewrite: p => p.replace(/^\/backend/, '/gira-institute'),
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
