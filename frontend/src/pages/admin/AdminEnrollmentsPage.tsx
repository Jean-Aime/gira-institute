import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/admin/enrollments.php`

type Enrollment = {
  id: number; status: string; enrollment_date: string; certificate_issued: number
  full_name: string; email: string; course_title: string; price: string
}
type Stats = { total: number; active: number; completed: number; certs: number }

const STATUS_STYLES: Record<string, string> = {
  active:    'bg-emerald-500/20 text-emerald-400',
  completed: 'bg-primary-500/20 text-primary-400',
  suspended: 'bg-red-500/20 text-red-400',
}

export default function AdminEnrollmentsPage() {
  const [rows,     setRows]     = useState<Enrollment[]>([])
  const [stats,    setStats]    = useState<Stats>({ total: 0, active: 0, completed: 0, certs: 0 })
  const [loading,  setLoading]  = useState(true)
  const [search,   setSearch]   = useState('')
  const [status,   setStatus]   = useState('')
  const [flash,    setFlash]    = useState('')
  const [updating, setUpdating] = useState<number | null>(null)

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const load = async (q = '', s = '') => {
    setLoading(true)
    try {
      const p = new URLSearchParams()
      if (q) p.set('search', q)
      if (s) p.set('status', s)
      const r = await fetch(`${BASE}?${p}`, { credentials: 'include' })
      const d = await r.json()
      setRows(d.enrollments ?? [])
      setStats(d.stats ?? { total: 0, active: 0, completed: 0, certs: 0 })
    } finally { setLoading(false) }
  }

  useEffect(() => { load() }, [])

  const updateStatus = async (id: number, newStatus: string) => {
    setUpdating(id)
    try {
      await fetch(BASE, {
        method: 'POST', credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, status: newStatus }),
      })
      showFlash('Enrollment updated')
      load(search, status)
    } finally { setUpdating(null) }
  }

  const KPI_TABS = [
    { key: '',          label: 'Total',        value: stats.total,     color: 'text-white/70'    },
    { key: 'active',    label: 'Active',        value: stats.active,    color: 'text-emerald-400' },
    { key: 'completed', label: 'Completed',     value: stats.completed, color: 'text-primary-400' },
    { key: '',          label: 'Certificates',  value: stats.certs,     color: 'text-amber-400',  noFilter: true },
  ]

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">
          Enrollments<span className="text-orange-400">.</span>
        </h1>
      </div>

      {flash && (
        <div className="flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 bg-emerald-500/15 border border-emerald-500/20 text-emerald-400">
          <span>✓</span>{flash}
        </div>
      )}

      {/* KPI row */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        {KPI_TABS.map(({ key, label, value, color, noFilter }) => (
          <button
            key={label}
            onClick={() => { if (noFilter) return; const v = status === key && key ? '' : key; setStatus(v); load(search, v) }}
            className={`p-5 rounded-2xl border text-left transition-all ${!noFilter ? 'cursor-pointer' : 'cursor-default'} ${
              status === key && key ? 'border-orange-500/40 bg-orange-500/8' : 'border-white/8 bg-white/5 hover:bg-white/8'
            }`}
          >
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-2">{label}</p>
            <p className={`text-3xl font-black ${color}`}>{value ?? 0}</p>
          </button>
        ))}
      </div>

      {/* filters */}
      <div className="flex flex-wrap gap-3 mb-6">
        <input
          value={search}
          onChange={e => { setSearch(e.target.value); load(e.target.value, status) }}
          placeholder="Search student, email, course…"
          className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-72"
        />

        <div className="flex bg-white/5 border border-white/10 rounded-xl p-1 gap-1">
          {[['', 'All'], ['active', 'Active'], ['completed', 'Completed'], ['suspended', 'Suspended']].map(([val, lbl]) => (
            <button
              key={val}
              onClick={() => { setStatus(val); load(search, val) }}
              className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${
                status === val ? 'bg-white/15 text-white' : 'text-white/30 hover:text-white/60'
              }`}
            >
              {lbl}
            </button>
          ))}
        </div>

        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${rows.length} enrollments`}
        </p>
      </div>

      {/* table */}
      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        {loading ? (
          <div className="p-6 space-y-3">
            {[0,1,2,3,4].map(i => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}
          </div>
        ) : rows.length === 0 ? (
          <div className="py-24 text-center">
            <p className="text-4xl mb-4">📋</p>
            <p className="text-white/20 text-sm">No enrollments found</p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-white/5">
                  {['Student', 'Course', 'Price', 'Status', 'Enrolled', ''].map(h => (
                    <th key={h} className="px-5 py-3.5 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-white/5">
                {rows.map(e => (
                  <tr key={e.id} className="hover:bg-white/3 transition-colors">
                    <td className="px-5 py-3.5">
                      <p className="text-white/80 font-semibold text-xs">{e.full_name}</p>
                      <p className="text-white/25 text-[10px]">{e.email}</p>
                    </td>
                    <td className="px-5 py-3.5 text-white/50 text-xs max-w-[200px] truncate">
                      {e.course_title ?? '—'}
                    </td>
                    <td className="px-5 py-3.5 text-emerald-400 font-bold text-xs">
                      {e.price ? `RWF ${Number(e.price).toLocaleString()}` : '—'}
                    </td>
                    <td className="px-5 py-3.5">
                      <div className="flex items-center gap-1.5">
                        <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${STATUS_STYLES[e.status] ?? 'bg-white/8 text-white/30'}`}>
                          {e.status}
                        </span>
                        {!!e.certificate_issued && (
                          <span className="text-[10px] font-bold px-2.5 py-1 rounded-full bg-amber-500/20 text-amber-400">
                            ✦ Cert
                          </span>
                        )}
                      </div>
                    </td>
                    <td className="px-5 py-3.5 text-white/25 text-xs">
                      {new Date(e.enrollment_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                    </td>
                    <td className="px-5 py-3.5">
                      {updating === e.id ? (
                        <div className="w-4 h-4 border-2 border-orange-400 border-t-transparent rounded-full animate-spin" />
                      ) : (
                        <div className="flex gap-1.5">
                          {['active', 'completed', 'suspended']
                            .filter(s => s !== e.status)
                            .map(s => (
                              <button
                                key={s}
                                onClick={() => updateStatus(e.id, s)}
                                className={`text-[10px] font-bold px-2.5 py-1.5 rounded-lg transition-colors ${
                                  s === 'active'    ? 'text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20' :
                                  s === 'completed' ? 'text-primary-400 bg-primary-500/10 hover:bg-primary-500/20' :
                                                      'text-red-400/60 bg-red-500/10 hover:bg-red-500/20 hover:text-red-400'
                                }`}
                              >
                                {s}
                              </button>
                            ))}
                        </div>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  )
}
