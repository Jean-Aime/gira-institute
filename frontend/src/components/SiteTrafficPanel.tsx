import { useEffect, useState } from 'react'
import { API_ROOT } from '@/api/config'

interface TrafficStats {
  total_events: number
  unique_visitors: number
  unique_ips: number
  page_views: number
  clicks: number
  searches: number
  avg_pages: number
}

interface DailyRow { date: string; visitors: number; page_views: number }
interface PageRow  { page_url: string; views: number; unique_visitors: number }
interface HourRow  { hour: number; visitors: number }
interface RecentRow { page_url: string; ip_address: string | null; created_at: string }

interface TrafficData {
  stats: TrafficStats
  today: { visitors: number; views: number }
  daily: DailyRow[]
  top_pages: PageRow[]
  hourly: HourRow[]
  recent: RecentRow[]
}

/** Multi-series line chart on a plain SVG — no chart dependency in this app. */
function TrafficChart({ daily }: { daily: DailyRow[] }) {
  const W = 640, H = 170, padL = 40, padR = 10, padT = 10, padB = 26
  if (daily.length === 0) {
    return <div className="h-40 flex items-center justify-center text-white/20 text-xs">No traffic recorded yet</div>
  }

  const max = Math.max(...daily.map(d => Math.max(d.visitors, d.page_views)), 1)
  const x = (i: number) => padL + (daily.length === 1 ? 0 : (i / (daily.length - 1)) * (W - padL - padR))
  const y = (v: number) => padT + (1 - v / max) * (H - padT - padB)
  const line = (key: 'visitors' | 'page_views') =>
    daily.map((d, i) => `${x(i)},${y(d[key])}`).join(' ')
  const area = (key: 'visitors' | 'page_views') =>
    `${padL},${H - padB} ${line(key)} ${x(daily.length - 1)},${H - padB}`

  const labels = daily.filter((_, i) => i % Math.ceil(daily.length / 6) === 0 || i === daily.length - 1)

  return (
    <svg viewBox={`0 0 ${W} ${H}`} className="w-full h-44" role="img" aria-label="Daily visitors and page views">
      {[0, 0.25, 0.5, 0.75, 1].map(t => (
        <g key={t}>
          <line x1={padL} x2={W - padR} y1={y(max * t)} y2={y(max * t)} stroke="rgba(255,255,255,0.06)" />
          <text x={padL - 6} y={y(max * t) + 3} textAnchor="end" fontSize="8" fill="rgba(255,255,255,0.25)">
            {Math.round(max * t)}
          </text>
        </g>
      ))}
      <polygon points={area('page_views')} fill="rgba(16,185,129,0.08)" />
      <polyline points={line('page_views')} fill="none" stroke="#10b981" strokeWidth="1.6" strokeLinejoin="round" />
      <polygon points={area('visitors')} fill="rgba(249,115,22,0.10)" />
      <polyline points={line('visitors')} fill="none" stroke="#f97316" strokeWidth="1.8" strokeLinejoin="round" />
      {labels.map(d => (
        <text key={d.date} x={x(daily.indexOf(d))} y={H - 8} textAnchor="middle" fontSize="8" fill="rgba(255,255,255,0.25)">
          {d.date.slice(5)}
        </text>
      ))}
    </svg>
  )
}

function Kpi({ label, value, sub }: { label: string; value: string | number; sub: string }) {
  return (
    <div className="bg-white/5 border border-white/8 rounded-2xl px-6 py-5">
      <p className="text-[10px] font-bold uppercase tracking-[0.12em] text-white/25 mb-2">{label}</p>
      <p className="text-3xl font-black text-white">{value}</p>
      <p className="text-white/30 text-xs mt-1">{sub}</p>
    </div>
  )
}

export default function SiteTrafficPanel() {
  const [data, setData] = useState<TrafficData | null>(null)
  const [error, setError] = useState(false)

  useEffect(() => {
    fetch(`${API_ROOT}/admin/site-analytics.php`, { credentials: 'include' })
      .then(r => r.ok ? r.json() : Promise.reject(new Error('failed')))
      .then(setData)
      .catch(() => setError(true))
  }, [])

  if (error) return <div className="py-20 text-center text-white/30 text-sm">Failed to load website traffic.</div>
  if (!data) return (
    <div className="space-y-4">
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-4">{[0,1,2,3].map(i => <div key={i} className="h-28 bg-white/5 rounded-2xl animate-pulse" />)}</div>
      <div className="h-56 bg-white/5 rounded-2xl animate-pulse" />
    </div>
  )

  const s = data.stats
  const maxHour = Math.max(...data.hourly.map(h => h.visitors), 1)
  const maxPage = Math.max(...data.top_pages.map(p => p.views), 1)

  return (
    <div className="space-y-6">
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <Kpi label="Unique visitors" value={s.unique_visitors.toLocaleString()} sub="last 30 days" />
        <Kpi label="Page views"      value={s.page_views.toLocaleString()}      sub={`${data.today.views.toLocaleString()} today`} />
        <Kpi label="Today"           value={data.today.visitors.toLocaleString()} sub="visitors so far" />
        <Kpi label="Pages / visitor" value={s.avg_pages}                        sub={`${s.unique_ips} unique IPs`} />
      </div>

      <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
        <div className="flex items-center justify-between mb-3">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30">Visitors &amp; views — last 30 days</p>
          <div className="flex items-center gap-4 text-[10px] text-white/35">
            <span className="flex items-center gap-1.5"><span className="w-2 h-2 rounded-full bg-orange-500" /> Visitors</span>
            <span className="flex items-center gap-1.5"><span className="w-2 h-2 rounded-full bg-emerald-500" /> Page views</span>
          </div>
        </div>
        <TrafficChart daily={data.daily} />
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {/* hourly */}
        <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-4">Hourly traffic — today</p>
          <div className="flex items-end gap-1 h-32">
            {data.hourly.map(h => (
              <div key={h.hour} className="flex-1 flex flex-col items-center gap-1" title={`${h.hour}:00 — ${h.visitors} visitors`}>
                <div className="w-full rounded-t bg-orange-500/70" style={{ height: `${Math.max(2, (h.visitors / maxHour) * 100)}%` }} />
                <span className="text-[7px] text-white/20">{h.hour % 4 === 0 ? h.hour : ''}</span>
              </div>
            ))}
          </div>
        </div>

        {/* top pages */}
        <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-4">Most visited pages</p>
          {data.top_pages.length === 0 ? (
            <p className="text-white/20 text-xs py-10 text-center">No page views recorded yet</p>
          ) : (
            <div className="space-y-2.5">
              {data.top_pages.slice(0, 8).map(p => (
                <div key={p.page_url}>
                  <div className="flex items-center justify-between text-[11px] mb-1">
                    <span className="text-white/60 truncate max-w-[75%]">{p.page_url}</span>
                    <span className="text-white/30">{p.views.toLocaleString()}</span>
                  </div>
                  <div className="h-1 bg-white/5 rounded-full overflow-hidden">
                    <div className="h-full bg-emerald-500/70 rounded-full" style={{ width: `${(p.views / maxPage) * 100}%` }} />
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>

      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        <div className="px-6 py-4 border-b border-white/5">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30">Recent page views</p>
        </div>
        {data.recent.length === 0 ? (
          <div className="px-6 py-12 text-center text-white/20 text-xs">No activity yet</div>
        ) : (
          <table className="w-full text-xs">
            <thead>
              <tr className="border-b border-white/5">
                {['Time', 'Page', 'IP'].map(h => (
                  <th key={h} className="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-white/5">
              {data.recent.slice(0, 12).map((r, i) => (
                <tr key={i} className="hover:bg-white/3 transition-colors">
                  <td className="px-6 py-3 text-white/35 whitespace-nowrap">{new Date(r.created_at).toLocaleString()}</td>
                  <td className="px-6 py-3 text-white/60 max-w-[320px] truncate">{r.page_url}</td>
                  <td className="px-6 py-3 text-white/25">{r.ip_address ?? '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  )
}
