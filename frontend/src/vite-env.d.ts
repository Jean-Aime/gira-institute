/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Origin + path of the backend root, e.g. https://gira.example.com/backend */
  readonly VITE_BACKEND_BASE?: string
  /** Override just the JSON API root, e.g. https://api.example.com/gira */
  readonly VITE_API_BASE?: string
  /** PostHog project key; analytics stays off while this is empty. */
  readonly VITE_POSTHOG_KEY?: string
  /** PostHog ingestion host, e.g. https://eu.i.posthog.com */
  readonly VITE_POSTHOG_HOST?: string
}

declare module '*.css'
