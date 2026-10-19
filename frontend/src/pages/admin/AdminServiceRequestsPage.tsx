import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/admin/service-requests.php`

type Request = {
  id: number; title: string; description: string; requirements: string
  urgency: string; status: string; payment_status: string
  base_price: string; service_name: string; category_name: string
  user_name: string; user_email: string; user_phone: string
  created_at: string; deadline: string
}
type Stats = { total: number; pending: number; in_progress: number; completed: number }

const STATUS_STYLES: Record<string, string> = {
  pending:     'bg-amber-500/20 text-amber-400',
  assigned:    'bg-primary-500/20 text-primary-400',
  in_progress: 'bg-indigo-500/20 text-indigo-400',
  completed:   'bg-emerald-500/20 text-emerald-400',
  cancelled:   'bg-red-500/20 text-red-400',
}
const URGENCY_STYLES: Record<string, string> = {
  low:    'bg-white/8 text-white/30',
  medium: 'bg-amber-500/20 text-amber-400',
  high:   'bg-orange-500/20 text-orange-400',
  urgent: 'bg-red-500/20 text-red-400',
}
const STATUSES = ['pending', 'assigned', 'in_progress', 'completed', 'cancelled']

export default function AdminServiceRequestsPage() {
  const [requests,  setRequests]  = useState<Request[]>([])
  const [stats,     setStats]     = useState<Stats>({ total: 0, pending: 0, in_progress: 0, completed: 0 })
  const [loading,   setLoading]   = useState(true)
  const [search,    setSearch]    = useState('')
  const [filter,    setFilter]    = useState('')
  const [expanded,  setExpanded]  = useState<number | null>(null)
  const [flash,     setFlash]     = useState('')
  const [updating,  setUpdating]  = useState<number | null>(null)

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const load = async (q = '', s = '') => {
    setLoading(true)
    try {
      const p = new URLSearchParams()
      if (q) p.set('search', q)
      if (s) p.set('status', s)
      const r = await fetch(`${BASE}?${p}`, { credentials: 'include' })
      const d = await r.json()
      setRequests(d.requests ?? [])
      setStats(d.stats ?? { total: 0, pending: 0, in_progress: 0, completed: 0 })
    } finally { setLoading(false) }
  }

  useEffect(() => { load() }, [])

  const updateStatus = async (id: number, status: string) => {
    setUpdating(id)
    try {
      await fetch(BASE, { method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, status }) })
      showFlash('Status updated')
      load(search, filter)
    } finally { setUpdating(null) }
  }

  const KPI_TABS = [
    { key: '',            label: 'Total',       value: stats.total,       color: 'text-white/70'    },
    { key: 'pending',     label: 'Pending',     value: stats.pending,     color: 'text-amber-400'   },
    { key: 'in_progress', label: 'In Progress', value: stats.in_progress, color: 'text-indigo-400'  },
    { key: 'completed',   label: 'Completed',   value: stats.completed,   color: 'text-emerald-400' },
  ]

  return (
    <div className="px-10 py-9">
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">Service Requests<span className="text-orange-400">.</span></h1>
      </div>

      {flash && (
        <div className="flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 bg-emerald-500/15 border border-emerald-500/20 text-emerald-400">
          <span>✓</span>{flash}
        </div>
      )}

      {/* KPI row */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        {KPI_TABS.map(({ key, label, value, color }) => (
          <button
            key={key}
            onClick={() => { const v = filter === key ? '' : key; setFilter(v); load(search, v) }}
            className={`p-5 rounded-2xl border text-left transition-all ${filter === key && key ? 'border-orange-500/40 bg-orange-500/8' : 'border-white/8 bg-white/5 hover:bg-white/8'}`}
          >
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-2">{label}</p>
            <p className={`text-3xl font-black ${color}`}>{value}</p>
          </button>
        ))}
      </div>

      {/* search */}
      <div className="flex gap-3 mb-6">
        <input
          value={search}
          onChange={e => { setSearch(e.target.value); load(e.target.value, filter) }}
          placeholder="Search by title, client, service…"
          className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-80"
        />
        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${requests.length} requests`}
        </p>
      </div>

      {/* list */}
      {loading ? (
        <div className="space-y-3">{[0,1,2,3].map(i => <div key={i} className="h-20 bg-white/5 rounded-2xl animate-pulse" />)}</div>
      ) : requests.length === 0 ? (
        <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-24 text-center">
          <p className="text-4xl mb-4">📋</p>
          <p className="text-white/25 text-sm">No service requests found</p>
        </div>
      ) : (
        <div className="space-y-3">
          {requests.map(r => (
            <div key={r.id} className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden hover:border-white/15 transition-colors">
              <div
                className="flex items-center gap-4 px-5 py-4 cursor-pointer"
                onClick={() => setExpanded(expanded === r.id ? null : r.id)}
              >
                <div className="flex-1 min-w-0">
                  <div className="flex items-center gap-2 flex-wrap mb-1">
                    <p className="text-white/85 font-semibold text-sm">{r.title}</p>
                    <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${STATUS_STYLES[r.status] ?? 'bg-white/8 text-white/30'}`}>
                      {r.status.replace('_', ' ')}
                    </span>
                    {r.urgency && (
                      <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${URGENCY_STYLES[r.urgency] ?? 'bg-white/8 text-white/30'}`}>
                        {r.urgency}
                      </span>
                    )}
                    <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${r.payment_status === 'paid' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-amber-500/20 text-amber-400'}`}>
                      {r.payment_status === 'paid' ? '✓ Paid' : '⏳ Unpaid'}
                    </span>
                  </div>
                  <p className="text-white/35 text-xs">{r.service_name ?? 'Custom'} · {r.user_name} · {new Date(r.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</p>
                </div>
                <span className={`text-white/20 text-xs transition-transform duration-200 ${expanded === r.id ? 'rotate-180' : ''}`}>▼</span>
              </div>

              {expanded === r.id && (
                <div className="border-t border-white/5 px-5 py-5 space-y-5">
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                      <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-2">Client</p>
                      <p className="text-white/80 font-semibold text-sm">{r.user_name}</p>
                      <p className="text-white/40 text-xs">{r.user_email}</p>
                      {r.user_phone && <p className="text-white/30 text-xs">{r.user_phone}</p>}
                    </div>
                    <div>
                      <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-2">Service</p>
                      <p className="text-white/80 font-semibold text-sm">{r.service_name ?? '—'}</p>
                      <p className="text-white/40 text-xs">{r.category_name ?? '—'}</p>
                      <p className="text-emerald-400 text-xs font-bold mt-0.5">RWF {Number(r.base_price).toLocaleString()}</p>
                    </div>
                  </div>

                  {r.description && (
                    <div>
                      <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-2">Description</p>
                      <p className="text-white/60 text-sm leading-relaxed">{r.description}</p>
                    </div>
                  )}
                  {r.requirements && (
                    <div>
                      <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-2">Requirements</p>
                      <p className="text-white/60 text-sm leading-relaxed">{r.requirements}</p>
                    </div>
                  )}
                  {r.deadline && (
                    <p className="text-[10px] text-white/25">Deadline: {new Date(r.deadline).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })}</p>
                  )}

                  <div className="flex items-center gap-2 flex-wrap pt-2 border-t border-white/5">
                    <p className="text-[10px] font-bold uppercase tracking-widest text-white/20 mr-1">Update status:</p>
                    {STATUSES.map(s => (
                      <button
                        key={s}
                        onClick={() => updateStatus(r.id, s)}
                        disabled={updating === r.id}
                        className={`text-[10px] font-bold px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40 ${
                          r.status === s ? 'bg-orange-500 text-white' : 'bg-white/8 hover:bg-white/15 text-white/50'
                        }`}
                      >
                        {s.replace('_', ' ')}
                      </button>
                    ))}
                  </div>
                </div>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
