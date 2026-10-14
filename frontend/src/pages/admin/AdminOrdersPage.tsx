import { useEffect, useState, useCallback } from 'react'
import { fetchAdminOrders, updateOrderStatus } from '@/api/admin'
import type { AdminOrder, AdminOrdersData, AdminOrderSummary } from '@/api/admin'

const STATUS_STYLES: Record<string, string> = {
  paid:    'bg-emerald-500/20 text-emerald-400',
  pending: 'bg-orange-500/20 text-orange-400',
  unpaid:  'bg-red-500/20 text-red-400',
}

export default function AdminOrdersPage() {
  const [data,    setData]    = useState<AdminOrdersData | null>(null)
  const [loading, setLoading] = useState(true)
  const [search,  setSearch]  = useState('')
  const [query,   setQuery]   = useState('')
  const [status,  setStatus]  = useState('')
  const [page,    setPage]    = useState(1)
  const [updating, setUpdating] = useState<number | null>(null)
  const [summary, setSummary] = useState<AdminOrderSummary | null>(null)

  const load = useCallback(() => {
    setLoading(true)
    fetchAdminOrders({ search: query, status, page })
      .then(d => { setData(d); if (d.summary) setSummary(d.summary) })
      .catch(() => {})
      .finally(() => setLoading(false))
  }, [query, status, page])

  useEffect(() => { load() }, [load])

  const handleStatus = async (order: AdminOrder, newStatus: string) => {
    if (newStatus === order.payment_status) return
    setUpdating(order.id)
    try {
      await updateOrderStatus(order.id, newStatus)
      load()
    } finally {
      setUpdating(null)
    }
  }

  const orders: AdminOrder[] = data?.orders ?? []

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">
          Orders<span className="text-orange-400">.</span>
        </h1>
      </div>

      {/* KPI row */}
      {summary && (
        <div className="grid grid-cols-4 gap-4 mb-8">
          {[
            { label: 'Total Orders', value: summary.total,   color: 'text-white/70'    },
            { label: 'Paid',         value: summary.paid,    color: 'text-emerald-400' },
            { label: 'Pending',      value: summary.pending, color: 'text-orange-400'  },
            { label: 'Revenue (RWF)', value: Number(summary.revenue).toLocaleString(), color: 'text-amber-400' },
          ].map(({ label, value, color }) => (
            <div key={label} className="bg-white/5 border border-white/8 rounded-2xl px-5 py-4">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-1">{label}</p>
              <p className={`text-2xl font-black ${color}`}>{value}</p>
            </div>
          ))}
        </div>
      )}

      {/* filters */}
      <div className="flex flex-wrap gap-3 mb-6">
        <form
          onSubmit={e => { e.preventDefault(); setQuery(search); setPage(1) }}
          className="flex gap-2"
        >
          <input
            value={search}
            onChange={e => { setSearch(e.target.value); if (!e.target.value) { setQuery(''); setPage(1) } }}
            placeholder="Search customer or course…"
            className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-64"
          />
          <button type="submit" className="bg-white/10 hover:bg-white/15 text-white/60 text-xs font-bold px-4 py-2.5 rounded-xl transition-colors">
            Search
          </button>
        </form>

        <div className="flex bg-white/5 border border-white/10 rounded-xl p-1 gap-1">
          {[['', 'All'], ['pending', 'Pending'], ['paid', 'Paid'], ['unpaid', 'Unpaid']].map(([val, lbl]) => (
            <button
              key={val}
              onClick={() => { setStatus(val); setPage(1) }}
              className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${
                status === val ? 'bg-white/15 text-white' : 'text-white/30 hover:text-white/60'
              }`}
            >
              {lbl}
            </button>
          ))}
        </div>

        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${data?.total ?? 0} orders`}
        </p>
      </div>

      {/* table */}
      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        {loading ? (
          <div className="p-6 space-y-3">
            {[0,1,2,3,4,5].map(i => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}
          </div>
        ) : orders.length === 0 ? (
          <div className="py-20 text-center text-white/20 text-sm">No orders found</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-white/5">
                  {['Customer', 'Course', 'Amount', 'Method', 'Date', 'Status', ''].map(h => (
                    <th key={h} className="px-5 py-3.5 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-white/5">
                {orders.map(o => (
                  <tr key={o.id} className="hover:bg-white/3 transition-colors">
                    <td className="px-5 py-3.5">
                      <p className="text-white/80 font-semibold text-xs">{o.full_name}</p>
                      <p className="text-white/25 text-[10px]">{o.email}</p>
                    </td>
                    <td className="px-5 py-3.5 text-white/50 text-xs max-w-[180px] truncate">{o.course_title}</td>
                    <td className="px-5 py-3.5 text-emerald-400 font-black text-sm">
                      {Number(o.amount).toLocaleString()}
                    </td>
                    <td className="px-5 py-3.5 text-white/30 text-xs capitalize">
                      {o.payment_method?.replace('_', ' ') ?? '—'}
                    </td>
                    <td className="px-5 py-3.5 text-white/25 text-xs">
                      {new Date(o.order_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                    </td>
                    <td className="px-5 py-3.5">
                      <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${STATUS_STYLES[o.payment_status] ?? 'bg-white/10 text-white/30'}`}>
                        {o.payment_status}
                      </span>
                    </td>
                    <td className="px-5 py-3.5">
                      {updating === o.id ? (
                        <div className="w-4 h-4 border-2 border-orange-400 border-t-transparent rounded-full animate-spin" />
                      ) : o.payment_status !== 'paid' ? (
                        <button
                          onClick={() => handleStatus(o, 'paid')}
                          className="text-[10px] font-bold text-emerald-400 hover:text-emerald-300 bg-emerald-500/10 hover:bg-emerald-500/20 px-3 py-1.5 rounded-lg transition-colors"
                        >
                          ✓ Approve
                        </button>
                      ) : (
                        <button
                          onClick={() => handleStatus(o, 'pending')}
                          className="text-[10px] font-bold text-white/20 hover:text-orange-400 hover:bg-orange-500/10 px-3 py-1.5 rounded-lg transition-colors"
                        >
                          Revoke
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* pagination */}
      {data && data.pages > 1 && (
        <div className="flex items-center justify-center gap-2 mt-6">
          <button
            onClick={() => setPage(p => Math.max(1, p - 1))}
            disabled={page === 1}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all"
          >
            ← Prev
          </button>
          <span className="text-white/25 text-xs font-bold px-3">
            {page} / {data.pages}
          </span>
          <button
            onClick={() => setPage(p => Math.min(data.pages, p + 1))}
            disabled={page === data.pages}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all"
          >
            Next →
          </button>
        </div>
      )}
    </div>
  )
}
