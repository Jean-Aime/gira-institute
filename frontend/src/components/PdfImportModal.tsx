import { useMemo, useRef, useState } from 'react'
import { previewPdfImport, commitPdfImport, extractDocx } from '@/api/admin'
import type { ImportedChapter, PdfImportStats } from '@/api/admin'
import { extractPdfLines } from '@/lib/pdfText'

/**
 * Turn a PDF into chapters and lessons.
 *
 * Three explicit steps so nothing is committed unseen:
 *   1. pick a PDF or Word document and the import options;
 *   2. the browser reads a PDF; a .docx is unzipped by the server. Either way
 *      the server detects the headings;
 *   3. the admin reviews/renames the chapters, unticks what they do not want,
 *      and imports.
 */

type Step = 'pick' | 'reading' | 'review' | 'importing'

function wordCount(text: string): number {
  const trimmed = text.trim()
  return trimmed ? trimmed.split(/\s+/).length : 0
}

export default function PdfImportModal({
  courseId,
  existingChapters,
  onClose,
  onImported,
}: {
  courseId: number
  existingChapters: number
  onClose: () => void
  onImported: (message: string) => void
}) {
  const [step, setStep] = useState<Step>('pick')
  const [file, setFile] = useState<File | null>(null)
  const [splitLong, setSplitLong] = useState(true)
  const [replace, setReplace] = useState(false)
  const [progress, setProgress] = useState({ done: 0, total: 0 })
  const [chapters, setChapters] = useState<ImportedChapter[]>([])
  const [stats, setStats] = useState<PdfImportStats | null>(null)
  const [warnings, setWarnings] = useState<string[]>([])
  const [skipped, setSkipped] = useState<Set<number>>(new Set())
  const [openChapter, setOpenChapter] = useState<number | null>(null)
  const [error, setError] = useState('')
  const inputRef = useRef<HTMLInputElement>(null)

  const selected = useMemo(
    () => chapters.filter((_, index) => !skipped.has(index)),
    [chapters, skipped],
  )
  const selectedLessons = useMemo(
    () => selected.reduce((sum, chapter) => sum + chapter.lessons.length, 0),
    [selected],
  )
  const selectedWords = useMemo(
    () => selected.reduce(
      (sum, chapter) => sum + chapter.lessons.reduce((n, lesson) => n + wordCount(lesson.content), 0),
      0,
    ),
    [selected],
  )

  const toggleChapter = (index: number) => {
    setSkipped(previous => {
      const next = new Set(previous)
      if (next.has(index)) next.delete(index)
      else next.add(index)
      return next
    })
  }

  const renameChapter = (index: number, title: string) => {
    setChapters(previous => previous.map((chapter, i) => (i === index ? { ...chapter, title } : chapter)))
  }

  const readPdf = async () => {
    if (!file) return
    setError('')
    setStep('reading')
    setProgress({ done: 0, total: 0 })

    try {
      const isWord = /\.docx$/i.test(file.name)
      const extracted = isWord
        ? await extractDocx(file)
        : await extractPdfLines(file, (done, total) => setProgress({ done, total }))
      const preview = await previewPdfImport(courseId, extracted.pages, splitLong)
      setChapters(preview.chapters)
      setStats(preview.stats)
      setWarnings(preview.warnings)
      setSkipped(new Set())
      setOpenChapter(preview.chapters.length > 0 ? 0 : null)
      setStep('review')
    } catch (err) {
      setError(err instanceof Error ? err.message : 'The PDF could not be read.')
      setStep('pick')
    }
  }

  const doImport = async () => {
    if (!selected.length) return
    setError('')
    setStep('importing')
    try {
      const result = await commitPdfImport(courseId, selected, replace)
      onImported(
        `Imported ${result.chapters_created} chapter${result.chapters_created === 1 ? '' : 's'} and ` +
        `${result.lessons_created} lesson${result.lessons_created === 1 ? '' : 's'} from the PDF`,
      )
      onClose()
    } catch (err) {
      setError(err instanceof Error ? err.message : 'The import could not be saved.')
      setStep('review')
    }
  }

  const busy = step === 'reading' || step === 'importing'
  const percent = progress.total > 0 ? Math.round((progress.done / progress.total) * 100) : 0

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm">
      <div className="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-white/10 bg-[#131722] shadow-2xl">
        {/* header */}
        <div className="flex items-center justify-between border-b border-white/8 px-6 py-4">
          <div>
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-orange-400/70">Course builder</p>
            <h2 className="text-lg font-black text-white">Import chapters from a document</h2>
          </div>
          <button
            onClick={onClose}
            disabled={busy}
            className="rounded-lg px-3 py-1.5 text-xs font-bold text-white/30 transition-colors hover:bg-white/5 hover:text-white/70 disabled:opacity-30"
          >
            Close
          </button>
        </div>

        <div className="flex-1 overflow-y-auto px-6 py-5">
          {error && (
            <div className="mb-5 rounded-xl border border-red-500/25 bg-red-500/10 px-4 py-3 text-xs leading-relaxed text-red-300">
              {error}
            </div>
          )}

          {step === 'pick' && (
            <div className="space-y-5">
              <p className="text-sm leading-relaxed text-white/50">
                We read the document&apos;s text, find the chapter and section headings, and show you
                the result. Nothing is saved until you approve it.
              </p>

              <label className="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-white/15 bg-white/3 px-6 py-10 text-center transition-colors hover:border-orange-400/40 hover:bg-orange-500/5">
                <span className="text-3xl">📄</span>
                <span className="text-sm font-bold text-white/70">
                  {file ? file.name : 'Choose a PDF or Word document'}
                </span>
                <span className="text-[11px] text-white/30">
                  {file
                    ? `${(file.size / 1024 / 1024).toFixed(1)} MB — click to change`
                    : 'Text-based PDFs and .docx files. Scans and .doc need OCR or a re-save.'}
                </span>
                <input
                  ref={inputRef}
                  type="file"
                  accept="application/pdf,.pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,.docx"
                  className="hidden"
                  onChange={event => {
                    setFile(event.target.files?.[0] ?? null)
                    setError('')
                  }}
                />
              </label>

              <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-white/8 bg-white/3 px-4 py-3">
                <input
                  type="checkbox"
                  checked={splitLong}
                  onChange={event => setSplitLong(event.target.checked)}
                  className="mt-0.5 accent-orange-400"
                />
                <span>
                  <span className="block text-xs font-bold text-white/70">Split long sections into parts</span>
                  <span className="block text-[11px] leading-relaxed text-white/30">
                    A 40-minute read becomes several lessons of about 900 words, so students finish it
                    step by step instead of scrolling one enormous page.
                  </span>
                </span>
              </label>

              <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-white/8 bg-white/3 px-4 py-3">
                <input
                  type="checkbox"
                  checked={replace}
                  onChange={event => setReplace(event.target.checked)}
                  className="mt-0.5 accent-orange-400"
                />
                <span>
                  <span className="block text-xs font-bold text-white/70">Replace the current curriculum</span>
                  <span className="block text-[11px] leading-relaxed text-white/30">
                    {existingChapters > 0
                      ? `Deletes the ${existingChapters} chapter${existingChapters === 1 ? '' : 's'} already in this course, their lessons and quizzes, and resets student progress for this course.`
                      : 'This course has no chapters yet, so there is nothing to replace.'}
                  </span>
                </span>
              </label>
            </div>
          )}

          {step === 'reading' && (
            <div className="flex flex-col items-center justify-center gap-4 py-16">
              <div className="h-10 w-10 animate-spin rounded-full border-2 border-orange-500/30 border-t-orange-400" />
              <p className="text-sm font-bold text-white/60">
                {file && /\.docx$/i.test(file.name)
                  ? 'Reading the Word document…'
                  : progress.total > 0
                    ? `Reading page ${progress.done} of ${progress.total}…`
                    : 'Opening the PDF…'}
              </p>
              <div className="h-1.5 w-64 overflow-hidden rounded-full bg-white/8">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-orange-500 to-amber-400 transition-all"
                  style={{ width: `${percent}%` }}
                />
              </div>
              <p className="text-[11px] text-white/25">Then we look for the chapter headings. Large documents take a few seconds.</p>
            </div>
          )}

          {step === 'importing' && (
            <div className="flex flex-col items-center justify-center gap-4 py-20">
              <div className="h-10 w-10 animate-spin rounded-full border-2 border-emerald-500/30 border-t-emerald-400" />
              <p className="text-sm font-bold text-white/60">Saving chapters and lessons…</p>
            </div>
          )}

          {step === 'review' && (
            <div className="space-y-5">
              <div className="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl border border-emerald-500/20 bg-emerald-500/8 px-4 py-3">
                <p className="text-xs font-bold text-emerald-300">
                  {stats?.heading_family && stats.heading_family !== 'None'
                    ? `Detected ${stats.heading_family} headings`
                    : 'No headings detected'}
                </p>
                <p className="text-[11px] text-white/40">
                  {stats?.pages ?? 0} pages · {chapters.length} chapters · {(stats?.lesson_count ?? 0)} lessons ·{' '}
                  {(stats?.words ?? 0).toLocaleString()} words
                </p>
              </div>

              {warnings.length > 0 && (
                <ul className="space-y-1.5 rounded-xl border border-amber-500/20 bg-amber-500/8 px-4 py-3">
                  {warnings.map((warning, index) => (
                    <li key={index} className="text-[11px] leading-relaxed text-amber-300/90">⚠ {warning}</li>
                  ))}
                </ul>
              )}

              <div className="flex items-center justify-between">
                <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25">
                  Chapters — rename or untick anything you do not want
                </p>
                <div className="flex gap-2">
                  <button
                    onClick={() => setSkipped(new Set())}
                    className="text-[10px] font-bold text-white/30 hover:text-white/70"
                  >
                    Select all
                  </button>
                  <button
                    onClick={() => setSkipped(new Set(chapters.map((_, index) => index)))}
                    className="text-[10px] font-bold text-white/30 hover:text-white/70"
                  >
                    Clear
                  </button>
                </div>
              </div>

              <div className="space-y-2">
                {chapters.map((chapter, index) => {
                  const included = !skipped.has(index)
                  const open = openChapter === index
                  const words = chapter.lessons.reduce((sum, lesson) => sum + wordCount(lesson.content), 0)
                  return (
                    <div
                      key={index}
                      className={`rounded-xl border transition-colors ${
                        included ? 'border-white/10 bg-white/4' : 'border-white/5 bg-white/2 opacity-50'
                      }`}
                    >
                      <div className="flex items-center gap-3 px-3 py-2.5">
                        <input
                          type="checkbox"
                          checked={included}
                          onChange={() => toggleChapter(index)}
                          className="accent-orange-400"
                        />
                        <input
                          value={chapter.title}
                          onChange={event => renameChapter(index, event.target.value)}
                          className="min-w-0 flex-1 rounded-lg border border-transparent bg-transparent px-2 py-1 text-xs font-bold text-white/80 hover:border-white/10 focus:border-white/20 focus:bg-white/5 focus:outline-none"
                        />
                        <span className="shrink-0 text-[10px] text-white/25">
                          {chapter.lessons.length} lessons · {words.toLocaleString()} words
                        </span>
                        <button
                          onClick={() => setOpenChapter(open ? null : index)}
                          className={`shrink-0 text-[10px] text-white/25 transition-transform duration-200 ${open ? 'rotate-90' : ''}`}
                          title="Show lessons"
                        >
                          ▶
                        </button>
                      </div>
                      {open && (
                        <ol className="space-y-1 border-t border-white/5 px-11 py-2.5">
                          {chapter.lessons.map((lesson, lessonIndex) => (
                            <li key={lessonIndex} className="flex items-baseline gap-2 text-[11px] text-white/40">
                              <span className="w-4 shrink-0 text-right text-white/20">{lessonIndex + 1}.</span>
                              <span className="min-w-0 flex-1 truncate">{lesson.title}</span>
                              <span className="shrink-0 text-[10px] text-white/20">{wordCount(lesson.content)}w</span>
                            </li>
                          ))}
                        </ol>
                      )}
                    </div>
                  )
                })}
              </div>

              {replace && existingChapters > 0 && (
                <p className="rounded-xl border border-red-500/25 bg-red-500/10 px-4 py-3 text-[11px] leading-relaxed text-red-300">
                  The {existingChapters} existing chapter{existingChapters === 1 ? '' : 's'} in this course
                  will be deleted, including their quizzes. Student progress for this course will reset.
                </p>
              )}
            </div>
          )}
        </div>

        {/* footer */}
        <div className="flex items-center justify-between gap-3 border-t border-white/8 px-6 py-4">
          <p className="text-[11px] text-white/25">
            {step === 'review'
              ? `${selected.length} chapters · ${selectedLessons} lessons · ${selectedWords.toLocaleString()} words selected`
              : 'The original document is not stored.'}
          </p>
          <div className="flex gap-2">
            <button
              onClick={onClose}
              disabled={busy}
              className="rounded-xl px-4 py-2 text-xs font-bold text-white/40 transition-colors hover:bg-white/5 hover:text-white/70 disabled:opacity-30"
            >
              Cancel
            </button>
            {step === 'pick' && (
              <button
                onClick={readPdf}
                disabled={!file}
                className="rounded-xl bg-orange-500 px-5 py-2 text-xs font-bold text-white transition-colors hover:bg-orange-400 disabled:bg-orange-900/60 disabled:text-white/40"
              >
                Read document
              </button>
            )}
            {step === 'review' && (
              <button
                onClick={doImport}
                disabled={!selected.length || !selectedLessons}
                className="rounded-xl bg-emerald-500 px-5 py-2 text-xs font-bold text-white transition-colors hover:bg-emerald-400 disabled:bg-emerald-900/50 disabled:text-white/40"
              >
                Import {selected.length} chapter{selected.length === 1 ? '' : 's'}
              </button>
            )}
          </div>
        </div>
      </div>
    </div>
  )
}
