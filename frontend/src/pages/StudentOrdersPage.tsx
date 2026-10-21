import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useCallback } from 'react'
import { Link } from 'react-router-dom'
import {
  fetchStudentOrders, cancelOrder,
  type StudentOrder, type StudentOrdersData,
} from '@/api/student'

const BACKEND = BACKEND_ROOT

function whatsappLink(order: StudentOrder) {
  const subject = order.kind === 'product'
    ? `Items: ${(order.items ?? []).map(i => `${i.name ?? 'Product'} ×${i.quantity}`).join(', ')}`
    : `Course: ${order.title ?? 'N/A'}`
  const text = encodeURIComponent(
    `Payment Confirmation\n\nOrder: ${order.order_number}\n${subject}\nAmount: RWF ${Number(order.amount).toLocaleString()}\nMethod: ${order.payment_method ?? 'N/A'}\nTransaction ID: [Enter here]`
  )
  return `https://wa.me/250788663754?text=${text}`
}

const STATUS_TABS = [
  { key: '',        label: 'All'     },
  { key: 'paid',    label: 'Paid'    },
  { key: 'pending', label: 'Pending' },
  { key: 'unpaid',  label: 'Unpaid'  },
]

const FULFILMENT_STYLES: Record<string, string> = {
  pending:    'text-amber-600',
  paid:       'text-emerald-600',
  processing: 'text-sky-600',
  shipped:    'text-indigo-600',
  delivered:  'text-emerald-600',
  cancelled:  'text-red-500',
}

function StatusBadge({ status }: { status: string }) {
  const map: Record<string, string> = {
    paid:    'bg-emerald-50 text-emerald-700 border-emerald-100',
    pending: 'bg-amber-50 text-amber-700 border-amber-100',
    unpaid:  'bg-red-50 text-red-600 border-red-100',
  }
  return (
    <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full border capitalize ${map[status] ?? 'bg-gray-50 text-gray-500 border-gray-100'}`}>
      {status}
    </span>
  )
}

function productImage(order: StudentOrder): string | null {
  if (order.kind === 'course') {
    return order.image_url ? `${BACKEND}/${order.image_url.replace(/^\//, '')}` : null
  }
  const raw = order.items?.find(i => i.image_url)?.image_url
  if (!raw) return null
  return raw.startsWith('http') ? raw : `${BACKEND}/${raw.replace(/^\//, '')}`
}

function orderTitle(order: StudentOrder) {
  if (order.kind === 'course') return order.title ?? 'Course enrollment'
  const items = order.items ?? []
  if (items.length === 0) return 'Store purchase'
  if (items.length === 1) return `${items[0].name ?? 'Product'} ×${items[0].quantity}`
  return `${items[0].name ?? 'Product'} + ${items.length - 1} more`
}

function invoiceHref(order: StudentOrder) {
  return order.kind === 'product' ? `/invoice/${order.id}?type=product` : `/invoice/${order.id}`
}

function OrderRow({ order, onCancel, cancelling }: {
  order: StudentOrder
  onCancel: (id: number) => void
  cancelling: boolean
}) {
  const img        = productImage(order)
  const isPending  = order.payment_status === 'pending'
  const isProduct  = order.kind === 'product'
  const items      = order.items ?? []

  return (
    <div className="bg-white rounded-2xl border border-gray-100 p-5 hover:shadow-md transition-shadow">
      <div className="flex items-start gap-4">
        {/* thumbnail */}
        <div className="w-16 h-16 rounded-xl overflow-hidden shrink-0 bg-gradient-to-br from-gray-900 to-primary-900">
          {img
            ? <img src={img} alt="" className="w-full h-full object-cover" />
            : <div className="w-full h-full flex items-center justify-center text-white/25 text-2xl font-black">
                {isProduct ? '📦' : (order.title?.[0] ?? 'G')}
              </div>
          }
        </div>

        {/* info */}
        <div className="flex-1 min-w-0">
          <div className="flex items-start justify-between gap-3 mb-1">
            <div className="min-w-0">
              <div className="flex items-center gap-2 mb-0.5">
                <span className={`text-[9px] font-bold uppercase tracking-widest px-1.5 py-0.5 rounded ${
                  isProduct ? 'bg-primary-50 text-primary-600' : 'bg-gray-100 text-gray-500'
                }`}>
                  {isProduct ? 'Store' : 'Course'}
                </span>
                {isProduct && order.fulfilment_status && (
                  <span className={`text-[10px] font-bold capitalize ${FULFILMENT_STYLES[order.fulfilment_status] ?? 'text-gray-400'}`}>
                    {order.fulfilment_status}
                  </span>
                )}
              </div>
              <h3 className="font-bold text-gray-900 text-sm leading-snug line-clamp-1">{orderTitle(order)}</h3>
            </div>
            <StatusBadge status={order.payment_status} />
          </div>
          <p className="text-[10px] font-mono text-gray-400 mb-2">{order.order_number}</p>
          <div className="flex flex-wrap items-center gap-3 text-xs text-gray-400">
            <span className="font-bold text-gray-700">RWF {Number(order.amount).toLocaleString()}</span>
            {order.payment_method && <span>· {order.payment_method.replace(/_/g, ' ')}</span>}
            {isProduct && (
              <span>· {items.reduce((n, i) => n + i.quantity, 0)} item{items.reduce((n, i) => n + i.quantity, 0) !== 1 ? 's' : ''}</span>
            )}
            <span>· {new Date(order.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</span>
          </div>
          {isProduct && order.shipping_address && (
            <p className="text-[11px] text-gray-300 mt-2 line-clamp-1">Ships to: {order.shipping_address}</p>
          )}
        </div>
      </div>

      {/* actions */}
      <div className="flex items-center gap-2 mt-4 pt-4 border-t border-gray-50">
        {order.kind === 'course' && order.course_id && order.enrollment_status === 'active' && (
          <Link
            to={`/learn/${order.course_id}`}
            className="flex-1 text-center text-xs font-bold py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white transition-colors"
          >
            {order.progress_percentage > 0 ? `Continue · ${order.progress_percentage}%` : 'Start learning'}
          </Link>
        )}
        {order.kind === 'course' && order.course_id && order.enrollment_status === 'completed' && (
          <Link
            to={`/learn/${order.course_id}`}
            className="flex-1 text-center text-xs font-bold py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 transition-colors"
          >
            ✓ Completed — Review
          </Link>
        )}
        {isProduct && (
          <Link
            to="/products"
            className="flex-1 text-center text-xs font-bold py-2.5 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 transition-colors"
          >
            🛍️ Shop again
          </Link>
        )}
        <Link
          to={invoiceHref(order)}
          className="text-xs font-bold py-2.5 px-4 rounded-xl bg-white border border-gray-200 hover:border-gray-400 text-gray-600 transition-colors"
        >
          Invoice
        </Link>
        {isPending && (
          <a
            href={whatsappLink(order)}
            target="_blank"
            rel="noreferrer"
            className="flex-1 flex items-center justify-center gap-2 text-xs font-bold py-2.5 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] text-white transition-colors"
          >
            <span>💬</span> Confirm payment
          </a>
        )}
        {isPending && !isProduct && (
          <button
            onClick={() => onCancel(order.id)}
            disabled={cancelling}
            className="text-xs font-bold py-2.5 px-4 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-100 transition-colors disabled:opacity-50"
          >
            {cancelling ? 'Cancelling…' : 'Cancel'}
          </button>
        )}
      </div>
    </div>
  )
}

export default function StudentOrdersPage() {
  const [statusFilter, setStatusFilter] = useState('')
  const [page,         setPage]         = useState(1)
  const [data,         setData]         = useState<StudentOrdersData | null>(null)
  const [loading,      setLoading]      = useState(true)
  const [cancelling,   setCancelling]   = useState(false)

  const handleCancel = async (id: number) => {
    if (!confirm('Cancel this pending order?')) return
    setCancelling(true)
    try {
      await cancelOrder(id)
      load()
    } catch {
      alert('Failed to cancel order — please try again.')
    } finally {
      setCancelling(false)
    }
  }

  const load = useCallback(() => {
    setLoading(true)
    fetchStudentOrders(statusFilter, page)
      .then(setData)
      .catch(() => {})
      .finally(() => setLoading(false))
  }, [statusFilter, page])

  useEffect(() => { setPage(1) }, [statusFilter])
  useEffect(() => { load() }, [load])

  const s = data?.summary

  return (
    <>
      {/* header */}
      <div className="px-10 pt-9 pb-0 flex items-end justify-between">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">Student portal</p>
          <h1 className="text-3xl font-black text-gray-900 tracking-tight">
            Orders<span className="text-primary-500">.</span>
          </h1>
        </div>
        <div className="flex items-center gap-2">
          <Link
            to="/products"
            className="flex items-center gap-2 bg-white border border-gray-200 text-gray-700 text-sm font-semibold px-5 py-2.5 rounded-xl hover:border-gray-400 transition-colors"
          >
            Visit store
          </Link>
          <Link
            to="/courses"
            className="flex items-center gap-2 bg-gray-900 text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-gray-800 transition-colors"
          >
            <span className="text-primary-400">+</span> Browse courses
          </Link>
        </div>
      </div>

      {/* summary KPIs */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-4 mx-10 mt-6">
        {[
          { label: 'Total orders',  value: s?.total ?? '—',   sub: s ? `${s.course_total ?? 0} courses · ${s.product_total ?? 0} store` : ' ' },
          { label: 'Paid',          value: s?.paid ?? '—',    sub: 'confirmed'         },
          { label: 'Pending',       value: s?.pending ?? '—', sub: 'awaiting payment'  },
          { label: 'Total spent',   value: s ? `RWF ${Number(s.total_spent).toLocaleString()}` : '—', sub: 'paid orders' },
        ].map(({ label, value, sub }) => (
          <div key={label} className="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">{label}</p>
            <p className="text-2xl font-black text-gray-900 leading-none mb-1">{value}</p>
            <p className="text-xs text-gray-400">{sub}</p>
          </div>
        ))}
      </div>

      {/* filter tabs */}
      <div className="mx-10 mt-7 flex bg-white border border-gray-100 rounded-xl p-1 shadow-sm gap-1 w-fit">
        {STATUS_TABS.map(t => (
          <button
            key={t.key}
            onClick={() => setStatusFilter(t.key)}
            className={`px-5 py-2 rounded-lg text-xs font-bold transition-all ${
              statusFilter === t.key ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-400 hover:text-gray-700'
            }`}
          >
            {t.label}
          </button>
        ))}
      </div>

      {/* orders list */}
      <div className="mx-10 mt-5 mb-14">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-300 mb-4">
          {loading ? 'Loading…' : `${data?.total ?? 0} order${(data?.total ?? 0) !== 1 ? 's' : ''}`}
        </p>

        {loading ? (
          <div className="space-y-4">
            {[0,1,2].map(i => (
              <div key={i} className="bg-white rounded-2xl border border-gray-100 p-5 animate-pulse">
                <div className="flex gap-4">
                  <div className="w-16 h-16 bg-gray-100 rounded-xl shrink-0" />
                  <div className="flex-1 space-y-2">
                    <div className="h-4 bg-gray-100 rounded-lg w-3/4" />
                    <div className="h-3 bg-gray-50 rounded-lg w-1/3" />
                    <div className="h-3 bg-gray-50 rounded-lg w-1/2" />
                  </div>
                </div>
              </div>
            ))}
          </div>
        ) : !data || data.orders.length === 0 ? (
          <div className="bg-white rounded-3xl p-16 text-center border border-gray-100">
            <p className="text-5xl mb-4">🧾</p>
            <h3 className="font-bold text-gray-700 mb-2">No orders found</h3>
            <p className="text-gray-400 text-sm mb-6">
              {statusFilter ? 'Try a different filter' : 'Enroll in a course or shop the store to get started'}
            </p>
            {!statusFilter && (
              <div className="flex items-center justify-center gap-3">
                <Link to="/courses" className="inline-block bg-gray-900 text-white px-6 py-3 rounded-xl text-sm font-semibold hover:bg-gray-800">
                  Browse courses
                </Link>
                <Link to="/products" className="inline-block bg-white border border-gray-200 text-gray-700 px-6 py-3 rounded-xl text-sm font-semibold hover:border-gray-400">
                  Visit store
                </Link>
              </div>
            )}
          </div>
        ) : (
          <div className="space-y-4">
            {data.orders.map(o => (
              <OrderRow key={`${o.kind}-${o.id}`} order={o} onCancel={handleCancel} cancelling={cancelling} />
            ))}
          </div>
        )}

        {/* pagination */}
        {(data?.pages ?? 1) > 1 && (
          <div className="flex justify-center gap-1.5 mt-8">
            <button
              onClick={() => setPage(p => Math.max(1, p - 1))}
              disabled={page === 1}
              className="px-3 h-9 rounded-xl text-xs font-bold bg-white border border-gray-200 text-gray-500 hover:border-gray-400 disabled:opacity-30 transition-all"
            >← Prev</button>
            {Array.from({ length: data?.pages ?? 1 }, (_, i) => i + 1).map(p => (
              <button
                key={p}
                onClick={() => setPage(p)}
                className={`w-9 h-9 rounded-xl text-xs font-bold transition-all ${
                  p === page ? 'bg-gray-900 text-white' : 'bg-white border border-gray-200 text-gray-500 hover:border-gray-400'
                }`}
              >{p}</button>
            ))}
            <button
              onClick={() => setPage(p => Math.min(data?.pages ?? 1, p + 1))}
              disabled={page === (data?.pages ?? 1)}
              className="px-3 h-9 rounded-xl text-xs font-bold bg-white border border-gray-200 text-gray-500 hover:border-gray-400 disabled:opacity-30 transition-all"
            >Next →</button>
          </div>
        )}
      </div>
    </>
  )
}
