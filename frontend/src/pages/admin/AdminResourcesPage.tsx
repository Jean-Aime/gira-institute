import { API_ROOT, BACKEND_ROOT } from '@/api/config'
import { useEffect, useRef, useState } from 'react'

const BASE = `${API_ROOT}/admin/resources.php`
const opts = { credentials: 'include' as const }

type ResourceType = 'document' | 'video' | 'link'

interface Resource {
  id: number
  student_id: number
  student_name: string
  student_email: string
  title: string
  description: string | null
  resource_type: ResourceType
  file_path: string | null
  file_name: string | null
  video_url: string | null
  external_link: string | null
  is_read: boolean
  created_at: string
  url: string | null
}

interface Student { id: number; full_name: string; email: string }

interface Stats { total: number; documents: number; videos: number; links: number; unread: number }

const TYPE_META: Record<ResourceType, { label: string; icon: string; cls: string }> = {
  document: { label: 'Document', icon: '📄', cls: 'bg-primary-500/15 text-primary-400' },
  video:    { label: 'Video',    icon: '🎥', cls: 'bg-red-500/15 text-red-400' },
  link:     { label: 'Link',     icon: '🔗', cls: 'bg-emerald-500/15 text-emerald-400' },
}

const EMPTY_FORM = {
  student_id: '',
  title: '',
  description: '',
  resource_type: 'document' as ResourceType,
  video_url: '',
  external_link: '',
}

export default function AdminResourcesPage() {
  const [resources, setResources] = useState<Resource[]>([])
  const [students, setStudents]   = useState<Student[]>([])
  const [stats, setStats]         = useState<Stats>({ total: 0, documents: 0, videos: 0, links: 0, unread: 0 })
  const [loading, setLoading]     = useState(true)
  const [tab, setTab]             = useState<'all' | ResourceType>('all')
  const [modal, setModal]         = useState(false)
  const [form, setForm]           = useState(EMPTY_FORM)
  const [saving, setSaving]       = useState(false)
  const [error, setError]         = useState('')
  const [flash, setFlash]         = useState('')
  const fileRef                   = useRef<HTMLInputElement>(null)

  const load = async () => {
    setLoading(true)
    try {
      const res = await fetch(BASE, opts)
      const data = await res.json()
      if (!res.ok) throw new Error(data.error ?? 'Could not load resources')
      setResources(data.resources ?? [])
      setStats(data.stats ?? { total: 0, documents: 0, videos: 0, links: 0, unread: 0 })
    } catch {
      setResources([])
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { load() }, [])

  const openModal = async () => {
    setModal(true); setError(''); setForm(EMPTY_FORM)
    if (students.length === 0) {
      try {
        const res = await fetch(`${BASE}?students=1`, opts)
        const data = await res.json()
        setStudents(data.students ?? [])
      } catch { /* the picker simply stays empty */ }
    }
  }

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const submit = async () => {
    if (!form.student_id || !form.title.trim()) { setError('Student and title are required'); return }
    setSaving(true); setError('')
    try {
      const fd = new FormData()
      fd.append('student_id', form.student_id)
      fd.append('title', form.title.trim())
      fd.append('description', form.description.trim())
      fd.append('resource_type', form.resource_type)
      if (form.resource_type === 'link') fd.append('external_link', form.external_link.trim())
      if (form.resource_type === 'video' && form.video_url.trim()) fd.append('video_url', form.video_url.trim())
      const file = fileRef.current?.files?.[0]
      if (file) fd.append('file', file)

      const res = await fetch(BASE, { ...opts, method: 'POST', body: fd })
      const data = await res.json()
      if (!res.ok) throw new Error(data.error ?? 'Could not share the resource')

      setModal(false); setForm(EMPTY_FORM)
      load(); showFlash('Resource shared with the student')
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Could not share the resource')
    } finally {
      setSaving(false)
    }
  }

  const remove = async (id: number) => {
    if (!confirm('Delete this resource? The student will lose access to the file.')) return
    const res = await fetch(`${BASE}?id=${id}`, { ...opts, method: 'DELETE' })
    if (!res.ok) { showFlash('Delete failed'); return }
    load(); showFlash('Resource deleted')
  }

  const filtered = resources.filter(r => tab === 'all' || r.resource_type === tab)

  const TABS = [
    { key: 'all',      label: `All (${stats.total})` },
    { key: 'document', label: `Documents (${stats.documents})` },
    { key: 'video',    label: `Videos (${stats.videos})` },
    { key: 'link',     label: `Links (${stats.links})` },
  ] as const

  const inputCls = 'w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50'
  const labelCls = 'text-white/50 text-xs font-medium mb-1.5 block'

  return (
    <div className="px-10 py-9 min-h-screen">
      {flash && <div className="fixed top-6 right-6 z-50 bg-orange-500 text-white px-5 py-3 rounded-xl text-sm font-medium shadow-xl">{flash}</div>}

      <div className="flex items-center justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-2xl font-black text-white">Resources<span className="text-orange-400">.</span></h1>
          <p className="text-white/40 text-sm mt-0.5">Send documents, videos and links to a specific student</p>
        </div>
        <button onClick={openModal} className="bg-orange-500 hover:bg-orange-400 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-colors">
          + Share Resource
        </button>
      </div>

      {/* KPI */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
        {[
          { label: 'Total Resources', value: stats.total,  color: 'text-white' },
          { label: 'Documents',       value: stats.documents, color: 'text-primary-400' },
          { label: 'Videos',          value: stats.videos, color: 'text-red-400' },
          { label: 'Unread',          value: stats.unread, color: 'text-orange-400' },
        ].map(k => (
          <div key={k.label} className="bg-white/5 border border-white/8 rounded-2xl px-6 py-5">
            <p className="text-white/40 text-xs font-medium mb-1">{k.label}</p>
            <p className={`text-3xl font-black ${k.color}`}>{k.value}</p>
          </div>
        ))}
      </div>

      {/* Tabs */}
      <div className="flex gap-1 bg-white/5 rounded-xl p-1 w-fit mb-6">
        {TABS.map(t => (
          <button key={t.key} onClick={() => setTab(t.key)}
            className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${tab === t.key ? 'bg-white/10 text-white' : 'text-white/35 hover:text-white/60'}`}>
            {t.label}
          </button>
        ))}
      </div>

      {loading ? (
        <div className="space-y-3">{[...Array(5)].map((_, i) => <div key={i} className="bg-white/5 rounded-2xl h-16 animate-pulse" />)}</div>
      ) : filtered.length === 0 ? (
        <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-24 text-center">
          <p className="text-4xl mb-4">📁</p>
          <p className="text-white/25 text-sm">No resources shared yet</p>
          <button onClick={openModal} className="mt-4 text-xs font-bold text-orange-400 hover:text-orange-300">Share the first resource</button>
        </div>
      ) : (
        <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-white/8">
                {['Title', 'Student', 'Type', 'Shared', 'Read', ''].map(h => (
                  <th key={h} className="text-left text-white/30 text-xs font-medium px-5 py-3">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {filtered.map(r => {
                const meta = TYPE_META[r.resource_type] ?? TYPE_META.document
                return (
                  <tr key={r.id} className="border-b border-white/5 hover:bg-white/3 transition-colors">
                    <td className="px-5 py-3.5 max-w-[280px]">
                      <p className="text-white font-medium truncate">{r.title}</p>
                      {r.description && <p className="text-white/35 text-xs mt-0.5 line-clamp-1">{r.description}</p>}
                    </td>
                    <td className="px-5 py-3.5">
                      <p className="text-white/70 text-xs">{r.student_name}</p>
                      <p className="text-white/30 text-[10px]">{r.student_email}</p>
                    </td>
                    <td className="px-5 py-3.5">
                      <span className={`text-[10px] font-bold px-2 py-0.5 rounded-md uppercase ${meta.cls}`}>{meta.icon} {meta.label}</span>
                    </td>
                    <td className="px-5 py-3.5 text-white/30 text-xs whitespace-nowrap">{new Date(r.created_at).toLocaleDateString()}</td>
                    <td className="px-5 py-3.5">
                      <span className={`text-xs font-bold ${r.is_read ? 'text-emerald-400' : 'text-white/25'}`}>{r.is_read ? 'Yes' : 'No'}</span>
                    </td>
                    <td className="px-5 py-3.5">
                      <div className="flex items-center gap-3">
                        {r.url && (
                          <a href={r.url.startsWith('http') ? r.url : `${BACKEND_ROOT}/${r.url}`} target="_blank" rel="noreferrer"
                            className="text-xs text-white/40 hover:text-white transition-colors">Open</a>
                        )}
                        <button onClick={() => remove(r.id)} className="text-xs text-red-400/50 hover:text-red-400 transition-colors">Delete</button>
                      </div>
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      )}

      {modal && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-[#1a1d27] border border-white/10 rounded-2xl w-full max-w-lg p-7 max-h-[90vh] overflow-y-auto">
            <h2 className="text-white font-black text-lg mb-1">Share a Resource</h2>
            <p className="text-white/30 text-xs mb-6">The student sees it immediately in their Resources page.</p>

            <div className="space-y-4">
              <div>
                <label className={labelCls}>Student</label>
                <select value={form.student_id} onChange={e => setForm({ ...form, student_id: e.target.value })} className={inputCls}>
                  <option value="" className="text-gray-900">Choose a student…</option>
                  {students.map(s => <option key={s.id} value={s.id} className="text-gray-900">{s.full_name} ({s.email})</option>)}
                </select>
              </div>

              <div>
                <label className={labelCls}>Title</label>
                <input value={form.title} onChange={e => setForm({ ...form, title: e.target.value })} className={inputCls} placeholder="e.g. Research methods handbook" />
              </div>

              <div>
                <label className={labelCls}>Description</label>
                <textarea rows={2} value={form.description} onChange={e => setForm({ ...form, description: e.target.value })} className={`${inputCls} resize-none`} />
              </div>

              <div>
                <label className={labelCls}>Resource type</label>
                <select value={form.resource_type} onChange={e => setForm({ ...form, resource_type: e.target.value as ResourceType })} className={inputCls}>
                  <option value="document" className="text-gray-900">Document</option>
                  <option value="video" className="text-gray-900">Video</option>
                  <option value="link" className="text-gray-900">External link</option>
                </select>
              </div>

              {form.resource_type === 'document' && (
                <div>
                  <label className={labelCls}>File (pdf, doc, docx, xls, ppt, txt, csv, zip)</label>
                  <input ref={fileRef} type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar"
                    className="w-full text-white/50 text-sm file:mr-3 file:bg-white/10 file:border-0 file:text-white/60 file:px-3 file:py-1.5 file:rounded-lg file:text-xs" />
                </div>
              )}

              {form.resource_type === 'video' && (
                <>
                  <div>
                    <label className={labelCls}>Video file (mp4, webm, mov)</label>
                    <input ref={fileRef} type="file" accept=".mp4,.webm,.mov,.avi,.mkv"
                      className="w-full text-white/50 text-sm file:mr-3 file:bg-white/10 file:border-0 file:text-white/60 file:px-3 file:py-1.5 file:rounded-lg file:text-xs" />
                  </div>
                  <div>
                    <label className={labelCls}>…or a video URL</label>
                    <input value={form.video_url} onChange={e => setForm({ ...form, video_url: e.target.value })} className={inputCls} placeholder="https://" />
                  </div>
                </>
              )}

              {form.resource_type === 'link' && (
                <div>
                  <label className={labelCls}>Link URL</label>
                  <input value={form.external_link} onChange={e => setForm({ ...form, external_link: e.target.value })} className={inputCls} placeholder="https://" />
                </div>
              )}

              {error && <p className="text-red-400 text-xs">{error}</p>}
            </div>

            <div className="flex gap-3 mt-7">
              <button onClick={() => setModal(false)} className="flex-1 bg-white/5 hover:bg-white/10 text-white/60 text-sm font-medium py-2.5 rounded-xl transition-colors">Cancel</button>
              <button onClick={submit} disabled={saving} className="flex-1 bg-orange-500 hover:bg-orange-400 disabled:opacity-50 text-white text-sm font-bold py-2.5 rounded-xl transition-colors">
                {saving ? 'Sharing…' : 'Share'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
