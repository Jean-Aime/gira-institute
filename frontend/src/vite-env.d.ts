/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Origin + path of the backend root, e.g. https://gira.example.com/backend */
  readonly VITE_BACKEND_BASE?: string
  /** Override just the JSON API root, e.g. https://api.example.com/gira */
  readonly VITE_API_BASE?: string
}

declare module '*.css'
