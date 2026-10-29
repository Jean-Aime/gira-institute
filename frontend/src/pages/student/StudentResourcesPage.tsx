import { API_ROOT, BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/student/resources.php`
const opts = { credentials: 'include' as const }

type ResourceType = 'document' | 'video' | 'link'

interface Resource {
  id: number
  title: string
  description: string | null
  resource_type: ResourceType
  file_path: string | null
  file_name: string | null
  video_url: string | null
  external_link: string | null
  is_read: boolean
  created_at: string
  admin_name: string | null
  url: string | null
}

const TYPE_META: Record<ResourceType, { label: string; icon: string; cls: string }> = {
  document: { label: 'Document', icon: '📄', cls: 'bg-blue-50 text-blue-600' },
  video:    { label: 'Video',    icon: '🎥', cls: 'bg-red-50 text-red-600' },
  link:     { label: 'Link',     icon: '🔗', cls: 'bg-emerald-50 text-emerald-600' },
}

const TABS = [
  { key: 'all',      label: 'All' },
  { key: 'document', label: 'Documents' },
  { key: 'video',    label: 'Videos' },
  { key: 'link',     label: 'Links' },
] as const

export default function StudentResourcesPage() {
  const [resources, setResources] = useState<Resource[]>([])
  const [unread, setUnread]       = useState(0)
  const [loading, setLoading]     = useState(true)
  const [tab, setTab]             = useState<'all' | ResourceType>('all')
  const [flash, setFlash]         = useState('')

  const load = async () => {
    setLoading(true)
    try {
      const res = await fetch(BASE, opts)
      const data = await res.json()
      setResources(data.resources ?? [])
      setUnread(data.unread ?? 0)
    } catch {
      setResources([])
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { load() }, [])

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const open = async (r: Resource) => {
    if (!r.is_read) {
      setResources(prev => prev.map(x => x.id === r.id ? { ...x, is_read: true } : x))
      setUnread(n => Math.max(0, n - 1))
      fetch(BASE, {
        ...opts, method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'read', id: r.id }),
      }).catch(() => {})
    }
    if (r.url) window.open(r.url.startsWith('http') ? r.url : `${BACKEND_ROOT}/${r.url}`, '_blank', 'noreferrer')
  }

  const markAll = async () => {
    await fetch(BASE, {
      ...opts, method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'read_all' }),
    })
    setResources(prev => prev.map(x => ({ ...x, is_read: true })))
    setUnread(0)
    showFlash('All resources marked as read')
  }

  const filtered = resources.filter(r => tab === 'all' || r.resource_type === tab)

  return (
    <div className="min-h-screen bg-[#f5f4f0]">
      {flash && <div className="fixed top-6 right-6 z-50 bg-gray-900 text-white px-5 py-3 rounded-xl text-sm font-medium shadow-xl">{flash}</div>}

      {/* Hero */}
      <div className="bg-gray-950 px-8 py-12 relative overflow-hidden">
        <div className="absolute inset-0 opacity-20" style={{ background: 'radial-gradient(ellipse at 70% 50%, #6366f1 0%, transparent 60%)' }} />
        <div className="relative max-w-4xl">
          <p className="text-primary-400 text-xs font-bold uppercase tracking-widest mb-3">Your library</p>
          <h1 className="text-3xl font-black text-white mb-2">Resources</h1>
          <p className="text-white/50 text-sm">Documents, videos and links your instructors shared with you</p>
        </div>
        {unread > 0 && (
          <button onClick={markAll} className="absolute right-8 top-1/2 -translate-y-1/2 bg-white/10 hover:bg-white/20 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-colors">
            Mark all read ({unread})
          </button>
        )}
      </div>

      <div className="px-8 py-8 max-w-6xl mx-auto">
        <div className="flex gap-1 bg-white border border-gray-100 rounded-xl p-1 w-fit mb-6">
          {TABS.map(t => (
            <button key={t.key} onClick={() => setTab(t.key)}
              className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${tab === t.key ? 'bg-gray-900 text-white' : 'text-gray-400 hover:text-gray-700'}`}>
              {t.label}
            </button>
          ))}
        </div>

        {loading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            {[...Array(6)].map((_, i) => <div key={i} className="bg-white rounded-2xl h-40 animate-pulse" />)}
          </div>
        ) : filtered.length === 0 ? (
          <div className="text-center py-24 text-gray-400 bg-white rounded-3xl border border-gray-100">
            <div className="text-5xl mb-4">📁</div>
            <p className="font-medium">No resources here yet</p>
            <p className="text-xs mt-1">When an instructor shares something with you it appears on this page.</p>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            {filtered.map(r => {
              const meta = TYPE_META[r.resource_type] ?? TYPE_META.document
              return (
                <div key={r.id}
                  className={`bg-white rounded-2xl p-5 border transition-all hover:shadow-lg ${r.is_read ? 'border-gray-100' : 'border-primary-200 shadow-sm'}`}>
                  <div className="flex items-start justify-between gap-2 mb-2">
                    <h3 className="font-black text-gray-900 text-sm leading-tight">{r.title}</h3>
                    {!r.is_read && (
                      <span className="shrink-0 text-[10px] font-bold bg-primary-500 text-white px-2 py-0.5 rounded-full">New</span>
                    )}
                  </div>
                  {r.description && <p className="text-gray-500 text-xs mb-3 line-clamp-2">{r.description}</p>}

                  <div className="flex items-center justify-between mt-auto pt-3 border-t border-gray-100">
                    <div>
                      <p className="text-gray-500 text-xs">{r.admin_name ?? 'GIRA'}</p>
                      <p className="text-gray-400 text-[10px]">{new Date(r.created_at).toLocaleDateString()}</p>
                    </div>
                    <div className="flex items-center gap-2">
                      <span className={`text-[10px] font-bold px-2 py-0.5 rounded uppercase ${meta.cls}`}>{meta.icon} {meta.label}</span>
                      {r.url && (
                        <button onClick={() => open(r)}
                          className="bg-gray-900 text-white text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-gray-700 transition-colors">
                          Open
                        </button>
                      )}
                    </div>
                  </div>
                </div>
              )
            })}
          </div>
        )}
      </div>
    </div>
  )
}
