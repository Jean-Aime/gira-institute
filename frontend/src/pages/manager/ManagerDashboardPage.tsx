import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'

const BASE = `${API_ROOT}/manager`
const opts = { credentials: 'include' as const }

interface ManagerDashData {
  stats: {
    total_orders: string; paid_orders: string; pending_orders: string
    revenue: string; total_students: string; active_enrollments: string
  }
  recent_orders: {
    id: number; order_number: string; amount: string
    payment_status: string; order_date: string
    full_name: string; email: string; course_title: string
  }[]
  rev_series: { day: string; revenue: string; orders: string }[]
  top_courses: { title: string; enrollments: string; revenue: string }[]
}

const STATUS_STYLE: Record<string, string> = {
  paid:    'bg-emerald-500/20 text-emerald-400',
  pending: 'bg-orange-500/20 text-orange-400',
  unpaid:  'bg-red-500/20 text-red-400',
}

function Sparkbar({ series }: { series: { revenue: string }[] }) {
  const vals = series.map(s => Number(s.revenue))
  const max  = Math.max(...vals, 1)
  return (
    <div className="flex items-end gap-0.5 h-10">
      {vals.map((v, i) => (
        <div
          key={i}
          className="flex-1 rounded-sm bg-teal-400/60 transition-all"
          style={{ height: `${Math.max(4, (v / max) * 40)}px` }}
        />
      ))}
    </div>
  )
}

export default function ManagerDashboardPage() {
  const { user } = useAuth()
  const [data,  setData]  = useState<ManagerDashData | null>(null)
  const [error, setError] = useState(false)

  useEffect(() => {
    fetch(`${BASE}/dashboard.php`, opts)
      .then(r => { if (!r.ok) throw new Error(); return r.json() })
      .then(setData)
      .catch(() => setError(true))
  }, [])

  const hour     = new Date().getHours()
  const greeting = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening'
  const s        = data?.stats

  const KPI_CARDS = [
    { label: 'Total Orders',       value: s?.total_orders      ?? '—', color: 'text-white/70'    },
    { label: 'Paid Orders',        value: s?.paid_orders       ?? '—', color: 'text-emerald-400' },
    { label: 'Pending',            value: s?.pending_orders    ?? '—', color: 'text-orange-400'  },
    { label: 'Revenue (RWF)',      value: s ? Number(s.revenue).toLocaleString() : '—', color: 'text-teal-400' },
    { label: 'Students',           value: s?.total_students    ?? '—', color: 'text-white/70'    },
    { label: 'Active Enrollments', value: s?.active_enrollments ?? '—', color: 'text-indigo-400' },
  ]

  if (error) return (
    <div className="flex items-center justify-center min-h-screen">
      <p className="text-white/40 text-sm">Access denied or session expired.</p>
    </div>
  )

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="flex items-center justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">{greeting}</p>
          <h1 className="text-3xl font-black text-white tracking-tight">
            {user?.full_name.split(' ')[0]}<span className="text-teal-400">.</span>
          </h1>
        </div>
        <Link
          to="/manager/orders"
          className="flex items-center gap-2 bg-teal-500 hover:bg-teal-400 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors"
        >
          {s?.pending_orders && Number(s.pending_orders) > 0
            ? `${s.pending_orders} pending orders →`
            : 'View orders →'}
        </Link>
      </div>

      {/* KPI grid */}
      {!data ? (
        <div className="grid grid-cols-2 xl:grid-cols-6 gap-4 mb-8">
          {[0,1,2,3,4,5].map(i => <div key={i} className="h-24 bg-white/5 rounded-2xl animate-pulse" />)}
        </div>
      ) : (
        <div className="grid grid-cols-2 xl:grid-cols-6 gap-4 mb-8">
          {KPI_CARDS.map(({ label, value, color }) => (
            <div key={label} className="bg-white/5 border border-white/8 rounded-2xl px-5 py-4">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-1">{label}</p>
              <p className={`text-2xl font-black ${color}`}>{value}</p>
            </div>
          ))}
        </div>
      )}

      <div className="grid grid-cols-1 xl:grid-cols-[1fr_340px] gap-6">

        {/* Recent orders */}
        <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
          <div className="px-6 py-5 border-b border-white/5 flex items-center justify-between">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/30">Recent orders</p>
            <Link to="/manager/orders" className="text-[10px] font-bold text-teal-400 hover:text-teal-300 uppercase tracking-widest">
              All orders →
            </Link>
          </div>
          {!data ? (
            <div className="p-6 space-y-3">
              {[0,1,2,3,4].map(i => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}
            </div>
          ) : data.recent_orders.length === 0 ? (
            <div className="py-16 text-center text-white/20 text-sm">No orders yet</div>
          ) : (
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-white/5">
                  {['Customer', 'Course', 'Amount', 'Date', 'Status'].map(h => (
                    <th key={h} className="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-white/5">
                {data.recent_orders.map(o => (
                  <tr key={o.id} className="hover:bg-white/3 transition-colors">
                    <td className="px-5 py-3">
                      <p className="text-white/80 font-semibold text-xs">{o.full_name}</p>
                      <p className="text-white/25 text-[10px]">{o.email}</p>
                    </td>
                    <td className="px-5 py-3 text-white/45 text-xs max-w-[140px] truncate">{o.course_title}</td>
                    <td className="px-5 py-3 text-emerald-400 font-black text-sm">{Number(o.amount).toLocaleString()}</td>
                    <td className="px-5 py-3 text-white/25 text-xs">
                      {new Date(o.order_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}
                    </td>
                    <td className="px-5 py-3">
                      <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${STATUS_STYLE[o.payment_status] ?? 'bg-white/10 text-white/30'}`}>
                        {o.payment_status}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>

        {/* Right column */}
        <div className="space-y-6">

          {/* Revenue sparkbar */}
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
            <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-4">Revenue — last 7 days</p>
            {!data ? (
              <div className="h-10 bg-white/5 rounded-xl animate-pulse" />
            ) : (
              <>
                <Sparkbar series={data.rev_series} />
                <div className="flex justify-between mt-2">
                  {data.rev_series.map(s => (
                    <span key={s.day} className="text-[9px] text-white/20">{s.day.slice(5)}</span>
                  ))}
                </div>
              </>
            )}
          </div>

          {/* Top courses */}
          <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
            <div className="px-6 py-5 border-b border-white/5">
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/30">Top courses</p>
            </div>
            {!data ? (
              <div className="p-4 space-y-3">
                {[0,1,2,3].map(i => <div key={i} className="h-10 bg-white/5 rounded-xl animate-pulse" />)}
              </div>
            ) : data.top_courses.length === 0 ? (
              <div className="py-10 text-center text-white/20 text-sm">No courses yet</div>
            ) : (
              <div className="divide-y divide-white/5">
                {data.top_courses.map((c, i) => (
                  <div key={i} className="flex items-center gap-3 px-5 py-3.5 hover:bg-white/3 transition-colors">
                    <span className="text-white/15 font-black text-xs w-4">{i + 1}</span>
                    <div className="flex-1 min-w-0">
                      <p className="text-white/70 text-xs font-semibold truncate">{c.title}</p>
                      <p className="text-white/25 text-[10px]">{c.enrollments} enrollments</p>
                    </div>
                    <span className="text-teal-400 font-black text-xs shrink-0">
                      {Number(c.revenue).toLocaleString()}
                    </span>
                  </div>
                ))}
              </div>
            )}
          </div>

          {/* Quick links */}
          <div className="bg-white/5 border border-white/8 rounded-2xl p-5">
            <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-3">Quick actions</p>
            <div className="space-y-1.5">
              {[
                ['/manager/orders',   'Manage Orders'],
                ['/manager/students', 'View Students'],
              ].map(([to, label]) => (
                <Link key={to} to={to}
                  className="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-white/5 text-white/40 hover:text-white/70 text-xs font-medium transition-colors">
                  {label} <span className="text-white/20">→</span>
                </Link>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
