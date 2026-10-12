import { useEffect, useState, useRef } from 'react'

const BASE = '/gira-institute/backend/api/admin/banners.php'

type Banner = {
  id: number; title: string; subtitle: string
  image_path: string; link_url: string; is_active: number; created_at: string
}

const empty = (): Partial<Banner> => ({ title:'', subtitle:'', link_url:'', is_active:1 })

export default function AdminBannersPage() {
  const [banners, setBanners] = useState<Banner[]>([])
  const [modal, setModal]     = useState(false)
  const [editing, setEditing] = useState<Partial<Banner>>(empty())
  const [saving, setSaving]   = useState(false)
  const [msg, setMsg]         = useState('')
  const fileRef               = useRef<HTMLInputElement>(null)

  const load = async () => {
    const r = await fetch(BASE, { credentials:'include' })
    const d = await r.json()
    setBanners(d.banners ?? [])
  }

  useEffect(() => { load() }, [])

  const openAdd  = () => { setEditing(empty()); setModal(true) }
  const openEdit = (b: Banner) => { setEditing({...b}); setModal(true) }

  const save = async () => {
    setSaving(true)
    try {
      if (editing.id) {
        await fetch(BASE, { method:'PUT', credentials:'include',
          headers:{'Content-Type':'application/json'}, body: JSON.stringify(editing) })
      } else {
        const fd = new FormData()
        Object.entries(editing).forEach(([k,v]) => fd.append(k, String(v ?? '')))
        if (fileRef.current?.files?.[0]) fd.append('banner_image', fileRef.current.files[0])
        await fetch(BASE, { method:'POST', credentials:'include', body: fd })
      }
      setModal(false); setMsg('Saved!'); load()
    } finally { setSaving(false) }
  }

  const del = async (id: number) => {
    if (!confirm('Delete this banner?')) return
    await fetch(`${BASE}?id=${id}`, { method:'DELETE', credentials:'include' })
    setMsg('Deleted'); load()
  }

  return (
    <div className="p-6 text-white">
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-xl font-bold">Advertisement Banners</h1>
          <p className="text-white/40 text-sm">Sliding banners shown on the homepage</p>
        </div>
        <button onClick={openAdd} className="px-4 py-2 bg-orange-500 hover:bg-orange-600 rounded-lg text-sm font-medium transition-colors">
          + Add Banner
        </button>
      </div>

      {msg && <div className="mb-4 px-4 py-2 bg-emerald-500/20 text-emerald-400 rounded-lg text-sm">{msg}</div>}

      <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        {banners.map(b => (
          <div key={b.id} className="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
            {b.image_path
              ? <img src={`/gira-institute/backend/${b.image_path}`} alt="" className="w-full h-24 object-cover" />
              : <div className="w-full h-24 bg-white/5 flex items-center justify-center text-white/20 text-3xl">🖼</div>
            }
            <div className="p-4">
              <div className="flex items-center gap-2 mb-2">
                <span className={`text-[10px] px-2 py-0.5 rounded-full font-medium ${b.is_active ? 'bg-emerald-500/20 text-emerald-400' : 'bg-red-500/20 text-red-400'}`}>
                  {b.is_active ? 'Active' : 'Inactive'}
                </span>
              </div>
              <p className="font-semibold text-sm mb-1">{b.title}</p>
              {b.subtitle && <p className="text-white/40 text-xs mb-2">{b.subtitle}</p>}
              {b.link_url && <p className="text-blue-400 text-xs mb-3 truncate">{b.link_url}</p>}
              <div className="flex justify-end gap-2">
                <button onClick={() => openEdit(b)} className="text-xs px-3 py-1 bg-white/10 hover:bg-white/20 rounded-lg transition-colors">Edit</button>
                <button onClick={() => del(b.id)} className="text-xs px-3 py-1 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-colors">Del</button>
              </div>
            </div>
          </div>
        ))}
        {banners.length === 0 && (
          <div className="col-span-3 text-center py-16 text-white/30">
            <div className="text-4xl mb-3">🖼</div>
            <p>No banners yet</p>
          </div>
        )}
      </div>

      {modal && (
        <div className="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-lg">
            <div className="flex items-center justify-between p-6 border-b border-white/10">
              <h2 className="font-bold">{editing.id ? 'Edit' : 'Add'} Banner</h2>
              <button onClick={() => setModal(false)} className="text-white/40 hover:text-white text-xl">✕</button>
            </div>
            <div className="p-6 space-y-4">
              <div>
                <label className="block text-xs text-white/50 mb-1">Title *</label>
                <input value={editing.title??''} onChange={e => setEditing(x=>({...x,title:e.target.value}))}
                  className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
              </div>
              <div>
                <label className="block text-xs text-white/50 mb-1">Subtitle</label>
                <input value={editing.subtitle??''} onChange={e => setEditing(x=>({...x,subtitle:e.target.value}))}
                  className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
              </div>
              <div>
                <label className="block text-xs text-white/50 mb-1">Link URL</label>
                <input value={editing.link_url??''} onChange={e => setEditing(x=>({...x,link_url:e.target.value}))}
                  placeholder="https://"
                  className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
              </div>
              {!editing.id && (
                <div>
                  <label className="block text-xs text-white/50 mb-1">Banner Image</label>
                  <input ref={fileRef} type="file" accept="image/*"
                    className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm text-white/60" />
                  <p className="text-white/30 text-xs mt-1">Recommended: 1200×200px (6:1 ratio)</p>
                </div>
              )}
              <label className="flex items-center gap-2 text-sm cursor-pointer">
                <input type="checkbox" checked={!!editing.is_active} onChange={e => setEditing(x=>({...x,is_active:e.target.checked?1:0}))} className="accent-orange-500" />
                Active (show on homepage)
              </label>
            </div>
            <div className="flex justify-end gap-3 p-6 border-t border-white/10">
              <button onClick={() => setModal(false)} className="px-4 py-2 text-sm text-white/50 hover:text-white transition-colors">Cancel</button>
              <button onClick={save} disabled={saving} className="px-5 py-2 bg-orange-500 hover:bg-orange-600 disabled:opacity-50 rounded-lg text-sm font-medium transition-colors">
                {saving ? 'Saving…' : 'Save'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
