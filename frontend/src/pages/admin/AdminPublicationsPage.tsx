import { API_ROOT, BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useRef } from 'react'

const BASE    = `${API_ROOT}/admin/publications.php`
const BACKEND = BACKEND_ROOT

type Pub = {
  id: number; title: string; excerpt: string; content: string
  category: string; author: string; is_published: number; is_featured: number
  featured_image: string; created_at: string
}

const CATS = ['blog', 'news', 'events', 'research']
const empty = (): Partial<Pub> => ({ title: '', excerpt: '', content: '', category: 'blog', author: '', is_published: 1, is_featured: 0 })

function Field({ label, value, onChange, placeholder = '', textarea = false, rows = 3 }: {
  label: string; value: string; onChange: (v: string) => void
  placeholder?: string; textarea?: boolean; rows?: number
}) {
  const cls = 'w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40'
  return (
    <div>
      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">{label}</label>
      {textarea
        ? <textarea value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} rows={rows} className={`${cls} resize-none`} />
        : <input value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} className={cls} />
      }
    </div>
  )
}

function Toggle({ label, checked, onChange }: { label: string; checked: boolean; onChange: (v: boolean) => void }) {
  return (
    <label className="flex items-center gap-3 cursor-pointer group">
      <div
        onClick={() => onChange(!checked)}
        className={`w-10 h-5 rounded-full transition-all relative ${checked ? 'bg-orange-500' : 'bg-white/15'}`}
      >
        <div className={`absolute top-0.5 w-4 h-4 rounded-full bg-white shadow transition-all ${checked ? 'left-5' : 'left-0.5'}`} />
      </div>
      <span className="text-sm text-white/60 group-hover:text-white/80 transition-colors">{label}</span>
    </label>
  )
}

export default function AdminPublicationsPage() {
  const [pubs,    setPubs]    = useState<Pub[]>([])
  const [loading, setLoading] = useState(true)
  const [search,  setSearch]  = useState('')
  const [modal,   setModal]   = useState(false)
  const [editing, setEditing] = useState<Partial<Pub>>(empty())
  const [saving,  setSaving]  = useState(false)
  const [flash,   setFlash]   = useState<{ type: 'ok' | 'err'; text: string } | null>(null)
  const fileRef = useRef<HTMLInputElement>(null)

  const showFlash = (type: 'ok' | 'err', text: string) => {
    setFlash({ type, text })
    setTimeout(() => setFlash(null), 3000)
  }

  const load = async (q = '') => {
    setLoading(true)
    try {
      const r = await fetch(`${BASE}${q ? `?search=${encodeURIComponent(q)}` : ''}`, { credentials: 'include' })
      const d = await r.json()
      setPubs(d.publications ?? [])
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { load() }, [])

  const openAdd  = () => { setEditing(empty()); setModal(true) }
  const openEdit = (p: Pub) => { setEditing({ ...p }); setModal(true) }

  const save = async () => {
    if (!editing.title?.trim()) return
    setSaving(true)
    try {
      if (editing.id) {
        await fetch(BASE, {
          method: 'PUT', credentials: 'include',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(editing),
        })
      } else {
        const fd = new FormData()
        Object.entries(editing).forEach(([k, v]) => fd.append(k, String(v ?? '')))
        if (fileRef.current?.files?.[0]) fd.append('featured_image', fileRef.current.files[0])
        await fetch(BASE, { method: 'POST', credentials: 'include', body: fd })
      }
      setModal(false)
      showFlash('ok', editing.id ? 'Publication updated' : 'Publication created')
      load(search)
    } catch {
      showFlash('err', 'Save failed')
    } finally {
      setSaving(false)
    }
  }

  const del = async (id: number) => {
    if (!confirm('Delete this publication?')) return
    await fetch(`${BASE}?id=${id}`, { method: 'DELETE', credentials: 'include' })
    showFlash('ok', 'Publication deleted')
    load(search)
  }

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="flex items-end justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">
            Publications<span className="text-orange-400">.</span>
          </h1>
        </div>
        <button
          onClick={openAdd}
          className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors"
        >
          + Add publication
        </button>
      </div>

      {/* flash */}
      {flash && (
        <div className={`flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 ${
          flash.type === 'ok'
            ? 'bg-emerald-500/15 border border-emerald-500/20 text-emerald-400'
            : 'bg-red-500/15 border border-red-500/20 text-red-400'
        }`}>
          <span>{flash.type === 'ok' ? '✓' : '⚠'}</span>{flash.text}
        </div>
      )}

      {/* search */}
      <div className="flex gap-3 mb-6">
        <input
          value={search}
          onChange={e => { setSearch(e.target.value); load(e.target.value) }}
          placeholder="Search publications…"
          className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-72"
        />
        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${pubs.length} publications`}
        </p>
      </div>

      {/* grid */}
      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {[0,1,2].map(i => (
            <div key={i} className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden animate-pulse">
              <div className="h-36 bg-white/5" />
              <div className="p-5 space-y-3">
                <div className="h-4 bg-white/5 rounded-lg w-3/4" />
                <div className="h-3 bg-white/5 rounded-lg w-1/2" />
              </div>
            </div>
          ))}
        </div>
      ) : pubs.length === 0 ? (
        <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-24 text-center">
          <p className="text-4xl mb-4">📰</p>
          <p className="text-white/25 text-sm mb-6">No publications yet</p>
          <button
            onClick={openAdd}
            className="text-xs font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-5 py-2.5 rounded-xl transition-colors"
          >
            + Add first publication
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {pubs.map(p => (
            <div key={p.id} className="group bg-white/5 border border-white/8 rounded-2xl overflow-hidden hover:border-white/15 transition-colors">
              <div className="relative h-36 overflow-hidden bg-white/3">
                {p.featured_image
                  ? <img src={`${BACKEND}/${p.featured_image.replace(/^\//, '')}`} alt={p.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                  : <div className="w-full h-full flex items-center justify-center text-white/10 text-4xl">📰</div>
                }
                <div className="absolute top-3 left-3 flex gap-1.5">
                  <span className="text-[10px] font-bold uppercase tracking-wider bg-orange-500/80 text-white px-2 py-0.5 rounded-full">
                    {p.category}
                  </span>
                  {!!p.is_featured && (
                    <span className="text-[10px] font-bold bg-primary-500/80 text-white px-2 py-0.5 rounded-full">Featured</span>
                  )}
                </div>
                <span className={`absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-full ${
                  p.is_published ? 'bg-emerald-500/90 text-white' : 'bg-white/20 text-white/60'
                }`}>
                  {p.is_published ? '● Published' : '○ Draft'}
                </span>
              </div>

              <div className="p-5">
                <h3 className="font-black text-white/85 text-sm leading-snug mb-1 line-clamp-2">{p.title}</h3>
                {(p.excerpt || p.content) && (
                  <p className="text-white/35 text-xs mb-3 line-clamp-2">{p.excerpt || p.content?.slice(0, 80)}</p>
                )}
                <div className="flex items-center justify-between mb-4">
                  {p.author && <p className="text-white/25 text-[10px]">by {p.author}</p>}
                  <p className="text-white/20 text-[10px] ml-auto">
                    {new Date(p.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                  </p>
                </div>
                <div className="flex gap-2">
                  <button
                    onClick={() => openEdit(p)}
                    className="flex-1 text-center text-[10px] font-bold py-2 rounded-lg bg-white/8 hover:bg-white/15 text-white/50 hover:text-white transition-all"
                  >
                    Edit
                  </button>
                  <button
                    onClick={() => del(p.id)}
                    className="flex-1 text-center text-[10px] font-bold py-2 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-400/60 hover:text-red-400 transition-all"
                  >
                    Delete
                  </button>
                </div>
              </div>
            </div>
          ))}
        </div>
      )}

      {/* modal */}
      {modal && (
        <div className="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl shadow-black/60">
            <div className="flex items-center justify-between px-6 py-5 border-b border-white/8 sticky top-0 bg-gray-900 z-10">
              <div>
                <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-0.5">Admin Portal</p>
                <h2 className="text-base font-black text-white">{editing.id ? 'Edit' : 'New'} Publication</h2>
              </div>
              <button onClick={() => setModal(false)} className="text-white/25 hover:text-white/70 text-lg transition-colors">✕</button>
            </div>

            <div className="p-6 space-y-4">
              <Field label="Title *" value={editing.title ?? ''} onChange={v => setEditing(x => ({ ...x, title: v }))} placeholder="Publication title" />

              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">Category</label>
                  <select
                    value={editing.category ?? 'blog'}
                    onChange={e => setEditing(x => ({ ...x, category: e.target.value }))}
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 focus:outline-none focus:ring-2 focus:ring-orange-500/40"
                  >
                    {CATS.map(c => <option key={c} value={c}>{c.charAt(0).toUpperCase() + c.slice(1)}</option>)}
                  </select>
                </div>
                <Field label="Author" value={editing.author ?? ''} onChange={v => setEditing(x => ({ ...x, author: v }))} placeholder="GIRA Team" />
              </div>

              <Field label="Excerpt" value={editing.excerpt ?? ''} onChange={v => setEditing(x => ({ ...x, excerpt: v }))} placeholder="Short summary shown on cards…" textarea rows={2} />
              <Field label="Content *" value={editing.content ?? ''} onChange={v => setEditing(x => ({ ...x, content: v }))} placeholder="Full article content…" textarea rows={7} />

              {!editing.id && (
                <div>
                  <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">Featured image</label>
                  <input
                    ref={fileRef}
                    type="file"
                    accept="image/*"
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/50 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-orange-500/20 file:text-orange-400 hover:file:bg-orange-500/30 transition-all"
                  />
                </div>
              )}

              <div className="flex gap-6 pt-1">
                <Toggle label="Published" checked={!!editing.is_published} onChange={v => setEditing(x => ({ ...x, is_published: v ? 1 : 0 }))} />
                <Toggle label="Featured"  checked={!!editing.is_featured}  onChange={v => setEditing(x => ({ ...x, is_featured:  v ? 1 : 0 }))} />
              </div>
            </div>

            <div className="flex justify-end gap-3 px-6 py-5 border-t border-white/8 sticky bottom-0 bg-gray-900">
              <button onClick={() => setModal(false)} className="px-5 py-2.5 text-sm text-white/40 hover:text-white/70 transition-colors">
                Cancel
              </button>
              <button
                onClick={save}
                disabled={saving || !editing.title?.trim()}
                className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 disabled:bg-orange-900 disabled:cursor-not-allowed text-white text-sm font-bold px-6 py-2.5 rounded-xl transition-colors"
              >
                {saving && <span className="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
                {saving ? 'Saving…' : editing.id ? 'Save changes' : 'Create publication'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
