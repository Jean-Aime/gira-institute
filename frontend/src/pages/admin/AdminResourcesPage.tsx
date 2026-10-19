import { API_ROOT, BACKEND_ROOT } from '@/api/config'
import { useEffect, useRef, useState } from 'react'

const BASE = `${API_ROOT}/admin`
const opts = { credentials: 'include' as const }

interface Resource { id: number; title: string; description: string | null; file_path: string | null; file_type: string | null; shared_by_name: string; shared_by_role: string; is_approved: number; created_at: string }

export default function AdminResourcesPage() {
  const [resources, setResources] = useState<Resource[]>([])
  const [stats, setStats]         = useState({ total: 0, pending: 0 })
  const [loading, setLoading]     = useState(true)
  const [tab, setTab]             = useState<'all' | 'pending' | 'approved'>('all')
  const [modal, setModal]         = useState(false)
  const [form, setForm]           = useState({ title: '', description: '' })
  const [flash, setFlash]         = useState('')
  const fileRef                   = useRef<HTMLInputElement>(null)

  const load = () => {
    setLoading(true)
    fetch(`${BASE}/resources.php`, opts).then(r => r.json()).then(d => {
      setResources(d.resources); setStats({ total: d.total, pending: d.pending }); setLoading(false)
    })
  }
  useEffect(load, [])

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const approve = async (id: number, val: number) => {
    await fetch(`${BASE}/resources.php`, { ...opts, method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, is_approved: val }) })
    load(); showFlash(val ? 'Approved' : 'Unapproved')
  }

  const del = async (id: number) => {
    if (!confirm('Delete this resource?')) return
    await fetch(`${BASE}/resources.php?id=${id}`, { ...opts, method: 'DELETE' })
    load(); showFlash('Deleted')
  }

  const submit = async () => {
    const fd = new FormData()
    fd.append('title', form.title); fd.append('description', form.description)
    if (fileRef.current?.files?.[0]) fd.append('file', fileRef.current.files[0])
    await fetch(`${BASE}/resources.php`, { ...opts, method: 'POST', body: fd })
    setModal(false); setForm({ title: '', description: '' }); load(); showFlash('Resource shared')
  }

  const filtered = resources.filter(r => tab === 'all' ? true : tab === 'pending' ? !r.is_approved : r.is_approved)

  const TABS = [
    { key: 'all',      label: `All (${stats.total})` },
    { key: 'pending',  label: `Pending (${stats.pending})` },
    { key: 'approved', label: `Approved (${stats.total - stats.pending})` },
  ] as const

  return (
    <div className="px-10 py-9 min-h-screen">
      {flash && <div className="fixed top-6 right-6 z-50 bg-orange-500 text-white px-5 py-3 rounded-xl text-sm font-medium shadow-xl">{flash}</div>}

      <div className="flex items-center justify-between mb-8">
        <div>
          <h1 className="text-2xl font-black text-white">Shared Resources</h1>
          <p className="text-white/40 text-sm mt-0.5">Manage community-shared educational materials</p>
        </div>
        <button onClick={() => setModal(true)} className="bg-orange-500 hover:bg-orange-400 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-colors">
          + Share Resource
        </button>
      </div>

      {/* KPI */}
      <div className="grid grid-cols-3 gap-4 mb-8">
        {[
          { label: 'Total Resources', value: stats.total, color: 'text-white' },
          { label: 'Pending Approval', value: stats.pending, color: 'text-orange-400' },
          { label: 'Approved', value: stats.total - stats.pending, color: 'text-green-400' },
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
        <div className="text-center py-20 text-white/30"><p className="font-medium">No resources</p></div>
      ) : (
        <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-white/8">
                {['Title', 'Shared By', 'Type', 'Status', 'Date', ''].map(h => (
                  <th key={h} className="text-left text-white/30 text-xs font-medium px-5 py-3">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {filtered.map(r => (
                <tr key={r.id} className="border-b border-white/5 hover:bg-white/3 transition-colors">
                  <td className="px-5 py-3.5">
                    <p className="text-white font-medium">{r.title}</p>
                    {r.description && <p className="text-white/35 text-xs mt-0.5 line-clamp-1">{r.description}</p>}
                  </td>
                  <td className="px-5 py-3.5">
                    <p className="text-white/70 text-xs">{r.shared_by_name}</p>
                    <p className="text-white/30 text-xs capitalize">{r.shared_by_role}</p>
                  </td>
                  <td className="px-5 py-3.5">
                    {r.file_type ? <span className="bg-white/10 text-white/60 text-xs px-2 py-0.5 rounded-md uppercase">{r.file_type}</span> : <span className="text-white/20 text-xs">—</span>}
                  </td>
                  <td className="px-5 py-3.5">
                    <span className={`text-xs font-bold px-2.5 py-1 rounded-full ${r.is_approved ? 'bg-green-500/15 text-green-400' : 'bg-orange-500/15 text-orange-400'}`}>
                      {r.is_approved ? 'Approved' : 'Pending'}
                    </span>
                  </td>
                  <td className="px-5 py-3.5 text-white/30 text-xs">{new Date(r.created_at).toLocaleDateString()}</td>
                  <td className="px-5 py-3.5">
                    <div className="flex items-center gap-3">
                      {r.file_path && (
                        <a href={`${BACKEND_ROOT}/${r.file_path}`} target="_blank" rel="noreferrer" className="text-xs text-white/40 hover:text-white transition-colors">↓</a>
                      )}
                      {!r.is_approved && (
                        <button onClick={() => approve(r.id, 1)} className="text-xs text-green-400/70 hover:text-green-400 transition-colors">Approve</button>
                      )}
                      {r.is_approved && (
                        <button onClick={() => approve(r.id, 0)} className="text-xs text-white/30 hover:text-white/60 transition-colors">Revoke</button>
                      )}
                      <button onClick={() => del(r.id)} className="text-xs text-red-400/50 hover:text-red-400 transition-colors">Delete</button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {modal && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-[#1a1d27] border border-white/10 rounded-2xl w-full max-w-md p-7">
            <h2 className="text-white font-black text-lg mb-6">Share Resource</h2>
            <div className="space-y-4">
              <div>
                <label className="text-white/50 text-xs font-medium mb-1.5 block">Title</label>
                <input value={form.title} onChange={e => setForm({ ...form, title: e.target.value })}
                  className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50" />
              </div>
              <div>
                <label className="text-white/50 text-xs font-medium mb-1.5 block">Description</label>
                <textarea rows={3} value={form.description} onChange={e => setForm({ ...form, description: e.target.value })}
                  className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50 resize-none" />
              </div>
              <div>
                <label className="text-white/50 text-xs font-medium mb-1.5 block">File (optional)</label>
                <input ref={fileRef} type="file" className="w-full text-white/50 text-sm file:mr-3 file:bg-white/10 file:border-0 file:text-white/60 file:px-3 file:py-1.5 file:rounded-lg file:text-xs" />
              </div>
            </div>
            <div className="flex gap-3 mt-7">
              <button onClick={() => setModal(false)} className="flex-1 bg-white/5 hover:bg-white/10 text-white/60 text-sm font-medium py-2.5 rounded-xl transition-colors">Cancel</button>
              <button onClick={submit} className="flex-1 bg-orange-500 hover:bg-orange-400 text-white text-sm font-bold py-2.5 rounded-xl transition-colors">Share</button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
