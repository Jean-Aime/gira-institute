import { API_ROOT, BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useRef } from 'react'

const BASE = `${API_ROOT}/admin/banners.php`
const BACKEND = BACKEND_ROOT

type Banner = {
  id: number; title: string; subtitle: string
  image_path: string; link_url: string; is_active: number; created_at: string
}

const empty = (): Partial<Banner> => ({ title: '', subtitle: '', link_url: '', is_active: 1 })

function Field({ label, value, onChange, placeholder = '' }: {
  label: string; value: string; onChange: (v: string) => void; placeholder?: string
}) {
  return (
    <div>
      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">{label}</label>
      <input
        value={value}
        onChange={e => onChange(e.target.value)}
        placeholder={placeholder}
        className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40"
      />
    </div>
  )
}

export default function AdminBannersPage() {
  const [banners, setBanners] = useState<Banner[]>([])
  const [loading, setLoading] = useState(true)
  const [modal,   setModal]   = useState(false)
  const [editing, setEditing] = useState<Partial<Banner>>(empty())
  const [saving,  setSaving]  = useState(false)
  const [flash,   setFlash]   = useState<{ type: 'ok' | 'err'; text: string } | null>(null)
  const fileRef = useRef<HTMLInputElement>(null)

  const showFlash = (type: 'ok' | 'err', text: string) => {
    setFlash({ type, text })
    setTimeout(() => setFlash(null), 3000)
  }

  const load = async () => {
    setLoading(true)
    try {
      const r = await fetch(BASE, { credentials: 'include' })
      const d = await r.json()
      setBanners(d.banners ?? [])
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { load() }, [])

  const openAdd  = () => { setEditing(empty()); setModal(true) }
  const openEdit = (b: Banner) => { setEditing({ ...b }); setModal(true) }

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
        if (fileRef.current?.files?.[0]) fd.append('banner_image', fileRef.current.files[0])
        await fetch(BASE, { method: 'POST', credentials: 'include', body: fd })
      }
      setModal(false)
      showFlash('ok', editing.id ? 'Banner updated' : 'Banner created')
      load()
    } catch {
      showFlash('err', 'Save failed')
    } finally {
      setSaving(false)
    }
  }

  const del = async (id: number) => {
    if (!confirm('Delete this banner?')) return
    await fetch(`${BASE}?id=${id}`, { method: 'DELETE', credentials: 'include' })
    showFlash('ok', 'Banner deleted')
    load()
  }

  const toggle = async (b: Banner) => {
    await fetch(BASE, {
      method: 'PUT', credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...b, is_active: b.is_active ? 0 : 1 }),
    })
    load()
  }

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="flex items-end justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">
            Banners<span className="text-orange-400">.</span>
          </h1>
        </div>
        <button
          onClick={openAdd}
          className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors"
        >
          + Add banner
        </button>
      </div>

      {/* flash */}
      {flash && (
        <div className={`flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 ${
          flash.type === 'ok'
            ? 'bg-emerald-500/15 border border-emerald-500/20 text-emerald-400'
            : 'bg-red-500/15 border border-red-500/20 text-red-400'
        }`}>
          <span>{flash.type === 'ok' ? '✓' : '⚠'}</span>
          {flash.text}
        </div>
      )}

      {/* grid */}
      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {[0, 1, 2].map(i => (
            <div key={i} className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden animate-pulse">
              <div className="h-32 bg-white/5" />
              <div className="p-5 space-y-3">
                <div className="h-4 bg-white/5 rounded-lg w-3/4" />
                <div className="h-3 bg-white/5 rounded-lg w-1/2" />
              </div>
            </div>
          ))}
        </div>
      ) : banners.length === 0 ? (
        <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-24 text-center">
          <p className="text-4xl mb-4">🖼</p>
          <p className="text-white/25 text-sm mb-6">No banners yet</p>
          <button
            onClick={openAdd}
            className="text-xs font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-5 py-2.5 rounded-xl transition-colors"
          >
            + Add first banner
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {banners.map(b => (
            <div key={b.id} className="group bg-white/5 border border-white/8 rounded-2xl overflow-hidden hover:border-white/15 transition-colors">
              {/* image */}
              <div className="relative h-32 overflow-hidden bg-white/3">
                {b.image_path
                  ? <img src={`${BACKEND}/${b.image_path.replace(/^\//, '')}`} alt={b.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                  : <div className="w-full h-full flex items-center justify-center text-white/10 text-4xl">🖼</div>
                }
                {/* active toggle overlay */}
                <button
                  onClick={() => toggle(b)}
                  className={`absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-full transition-all ${
                    b.is_active
                      ? 'bg-emerald-500/90 text-white hover:bg-red-500/90'
                      : 'bg-white/20 text-white/60 hover:bg-emerald-500/90 hover:text-white'
                  }`}
                  title={b.is_active ? 'Click to deactivate' : 'Click to activate'}
                >
                  {b.is_active ? '● Active' : '○ Inactive'}
                </button>
              </div>

              {/* content */}
              <div className="p-5">
                <h3 className="font-black text-white/85 text-sm leading-snug mb-1 truncate">{b.title}</h3>
                {b.subtitle && <p className="text-white/35 text-xs mb-2 truncate">{b.subtitle}</p>}
                {b.link_url && (
                  <p className="text-primary-400 text-[10px] mb-3 truncate font-mono">{b.link_url}</p>
                )}
                <p className="text-white/20 text-[10px] mb-4">
                  Added {new Date(b.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                </p>

                <div className="flex gap-2">
                  <button
                    onClick={() => openEdit(b)}
                    className="flex-1 text-center text-[10px] font-bold py-2 rounded-lg bg-white/8 hover:bg-white/15 text-white/50 hover:text-white transition-all"
                  >
                    Edit
                  </button>
                  <button
                    onClick={() => del(b.id)}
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
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-lg shadow-2xl shadow-black/60">
            {/* modal header */}
            <div className="flex items-center justify-between px-6 py-5 border-b border-white/8">
              <div>
                <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-0.5">Admin Portal</p>
                <h2 className="text-base font-black text-white">{editing.id ? 'Edit' : 'New'} Banner</h2>
              </div>
              <button onClick={() => setModal(false)} className="text-white/25 hover:text-white/70 text-lg transition-colors">✕</button>
            </div>

            {/* modal body */}
            <div className="p-6 space-y-4">
              <Field label="Title *" value={editing.title ?? ''} onChange={v => setEditing(x => ({ ...x, title: v }))} placeholder="e.g. Summer Bootcamp 2025" />
              <Field label="Subtitle" value={editing.subtitle ?? ''} onChange={v => setEditing(x => ({ ...x, subtitle: v }))} placeholder="Short tagline" />
              <Field label="Link URL" value={editing.link_url ?? ''} onChange={v => setEditing(x => ({ ...x, link_url: v }))} placeholder="https://…" />

              {!editing.id && (
                <div>
                  <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">Banner image</label>
                  <input
                    ref={fileRef}
                    type="file"
                    accept="image/*"
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/50 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-orange-500/20 file:text-orange-400 hover:file:bg-orange-500/30 transition-all"
                  />
                  <p className="text-white/20 text-[10px] mt-1.5">Recommended: 1200×200px (6:1 ratio)</p>
                </div>
              )}

              <label className="flex items-center gap-3 cursor-pointer group">
                <div
                  onClick={() => setEditing(x => ({ ...x, is_active: x.is_active ? 0 : 1 }))}
                  className={`w-10 h-5 rounded-full transition-all relative ${editing.is_active ? 'bg-emerald-500' : 'bg-white/15'}`}
                >
                  <div className={`absolute top-0.5 w-4 h-4 rounded-full bg-white shadow transition-all ${editing.is_active ? 'left-5' : 'left-0.5'}`} />
                </div>
                <span className="text-sm text-white/60 group-hover:text-white/80 transition-colors">
                  Active — show on homepage
                </span>
              </label>
            </div>

            {/* modal footer */}
            <div className="flex justify-end gap-3 px-6 py-5 border-t border-white/8">
              <button
                onClick={() => setModal(false)}
                className="px-5 py-2.5 text-sm text-white/40 hover:text-white/70 transition-colors"
              >
                Cancel
              </button>
              <button
                onClick={save}
                disabled={saving || !editing.title?.trim()}
                className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 disabled:bg-orange-900 disabled:cursor-not-allowed text-white text-sm font-bold px-6 py-2.5 rounded-xl transition-colors"
              >
                {saving && <span className="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
                {saving ? 'Saving…' : editing.id ? 'Save changes' : 'Create banner'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
