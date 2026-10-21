import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { useParams, useSearchParams, Link } from 'react-router-dom'

const BASE = `${API_ROOT}/student`

interface InvoiceItem {
  product_id: number
  name: string | null
  quantity: number
  unit_price: string
  total_price: string
}

interface Order {
  kind: 'course' | 'product'
  id: number
  order_number: string
  amount: string
  payment_status: string
  payment_method: string | null
  created_at: string
  full_name: string
  email: string
  phone: string | null
  course_title: string | null
  // product orders
  fulfilment?: string | null
  shipping_address?: string | null
  items?: InvoiceItem[]
}

export default function StudentInvoicePage() {
  const { id } = useParams<{ id: string }>()
  const [search] = useSearchParams()
  const type = search.get('type') === 'product' ? 'product' : 'course'

  const [order, setOrder]   = useState<Order | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError]   = useState('')

  useEffect(() => {
    setLoading(true)
    setError('')
    const extra = type === 'product' ? '&type=product' : ''
    fetch(`${BASE}/invoice.php?id=${id}${extra}`, { credentials: 'include' })
      .then(r => { if (!r.ok) throw new Error('Not found'); return r.json() })
      .then(d => { setOrder(d.order); setLoading(false) })
      .catch(() => { setError('Invoice not found'); setLoading(false) })
  }, [id, type])

  if (loading) return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center">
      <div className="w-8 h-8 rounded-full border-2 border-gray-900 border-t-transparent animate-spin" />
    </div>
  )

  if (error || !order) return (
    <div className="min-h-screen bg-[#f5f4f0] flex flex-col items-center justify-center gap-4">
      <p className="text-gray-500">{error}</p>
      <Link to="/orders" className="text-sm font-bold text-gray-900 underline">← Back to Orders</Link>
    </div>
  )

  const fmt = (n: string | number) => `RWF ${Number(n).toLocaleString('en-US', { minimumFractionDigits: 0 })}`
  const date = new Date(order.created_at)
  const isProduct = order.kind === 'product'
  const items: InvoiceItem[] = isProduct
    ? (order.items ?? [])
    : [{ product_id: 0, name: order.course_title ?? 'Course Enrollment', quantity: 1, unit_price: order.amount, total_price: order.amount }]

  return (
    <div className="min-h-screen bg-[#f5f4f0] py-10 px-4">
      {/* Print controls — hidden on print */}
      <div className="max-w-2xl mx-auto mb-6 flex items-center gap-3 print:hidden">
        <Link to="/orders" className="text-sm text-gray-500 hover:text-gray-900 transition-colors">← Back to Orders</Link>
        <button onClick={() => window.print()} className="ml-auto bg-gray-900 hover:bg-gray-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-colors">
          Print / Save PDF
        </button>
      </div>

      {/* Invoice card */}
      <div className="max-w-2xl mx-auto bg-white rounded-3xl overflow-hidden shadow-xl border border-gray-100">
        {/* Header */}
        <div className="bg-gray-950 px-10 py-8">
          <div className="flex items-center justify-between">
            <div>
              <div className="flex items-center gap-3 mb-3">
                <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-sm">G</div>
                <span className="text-white font-black tracking-wide">GIRA Institute</span>
              </div>
              <p className="text-white/40 text-xs">Global Institute of Research & Advisory</p>
            </div>
            <div className="text-right">
              <p className="text-white/30 text-xs uppercase tracking-widest mb-1">
                {isProduct ? 'Store Invoice' : 'Invoice'}
              </p>
              <p className="text-white font-black text-xl">#{order.order_number}</p>
            </div>
          </div>
        </div>

        <div className="px-10 py-8">
          {/* Bill to / Invoice details */}
          <div className="grid grid-cols-2 gap-8 mb-8">
            <div>
              <p className="text-gray-400 text-xs font-bold uppercase tracking-widest mb-3">Bill To</p>
              <p className="text-gray-900 font-black">{order.full_name || 'Customer'}</p>
              {order.email && <p className="text-gray-500 text-sm">{order.email}</p>}
              {order.phone && <p className="text-gray-500 text-sm">{order.phone}</p>}
              {isProduct && order.shipping_address && (
                <div className="mt-3">
                  <p className="text-gray-400 text-[10px] font-bold uppercase tracking-widest mb-1">Ship To</p>
                  <p className="text-gray-500 text-sm leading-relaxed whitespace-pre-line">{order.shipping_address}</p>
                </div>
              )}
            </div>
            <div>
              <p className="text-gray-400 text-xs font-bold uppercase tracking-widest mb-3">Details</p>
              <div className="space-y-1">
                <div className="flex justify-between text-sm">
                  <span className="text-gray-400">Date</span>
                  <span className="text-gray-700 font-medium">{date.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })}</span>
                </div>
                <div className="flex justify-between text-sm">
                  <span className="text-gray-400">Payment</span>
                  <span className={`font-bold capitalize ${order.payment_status === 'paid' ? 'text-green-600' : 'text-orange-500'}`}>{order.payment_status}</span>
                </div>
                {isProduct && order.fulfilment && (
                  <div className="flex justify-between text-sm">
                    <span className="text-gray-400">Fulfilment</span>
                    <span className="text-gray-700 font-medium capitalize">{order.fulfilment}</span>
                  </div>
                )}
                {order.payment_method && (
                  <div className="flex justify-between text-sm">
                    <span className="text-gray-400">Method</span>
                    <span className="text-gray-700 font-medium capitalize">{order.payment_method.replace(/_/g, ' ')}</span>
                  </div>
                )}
              </div>
            </div>
          </div>

          {/* Line items */}
          <div className="border border-gray-100 rounded-2xl overflow-hidden mb-8">
            <table className="w-full text-sm">
              <thead>
                <tr className="bg-gray-50 border-b border-gray-100">
                  <th className="text-left text-gray-400 text-xs font-bold uppercase tracking-wider px-5 py-3">Description</th>
                  <th className="text-center text-gray-400 text-xs font-bold uppercase tracking-wider px-3 py-3">Qty</th>
                  <th className="text-right text-gray-400 text-xs font-bold uppercase tracking-wider px-5 py-3">Amount</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-50">
                {items.map((item, i) => (
                  <tr key={`${item.product_id}-${i}`}>
                    <td className="px-5 py-4">
                      <p className="text-gray-900 font-medium">{item.name ?? 'Product'}</p>
                      {isProduct && (
                        <p className="text-gray-400 text-xs mt-0.5">{fmt(item.unit_price)} each</p>
                      )}
                      {!isProduct && <p className="text-gray-400 text-xs mt-0.5">Course</p>}
                    </td>
                    <td className="px-3 py-4 text-center text-gray-500">{item.quantity}</td>
                    <td className="px-5 py-4 text-right text-gray-900 font-black">{fmt(item.total_price)}</td>
                  </tr>
                ))}
                {items.length === 0 && (
                  <tr>
                    <td colSpan={3} className="px-5 py-6 text-center text-gray-400 text-xs">No line items recorded</td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>

          {/* Totals */}
          <div className="flex flex-col items-end gap-2 mb-8">
            <div className="flex justify-between w-56 text-sm text-gray-400">
              <span>Subtotal</span><span className="text-gray-700">{fmt(order.amount)}</span>
            </div>
            <div className="flex justify-between w-56 text-sm text-gray-400">
              <span>Tax</span><span className="text-gray-700">RWF 0</span>
            </div>
            <div className="flex justify-between w-56 pt-2 border-t border-gray-200">
              <span className="font-black text-gray-900">Total</span>
              <span className="font-black text-green-600 text-lg">{fmt(order.amount)}</span>
            </div>
          </div>

          {/* Footer */}
          <div className="bg-gray-50 rounded-2xl px-6 py-4 text-center">
            <p className="text-gray-500 text-xs">Thank you for choosing GIRA Institute!</p>
            <p className="text-gray-400 text-xs mt-0.5">For support: support@gira.com</p>
          </div>
        </div>
      </div>
    </div>
  )
}
