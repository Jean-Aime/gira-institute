import { useEffect } from 'react'

const DEFAULT_DESCRIPTION =
  'GIRA Institute — Global Institute of Research & Advisory. Professional courses, research services, publications and advisory across Africa.'

/**
 * Sets the document title and meta description for the current page.
 *
 * The legacy PHP site shipped a per-page <title> and description; the SPA has a
 * single static one. Layouts call this hook with the page's title so search
 * engines and social shares see meaningful metadata per route.
 */
export function usePageMeta(title?: string, description?: string): void {
  useEffect(() => {
    if (!title) return

    const previous = document.title
    document.title = `${title} — GIRA Institute`

    let meta = document.head.querySelector<HTMLMetaElement>('meta[name="description"]')
    if (!meta) {
      meta = document.createElement('meta')
      meta.name = 'description'
      document.head.appendChild(meta)
    }
    meta.content = description ?? DEFAULT_DESCRIPTION

    return () => {
      document.title = previous
    }
  }, [title, description])
}
