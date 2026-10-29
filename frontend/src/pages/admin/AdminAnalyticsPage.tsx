import { useEffect, useState } from 'react'
import SiteTrafficPanel from '@/components/SiteTrafficPanel'
import { fetchAnalytics, type AnalyticsData, type RevenueSeries, type UserSeries } from '@/api/admin'

// ── pure-SVG sparkline ────────────────────────────────────────────────────────
function Sparkline({
  data, color, fill,
}: {
  data: number[]
  color: string
  fill: string
}) {
  const W = 100, H = 40, pad = 2
  const max = Math.max(...data, 1)
  const pts = data.map((v, i) => {
    const x = pad + (i / (data.length - 1)) * (W - pad * 2)
    const y = H - pad - (v / max) * (H - pad * 2)
    return `${x},${y}`
  })
  const polyline = pts.join(' ')
  const area = `${pad},${H - pad} ${polyline} ${W - pad},${H - pad}`

  return (
    <svg viewBox={`0 0 ${W} ${H}`} className="w-full h-10" preserveAspectRatio="none">
      <polygon points={area} fill={fill} />
      <polyline points={polyline} fill="none" stroke={color} strokeWidth="1.5" strokeLinejoin="round" />
    </svg>
  )
}

// ── full chart with axis labels ───────────────────────────────────────────────
function LineChart({
  series, valueKey, color, fill, label, format,
}: {
  series: (RevenueSeries | UserSeries)[]
  valueKey: string
  color: string
  fill: string
  label: string
  format: (v: number) => string
}) {
  const W = 600, H = 140, padL = 52, padR = 8, padT = 8, padB = 28
  const vals = series.map(s => (s as unknown as Record<string, number>)[valueKey])
  const max   = Math.max(...vals, 1)

  const toX = (i: number) => padL + (i / (series.length - 1)) * (W - padL - padR)
  const toY = (v: number) => padT + (1 - v / max) * (H - padT - padB)

  const pts = series.map((s, i) => `${toX(i)},${toY((s as unknown as Record<string, number>)[valueKey])}`).join(' ')
  const area = `${padL},${H - padB} ${pts} ${W - padR},${H - padB}`

  const xLabels = series
    .map((s, i) => ({ s, i }))
    .filter(({ i }) => i % 5 === 0 || i === series.length - 1)
    .map(({ s, i }) => ({ x: toX(i), label: s.day.slice(5) }))

  // y-axis: 4 ticks
  const yTicks = [0, 0.25, 0.5, 0.75, 1].map(t => ({
    y: toY(max * t),
    label: format(max * t),
  }))

  return (
    <div>
      <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-3">{label}</p>
      <svg viewBox={`0 0 ${W} ${H}`} className="w-full" style={{ height: 160 }}>
        {/* grid lines */}
        {yTicks.map((t, i) => (
          <g key={i}>
            <line x1={padL} y1={t.y} x2={W - padR} y2={t.y} stroke="rgba(255,255,255,0.05)" strokeWidth="1" />
            <text x={padL - 6} y={t.y + 4} textAnchor="end" fontSize="8" fill="rgba(255,255,255,0.2)">{t.label}</text>
          </g>
        ))}
        {/* area + line */}
        <polygon points={area} fill={fill} />
        <polyline points={pts} fill="none" stroke={color} strokeWidth="1.5" strokeLinejoin="round" />
        {/* x labels */}
        {xLabels.map((l, i) => (
          <text key={i} x={l.x} y={H - 6} textAnchor="middle" fontSize="8" fill="rgba(255,255,255,0.2)">{l.label}</text>
        ))}
      </svg>
    </div>
  )
}

// ── KPI card ──────────────────────────────────────────────────────────────────
function Kpi({
  label, value, sub, spark, color, fill,
}: {
  label: string; value: string; sub: string
  spark: number[]; color: string; fill: string
}) {
  return (
    <div className="bg-white/5 border border-white/8 rounded-2xl p-5 overflow-hidden relative">
      <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-2">{label}</p>
      <p className="text-3xl font-black text-white leading-none mb-1">{value}</p>
      <p className="text-[10px] text-white/25 mb-3">{sub}</p>
      <Sparkline data={spark} color={color} fill={fill} />
    </div>
  )
}

// ── page ──────────────────────────────────────────────────────────────────────
export default function AdminAnalyticsPage() {
  const [data, setData]   = useState<AnalyticsData | null>(null)
  const [error, setError] = useState(false)
  const [tab, setTab]     = useState<'learning' | 'website'>('learning')

  useEffect(() => {
    fetchAnalytics().then(setData).catch(() => setError(true))
  }, [])

  if (error && tab === 'learning') return (
    <div className="flex items-center justify-center min-h-screen">
      <p className="text-white/40 text-sm">Failed to load analytics.</p>
    </div>
  )

  const s = data?.stats
  const revVals  = data?.revenue_series.map(r => r.revenue)  ?? []
  const userVals = data?.user_series.map(u => u.new_users)   ?? []

  const completionRate = s && s.total_enrollments > 0
    ? Math.round((s.completions / s.total_enrollments) * 100)
    : 0

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">
          Analytics<span className="text-orange-400">.</span>
        </h1>
        <div className="flex gap-1 bg-white/5 rounded-xl p-1 w-fit mt-5">
          {([['learning', 'Learning'], ['website', 'Website traffic']] as const).map(([key, label]) => (
            <button key={key} onClick={() => setTab(key)}
              className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${tab === key ? 'bg-white/10 text-white' : 'text-white/35 hover:text-white/60'}`}>
              {label}
            </button>
          ))}
        </div>
      </div>

      {tab === 'website' && <SiteTrafficPanel />}

      {tab === 'learning' && (<>
      {/* KPI row */}
      {!data ? (
        <div className="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
          {[0,1,2,3].map(i => <div key={i} className="h-36 bg-white/5 rounded-2xl animate-pulse" />)}
        </div>
      ) : (
        <div className="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
          <Kpi
            label="Revenue (RWF)"
            value={`${(Number(s?.total_revenue ?? 0) / 1000).toFixed(0)}k`}
            sub="paid orders"
            spark={revVals}
            color="#f97316" fill="rgba(249,115,22,0.12)"
          />
          <Kpi
            label="Students"
            value={String(s?.total_students ?? 0)}
            sub="registered"
            spark={userVals}
            color="#10b981" fill="rgba(16,185,129,0.12)"
          />
          <Kpi
            label="Enrollments"
            value={String(s?.total_enrollments ?? 0)}
            sub={`${s?.completions ?? 0} completed`}
            spark={revVals.map((_, i) => i % 3 === 0 ? 1 : 0)}
            color="#6366f1" fill="rgba(99,102,241,0.12)"
          />
          <Kpi
            label="Completion rate"
            value={`${completionRate}%`}
            sub="of all enrollments"
            spark={userVals.map(v => v)}
            color="#a78bfa" fill="rgba(167,139,250,0.12)"
          />
        </div>
      )}

      {/* charts */}
      {!data ? (
        <div className="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
          {[0,1].map(i => <div key={i} className="h-52 bg-white/5 rounded-2xl animate-pulse" />)}
        </div>
      ) : (
        <div className="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
            <LineChart
              series={data.revenue_series}
              valueKey="revenue"
              color="#f97316" fill="rgba(249,115,22,0.10)"
              label="Revenue — last 30 days (RWF)"
              format={v => v >= 1000 ? `${(v/1000).toFixed(0)}k` : String(Math.round(v))}
            />
          </div>
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
            <LineChart
              series={data.user_series}
              valueKey="new_users"
              color="#10b981" fill="rgba(16,185,129,0.10)"
              label="New students — last 30 days"
              format={v => String(Math.round(v))}
            />
          </div>
        </div>
      )}

      {/* course performance table */}
      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        <div className="px-6 py-5 border-b border-white/5">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30">Course performance</p>
        </div>
        {!data ? (
          <div className="p-6 space-y-3">{[0,1,2,3].map(i => <div key={i} className="h-10 bg-white/5 rounded-xl animate-pulse" />)}</div>
        ) : data.courses.length === 0 ? (
          <div className="px-6 py-16 text-center text-white/20 text-sm">No courses yet</div>
        ) : (
          <table className="w-full text-xs">
            <thead>
              <tr className="border-b border-white/5">
                {['Course', 'Price', 'Enrollments', 'Completions', 'Rate', 'Revenue (RWF)'].map(h => (
                  <th key={h} className="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-white/5">
              {data.courses.map((c, i) => {
                const rate = c.enrollments > 0 ? Math.round((c.completions / c.enrollments) * 100) : 0
                const rateColor = rate >= 70 ? 'text-emerald-400' : rate >= 40 ? 'text-amber-400' : 'text-red-400'
                return (
                  <tr key={i} className="hover:bg-white/3 transition-colors">
                    <td className="px-6 py-3.5 text-white/70 font-medium max-w-[200px] truncate">{c.title}</td>
                    <td className="px-6 py-3.5 text-white/40">RWF {Number(c.price).toLocaleString()}</td>
                    <td className="px-6 py-3.5 text-white font-black">{c.enrollments}</td>
                    <td className="px-6 py-3.5 text-white/60">{c.completions}</td>
                    <td className="px-6 py-3.5">
                      <div className="flex items-center gap-2">
                        <div className="w-16 h-1.5 bg-white/10 rounded-full overflow-hidden">
                          <div
                            className={`h-full rounded-full ${rate >= 70 ? 'bg-emerald-500' : rate >= 40 ? 'bg-amber-500' : 'bg-red-500'}`}
                            style={{ width: `${rate}%` }}
                          />
                        </div>
                        <span className={`font-bold ${rateColor}`}>{rate}%</span>
                      </div>
                    </td>
                    <td className="px-6 py-3.5 text-emerald-400 font-bold">{Number(c.revenue).toLocaleString()}</td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        )}
      </div>
      </>)}
    </div>
  )
}
