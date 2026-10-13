import { useEffect, useState, useCallback, useRef } from 'react'
import { useParams, Link } from 'react-router-dom'
import {
  fetchCourseContent, updateCourse,
  createChapter, updateChapter, deleteChapter,
  createLesson, updateLesson, deleteLesson,
} from '@/api/admin'
import type { CourseContentData, AdminLesson, AdminChapter, AdminCourseDetail } from '@/api/admin'

const BACKEND = '/gira-institute/backend'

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
            <button onClick={handleAddChapter} disabled={adding}
              className="flex items-center gap-2 bg-white/8 hover:bg-white/15 text-white/60 hover:text-white text-xs font-bold px-4 py-2 rounded-xl transition-all disabled:opacity-40">
              {adding ? <span className="w-3.5 h-3.5 border-2 border-white/20 border-t-white/60 rounded-full animate-spin" /> : '+'}
              Add chapter
            </button>
          </div>
          {data.chapters.length === 0 ? (
            <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-16 text-center">
              <p className="text-white/20 text-sm mb-4">No chapters yet</p>
              <button onClick={handleAddChapter}
                className="text-xs font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-4 py-2 rounded-xl transition-colors">
                + Add first chapter
              </button>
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
    </div>
  )
}
