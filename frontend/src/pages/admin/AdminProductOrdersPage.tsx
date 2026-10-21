import { BACKEND_ROOT } from '@/api/config'
import { useCallback, useEffect, useState } from 'react'
import {
  fetchAdminProductOrders, updateAdminProductOrder,
  type AdminProductOrder, type AdminProductOrdersData, type AdminProductOrderSummary,
  type ProductOrderStatus, type ProductPaymentStatus,
} from '@/api/admin'

const BACKEND = BACKEND_ROOT

const STATUSES: ProductOrderStatus[] = ['pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled']
const PAYMENT_STATUSES: ProductPaymentStatus[] = ['pending', 'paid', 'failed', 'refunded']

const FULFILMENT_STYLES: Record<string, string> = {
  pending:    'bg-orange-500/20 text-orange-400',
  paid:       'bg-emerald-500/20 text-emerald-400',
  processing: 'bg-sky-500/20 text-sky-400',
  shipped:    'bg-indigo-500/20 text-indigo-300',
  delivered:  'bg-emerald-500/20 text-emerald-400',
  cancelled:  'bg-red-500/20 text-red-400',
}

const PAYMENT_STYLES: Record<string, string> = {
  paid:     'bg-emerald-500/20 text-emerald-400',
  pending:  'bg-orange-500/20 text-orange-400',
  failed:   'bg-red-500/20 text-red-400',
  refunded: 'bg-white/10 text-white/40',
}

const FILTER_TABS: { label: string; value: string }[] = [
  { label: 'All',        value: ''           },
  { label: 'Pending',    value: 'pending'    },
  { label: 'Processing', value: 'processing' },
  { label: 'Shipped',    value: 'shipped'    },
  { label: 'Delivered',  value: 'delivered'  },
  { label: 'Cancelled',  value: 'cancelled'  },
]

function money(n: string | number) {
  return Number(n).toLocaleString('en-US', { maximumFractionDigits: 0 })
}

function date(iso: string) {
  return new Date(iso).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

function itemsLabel(order: AdminProductOrder) {
  if (!order.items?.length) return '—'
  return order.items.map(i => `${i.name ?? 'Product'} ×${i.quantity}`).join(', ')
}

/* ── detail / update modal ─────────────────────────────── */
function OrderModal({
  order, onClose, onSaved,
}: {
  order: AdminProductOrder
  onClose: () => void
  onSaved: (updated: AdminProductOrder) => void
}) {
  const [status,   setStatus]   = useState<ProductOrderStatus>(order.status)
  const [payment,  setPayment]  = useState<ProductPaymentStatus>(order.payment_status)
  const [shipping, setShipping] = useState(order.shipping_address ?? '')
  const [notes,    setNotes]    = useState(order.notes ?? '')
  const [saving,   setSaving]   = useState(false)
  const [error,    setError]    = useState('')

  const save = async () => {
    if (!shipping.trim()) { setError('Shipping address cannot be empty.'); return }
    setSaving(true)
    setError('')
    try {
      const { order: updated } = await updateAdminProductOrder(order.id, {
        status,
        payment_status: payment,
        shipping_address: shipping.trim(),
        notes,
      })
      onSaved({ ...order, ...updated })
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Failed to update order')
      setSaving(false)
    }
  }

  const field = 'w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 focus:outline-none focus:ring-2 focus:ring-orange-500/40'

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
      <div className="bg-[#0f1117] border border-white/10 rounded-3xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl">
        <div className="flex items-start justify-between px-8 py-6 border-b border-white/8">
          <div>
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Product order</p>
            <h2 className="text-white font-black text-lg font-mono">{order.order_number}</h2>
            <p className="text-white/35 text-xs mt-1">
              {order.full_name ?? 'Unknown customer'} · {order.email ?? '—'}
            </p>
          </div>
          <button onClick={onClose} className="text-white/30 hover:text-white/70 text-xl transition-colors">✕</button>
        </div>

        <div className="px-8 py-6 space-y-6">
          {/* line items */}
          <div>
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-3">Items</p>
            <div className="border border-white/8 rounded-2xl overflow-hidden">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-white/8 bg-white/3">
                    <th className="text-left px-4 py-2.5 text-[10px] font-bold uppercase tracking-wider text-white/25">Product</th>
                    <th className="text-center px-4 py-2.5 text-[10px] font-bold uppercase tracking-wider text-white/25">Qty</th>
                    <th className="text-right px-4 py-2.5 text-[10px] font-bold uppercase tracking-wider text-white/25">Unit</th>
                    <th className="text-right px-4 py-2.5 text-[10px] font-bold uppercase tracking-wider text-white/25">Total</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-white/5">
                  {(order.items ?? []).map(item => {
                    const img = item.image_url
                      ? (item.image_url.startsWith('http') ? item.image_url : `${BACKEND}/${item.image_url.replace(/^\//, '')}`)
                      : null
                    return (
                      <tr key={item.product_id}>
                        <td className="px-4 py-3">
                          <div className="flex items-center gap-3">
                            <div className="w-8 h-8 rounded-lg bg-white/5 overflow-hidden shrink-0 flex items-center justify-center text-white/20 text-xs">
                              {img ? <img src={img} alt="" className="w-full h-full object-cover" /> : '📦'}
                            </div>
                            <span className="text-white/75 text-xs">{item.name ?? `Product #${item.product_id}`}</span>
                          </div>
                        </td>
                        <td className="px-4 py-3 text-center text-white/50 text-xs">{item.quantity}</td>
                        <td className="px-4 py-3 text-right text-white/40 text-xs">{money(item.unit_price)}</td>
                        <td className="px-4 py-3 text-right text-white/75 text-xs font-bold">{money(item.total_price)}</td>
                      </tr>
                    )
                  })}
                </tbody>
                <tfoot>
                  <tr className="border-t border-white/8 bg-white/3">
                    <td colSpan={3} className="px-4 py-3 text-right text-[10px] font-bold uppercase tracking-wider text-white/25">Order total</td>
                    <td className="px-4 py-3 text-right text-emerald-400 font-black text-sm">RWF {money(order.total_amount)}</td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          {/* status controls */}
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-2">Fulfilment</label>
              <select value={status} onChange={e => setStatus(e.target.value as ProductOrderStatus)} className={field}>
                {STATUSES.map(s => <option key={s} value={s} className="bg-[#0f1117]">{s[0].toUpperCase() + s.slice(1)}</option>)}
              </select>
            </div>
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-2">Payment</label>
              <select value={payment} onChange={e => setPayment(e.target.value as ProductPaymentStatus)} className={field}>
                {PAYMENT_STATUSES.map(s => <option key={s} value={s} className="bg-[#0f1117]">{s[0].toUpperCase() + s.slice(1)}</option>)}
              </select>
            </div>
          </div>

          <div>
            <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-2">Shipping address</label>
            <textarea value={shipping} onChange={e => setShipping(e.target.value)} rows={2} className={field} />
          </div>

          <div>
            <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-2">Internal notes</label>
            <textarea value={notes} onChange={e => setNotes(e.target.value)} rows={2} placeholder="Courier, tracking number, customer instructions…" className={field} />
          </div>

          <div className="grid grid-cols-3 gap-3 text-xs">
            <div className="bg-white/3 border border-white/8 rounded-xl px-4 py-3">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/20 mb-1">Method</p>
              <p className="text-white/60 capitalize">{order.payment_method?.replace('_', ' ') ?? '—'}</p>
            </div>
            <div className="bg-white/3 border border-white/8 rounded-xl px-4 py-3">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/20 mb-1">Placed</p>
              <p className="text-white/60">{date(order.created_at)}</p>
            </div>
            <div className="bg-white/3 border border-white/8 rounded-xl px-4 py-3">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/20 mb-1">Phone</p>
              <p className="text-white/60">{order.phone ?? '—'}</p>
            </div>
          </div>

          {error && (
            <div className="bg-red-500/10 border border-red-500/20 text-red-400 text-xs rounded-xl px-4 py-3">{error}</div>
          )}

          <div className="flex gap-3 pt-1">
            <button
              onClick={save}
              disabled={saving}
              className="flex-1 bg-orange-500 hover:bg-orange-400 disabled:bg-orange-900 text-white font-bold py-3 rounded-xl text-sm transition-all"
            >
              {saving
                ? <span className="flex items-center justify-center gap-2"><span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />Saving…</span>
                : 'Save changes'}
            </button>
            <button onClick={onClose} className="px-6 py-3 rounded-xl bg-white/5 hover:bg-white/10 text-white/50 text-sm font-bold transition-all">
              Close
            </button>
          </div>
        </div>
      </div>
    </div>
  )
}

/* ── page ──────────────────────────────────────────────── */
export default function AdminProductOrdersPage() {
  const [data,     setData]     = useState<AdminProductOrdersData | null>(null)
  const [summary,  setSummary]  = useState<AdminProductOrderSummary | null>(null)
  const [loading,  setLoading]  = useState(true)
  const [search,   setSearch]   = useState('')
  const [query,    setQuery]    = useState('')
  const [status,   setStatus]   = useState('')
  const [payment,  setPayment]  = useState('')
  const [page,     setPage]     = useState(1)
  const [selected, setSelected] = useState<AdminProductOrder | null>(null)

  const load = useCallback(() => {
    setLoading(true)
    fetchAdminProductOrders({ search: query, status, payment_status: payment, page })
      .then(d => { setData(d); if (d.summary) setSummary(d.summary) })
      .catch(() => {})
      .finally(() => setLoading(false))
  }, [query, status, payment, page])

  useEffect(() => { load() }, [load])

  const orders = data?.orders ?? []

  return (
    <div className="px-10 py-9">
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">
          Product Orders<span className="text-orange-400">.</span>
        </h1>
        <p className="text-white/30 text-xs mt-2">Store purchases — payment, packing, shipping and delivery.</p>
      </div>

      {summary && (
        <div className="grid grid-cols-4 gap-4 mb-8">
          {[
            { label: 'Total Orders',   value: summary.total,              color: 'text-white/70'    },
            { label: 'Awaiting Payment', value: summary.pending,          color: 'text-orange-400'  },
            { label: 'Paid',           value: summary.paid,               color: 'text-emerald-400' },
            { label: 'Revenue (RWF)',  value: money(summary.revenue),     color: 'text-amber-400'   },
          ].map(({ label, value, color }) => (
            <div key={label} className="bg-white/5 border border-white/8 rounded-2xl px-5 py-4">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-1">{label}</p>
              <p className={`text-2xl font-black ${color}`}>{value}</p>
            </div>
          ))}
        </div>
      )}

      <div className="flex flex-wrap items-center gap-3 mb-6">
        <form onSubmit={e => { e.preventDefault(); setQuery(search); setPage(1) }} className="flex gap-2">
          <input
            value={search}
            onChange={e => { setSearch(e.target.value); if (!e.target.value) { setQuery(''); setPage(1) } }}
            placeholder="Search order, customer or product…"
            className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-64"
          />
          <button type="submit" className="bg-white/10 hover:bg-white/15 text-white/60 text-xs font-bold px-4 py-2.5 rounded-xl transition-colors">
            Search
          </button>
        </form>

        <div className="flex flex-wrap bg-white/5 border border-white/10 rounded-xl p-1 gap-1">
          {FILTER_TABS.map(t => (
            <button
              key={t.value}
              onClick={() => { setStatus(t.value); setPage(1) }}
              className={`px-3.5 py-2 rounded-lg text-xs font-bold transition-all ${
                status === t.value ? 'bg-white/15 text-white' : 'text-white/30 hover:text-white/60'
              }`}
            >
              {t.label}
            </button>
          ))}
        </div>

        <select
          value={payment}
          onChange={e => { setPayment(e.target.value); setPage(1) }}
          className="bg-white/5 border border-white/10 rounded-xl px-3 py-2.5 text-xs text-white/60 focus:outline-none focus:ring-2 focus:ring-orange-500/40"
        >
          <option value="" className="bg-[#0f1117]">All payments</option>
          {PAYMENT_STATUSES.map(s => (
            <option key={s} value={s} className="bg-[#0f1117]">{s[0].toUpperCase() + s.slice(1)}</option>
          ))}
        </select>

        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${data?.total ?? 0} orders`}
        </p>
      </div>

      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        {loading ? (
          <div className="p-6 space-y-3">
            {[0,1,2,3,4,5].map(i => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}
          </div>
        ) : orders.length === 0 ? (
          <div className="py-20 text-center text-white/20 text-sm">No product orders found</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-white/5">
                  {['Order', 'Customer', 'Items', 'Total', 'Fulfilment', 'Payment', 'Date', ''].map(h => (
                    <th key={h} className="px-5 py-3.5 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-white/5">
                {orders.map(o => (
                  <tr key={o.id} className="hover:bg-white/3 transition-colors">
                    <td className="px-5 py-3.5 font-mono text-[11px] text-white/50">{o.order_number}</td>
                    <td className="px-5 py-3.5">
                      <p className="text-white/80 font-semibold text-xs">{o.full_name ?? 'Unknown'}</p>
                      <p className="text-white/25 text-[10px]">{o.email ?? '—'}</p>
                    </td>
                    <td className="px-5 py-3.5 text-white/45 text-xs max-w-[220px] truncate" title={itemsLabel(o)}>
                      {itemsLabel(o)}
                    </td>
                    <td className="px-5 py-3.5 text-emerald-400 font-black text-sm">{money(o.total_amount)}</td>
                    <td className="px-5 py-3.5">
                      <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full capitalize ${FULFILMENT_STYLES[o.status] ?? 'bg-white/10 text-white/30'}`}>
                        {o.status}
                      </span>
                    </td>
                    <td className="px-5 py-3.5">
                      <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full capitalize ${PAYMENT_STYLES[o.payment_status] ?? 'bg-white/10 text-white/30'}`}>
                        {o.payment_status}
                      </span>
                    </td>
                    <td className="px-5 py-3.5 text-white/25 text-xs">{date(o.created_at)}</td>
                    <td className="px-5 py-3.5">
                      <button
                        onClick={() => setSelected(o)}
                        className="text-[10px] font-bold text-white/50 hover:text-white bg-white/5 hover:bg-white/10 px-3 py-1.5 rounded-lg transition-colors"
                      >
                        Manage
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {data && data.pages > 1 && (
        <div className="flex items-center justify-center gap-2 mt-6">
          <button
            onClick={() => setPage(p => Math.max(1, p - 1))}
            disabled={page === 1}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all"
          >
            ← Prev
          </button>
          <span className="text-white/25 text-xs font-bold px-3">{page} / {data.pages}</span>
          <button
            onClick={() => setPage(p => Math.min(data.pages, p + 1))}
            disabled={page === data.pages}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all"
          >
            Next →
          </button>
        </div>
      )}

      {selected && (
        <OrderModal
          order={selected}
          onClose={() => setSelected(null)}
          onSaved={() => { setSelected(null); load() }}
        />
      )}
    </div>
  )
}
