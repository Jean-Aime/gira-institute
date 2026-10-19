import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/admin`
const opts = { credentials: 'include' as const }

interface HeroVideo { id: number; title: string; youtube_url: string; description: string | null; is_active: number; display_order: number; created_at: string }
const blank = (): Partial<HeroVideo> => ({ title: '', youtube_url: '', description: '', display_order: 0, is_active: 1 })

export default function AdminVideosPage() {
  const [videos, setVideos]   = useState<HeroVideo[]>([])
  const [loading, setLoading] = useState(true)
  const [modal, setModal]     = useState<Partial<HeroVideo> | null>(null)
  const [flash, setFlash]     = useState('')
  const [saving, setSaving]   = useState(false)

  const load = () => {
    setLoading(true)
    fetch(`${BASE}/videos.php`, opts).then(r => r.json()).then(d => { setVideos(d.videos); setLoading(false) })
  }
  useEffect(load, [])

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const save = async () => {
    if (!modal) return
    setSaving(true)
    const isEdit = !!modal.id
    await fetch(`${BASE}/videos.php${isEdit ? '' : ''}`, {
      ...opts,
      method: isEdit ? 'PUT' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(modal),
    })
    setSaving(false); setModal(null); load(); showFlash(isEdit ? 'Video updated' : 'Video added')
  }

  const del = async (id: number) => {
    if (!confirm('Delete this video?')) return
    await fetch(`${BASE}/videos.php?id=${id}`, { ...opts, method: 'DELETE' })
    load(); showFlash('Video deleted')
  }

  const ytId = (url: string) => {
    const m = url.match(/(?:v=|youtu\.be\/)([^&?/]+)/)
    return m ? m[1] : null
  }

  return (
    <div className="px-10 py-9 min-h-screen">
      {flash && <div className="fixed top-6 right-6 z-50 bg-orange-500 text-white px-5 py-3 rounded-xl text-sm font-medium shadow-xl">{flash}</div>}

      <div className="flex items-center justify-between mb-8">
        <div>
          <h1 className="text-2xl font-black text-white">Hero Videos</h1>
          <p className="text-white/40 text-sm mt-0.5">Manage homepage hero video carousel</p>
        </div>
        <button onClick={() => setModal(blank())} className="bg-orange-500 hover:bg-orange-400 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-colors">
          + Add Video
        </button>
      </div>

      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {[...Array(6)].map((_, i) => <div key={i} className="bg-white/5 rounded-2xl h-52 animate-pulse" />)}
        </div>
      ) : videos.length === 0 ? (
        <div className="text-center py-24 text-white/30">
          <div className="text-5xl mb-4">▶</div>
          <p className="font-medium">No videos yet</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {videos.map(v => {
            const id = ytId(v.youtube_url)
            return (
              <div key={v.id} className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden group hover:border-white/15 transition-colors">
                {id ? (
                  <img src={`https://img.youtube.com/vi/${id}/mqdefault.jpg`} alt={v.title} className="w-full h-36 object-cover" />
                ) : (
                  <div className="w-full h-36 bg-white/5 flex items-center justify-center text-white/20 text-3xl">▶</div>
                )}
                <div className="p-4">
                  <div className="flex items-start justify-between gap-2 mb-1">
                    <p className="text-white font-bold text-sm leading-tight">{v.title}</p>
                    <span className={`shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full ${v.is_active ? 'bg-green-500/20 text-green-400' : 'bg-white/10 text-white/30'}`}>
                      {v.is_active ? 'Active' : 'Off'}
                    </span>
                  </div>
                  {v.description && <p className="text-white/40 text-xs mb-3 line-clamp-2">{v.description}</p>}
                  <div className="flex items-center justify-between">
                    <span className="text-white/25 text-xs">Order: {v.display_order}</span>
                    <div className="flex gap-2">
                      <button onClick={() => setModal({ ...v })} className="text-xs text-white/50 hover:text-white transition-colors">Edit</button>
                      <button onClick={() => del(v.id)} className="text-xs text-red-400/60 hover:text-red-400 transition-colors">Delete</button>
                    </div>
                  </div>
                </div>
              </div>
            )
          })}
        </div>
      )}

      {modal && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-[#1a1d27] border border-white/10 rounded-2xl w-full max-w-lg p-7">
            <h2 className="text-white font-black text-lg mb-6">{modal.id ? 'Edit Video' : 'Add Video'}</h2>
            <div className="space-y-4">
              {[
                { label: 'Title', key: 'title', type: 'text' },
                { label: 'YouTube URL', key: 'youtube_url', type: 'url' },
              ].map(({ label, key, type }) => (
                <div key={key}>
                  <label className="text-white/50 text-xs font-medium mb-1.5 block">{label}</label>
                  <input type={type} value={(modal as any)[key] ?? ''} onChange={e => setModal({ ...modal, [key]: e.target.value })}
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50" />
                </div>
              ))}
              <div>
                <label className="text-white/50 text-xs font-medium mb-1.5 block">Description</label>
                <textarea rows={3} value={modal.description ?? ''} onChange={e => setModal({ ...modal, description: e.target.value })}
                  className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50 resize-none" />
              </div>
              <div className="flex gap-4">
                <div className="flex-1">
                  <label className="text-white/50 text-xs font-medium mb-1.5 block">Display Order</label>
                  <input type="number" value={modal.display_order ?? 0} onChange={e => setModal({ ...modal, display_order: +e.target.value })}
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50" />
                </div>
                {modal.id && (
                  <div className="flex items-end pb-0.5">
                    <label className="flex items-center gap-2 cursor-pointer">
                      <input type="checkbox" checked={!!modal.is_active} onChange={e => setModal({ ...modal, is_active: e.target.checked ? 1 : 0 })} className="accent-orange-500" />
                      <span className="text-white/60 text-sm">Active</span>
                    </label>
                  </div>
                )}
              </div>
            </div>
            <div className="flex gap-3 mt-7">
              <button onClick={() => setModal(null)} className="flex-1 bg-white/5 hover:bg-white/10 text-white/60 text-sm font-medium py-2.5 rounded-xl transition-colors">Cancel</button>
              <button onClick={save} disabled={saving} className="flex-1 bg-orange-500 hover:bg-orange-400 disabled:opacity-50 text-white text-sm font-bold py-2.5 rounded-xl transition-colors">
                {saving ? 'Saving…' : modal.id ? 'Update' : 'Add Video'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
