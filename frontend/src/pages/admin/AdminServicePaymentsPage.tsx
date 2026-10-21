import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/admin`
const opts = { credentials: 'include' as const }

interface Payment { id: number; service_request_id: number; user_name: string; user_email: string; service_title: string | null; amount: string; payment_method: string | null; payment_reference: string | null; payment_date: string; status: string }
interface Stats { total_payments: string; total_revenue: string; today_payments: string; today_revenue: string }

export default function AdminServicePaymentsPage() {
  const [payments, setPayments] = useState<Payment[]>([])
  const [stats, setStats]       = useState<Stats | null>(null)
  const [loading, setLoading]   = useState(true)
  const [search, setSearch]     = useState('')

  useEffect(() => {
    fetch(`${BASE}/service-payments.php`, opts).then(r => r.json()).then(d => {
      setPayments(d.payments); setStats(d.stats); setLoading(false)
    })
  }, [])

  const fmt = (n: string | number) => Number(n).toLocaleString()
  const filtered = payments.filter(p =>
    !search || p.user_name.toLowerCase().includes(search.toLowerCase()) || p.user_email.toLowerCase().includes(search.toLowerCase())
  )

  const STATUS_STYLES: Record<string, string> = {
    completed: 'bg-green-500/15 text-green-400',
    pending:   'bg-yellow-500/15 text-yellow-400',
    failed:    'bg-red-500/15 text-red-400',
  }
  const statusStyle = (status: string) => STATUS_STYLES[status.toLowerCase()] ?? 'bg-white/8 text-white/50'

  const KPI = stats ? [
    { label: 'Total Revenue', value: `RWF ${fmt(stats.total_revenue)}`, sub: `${stats.total_payments} payments`, color: 'text-green-400' },
    { label: "Today's Revenue", value: `RWF ${fmt(stats.today_revenue)}`, sub: `${stats.today_payments} today`, color: 'text-blue-400' },
    { label: 'Avg Payment', value: +stats.total_payments > 0 ? `RWF ${fmt(Math.round(+stats.total_revenue / +stats.total_payments))}` : '—', sub: 'per transaction', color: 'text-white' },
    { label: 'Recent', value: payments.length, sub: 'shown', color: 'text-orange-400' },
  ] : []

  return (
    <div className="px-10 py-9 min-h-screen">
      <div className="mb-8">
        <h1 className="text-2xl font-black text-white">Service Payments</h1>
        <p className="text-white/40 text-sm mt-0.5">All service payment transactions</p>
      </div>

      {/* KPI */}
      <div className="grid grid-cols-4 gap-4 mb-8">
        {KPI.map(k => (
          <div key={k.label} className="bg-white/5 border border-white/8 rounded-2xl px-6 py-5">
            <p className="text-white/40 text-xs font-medium mb-1">{k.label}</p>
            <p className={`text-2xl font-black ${k.color}`}>{k.value}</p>
            <p className="text-white/25 text-xs mt-0.5">{k.sub}</p>
          </div>
        ))}
      </div>

      {/* Search */}
      <div className="mb-5">
        <input value={search} onChange={e => setSearch(e.target.value)} placeholder="Search by customer name or email…"
          className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm w-72 focus:outline-none focus:border-orange-500/50 placeholder:text-white/20" />
      </div>

      {loading ? (
        <div className="space-y-3">{[...Array(6)].map((_, i) => <div key={i} className="bg-white/5 rounded-2xl h-14 animate-pulse" />)}</div>
      ) : filtered.length === 0 ? (
        <div className="text-center py-24 text-white/30"><p className="font-medium">No payments found</p></div>
      ) : (
        <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-white/8">
                {['ID', 'Customer', 'Service', 'Amount', 'Method', 'Date', 'Status'].map(h => (
                  <th key={h} className="text-left text-white/30 text-xs font-medium px-5 py-3">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {filtered.map(p => (
                <tr key={p.id} className="border-b border-white/5 hover:bg-white/3 transition-colors">
                  <td className="px-5 py-3.5">
                    <p className="text-white font-mono text-xs">#{String(p.id).padStart(6, '0')}</p>
                    {p.payment_reference && <p className="text-white/25 text-[10px]">{p.payment_reference}</p>}
                  </td>
                  <td className="px-5 py-3.5">
                    <p className="text-white/80 text-xs font-medium">{p.user_name}</p>
                    <p className="text-white/30 text-xs">{p.user_email}</p>
                  </td>
                  <td className="px-5 py-3.5">
                    <p className="text-white/60 text-xs">{p.service_title ?? 'Custom Service'}</p>
                    <p className="text-white/25 text-[10px]">Req #{p.service_request_id}</p>
                  </td>
                  <td className="px-5 py-3.5">
                    <p className="text-green-400 font-black text-sm">RWF {fmt(p.amount)}</p>
                  </td>
                  <td className="px-5 py-3.5">
                    <span className="bg-white/8 text-white/50 text-[10px] font-bold px-2 py-0.5 rounded uppercase">{p.payment_method ?? '—'}</span>
                  </td>
                  <td className="px-5 py-3.5 text-white/40 text-xs">{new Date(p.payment_date).toLocaleDateString()}</td>
                  <td className="px-5 py-3.5">
                    <span className={`${statusStyle(p.status)} text-xs font-bold px-2.5 py-1 rounded-full capitalize`}>
                      {p.status || '—'}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}
