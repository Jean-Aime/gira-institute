/**
 * PDF → lines of text, in the browser.
 *
 * Extraction runs client-side with PDF.js so the server never needs a PDF
 * engine, Ghostscript or shell access — none of which can be assumed on shared
 * hosting. Only the resulting text lines travel to the API, where
 * backend/includes/pdf-chapters.php decides what is a chapter and what is a
 * section.
 *
 * ## Why lines and not textContent order
 *
 * PDF.js returns absolutely positioned text runs. `str` alone loses line
 * breaks, so we rebuild them from the transform matrix:
 *
 *   - runs whose baseline y is within ~⅓ of the font size share a line;
 *   - a horizontal gap wider than ~⅙ of the font size becomes a space;
 *   - a vertical gap wider than ~1.35× the median line spacing starts a
 *     paragraph (that is what the `gap` flag means downstream).
 *
 * This is what makes headings recognisable: "Unit 3.0" arrives as its own line
 * instead of being welded to the prose around it.
 *
 * ## Why the legacy build
 *
 * pdfjs-dist 6 uses recent built-ins (`Uint8Array.prototype.toHex`) that are not
 * in browsers people actually use yet — the module build throws
 * "a.toHex is not a function" before a page is ever parsed. The legacy bundle
 * ships the polyfills and works everywhere the admin panel does, at the cost of
 * a larger download for the one screen that needs it.
 */

import workerUrl from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url'

export interface PdfLine {
  text: string
  /** A paragraph break comes before this line. */
  gap: boolean
}

export interface PdfPage {
  lines: PdfLine[]
}

export interface PdfText {
  pages: PdfPage[]
  pageCount: number
  charCount: number
}

/** Guard against someone dropping a 5 000-page book on the modal. */
const MAX_PAGES = 1200

interface RawItem {
  str?: string
  transform?: number[]
  width?: number
  height?: number
}

interface RowItem {
  x: number
  w: number
  str: string
  size: number
}

interface Row {
  y: number
  size: number
  items: RowItem[]
}

function median(values: number[]): number {
  if (!values.length) return 0
  const sorted = [...values].sort((a, b) => a - b)
  return sorted[Math.floor(sorted.length / 2)]
}

/** Rebuild the visual lines of one page from PDF.js text runs. */
export function buildPageLines(items: RawItem[]): PdfLine[] {
  const rows: Row[] = []

  for (const item of items) {
    const str = item.str ?? ''
    if (!str.trim() || !item.transform) continue

    const x = item.transform[4]
    const y = item.transform[5]
    const size = item.height || Math.abs(item.transform[3]) || 10

    let row = rows.find(r => Math.abs(r.y - y) <= Math.max(1.5, size * 0.35))
    if (!row) {
      row = { y, size, items: [] }
      rows.push(row)
    }
    row.items.push({ x, w: item.width ?? 0, str, size })
    row.size = Math.max(row.size, size)
  }

  rows.sort((a, b) => b.y - a.y)

  const deltas: number[] = []
  for (let i = 1; i < rows.length; i++) deltas.push(rows[i - 1].y - rows[i].y)
  const spacing = median(deltas)

  const lines: PdfLine[] = []
  let previousY: number | null = null

  for (const row of rows) {
    row.items.sort((a, b) => a.x - b.x)

    let text = ''
    let previousEnd: number | null = null
    for (const item of row.items) {
      if (previousEnd !== null) {
        const gap = item.x - previousEnd
        const needsSpace = gap > Math.max(0.8, item.size * 0.16)
        if (needsSpace && !/\s$/.test(text) && !/^\s/.test(item.str)) text += ' '
      }
      text += item.str
      previousEnd = item.x + item.w
    }

    text = text.replace(/\s+/g, ' ').trim()
    if (!text) continue

    const delta = previousY !== null ? previousY - row.y : 0
    const gap =
      previousY !== null &&
      spacing > 0 &&
      delta > spacing * 1.35 &&
      delta > row.size * 0.8

    lines.push({ text, gap })
    previousY = row.y
  }

  return lines
}

/**
 * Extract every page of a PDF as lines. Rejects with a readable Error when the
 * file is not a PDF, is encrypted, or has no selectable text (a scan).
 */
export async function extractPdfLines(
  file: File,
  onProgress?: (done: number, total: number) => void,
): Promise<PdfText> {
  if (!/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') {
    throw new Error('Choose a PDF file.')
  }
  if (file.size > 60 * 1024 * 1024) {
    throw new Error('This PDF is larger than 60 MB. Split it and import each part.')
  }

  const pdfjs = await import('pdfjs-dist/legacy/build/pdf.mjs')
  pdfjs.GlobalWorkerOptions.workerSrc = workerUrl

  const data = new Uint8Array(await file.arrayBuffer())
  let loadingTask
  let doc
  try {
    loadingTask = pdfjs.getDocument({ data })
    doc = await loadingTask.promise
  } catch (error) {
    const name = (error as { name?: string })?.name
    if (name === 'PasswordException') {
      throw new Error('This PDF is password-protected. Remove the password and try again.')
    }
    const detail = error instanceof Error ? error.message : String(error)
    throw new Error(`This file could not be read as a PDF: ${detail}`)
  }

  if (doc.numPages > MAX_PAGES) {
    throw new Error(`This PDF has ${doc.numPages} pages. Import at most ${MAX_PAGES} at a time.`)
  }

  const pages: PdfPage[] = []
  const pageCount = doc.numPages
  let charCount = 0

  try {
    for (let pageNumber = 1; pageNumber <= pageCount; pageNumber++) {
      const page = await doc.getPage(pageNumber)
      const content = await page.getTextContent()
      const lines = buildPageLines(content.items as RawItem[])
      pages.push({ lines })
      charCount += lines.reduce((sum, line) => sum + line.text.length, 0)
      onProgress?.(pageNumber, pageCount)
      page.cleanup()
    }
  } finally {
    await loadingTask.destroy()
  }

  if (charCount < 80) {
    throw new Error(
      'This PDF has no selectable text — it is probably a scan. Run OCR on it first, then import again.',
    )
  }

  return { pages, pageCount, charCount }
}
