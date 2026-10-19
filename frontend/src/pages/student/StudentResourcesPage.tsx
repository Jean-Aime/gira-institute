import { API_ROOT, BACKEND_ROOT } from '@/api/config'
import { useEffect, useRef, useState } from 'react'

const BASE = `${API_ROOT}/student`

interface Resource { id: number; title: string; description: string | null; file_path: string | null; file_type: string | null; shared_by_name: string; shared_by_role: string; is_approved: number; created_at: string; shared_by: number }

export default function StudentResourcesPage() {
  const [resources, setResources] = useState<Resource[]>([])
  const [loading, setLoading]     = useState(true)
  const [modal, setModal]         = useState(false)
  const [form, setForm]           = useState({ title: '', description: '' })
  const [flash, setFlash]         = useState('')
  const fileRef                   = useRef<HTMLInputElement>(null)

  const load = () => {
    setLoading(true)
    fetch(`${BASE}/resources.php`, { credentials: 'include' }).then(r => r.json()).then(d => { setResources(d.resources); setLoading(false) })
  }
  useEffect(load, [])

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const submit = async () => {
    const fd = new FormData()
    fd.append('title', form.title); fd.append('description', form.description)
    if (fileRef.current?.files?.[0]) fd.append('file', fileRef.current.files[0])
    await fetch(`${BASE}/resources.php`, { method: 'POST', credentials: 'include', body: fd })
    setModal(false); setForm({ title: '', description: '' }); load(); showFlash('Submitted for approval')
  }

  return (
    <div className="min-h-screen bg-[#f5f4f0]">
      {flash && <div className="fixed top-6 right-6 z-50 bg-gray-900 text-white px-5 py-3 rounded-xl text-sm font-medium shadow-xl">{flash}</div>}

      {/* Hero */}
      <div className="bg-gray-950 px-8 py-12 relative overflow-hidden">
        <div className="absolute inset-0 opacity-20" style={{ background: 'radial-gradient(ellipse at 70% 50%, #6366f1 0%, transparent 60%)' }} />
        <div className="relative max-w-4xl">
          <p className="text-primary-400 text-xs font-bold uppercase tracking-widest mb-3">Community</p>
          <h1 className="text-3xl font-black text-white mb-2">Shared Resources</h1>
          <p className="text-white/50 text-sm">Educational materials shared by admins and fellow students</p>
        </div>
        <button onClick={() => setModal(true)} className="absolute right-8 top-1/2 -translate-y-1/2 bg-primary-500 hover:bg-primary-400 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-colors">
          + Share Resource
        </button>
      </div>

      <div className="px-8 py-8">
        {loading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            {[...Array(6)].map((_, i) => <div key={i} className="bg-white rounded-2xl h-40 animate-pulse" />)}
          </div>
        ) : resources.length === 0 ? (
          <div className="text-center py-24 text-gray-400">
            <div className="text-5xl mb-4">📄</div>
            <p className="font-medium">No resources yet. Be the first to share!</p>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            {resources.map(r => (
              <div key={r.id} className="bg-white rounded-2xl p-5 border border-gray-100 hover:border-gray-300 hover:shadow-lg transition-all">
                <div className="flex items-start justify-between gap-2 mb-2">
                  <h3 className="font-black text-gray-900 text-sm leading-tight">{r.title}</h3>
                  {!r.is_approved && (
                    <span className="shrink-0 text-[10px] font-bold bg-orange-100 text-orange-600 px-2 py-0.5 rounded-full">Pending</span>
                  )}
                </div>
                {r.description && <p className="text-gray-500 text-xs mb-3 line-clamp-2">{r.description}</p>}
                <div className="flex items-center justify-between mt-auto pt-3 border-t border-gray-100">
                  <div>
                    <p className="text-gray-500 text-xs">{r.shared_by_name}</p>
                    <p className="text-gray-400 text-[10px] capitalize">{r.shared_by_role}</p>
                  </div>
                  <div className="flex items-center gap-2">
                    {r.file_type && <span className="bg-gray-100 text-gray-500 text-[10px] font-bold px-2 py-0.5 rounded uppercase">{r.file_type}</span>}
                    {r.file_path && r.is_approved && (
                      <a href={`${BACKEND_ROOT}/${r.file_path}`} target="_blank" rel="noreferrer"
                        className="bg-gray-900 text-white text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-gray-700 transition-colors">
                        Download
                      </a>
                    )}
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {modal && (
        <div className="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl w-full max-w-md p-7 shadow-2xl">
            <h2 className="text-gray-900 font-black text-lg mb-1">Share a Resource</h2>
            <p className="text-gray-400 text-xs mb-6">Your submission will be reviewed before publishing</p>
            <div className="space-y-4">
              <div>
                <label className="text-gray-500 text-xs font-medium mb-1.5 block">Title</label>
                <input value={form.title} onChange={e => setForm({ ...form, title: e.target.value })}
                  className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-gray-900 text-sm focus:outline-none focus:border-gray-900" />
              </div>
              <div>
                <label className="text-gray-500 text-xs font-medium mb-1.5 block">Description</label>
                <textarea rows={3} value={form.description} onChange={e => setForm({ ...form, description: e.target.value })}
                  className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-gray-900 text-sm focus:outline-none focus:border-gray-900 resize-none" />
              </div>
              <div>
                <label className="text-gray-500 text-xs font-medium mb-1.5 block">File (optional)</label>
                <input ref={fileRef} type="file" className="w-full text-gray-500 text-sm file:mr-3 file:bg-gray-100 file:border-0 file:text-gray-600 file:px-3 file:py-1.5 file:rounded-lg file:text-xs" />
              </div>
            </div>
            <div className="flex gap-3 mt-7">
              <button onClick={() => setModal(false)} className="flex-1 border border-gray-200 text-gray-500 text-sm font-medium py-2.5 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
              <button onClick={submit} className="flex-1 bg-gray-900 hover:bg-gray-700 text-white text-sm font-bold py-2.5 rounded-xl transition-colors">Submit</button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
