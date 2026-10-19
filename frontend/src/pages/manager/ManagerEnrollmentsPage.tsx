import { API_ROOT } from '@/api/config'
import { useEffect, useState, useCallback } from 'react'

const BASE = `${API_ROOT}/manager`
const opts = { credentials: 'include' as const }

interface Enrollment { id: number; full_name: string; email: string; course_title: string; price: string; status: string; progress_percentage: number; enrollment_date: string }
interface Stats { total: string; active: string; completed: string; cancelled: string; avg_progress: string }

const STATUS_STYLE: Record<string, string> = {
  active:    'bg-blue-500/15 text-blue-400',
  completed: 'bg-green-500/15 text-green-400',
  cancelled: 'bg-red-500/15 text-red-400',
}

export default function ManagerEnrollmentsPage() {
  const [enrollments, setEnrollments] = useState<Enrollment[]>([])
  const [stats, setStats]             = useState<Stats | null>(null)
  const [loading, setLoading]         = useState(true)
  const [search, setSearch]           = useState('')
  const [query, setQuery]             = useState('')
  const [status, setStatus]           = useState('')
  const [page, setPage]               = useState(1)
  const [total, setTotal]             = useState(0)
  const [pages, setPages]             = useState(1)

  const load = useCallback(() => {
    setLoading(true)
    const q = new URLSearchParams()
    if (query)  q.set('search', query)
    if (status) q.set('status', status)
    q.set('page', String(page))
    fetch(`${BASE}/enrollments.php?${q}`, opts).then(r => r.json()).then(d => {
      setEnrollments(d.enrollments); setStats(d.stats)
      setTotal(d.total); setPages(d.pages); setLoading(false)
    })
  }, [query, status, page])

  useEffect(() => { load() }, [load])

  const KPI = stats ? [
    { label: 'Total',       value: stats.total,       color: 'text-white'      },
    { label: 'Active',      value: stats.active,      color: 'text-blue-400'   },
    { label: 'Completed',   value: stats.completed,   color: 'text-green-400'  },
    { label: 'Cancelled',   value: stats.cancelled,   color: 'text-red-400'    },
    { label: 'Avg Progress',value: `${stats.avg_progress}%`, color: 'text-teal-400' },
  ] : []

  return (
    <div className="px-10 py-9">
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Manager Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">Enrollments<span className="text-teal-400">.</span></h1>
      </div>

      {/* KPI */}
      {stats && (
        <div className="grid grid-cols-5 gap-4 mb-8">
          {KPI.map(k => (
            <div key={k.label} className="bg-white/5 border border-white/8 rounded-2xl px-5 py-4">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-1">{k.label}</p>
              <p className={`text-2xl font-black ${k.color}`}>{k.value}</p>
            </div>
          ))}
        </div>
      )}

      {/* Filters */}
      <div className="flex flex-wrap gap-3 mb-6">
        <form onSubmit={e => { e.preventDefault(); setQuery(search); setPage(1) }} className="flex gap-2">
          <input value={search} onChange={e => { setSearch(e.target.value); if (!e.target.value) { setQuery(''); setPage(1) } }}
            placeholder="Search student, course…"
            className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-teal-500/40 w-64" />
          <button type="submit" className="bg-white/10 hover:bg-white/15 text-white/60 text-xs font-bold px-4 py-2.5 rounded-xl transition-colors">Search</button>
        </form>
        <div className="flex bg-white/5 border border-white/10 rounded-xl p-1 gap-1">
          {[['', 'All'], ['active', 'Active'], ['completed', 'Completed'], ['cancelled', 'Cancelled']].map(([val, lbl]) => (
            <button key={val} onClick={() => { setStatus(val); setPage(1) }}
              className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${status === val ? 'bg-white/15 text-white' : 'text-white/30 hover:text-white/60'}`}>
              {lbl}
            </button>
          ))}
        </div>
        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${total} enrollments`}
        </p>
      </div>

      {/* Table */}
      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        {loading ? (
          <div className="p-6 space-y-3">{[...Array(6)].map((_, i) => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}</div>
        ) : enrollments.length === 0 ? (
          <div className="py-20 text-center text-white/20 text-sm">No enrollments found</div>
        ) : (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-white/5">
                {['Student', 'Course', 'Progress', 'Enrolled', 'Status'].map(h => (
                  <th key={h} className="px-5 py-3.5 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-white/5">
              {enrollments.map(e => (
                <tr key={e.id} className="hover:bg-white/3 transition-colors">
                  <td className="px-5 py-3.5">
                    <p className="text-white/80 font-semibold text-xs">{e.full_name}</p>
                    <p className="text-white/25 text-[10px]">{e.email}</p>
                  </td>
                  <td className="px-5 py-3.5 text-white/50 text-xs max-w-[180px] truncate">{e.course_title}</td>
                  <td className="px-5 py-3.5">
                    <div className="flex items-center gap-2">
                      <div className="w-20 h-1.5 bg-white/10 rounded-full overflow-hidden">
                        <div className="h-full bg-teal-400 rounded-full" style={{ width: `${e.progress_percentage}%` }} />
                      </div>
                      <span className="text-white/40 text-xs">{e.progress_percentage}%</span>
                    </div>
                  </td>
                  <td className="px-5 py-3.5 text-white/25 text-xs">
                    {new Date(e.enrollment_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                  </td>
                  <td className="px-5 py-3.5">
                    <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${STATUS_STYLE[e.status] ?? 'bg-white/10 text-white/30'}`}>
                      {e.status}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {/* Pagination */}
      {pages > 1 && (
        <div className="flex items-center justify-center gap-2 mt-6">
          <button onClick={() => setPage(p => Math.max(1, p - 1))} disabled={page === 1}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all">← Prev</button>
          <span className="text-white/25 text-xs font-bold px-3">{page} / {pages}</span>
          <button onClick={() => setPage(p => Math.min(pages, p + 1))} disabled={page === pages}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all">Next →</button>
        </div>
      )}
    </div>
  )
}
