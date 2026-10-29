import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useCallback, useRef } from 'react'
import { useParams, Link } from 'react-router-dom'
import {
  fetchCourseContent, updateCourse,
  createChapter, updateChapter, deleteChapter,
  createLesson, updateLesson, deleteLesson,
  fetchLessonQuizzes, saveQuiz, saveQuizQuestions, deleteQuiz,
} from '@/api/admin'
import type { CourseContentData, AdminLesson, AdminChapter, AdminCourseDetail, LessonQuiz, QuizQuestion } from '@/api/admin'
import PdfImportModal from '@/components/PdfImportModal'

const BACKEND = BACKEND_ROOT

function Field({ label, value, onChange, type = 'text', placeholder = '', textarea = false, rows = 3 }: {
  label: string; value: string; onChange: (v: string) => void
  type?: string; placeholder?: string; textarea?: boolean; rows?: number
}) {
  const cls = 'w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40'
  return (
    <div>
      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">{label}</label>
      {textarea
        ? <textarea value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} rows={rows} className={cls} />
        : <input type={type} value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} className={cls} />
      }
    </div>
  )
}

function Sel({ label, value, onChange, options }: {
  label: string; value: string; onChange: (v: string) => void
  options: { value: string; label: string }[]
}) {
  return (
    <div>
      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">{label}</label>
      <select value={value} onChange={e => onChange(e.target.value)}
        className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 focus:outline-none focus:ring-2 focus:ring-orange-500/40">
        <option value="">— Select —</option>
        {options.map(o => <option key={o.value} value={o.value}>{o.label}</option>)}
      </select>
    </div>
  )
}

function emptyQuestion(): QuizQuestion {
  return {
    question_text: '',
    question_type: 'multiple_choice',
    points: 1,
    answers: [
      { answer_text: '', is_correct: 1 },
      { answer_text: '', is_correct: 0 },
    ],
  }
}

function QuizEditor({ lessonId }: { lessonId: number }) {
  const [quizzes, setQuizzes]   = useState<LessonQuiz[] | null>(null)
  const [busy,    setBusy]      = useState(false)
  const [flash,   setFlash]     = useState('')

  const load = useCallback(() => {
    fetchLessonQuizzes(lessonId).then(setQuizzes).catch(() => setQuizzes([]))
  }, [lessonId])
  useEffect(() => { load() }, [load])

  const flashMsg = (m: string) => { setFlash(m); setTimeout(() => setFlash(''), 2500) }

  const addQuiz = async () => {
    setBusy(true)
    try {
      const res = await saveQuiz({ lesson_id: lessonId, title: 'Lesson Quiz', passing_score: 70, max_attempts: 3, time_limit: 0, is_active: 1 })
      setQuizzes(qs => [...(qs ?? []), {
        id: res.id, lesson_id: lessonId, title: 'Lesson Quiz', description: null,
        max_attempts: 3, time_limit: 0, passing_score: 70, is_active: 1, questions: [],
      }])
    } catch { flashMsg('Failed to create quiz') }
    finally { setBusy(false) }
  }

  const patchQuiz = (id: number, patch: Partial<LessonQuiz>) =>
    setQuizzes(qs => (qs ?? []).map(q => q.id === id ? { ...q, ...patch } : q))

  const saveSettings = async (quiz: LessonQuiz) => {
    setBusy(true)
    try { await saveQuiz(quiz); flashMsg('Quiz saved ✓') }
    catch { flashMsg('Save failed') }
    finally { setBusy(false) }
  }

  const saveQuestions = async (quiz: LessonQuiz) => {
    setBusy(true)
    try { await saveQuizQuestions(quiz.id, quiz.questions); flashMsg('Questions saved ✓'); load() }
    catch (e) { flashMsg(e instanceof Error ? e.message : 'Save failed') }
    finally { setBusy(false) }
  }

  const removeQuiz = async (id: number) => {
    if (!confirm('Delete this quiz and all its questions?')) return
    setBusy(true)
    try { await deleteQuiz(id); setQuizzes(qs => (qs ?? []).filter(q => q.id !== id)) }
    catch { flashMsg('Delete failed') }
    finally { setBusy(false) }
  }

  if (!quizzes) return <div className="h-8 bg-white/5 rounded-lg animate-pulse" />

  return (
    <div className="pt-2 space-y-3">
      <div className="flex items-center justify-between">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25">Quiz</p>
        <div className="flex items-center gap-2">
          {flash && <span className="text-[10px] font-bold text-emerald-400">{flash}</span>}
          <button onClick={addQuiz} disabled={busy}
            className="text-[10px] font-bold text-teal-400 bg-teal-500/10 hover:bg-teal-500/20 px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40">
            + Add quiz
          </button>
        </div>
      </div>

      {quizzes.length === 0 && (
        <p className="text-white/15 text-[11px] italic">No quiz on this lesson. Students see lessons as read-only content without one.</p>
      )}

      {quizzes.map(quiz => (
        <div key={quiz.id} className="bg-white/4 border border-white/8 rounded-xl p-4 space-y-3">
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div className="col-span-2">
              <label className="block text-[9px] font-bold uppercase tracking-widest text-white/25 mb-1">Title</label>
              <input value={quiz.title} onChange={e => patchQuiz(quiz.id, { title: e.target.value })}
                className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-xs text-white/80 focus:outline-none focus:ring-2 focus:ring-teal-500/40" />
            </div>
            <div>
              <label className="block text-[9px] font-bold uppercase tracking-widest text-white/25 mb-1">Pass %</label>
              <input type="number" min={1} max={100} value={quiz.passing_score}
                onChange={e => patchQuiz(quiz.id, { passing_score: parseInt(e.target.value) || 70 })}
                className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-xs text-white/80 focus:outline-none focus:ring-2 focus:ring-teal-500/40" />
            </div>
            <div>
              <label className="block text-[9px] font-bold uppercase tracking-widest text-white/25 mb-1">Attempts (0=∞)</label>
              <input type="number" min={0} value={quiz.max_attempts}
                onChange={e => patchQuiz(quiz.id, { max_attempts: parseInt(e.target.value) || 0 })}
                className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-xs text-white/80 focus:outline-none focus:ring-2 focus:ring-teal-500/40" />
            </div>
          </div>

          {quiz.questions.map((q, qi) => (
            <div key={qi} className="bg-white/4 border border-white/8 rounded-lg p-3 space-y-2">
              <div className="flex items-center gap-2">
                <span className="text-[10px] font-black text-teal-400/60">Q{qi + 1}</span>
                <input value={q.question_text}
                  placeholder="Question text…"
                  onChange={e => setQuizzes(qs => (qs ?? []).map(z => z.id === quiz.id
                    ? { ...z, questions: z.questions.map((qq, i) => i === qi ? { ...qq, question_text: e.target.value } : qq) }
                    : z))}
                  className="flex-1 bg-white/5 border border-white/10 rounded-lg px-3 py-1.5 text-xs text-white/80 placeholder-white/15 focus:outline-none focus:ring-2 focus:ring-teal-500/40" />
                <button onClick={() => setQuizzes(qs => (qs ?? []).map(z => z.id === quiz.id ? { ...z, questions: z.questions.filter((_, i) => i !== qi) } : z))}
                  className="text-red-400/40 hover:text-red-400 text-[10px] px-1.5 transition-colors">✕</button>
              </div>

              {q.answers.map((a, ai) => (
                <div key={ai} className="flex items-center gap-2 pl-7">
                  <button
                    title="Mark as correct"
                    onClick={() => setQuizzes(qs => (qs ?? []).map(z => z.id === quiz.id
                      ? { ...z, questions: z.questions.map((qq, i) => i === qi
                          ? { ...qq, answers: qq.answers.map((_, j) => ({ ...qq.answers[j], is_correct: j === ai ? 1 : 0 })) }
                          : qq) }
                      : z))}
                    className={`w-3.5 h-3.5 rounded-full border-2 shrink-0 transition-colors ${
                      a.is_correct ? 'bg-teal-400 border-teal-400' : 'border-white/20 hover:border-white/50'
                    }`}
                  />
                  <input value={a.answer_text} placeholder={`Answer ${ai + 1}…`}
                    onChange={e => setQuizzes(qs => (qs ?? []).map(z => z.id === quiz.id
                      ? { ...z, questions: z.questions.map((qq, i) => i === qi
                          ? { ...qq, answers: qq.answers.map((ans, j) => j === ai ? { ...ans, answer_text: e.target.value } : ans) }
                          : qq) }
                      : z))}
                    className="flex-1 bg-white/5 border border-white/10 rounded-lg px-3 py-1.5 text-[11px] text-white/70 placeholder-white/15 focus:outline-none focus:ring-2 focus:ring-teal-500/40" />
                  {q.answers.length > 2 && (
                    <button onClick={() => setQuizzes(qs => (qs ?? []).map(z => z.id === quiz.id
                      ? { ...z, questions: z.questions.map((qq, i) => i === qi ? { ...qq, answers: qq.answers.filter((_, j) => j !== ai) } : qq) }
                      : z))}
                      className="text-white/15 hover:text-red-400 text-[10px] transition-colors">✕</button>
                  )}
                </div>
              ))}

              <button onClick={() => setQuizzes(qs => (qs ?? []).map(z => z.id === quiz.id
                ? { ...z, questions: z.questions.map((qq, i) => i === qi ? { ...qq, answers: [...qq.answers, { answer_text: '', is_correct: 0 }] } : qq) }
                : z))}
                className="pl-7 text-[10px] font-bold text-white/25 hover:text-teal-400 transition-colors">
                + Add answer
              </button>
            </div>
          ))}

          <div className="flex items-center gap-2 pt-1">
            <button onClick={() => setQuizzes(qs => (qs ?? []).map(z => z.id === quiz.id ? { ...z, questions: [...z.questions, emptyQuestion()] } : z))}
              className="text-[10px] font-bold text-white/35 hover:text-teal-400 bg-white/5 hover:bg-white/10 px-3 py-1.5 rounded-lg transition-colors">
              + Question
            </button>
            <button onClick={() => saveQuestions(quiz)} disabled={busy}
              className="text-[10px] font-bold text-teal-400 bg-teal-500/15 hover:bg-teal-500/25 px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40">
              Save questions
            </button>
            <button onClick={() => saveSettings(quiz)} disabled={busy}
              className="text-[10px] font-bold text-white/40 hover:text-white/70 bg-white/5 hover:bg-white/10 px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40">
              Save settings
            </button>
            <label className="ml-auto flex items-center gap-1.5 text-[10px] text-white/30 cursor-pointer select-none">
              <input type="checkbox" checked={quiz.is_active === 1}
                onChange={e => { patchQuiz(quiz.id, { is_active: e.target.checked ? 1 : 0 }); saveSettings({ ...quiz, is_active: e.target.checked ? 1 : 0 }) }}
                className="accent-teal-400" />
              Active
            </label>
            <button onClick={() => removeQuiz(quiz.id)} disabled={busy}
              className="text-[10px] font-bold text-red-400/40 hover:text-red-400 hover:bg-red-500/10 px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40">
              Delete
            </button>
          </div>
        </div>
      ))}
    </div>
  )
}

function LessonRow({ lesson, onSave, onDelete }: {
  lesson: AdminLesson
  onSave: (d: Partial<AdminLesson> & { id: number }) => Promise<void>
  onDelete: (id: number) => Promise<void>
}) {
  const [open,     setOpen]     = useState(false)
  const [form,     setForm]     = useState({
    title:     lesson.title,
    content:   lesson.content   ?? '',
    video_url: lesson.video_url ?? '',
    duration:  lesson.duration  ? String(lesson.duration) : '',
  })
  const [saving,   setSaving]   = useState(false)
  const [deleting, setDeleting] = useState(false)
  const set = (k: string, v: string) => setForm(f => ({ ...f, [k]: v }))

  const save = async () => {
    setSaving(true)
    try { await onSave({ id: lesson.id, ...form, duration: form.duration ? parseInt(form.duration) : null }) }
    finally { setSaving(false) }
  }

  return (
    <div className="border border-white/8 rounded-xl overflow-hidden">
      <div className="flex items-center gap-3 px-4 py-3 bg-white/3 hover:bg-white/5 transition-colors">
        <span className="text-white/15 text-[10px]">▶</span>
        <button onClick={() => setOpen(o => !o)} className="flex-1 text-left text-xs font-semibold text-white/60 hover:text-white/80 transition-colors">
          {form.title || 'Untitled lesson'}
        </button>
        {form.video_url && <span className="text-[10px] text-primary-400 bg-primary-500/10 px-2 py-0.5 rounded-full">video</span>}
        {form.duration  && <span className="text-[10px] text-white/25">{form.duration}m</span>}
        <button onClick={() => setOpen(o => !o)} className={`text-white/20 text-[10px] transition-transform duration-200 ${open ? 'rotate-90' : ''}`}>▶</button>
      </div>
      {open && (
        <div className="px-4 pb-4 pt-3 space-y-3 bg-white/2 border-t border-white/5">
          <Field label="Lesson title"       value={form.title}     onChange={v => set('title', v)} />
          <Field label="Video URL"          value={form.video_url} onChange={v => set('video_url', v)} placeholder="YouTube or Vimeo URL" />
          <Field label="Duration (minutes)" value={form.duration}  onChange={v => set('duration', v)} type="number" placeholder="e.g. 15" />
          <Field label="Content"            value={form.content}   onChange={v => set('content', v)} textarea rows={5} placeholder="Lesson text content…" />
          <div className="flex gap-2 pt-1">
            <button onClick={save} disabled={saving}
              className="flex items-center gap-1.5 bg-orange-500/20 hover:bg-orange-500/30 text-orange-400 text-xs font-bold px-4 py-2 rounded-lg transition-colors disabled:opacity-40">
              {saving && <span className="w-3 h-3 border-2 border-orange-400/30 border-t-orange-400 rounded-full animate-spin" />}
              Save lesson
            </button>
            <button onClick={async () => { setDeleting(true); await onDelete(lesson.id) }} disabled={deleting}
              className="text-xs font-bold text-red-400/50 hover:text-red-400 hover:bg-red-500/10 px-3 py-2 rounded-lg transition-colors disabled:opacity-40">
              {deleting ? '…' : 'Delete'}
            </button>
          </div>
          <QuizEditor lessonId={lesson.id} />
        </div>
      )}
    </div>
  )
}

function ChapterBlock({ chapter, onChapterSave, onChapterDelete, onLessonSave, onLessonDelete, onAddLesson }: {
  chapter: AdminChapter
  onChapterSave:   (d: { id: number; title: string; description: string }) => Promise<void>
  onChapterDelete: (id: number) => Promise<void>
  onLessonSave:    (d: Partial<AdminLesson> & { id: number }) => Promise<void>
  onLessonDelete:  (id: number) => Promise<void>
  onAddLesson:     (chapterId: number) => Promise<void>
}) {
  const [open,    setOpen]    = useState(true)
  const [editing, setEditing] = useState(false)
  const [title,   setTitle]   = useState(chapter.title)
  const [desc,    setDesc]    = useState(chapter.description ?? '')
  const [saving,  setSaving]  = useState(false)
  const [adding,  setAdding]  = useState(false)

  const save = async () => {
    setSaving(true)
    try { await onChapterSave({ id: chapter.id, title, description: desc }); setEditing(false) }
    finally { setSaving(false) }
  }

  return (
    <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
      <div className="flex items-center gap-3 px-5 py-4">
        <button onClick={() => setOpen(o => !o)} className={`text-white/20 text-[10px] transition-transform duration-200 ${open ? 'rotate-90' : ''}`}>▶</button>
        {editing ? (
          <input value={title} onChange={e => setTitle(e.target.value)} autoFocus
            className="flex-1 bg-white/8 border border-white/15 rounded-lg px-3 py-1.5 text-sm text-white font-bold focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
        ) : (
          <button onClick={() => setOpen(o => !o)} className="flex-1 text-left text-sm font-black text-white/80 hover:text-white transition-colors">
            {title}
          </button>
        )}
        <span className="text-[10px] text-white/20 shrink-0">{chapter.lessons.length} lessons</span>
        {editing ? (
          <>
            <button onClick={save} disabled={saving}
              className="text-[10px] font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 px-3 py-1.5 rounded-lg transition-colors">
              {saving ? '…' : 'Save'}
            </button>
            <button onClick={() => setEditing(false)} className="text-[10px] text-white/25 hover:text-white/50 px-2 py-1.5 rounded-lg transition-colors">Cancel</button>
          </>
        ) : (
          <>
            <button onClick={() => setEditing(true)}
              className="text-[10px] font-bold text-white/25 hover:text-white/60 bg-white/5 hover:bg-white/10 px-3 py-1.5 rounded-lg transition-colors">
              Rename
            </button>
            <button onClick={() => onChapterDelete(chapter.id)}
              className="text-[10px] font-bold text-red-400/40 hover:text-red-400 hover:bg-red-500/10 px-3 py-1.5 rounded-lg transition-colors">
              Delete
            </button>
          </>
        )}
      </div>
      {editing && open && (
        <div className="px-5 pb-3 border-t border-white/5">
          <textarea value={desc} onChange={e => setDesc(e.target.value)} rows={2}
            placeholder="Chapter description (optional)"
            className="w-full mt-3 bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-xs text-white/60 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
        </div>
      )}
      {open && (
        <div className="px-5 pb-5 space-y-2 border-t border-white/5 pt-3">
          {chapter.lessons.map(l => (
            <LessonRow key={l.id} lesson={l} onSave={onLessonSave} onDelete={onLessonDelete} />
          ))}
          <button
            onClick={async () => { setAdding(true); await onAddLesson(chapter.id); setAdding(false) }}
            disabled={adding}
            className="w-full flex items-center justify-center gap-2 border border-dashed border-white/10 hover:border-white/25 text-white/25 hover:text-white/50 text-xs font-bold py-3 rounded-xl transition-all">
            {adding ? <span className="w-3.5 h-3.5 border-2 border-white/20 border-t-white/50 rounded-full animate-spin" /> : '+'}
            Add lesson
          </button>
        </div>
      )}
    </div>
  )
}

export default function AdminCourseBuilderPage() {
  const { id }   = useParams<{ id: string }>()
  const courseId = parseInt(id ?? '0')

  const [data,   setData]   = useState<CourseContentData | null>(null)
  const [error,  setError]  = useState<string | null>(null)
  const [form,   setForm]   = useState<Partial<AdminCourseDetail>>({})
  const [saving, setSaving] = useState(false)
  const [flash,  setFlash]  = useState<string | null>(null)
  const [adding, setAdding] = useState(false)
  const [importOpen, setImportOpen] = useState(false)
  const [imageFile,    setImageFile]    = useState<File | null>(null)
  const [imagePreview, setImagePreview] = useState<string | null>(null)
  const imageRef = useRef<HTMLInputElement>(null)

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(null), 3000) }

  const load = useCallback(() => {
    fetchCourseContent(courseId)
      .then(d => {
        setData(d)
        setForm({
          title:                d.course.title,
          description:          d.course.description          ?? '',
          detailed_description: d.course.detailed_description ?? '',
          category_id:          d.course.category_id          ?? undefined,
          price:                d.course.price,
          duration:             d.course.duration,
          course_level:         d.course.course_level,
          delivery_mode:        d.course.delivery_mode,
          prerequisites:        d.course.prerequisites        ?? '',
          target_audience:      d.course.target_audience      ?? '',
          learning_objectives:  d.course.learning_objectives  ?? '',
          image_url:            d.course.image_url            ?? null,
        })
      })
      .catch(e => setError(e.message))
  }, [courseId])

  useEffect(() => { load() }, [load])

  const handleSaveMeta    = async () => {
    setSaving(true)
    try {
      const res = await updateCourse({ id: courseId, ...form }, imageFile)
      if (res.image_url !== undefined) {
        setForm(f => ({ ...f, image_url: res.image_url ?? null }))
        setImageFile(null)
        setImagePreview(null)
      }
      showFlash('Saved ✓')
    }
    catch { showFlash('Save failed') }
    finally { setSaving(false) }
  }
  const handleAddChapter    = async () => { setAdding(true); try { await createChapter(courseId, 'New Chapter'); load() } finally { setAdding(false) } }
  const handleChapterSave   = async (d: { id: number; title: string; description: string }) => { await updateChapter(d); load() }
  const handleChapterDelete = async (id: number) => { if (!confirm('Delete chapter and all its lessons?')) return; await deleteChapter(id); load() }
  const handleAddLesson     = async (chapterId: number) => { await createLesson(chapterId, 'New Lesson'); load() }
  const handleLessonSave    = async (d: Partial<AdminLesson> & { id: number }) => { await updateLesson(d); load() }
  const handleLessonDelete  = async (id: number) => { if (!confirm('Delete this lesson?')) return; await deleteLesson(id); load() }
  const set = (k: string, v: string | number) => setForm(f => ({ ...f, [k]: v }))

  if (error) return (
    <div className="flex items-center justify-center min-h-screen">
      <div className="text-center">
        <p className="text-white/40 text-sm mb-4">{error}</p>
        <Link to="/admin/courses" className="text-orange-400 text-sm font-bold hover:text-orange-300">← Back to courses</Link>
      </div>
    </div>
  )

  if (!data) return (
    <div className="flex items-center justify-center min-h-screen">
      <div className="w-8 h-8 rounded-full border-2 border-orange-500 border-t-transparent animate-spin" />
    </div>
  )

  const cats = data.categories.map(c => ({ value: String(c.id), label: c.name }))

  return (
    <div className="px-10 py-9">
      <div className="flex items-center justify-between mb-8">
        <div>
          <Link to="/admin/courses" className="text-[10px] font-bold uppercase tracking-widest text-white/25 hover:text-white/50 transition-colors mb-2 block">
            ← Courses
          </Link>
          <h1 className="text-2xl font-black text-white tracking-tight line-clamp-1">{data.course.title}</h1>
        </div>
        <div className="flex items-center gap-3">
          {flash && <span className="text-xs font-bold text-emerald-400 bg-emerald-500/15 px-3 py-1.5 rounded-xl">{flash}</span>}
          <button onClick={handleSaveMeta} disabled={saving}
            className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 disabled:bg-orange-900 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors">
            {saving && <span className="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
            Save changes
          </button>
        </div>
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-[420px_1fr] gap-6">
        {/* left: meta */}
        <div className="space-y-4">
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6 space-y-4">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25">Course info</p>
            <Field label="Title"                value={String(form.title ?? '')}                onChange={v => set('title', v)} />
            <Field label="Short description"    value={String(form.description ?? '')}          onChange={v => set('description', v)} textarea rows={2} />
            <Field label="Detailed description" value={String(form.detailed_description ?? '')} onChange={v => set('detailed_description', v)} textarea rows={4} />
            <div className="grid grid-cols-2 gap-3">
              <Field label="Price (RWF)" value={String(form.price ?? '')}    onChange={v => set('price', v)} type="number" />
              <Field label="Duration"   value={String(form.duration ?? '')}  onChange={v => set('duration', v)} placeholder="e.g. 4 weeks" />
            </div>
            <div className="grid grid-cols-2 gap-3">
              <Sel label="Level" value={String(form.course_level ?? '')} onChange={v => set('course_level', v)}
                options={[{value:'beginner',label:'Beginner'},{value:'intermediate',label:'Intermediate'},{value:'advanced',label:'Advanced'}]} />
              <Sel label="Mode" value={String(form.delivery_mode ?? '')} onChange={v => set('delivery_mode', v)}
                options={[{value:'online',label:'Online'},{value:'in-person',label:'In-Person'},{value:'hybrid',label:'Hybrid'}]} />
            </div>
            <Sel label="Category" value={String(form.category_id ?? '')} onChange={v => set('category_id', parseInt(v))} options={cats} />
          </div>
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6 space-y-4">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25">Course image</p>
            {(imagePreview ?? (form.image_url ? `${BACKEND}/${form.image_url.replace(/^\//, '')}` : null)) && (
              <div className="relative rounded-xl overflow-hidden h-36 bg-white/5">
                <img
                  src={imagePreview ?? `${BACKEND}/${form.image_url!.replace(/^\//, '')}`}
                  alt="Course"
                  className="w-full h-full object-cover"
                />
                <button
                  onClick={() => { setImageFile(null); setImagePreview(null); if (imageRef.current) imageRef.current.value = '' }}
                  className="absolute top-2 right-2 w-6 h-6 rounded-full bg-black/60 text-white/70 hover:text-white text-xs flex items-center justify-center transition-colors"
                >
                  ✕
                </button>
              </div>
            )}
            <input
              ref={imageRef}
              type="file"
              accept="image/*"
              onChange={e => {
                const f = e.target.files?.[0] ?? null
                setImageFile(f)
                setImagePreview(f ? URL.createObjectURL(f) : null)
              }}
              className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/50 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-orange-500/20 file:text-orange-400 hover:file:bg-orange-500/30 transition-all"
            />
            <p className="text-white/20 text-[10px]">Recommended: 1280×720px (16:9). Shown on course cards and detail page.</p>
          </div>
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6 space-y-4">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25">Additional info</p>
            <Field label="Prerequisites"       value={String(form.prerequisites ?? '')}       onChange={v => set('prerequisites', v)} textarea rows={2} />
            <Field label="Target audience"     value={String(form.target_audience ?? '')}     onChange={v => set('target_audience', v)} textarea rows={2} />
            <Field label="Learning objectives" value={String(form.learning_objectives ?? '')} onChange={v => set('learning_objectives', v)} textarea rows={3} placeholder="One per line" />
          </div>
        </div>

        {/* right: curriculum */}
        <div>
          <div className="flex items-center justify-between mb-4">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25">
              Curriculum — {data.chapters.length} chapter{data.chapters.length !== 1 ? 's' : ''}
            </p>
            <div className="flex items-center gap-2">
              <button onClick={() => setImportOpen(true)}
                className="flex items-center gap-2 bg-teal-500/15 hover:bg-teal-500/25 text-teal-300 text-xs font-bold px-4 py-2 rounded-xl transition-all">
                ⬆ Import PDF
              </button>
              <button onClick={handleAddChapter} disabled={adding}
                className="flex items-center gap-2 bg-white/8 hover:bg-white/15 text-white/60 hover:text-white text-xs font-bold px-4 py-2 rounded-xl transition-all disabled:opacity-40">
                {adding ? <span className="w-3.5 h-3.5 border-2 border-white/20 border-t-white/60 rounded-full animate-spin" /> : '+'}
                Add chapter
              </button>
            </div>
          </div>
          {data.chapters.length === 0 ? (
            <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-16 text-center">
              <p className="text-white/20 text-sm mb-1">No chapters yet</p>
              <p className="text-white/15 text-[11px] mb-5">Start from your course PDF and let the headings become chapters, or build it by hand.</p>
              <div className="flex items-center justify-center gap-2">
                <button onClick={() => setImportOpen(true)}
                  className="text-xs font-bold text-teal-300 bg-teal-500/15 hover:bg-teal-500/25 px-4 py-2 rounded-xl transition-colors">
                  ⬆ Import from PDF
                </button>
                <button onClick={handleAddChapter}
                  className="text-xs font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-4 py-2 rounded-xl transition-colors">
                  + Add first chapter
                </button>
              </div>
            </div>
          ) : (
            <div className="space-y-3">
              {data.chapters.map(ch => (
                <ChapterBlock key={ch.id} chapter={ch}
                  onChapterSave={handleChapterSave}
                  onChapterDelete={handleChapterDelete}
                  onLessonSave={handleLessonSave}
                  onLessonDelete={handleLessonDelete}
                  onAddLesson={handleAddLesson}
                />
              ))}
            </div>
          )}
        </div>
      </div>

      {importOpen && (
        <PdfImportModal
          courseId={courseId}
          existingChapters={data.chapters.length}
          onClose={() => setImportOpen(false)}
          onImported={message => { showFlash(message); load() }}
        />
      )}
    </div>
  )
}
