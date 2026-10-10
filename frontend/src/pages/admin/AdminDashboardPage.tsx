import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchAdminDashboard } from '@/api/admin'
import type { AdminDashboardData } from '@/api/admin'

function Kpi({ value, label, sub, accent }: { value: string | number; label: string; sub: string; accent: string }) {
  return (
    <div className={`relative bg-white/5 border border-white/8 rounded-2xl p-6 overflow-hidden`}>
      <div className={`absolute -top-5 -right-5 w-20 h-20 rounded-full opacity-10 ${accent}`} />
      <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-3">{label}</p>
      <p className="text-4xl font-black text-white leading-none mb-1">{value}</p>
      <p className="text-xs text-white/25 mt-1">{sub}</p>
    </div>
  )
}

export default function AdminDashboardPage() {
  const [data, setData] = useState<AdminDashboardData | null>(null)
  const [error, setError] = useState(false)

  useEffect(() => {
    fetchAdminDashboard().then(setData).catch(() => setError(true))
  }, [])

  if (error) return (
    <div className="flex items-center justify-center min-h-screen">
      <p className="text-white/40 text-sm">Access denied or session expired.</p>
    </div>
  )

  const s = data?.stats

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="flex items-center justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">
            Dashboard<span className="text-orange-400">.</span>
          </h1>
        </div>
        <Link
          to="/admin/orders"
          className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors"
        >
          {s?.pending_orders ? `${s.pending_orders} pending orders` : 'View orders'} →
        </Link>
      </div>

      {/* KPI grid */}
      {!data ? (
        <div className="grid grid-cols-2 xl:grid-cols-5 gap-4 mb-8">
          {[0,1,2,3,4].map(i => <div key={i} className="h-32 bg-white/5 rounded-2xl animate-pulse" />)}
        </div>
      ) : (
        <div className="grid grid-cols-2 xl:grid-cols-5 gap-4 mb-8">
          <Kpi value={s?.courses ?? 0}            label="Courses"      sub="active"              accent="bg-primary-500" />
          <Kpi value={s?.students ?? 0}           label="Students"     sub="approved"            accent="bg-emerald-500" />
          <Kpi value={s?.active_enrollments ?? 0} label="Enrollments"  sub="active"              accent="bg-indigo-500"  />
          <Kpi value={s?.pending_orders ?? 0}     label="Pending"      sub="awaiting approval"   accent="bg-orange-500"  />
          <Kpi
            value={`${((s?.revenue ?? 0) / 1000).toFixed(0)}k`}
            label="Revenue"
            sub="RWF paid orders"
            accent="bg-amber-500"
          />
        </div>
      )}

      <div className="grid grid-cols-1 xl:grid-cols-[1fr_380px] gap-6">
        {/* top courses table */}
        <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
          <div className="px-6 py-5 border-b border-white/5 flex items-center justify-between">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/30">Top courses</p>
            <a href="/gira-institute/backend/admin/courses.php" className="text-[10px] font-bold text-orange-400 hover:text-orange-300 uppercase tracking-widest">
              Manage →
            </a>
          </div>
          {!data ? (
            <div className="p-6 space-y-3">
              {[0,1,2,3].map(i => <div key={i} className="h-10 bg-white/5 rounded-xl animate-pulse" />)}
            </div>
          ) : data.top.length === 0 ? (
            <div className="px-6 py-12 text-center text-white/20 text-sm">No courses yet</div>
          ) : (
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-white/5">
                  {['Course', 'Enrollments', 'Revenue'].map(h => (
                    <th key={h} className="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-white/5">
                {data.top.map((c, i) => (
                  <tr key={i} className="hover:bg-white/3 transition-colors">
                    <td className="px-6 py-3.5 text-white/70 font-medium text-xs max-w-[220px] truncate">{c.title}</td>
                    <td className="px-6 py-3.5 text-white font-black text-sm">{c.enrollments}</td>
                    <td className="px-6 py-3.5 text-emerald-400 font-bold text-xs">
                      RWF {Number(c.revenue).toLocaleString()}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>

        {/* recent enrollments */}
        <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
          <div className="px-6 py-5 border-b border-white/5">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/30">Recent enrollments</p>
          </div>
          {!data ? (
            <div className="p-4 space-y-3">
              {[0,1,2,3,4].map(i => <div key={i} className="h-14 bg-white/5 rounded-xl animate-pulse" />)}
            </div>
          ) : data.recent.length === 0 ? (
            <div className="px-6 py-12 text-center text-white/20 text-sm">No enrollments yet</div>
          ) : (
            <div className="divide-y divide-white/5">
              {data.recent.map((e, i) => (
                <div key={i} className="flex items-center gap-3 px-5 py-3.5 hover:bg-white/3 transition-colors">
                  <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-primary-600 to-indigo-600 flex items-center justify-center text-white font-black text-xs shrink-0">
                    {e.full_name[0].toUpperCase()}
                  </div>
                  <div className="flex-1 min-w-0">
                    <p className="text-white/80 text-xs font-semibold truncate">{e.full_name}</p>
                    <p className="text-white/30 text-[10px] truncate">{e.course_title}</p>
                  </div>
                  <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0 ${
                    e.status === 'active' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-white/10 text-white/30'
                  }`}>
                    {e.status}
                  </span>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
