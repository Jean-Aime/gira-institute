import { useEffect, useState, useRef } from 'react'

const BASE = '/gira-institute/backend/api/admin/publications.php'

type Pub = {
  id: number; title: string; excerpt: string; content: string
  category: string; author: string; is_published: number; is_featured: number
  featured_image: string; created_at: string
}

const CATS = ['blog','news','events','research']
const empty = (): Partial<Pub> => ({ title:'', excerpt:'', content:'', category:'blog', author:'', is_published:1, is_featured:0 })

export default function AdminPublicationsPage() {
  const [pubs, setPubs]       = useState<Pub[]>([])
  const [search, setSearch]   = useState('')
  const [modal, setModal]     = useState(false)
  const [editing, setEditing] = useState<Partial<Pub>>(empty())
  const [saving, setSaving]   = useState(false)
  const [msg, setMsg]         = useState('')
  const fileRef               = useRef<HTMLInputElement>(null)

  const load = async (q = '') => {
    const r = await fetch(`${BASE}${q ? `?search=${encodeURIComponent(q)}` : ''}`, { credentials:'include' })
    const d = await r.json()
    setPubs(d.publications ?? [])
  }

  useEffect(() => { load() }, [])

  const openAdd  = () => { setEditing(empty()); setModal(true) }
  const openEdit = (p: Pub) => { setEditing({...p}); setModal(true) }

  const save = async () => {
    setSaving(true)
    try {
      if (editing.id) {
        await fetch(BASE, { method:'PUT', credentials:'include',
          headers:{'Content-Type':'application/json'}, body: JSON.stringify(editing) })
      } else {
        const fd = new FormData()
        Object.entries(editing).forEach(([k,v]) => fd.append(k, String(v ?? '')))
        if (fileRef.current?.files?.[0]) fd.append('featured_image', fileRef.current.files[0])
        await fetch(BASE, { method:'POST', credentials:'include', body: fd })
      }
      setModal(false); setMsg('Saved!'); load(search)
    } finally { setSaving(false) }
  }

  const del = async (id: number) => {
    if (!confirm('Delete this publication?')) return
    await fetch(`${BASE}?id=${id}`, { method:'DELETE', credentials:'include' })
    setMsg('Deleted'); load(search)
  }

  return (
    <div className="p-6 text-white">
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-xl font-bold">Publications</h1>
          <p className="text-white/40 text-sm">News, events, research &amp; blog posts</p>
        </div>
        <button onClick={openAdd} className="px-4 py-2 bg-orange-500 hover:bg-orange-600 rounded-lg text-sm font-medium transition-colors">
          + Add Publication
        </button>
      </div>

      {msg && <div className="mb-4 px-4 py-2 bg-emerald-500/20 text-emerald-400 rounded-lg text-sm">{msg}</div>}

      <input value={search} onChange={e => { setSearch(e.target.value); load(e.target.value) }}
        placeholder="Search publications…"
        className="w-full mb-4 bg-white/5 border border-white/10 rounded-lg px-4 py-2 text-sm text-white placeholder-white/30 focus:outline-none focus:border-orange-500/50"
      />

      <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        {pubs.map(p => (
          <div key={p.id} className="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
            {p.featured_image
              ? <img src={`/gira-institute/backend/${p.featured_image}`} alt="" className="w-full h-36 object-cover" />
              : <div className="w-full h-36 bg-white/5 flex items-center justify-center text-white/20 text-3xl">📰</div>
            }
            <div className="p-4">
              <div className="flex items-center gap-2 mb-2 flex-wrap">
                <span className="text-[10px] uppercase tracking-wider text-orange-400 font-medium">{p.category}</span>
                <span className={`text-[10px] px-2 py-0.5 rounded-full font-medium ${p.is_published ? 'bg-emerald-500/20 text-emerald-400' : 'bg-red-500/20 text-red-400'}`}>
                  {p.is_published ? 'Published' : 'Draft'}
                </span>
                {!!p.is_featured && <span className="text-[10px] px-2 py-0.5 rounded-full bg-blue-500/20 text-blue-400 font-medium">Featured</span>}
              </div>
              <p className="font-semibold text-sm mb-1 line-clamp-2">{p.title}</p>
              <p className="text-white/40 text-xs mb-3 line-clamp-2">{p.excerpt || p.content?.slice(0,80)}</p>
              <div className="flex items-center justify-between">
                <span className="text-white/30 text-xs">{new Date(p.created_at).toLocaleDateString()}</span>
                <div className="flex gap-2">
                  <button onClick={() => openEdit(p)} className="text-xs px-3 py-1 bg-white/10 hover:bg-white/20 rounded-lg transition-colors">Edit</button>
                  <button onClick={() => del(p.id)} className="text-xs px-3 py-1 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-colors">Del</button>
                </div>
              </div>
            </div>
          </div>
        ))}
        {pubs.length === 0 && (
          <div className="col-span-3 text-center py-16 text-white/30">
            <div className="text-4xl mb-3">📰</div>
            <p>No publications yet</p>
          </div>
        )}
      </div>

      {modal && (
        <div className="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div className="flex items-center justify-between p-6 border-b border-white/10">
              <h2 className="font-bold">{editing.id ? 'Edit' : 'Add'} Publication</h2>
              <button onClick={() => setModal(false)} className="text-white/40 hover:text-white text-xl">✕</button>
            </div>
            <div className="p-6 space-y-4">
              <div>
                <label className="block text-xs text-white/50 mb-1">Title *</label>
                <input value={editing.title??''} onChange={e => setEditing(x=>({...x,title:e.target.value}))}
                  className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
              </div>
              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs text-white/50 mb-1">Category</label>
                  <select value={editing.category??'blog'} onChange={e => setEditing(x=>({...x,category:e.target.value}))}
                    className="w-full bg-gray-800 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50">
                    {CATS.map(c => <option key={c} value={c}>{c.charAt(0).toUpperCase()+c.slice(1)}</option>)}
                  </select>
                </div>
                <div>
                  <label className="block text-xs text-white/50 mb-1">Author</label>
                  <input value={editing.author??''} onChange={e => setEditing(x=>({...x,author:e.target.value}))}
                    placeholder="GIRA Team"
                    className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
                </div>
              </div>
              <div>
                <label className="block text-xs text-white/50 mb-1">Excerpt</label>
                <textarea value={editing.excerpt??''} onChange={e => setEditing(x=>({...x,excerpt:e.target.value}))} rows={2}
                  className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50 resize-none" />
              </div>
              <div>
                <label className="block text-xs text-white/50 mb-1">Content *</label>
                <textarea value={editing.content??''} onChange={e => setEditing(x=>({...x,content:e.target.value}))} rows={6}
                  className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50 resize-none" />
              </div>
              {!editing.id && (
                <div>
                  <label className="block text-xs text-white/50 mb-1">Featured Image</label>
                  <input ref={fileRef} type="file" accept="image/*"
                    className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm text-white/60" />
                </div>
              )}
              <div className="flex gap-6">
                <label className="flex items-center gap-2 text-sm cursor-pointer">
                  <input type="checkbox" checked={!!editing.is_published} onChange={e => setEditing(x=>({...x,is_published:e.target.checked?1:0}))} className="accent-orange-500" />
                  Published
                </label>
                <label className="flex items-center gap-2 text-sm cursor-pointer">
                  <input type="checkbox" checked={!!editing.is_featured} onChange={e => setEditing(x=>({...x,is_featured:e.target.checked?1:0}))} className="accent-orange-500" />
                  Featured
                </label>
              </div>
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
