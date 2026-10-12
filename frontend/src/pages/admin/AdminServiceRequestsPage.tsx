import { useEffect, useState } from 'react'

const BASE = '/gira-institute/backend/api/admin/service-requests.php'

type Request = {
  id: number; title: string; description: string; requirements: string
  urgency: string; status: string; payment_status: string
  base_price: string; service_name: string; category_name: string
  user_name: string; user_email: string; user_phone: string
  created_at: string; deadline: string
}
type Stats = { total: number; pending: number; in_progress: number; completed: number }

const STATUS_COLORS: Record<string, string> = {
  pending:     'bg-yellow-500/20 text-yellow-400',
  assigned:    'bg-blue-500/20 text-blue-400',
  in_progress: 'bg-purple-500/20 text-purple-400',
  completed:   'bg-emerald-500/20 text-emerald-400',
  cancelled:   'bg-red-500/20 text-red-400',
}
const URGENCY_COLORS: Record<string, string> = {
  low:    'bg-gray-500/20 text-gray-400',
  medium: 'bg-yellow-500/20 text-yellow-400',
  high:   'bg-orange-500/20 text-orange-400',
  urgent: 'bg-red-500/20 text-red-400',
}
const STATUSES = ['pending','assigned','in_progress','completed','cancelled']

export default function AdminServiceRequestsPage() {
  const [requests, setRequests] = useState<Request[]>([])
  const [stats, setStats]       = useState<Stats>({ total:0, pending:0, in_progress:0, completed:0 })
  const [search, setSearch]     = useState('')
  const [filter, setFilter]     = useState('')
  const [expanded, setExpanded] = useState<number|null>(null)
  const [msg, setMsg]           = useState('')

  const load = async (q = '', s = '') => {
    const p = new URLSearchParams()
    if (q) p.set('search', q)
    if (s) p.set('status', s)
    const r = await fetch(`${BASE}?${p}`, { credentials:'include' })
    const d = await r.json()
    setRequests(d.requests ?? [])
    setStats(d.stats ?? { total:0, pending:0, in_progress:0, completed:0 })
  }

  useEffect(() => { load() }, [])

  const updateStatus = async (id: number, status: string) => {
    await fetch(BASE, { method:'POST', credentials:'include',
      headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id, status }) })
    setMsg('Status updated'); load(search, filter)
  }

  return (
    <div className="p-6 text-white">
      <div className="mb-6">
        <h1 className="text-xl font-bold">Service Requests</h1>
        <p className="text-white/40 text-sm">Client advisory &amp; training service requests</p>
      </div>

      {msg && <div className="mb-4 px-4 py-2 bg-emerald-500/20 text-emerald-400 rounded-lg text-sm">{msg}</div>}

      {/* Stats */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        {([['Total', stats.total, ''], ['Pending', stats.pending, 'pending'], ['In Progress', stats.in_progress, 'in_progress'], ['Completed', stats.completed, 'completed']] as [string,number,string][]).map(([label, val, key]) => (
          <button key={label} onClick={() => { const v = filter===key?'':key; setFilter(v); load(search,v) }}
            className={`p-4 rounded-xl border text-left transition-colors ${filter===key && key ? 'border-orange-500/50 bg-orange-500/10' : 'border-white/10 bg-white/5 hover:bg-white/10'}`}>
            <p className="text-white/50 text-xs mb-1">{label}</p>
            <p className="text-2xl font-bold">{val}</p>
          </button>
        ))}
      </div>

      <input value={search} onChange={e => { setSearch(e.target.value); load(e.target.value, filter) }}
        placeholder="Search by title, client, service…"
        className="w-full mb-4 bg-white/5 border border-white/10 rounded-lg px-4 py-2 text-sm text-white placeholder-white/30 focus:outline-none focus:border-orange-500/50"
      />

      <div className="space-y-3">
        {requests.map(r => (
          <div key={r.id} className="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
            {/* Header row */}
            <div className="flex items-center gap-3 p-4 cursor-pointer hover:bg-white/5 transition-colors"
              onClick={() => setExpanded(expanded===r.id ? null : r.id)}>
              <div className="flex-1 min-w-0">
                <div className="flex items-center gap-2 flex-wrap mb-1">
                  <p className="font-semibold text-sm">{r.title}</p>
                  <span className={`text-[10px] px-2 py-0.5 rounded-full font-medium ${STATUS_COLORS[r.status] ?? 'bg-white/10 text-white/50'}`}>
                    {r.status.replace('_',' ')}
                  </span>
                  {r.urgency && (
                    <span className={`text-[10px] px-2 py-0.5 rounded-full font-medium ${URGENCY_COLORS[r.urgency] ?? 'bg-white/10 text-white/50'}`}>
                      {r.urgency}
                    </span>
                  )}
                  <span className={`text-[10px] px-2 py-0.5 rounded-full font-medium ${r.payment_status==='paid' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-yellow-500/20 text-yellow-400'}`}>
                    {r.payment_status==='paid' ? '💰 Paid' : '⏳ Unpaid'}
                  </span>
                </div>
                <p className="text-white/50 text-xs">{r.service_name ?? 'Custom'} · {r.user_name} · {new Date(r.created_at).toLocaleDateString()}</p>
              </div>
              <div className="text-white/40 text-sm shrink-0">{expanded===r.id ? '▲' : '▼'}</div>
            </div>

            {/* Expanded detail */}
            {expanded===r.id && (
              <div className="border-t border-white/10 p-4 space-y-4">
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <p className="text-xs text-white/40 uppercase tracking-wider mb-2">Client</p>
                    <p className="font-medium text-sm">{r.user_name}</p>
                    <p className="text-white/50 text-xs">{r.user_email}</p>
                    {r.user_phone && <p className="text-white/50 text-xs">{r.user_phone}</p>}
                  </div>
                  <div>
                    <p className="text-xs text-white/40 uppercase tracking-wider mb-2">Service</p>
                    <p className="font-medium text-sm">{r.service_name ?? '—'}</p>
                    <p className="text-white/50 text-xs">{r.category_name ?? '—'}</p>
                    <p className="text-orange-400 text-xs font-medium">RWF {Number(r.base_price).toLocaleString()}</p>
                  </div>
                </div>
                {r.description && (
                  <div>
                    <p className="text-xs text-white/40 uppercase tracking-wider mb-1">Description</p>
                    <p className="text-sm text-white/70">{r.description}</p>
                  </div>
                )}
                {r.requirements && (
                  <div>
                    <p className="text-xs text-white/40 uppercase tracking-wider mb-1">Requirements</p>
                    <p className="text-sm text-white/70">{r.requirements}</p>
                  </div>
                )}
                {r.deadline && (
                  <p className="text-xs text-white/40">Deadline: {new Date(r.deadline).toLocaleDateString()}</p>
                )}
                {/* Status update */}
                <div className="flex items-center gap-2 flex-wrap pt-2 border-t border-white/10">
                  <p className="text-xs text-white/40 mr-1">Update status:</p>
                  {STATUSES.map(s => (
                    <button key={s} onClick={() => updateStatus(r.id, s)}
                      className={`text-xs px-3 py-1.5 rounded-lg transition-colors ${r.status===s ? 'bg-orange-500 text-white' : 'bg-white/10 hover:bg-white/20'}`}>
                      {s.replace('_',' ')}
                    </button>
                  ))}
                </div>
              </div>
            )}
          </div>
        ))}
        {requests.length === 0 && (
          <div className="text-center py-16 text-white/30">
            <div className="text-4xl mb-3">📋</div>
            <p>No service requests found</p>
          </div>
        )}
      </div>
    </div>
  )
}
