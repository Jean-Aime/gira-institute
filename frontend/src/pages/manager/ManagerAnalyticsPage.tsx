import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/manager`
const opts = { credentials: 'include' as const }

interface Stats { students: string; courses: string; enrollments: string; completions: string; revenue: string; pending_orders: string }
interface RevPoint { day: string; revenue: string; orders: string }
interface TopCourse { title: string; enrollments: string; revenue: string }
interface Breakdown { status: string; count: string }

function Sparkbar({ series }: { series: RevPoint[] }) {
  const vals = series.map(s => Number(s.revenue))
  const max  = Math.max(...vals, 1)
  return (
    <div className="flex items-end gap-0.5 h-16">
      {vals.map((v, i) => (
        <div key={i} className="flex-1 rounded-sm bg-teal-400/50 hover:bg-teal-400 transition-colors"
          style={{ height: `${Math.max(4, (v / max) * 64)}px` }} title={`${series[i].day}: ${Number(v).toLocaleString()}`} />
      ))}
    </div>
  )
}

export default function ManagerAnalyticsPage() {
  const [stats,    setStats]    = useState<Stats | null>(null)
  const [revenue,  setRevenue]  = useState<RevPoint[]>([])
  const [courses,  setCourses]  = useState<TopCourse[]>([])
  const [breakdown,setBreakdown]= useState<Breakdown[]>([])
  const [loading,  setLoading]  = useState(true)

  useEffect(() => {
    fetch(`${BASE}/analytics.php`, opts).then(r => r.json()).then(d => {
      setStats(d.stats); setRevenue(d.revenue); setCourses(d.top_courses); setBreakdown(d.breakdown)
      setLoading(false)
    })
  }, [])

  const fmt = (n: string | number) => Number(n).toLocaleString()

  const KPI = stats ? [
    { label: 'Students',        value: fmt(stats.students),       color: 'text-white'      },
    { label: 'Active Courses',  value: fmt(stats.courses),        color: 'text-teal-400'   },
    { label: 'Enrollments',     value: fmt(stats.enrollments),    color: 'text-blue-400'   },
    { label: 'Completions',     value: fmt(stats.completions),    color: 'text-green-400'  },
    { label: 'Revenue (RWF)',   value: fmt(stats.revenue),        color: 'text-emerald-400'},
    { label: 'Pending Orders',  value: fmt(stats.pending_orders), color: 'text-orange-400' },
  ] : []

  const totalEnrollments = breakdown.reduce((s, b) => s + Number(b.count), 0) || 1

  return (
    <div className="px-10 py-9">
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Manager Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">Analytics<span className="text-teal-400">.</span></h1>
      </div>

      {loading ? (
        <div className="grid grid-cols-6 gap-4 mb-8">{[...Array(6)].map((_, i) => <div key={i} className="h-24 bg-white/5 rounded-2xl animate-pulse" />)}</div>
      ) : (
        <div className="grid grid-cols-2 xl:grid-cols-6 gap-4 mb-8">
          {KPI.map(k => (
            <div key={k.label} className="bg-white/5 border border-white/8 rounded-2xl px-5 py-4">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-1">{k.label}</p>
              <p className={`text-2xl font-black ${k.color}`}>{k.value}</p>
            </div>
          ))}
        </div>
      )}

      <div className="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6">
        {/* Revenue chart */}
        <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-5">Revenue — last 14 days</p>
          {loading ? <div className="h-16 bg-white/5 rounded-xl animate-pulse" /> : revenue.length === 0 ? (
            <p className="text-white/20 text-sm text-center py-6">No revenue data</p>
          ) : (
            <>
              <Sparkbar series={revenue} />
              <div className="flex justify-between mt-2">
                {revenue.filter((_, i) => i % 2 === 0).map(s => (
                  <span key={s.day} className="text-[9px] text-white/20">{s.day.slice(5)}</span>
                ))}
              </div>
            </>
          )}
        </div>

        {/* Enrollment breakdown */}
        <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-5">Enrollment Status</p>
          {loading ? <div className="space-y-3">{[...Array(3)].map((_, i) => <div key={i} className="h-8 bg-white/5 rounded-xl animate-pulse" />)}</div> : (
            <div className="space-y-3">
              {breakdown.map(b => {
                const pct = Math.round((Number(b.count) / totalEnrollments) * 100)
                const colors: Record<string, string> = { active: 'bg-blue-400', completed: 'bg-green-400', cancelled: 'bg-red-400' }
                return (
                  <div key={b.status}>
                    <div className="flex justify-between text-xs mb-1">
                      <span className="text-white/50 capitalize">{b.status}</span>
                      <span className="text-white/30">{b.count} ({pct}%)</span>
                    </div>
                    <div className="h-1.5 bg-white/10 rounded-full overflow-hidden">
                      <div className={`h-full rounded-full ${colors[b.status] ?? 'bg-white/30'}`} style={{ width: `${pct}%` }} />
                    </div>
                  </div>
                )
              })}
            </div>
          )}
        </div>
      </div>

      {/* Top courses */}
      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden mt-6">
        <div className="px-6 py-5 border-b border-white/5">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30">Top Courses by Enrollment</p>
        </div>
        {loading ? (
          <div className="p-6 space-y-3">{[...Array(5)].map((_, i) => <div key={i} className="h-10 bg-white/5 rounded-xl animate-pulse" />)}</div>
        ) : courses.length === 0 ? (
          <div className="py-12 text-center text-white/20 text-sm">No courses yet</div>
        ) : (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-white/5">
                {['#', 'Course', 'Enrollments', 'Revenue (RWF)'].map(h => (
                  <th key={h} className="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-white/20">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-white/5">
              {courses.map((c, i) => (
                <tr key={i} className="hover:bg-white/3 transition-colors">
                  <td className="px-6 py-3.5 text-white/20 font-black text-xs">{i + 1}</td>
                  <td className="px-6 py-3.5 text-white/70 text-xs font-medium">{c.title}</td>
                  <td className="px-6 py-3.5 text-teal-400 font-black">{fmt(c.enrollments)}</td>
                  <td className="px-6 py-3.5 text-emerald-400 font-black">{fmt(c.revenue)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  )
}
