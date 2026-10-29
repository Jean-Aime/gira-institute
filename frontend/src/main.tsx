import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import { AuthProvider } from '@/contexts/AuthContext'
import ErrorBoundary from '@/components/ErrorBoundary'
import { installFetchAuthGuard } from '@/api/client'
import { initAnalytics } from '@/utils/analytics'
import './index.css'
import App from './App.tsx'

// Global 401 → logout wiring + same-origin credentials (see api/client.ts).
installFetchAuthGuard()

// PostHog stays idle until the visitor accepts analytics (see utils/analytics.ts).
initAnalytics()

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <ErrorBoundary>
      <BrowserRouter>
        <AuthProvider>
          <App />
        </AuthProvider>
      </BrowserRouter>
    </ErrorBoundary>
  </StrictMode>,
)
