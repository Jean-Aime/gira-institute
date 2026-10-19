import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'
import { fetchDashboard } from '@/api/student'
import type { DashboardData } from '@/api/student'

const BACKEND = BACKEND_ROOT

function KpiCard({ value, label, sub, color }: { value: string | number; label: string; sub: string; color: string }) {
  return (
    <div className="relative bg-white rounded-2xl p-6 overflow-hidden border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
      <div className={`absolute -top-4 -right-4 w-20 h-20 rounded-full opacity-[0.08] ${color}`} />
      <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-3">{label}</p>
      <p className="text-4xl font-black text-gray-900 leading-none mb-1">{value}</p>
      <p className="text-xs text-gray-400 mt-1">{sub}</p>
    </div>
  )
}

export default function DashboardPage() {
  const { user } = useAuth()
  const [data, setData] = useState<DashboardData | null>(null)

  useEffect(() => { if (user) fetchDashboard().then(setData).catch(() => {}) }, [user])

  const hour = new Date().getHours()
  const greeting = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening'
  const firstName = user?.full_name.split(' ')[0] ?? ''
  const s = data?.stats

  return (
    <>
      {/* top bar */}
        <div className="flex items-center justify-between px-10 pt-9 pb-0">
          <div>
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">{greeting}</p>
            <h1 className="text-3xl font-black text-gray-900 tracking-tight">
              {firstName}<span className="text-primary-500 ml-0.5">.</span>
            </h1>
          </div>
          <Link
            to="/courses"
            className="flex items-center gap-2 bg-gray-900 text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-gray-800 transition-colors"
          >
            <span className="text-primary-400 text-base">+</span> Explore courses
          </Link>
        </div>

        {/* hero banner */}
        <div className="mx-10 mt-6 rounded-3xl bg-gray-900 overflow-hidden relative min-h-[160px]">
          <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-primary-800/60 via-indigo-900/30 to-transparent" />
          <div className="absolute bottom-0 right-0 w-64 h-64 bg-gradient-to-tl from-emerald-500/15 to-transparent rounded-tl-full" />
          <div className="relative z-10 px-10 py-9 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
            <div>
              <p className="text-white/40 text-[10px] uppercase tracking-[0.15em] mb-2">Overall progress</p>
              <p className="text-white text-6xl font-black leading-none">
                {s?.avg_progress ?? 0}<span className="text-3xl text-white/30">%</span>
              </p>
              <p className="text-white/50 text-sm mt-2">average completion across all courses</p>
            </div>
            <div className="flex gap-10">
              {[
                [s?.total ?? 0,     'Enrolled'],
                [s?.completed ?? 0, 'Completed'],
                [s?.streak ?? 0,    'Day streak'],
              ].map(([val, lbl]) => (
                <div key={String(lbl)} className="text-center">
                  <p className="text-white text-3xl font-black">{val}</p>
                  <p className="text-white/30 text-[10px] uppercase tracking-[0.12em] mt-1">{lbl}</p>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* KPI row */}
        <div className="grid grid-cols-2 xl:grid-cols-4 gap-4 mx-10 mt-5">
          <KpiCard value={s?.total ?? '—'}                  label="Enrolled"      sub={`${s?.in_progress ?? 0} in progress`} color="bg-primary-500" />
          <KpiCard value={s?.completed ?? '—'}              label="Completed"     sub="courses finished"                      color="bg-emerald-500" />
          <KpiCard value={s ? `${s.avg_progress}%` : '—'}  label="Avg Progress"  sub="across all courses"                    color="bg-indigo-500"  />
          <KpiCard value={s?.streak ?? '—'}                 label="Day Streak"    sub="days active this week"                 color="bg-amber-500"   />
        </div>

        {/* recent courses */}
        <div className="mx-10 mt-10 mb-14">
          <div className="flex items-center justify-between mb-5">
            <h2 className="text-base font-black text-gray-900 uppercase tracking-[0.08em]">Continue learning</h2>
            <Link to="/my-courses" className="text-[10px] font-bold text-primary-600 hover:text-primary-700 uppercase tracking-[0.15em]">
              View all →
            </Link>
          </div>

          {!data ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              {[0,1,2].map(i => (
                <div key={i} className="bg-white rounded-2xl overflow-hidden animate-pulse border border-gray-100">
                  <div className="h-36 bg-gray-100" />
                  <div className="p-5 space-y-3">
                    <div className="h-4 bg-gray-100 rounded-lg w-3/4" />
                    <div className="h-2 bg-gray-50 rounded-lg w-full" />
                  </div>
                </div>
              ))}
            </div>
          ) : data.enrollments.length === 0 ? (
            <div className="bg-white rounded-3xl p-14 text-center border border-gray-100">
              <p className="text-5xl mb-4">📚</p>
              <h3 className="font-bold text-gray-700 mb-2">No courses yet</h3>
              <p className="text-gray-400 text-sm mb-6">Start your learning journey today</p>
              <Link to="/courses" className="inline-block bg-gray-900 text-white px-6 py-3 rounded-xl text-sm font-semibold hover:bg-gray-800">
                Browse Courses
              </Link>
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              {data.enrollments.map(e => {
                const img = e.image_url ? `${BACKEND}/${e.image_url.replace(/^\//, '')}` : null
                const done = e.status === 'completed'
                return (
                  <div key={e.course_id} className="group bg-white rounded-2xl overflow-hidden border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div className="relative h-36 overflow-hidden">
                      {img
                        ? <img src={img} alt={e.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                        : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-6xl font-black select-none">{e.title[0]}</div>
                      }
                      <div className="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent" />
                      <span className={`absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-full ${done ? 'bg-emerald-500 text-white' : 'bg-white/90 backdrop-blur-sm text-gray-800'}`}>
                        {done ? '✓ Done' : `${e.progress_percentage}%`}
                      </span>
                    </div>
                    <div className="p-5">
                      <h3 className="font-bold text-gray-900 text-sm leading-snug mb-3 line-clamp-2">{e.title}</h3>
                      <div className="h-[3px] bg-gray-100 rounded-full overflow-hidden mb-4">
                        <div
                          className="h-full rounded-full bg-gradient-to-r from-primary-500 to-emerald-400"
                          style={{ width: `${e.progress_percentage}%` }}
                        />
                      </div>
                      <Link
                        to={`/learn/${e.course_id}`}
                        className="block text-center bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold py-2.5 rounded-xl transition-colors"
                      >
                        {done ? 'Review' : e.progress_percentage > 0 ? 'Continue' : 'Start'}
                      </Link>
                    </div>
                  </div>
                )
              })}
            </div>
          )}
        </div>
    </>
  )
}
