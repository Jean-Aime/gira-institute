import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'
import { placeProductOrder, type Product } from '@/api/products'
import { PAYMENT_METHODS } from '@/components/paymentMethods'

const BACKEND = BACKEND_ROOT
const CART_KEY = 'gira_cart'

interface CartItem { product: Product; qty: number }

function loadCart(): CartItem[] {
  try { return JSON.parse(localStorage.getItem(CART_KEY) ?? '[]') } catch { return [] }
}

/* ── success screen ─────────────────────────────────────── */
function SuccessScreen({ orderNumber, total, orderId }: { orderNumber: string; total: number; orderId: number }) {
  return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center p-6">
      <div className="bg-white rounded-3xl shadow-xl border border-gray-100 p-12 max-w-md w-full text-center">
        <div className="w-20 h-20 rounded-full bg-emerald-50 border-2 border-emerald-200 flex items-center justify-center mx-auto mb-6">
          <span className="text-4xl">🛍️</span>
        </div>
        <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-emerald-500 mb-2">Order placed</p>
        <h1 className="text-2xl font-black text-gray-900 mb-3">Thank you for your order!</h1>
        <p className="text-gray-400 text-sm mb-2">Order number</p>
        <p className="font-mono font-bold text-gray-700 text-lg mb-1">{orderNumber}</p>
        <p className="font-black text-gray-900 mb-8">RWF {total.toLocaleString()}</p>
        <p className="text-gray-400 text-sm mb-8 leading-relaxed">
          Send your payment proof on WhatsApp and we'll confirm and process your shipment.
        </p>
        <div className="flex flex-col gap-3">
          <Link
            to={orderId ? `/invoice/${orderId}?type=product` : '/orders'}
            className="block bg-gray-900 hover:bg-gray-800 text-white font-bold py-3.5 rounded-xl text-sm transition-colors text-center"
          >
            View invoice
          </Link>
          <Link to="/orders" className="block bg-gray-50 hover:bg-gray-100 text-gray-700 font-semibold py-3.5 rounded-xl text-sm transition-colors">
            View my orders
          </Link>
          <Link to="/products" className="block text-gray-400 hover:text-gray-700 text-xs font-semibold py-1 transition-colors">
            Continue shopping
          </Link>
        </div>
      </div>
    </div>
  )
}

/* ── main page ──────────────────────────────────────────── */
export default function ProductCheckoutPage() {
  const navigate = useNavigate()
  const { user, loading: authLoading } = useAuth()

  const [cart,         setCart]         = useState<CartItem[]>(loadCart)
  const [method,       setMethod]       = useState('')
  const [shipping,     setShipping]     = useState('')
  const [notes,        setNotes]        = useState('')
  const [step,         setStep]         = useState<'select' | 'instructions' | 'done'>('select')
  const [submitting,   setSubmitting]   = useState(false)
  const [error,        setError]        = useState('')
  const [orderNum,     setOrderNum]     = useState('')
  const [orderTotal,   setOrderTotal]   = useState(0)
  const [orderId,      setOrderId]      = useState(0)

  useEffect(() => { if (!authLoading && !user) navigate('/login') }, [user, authLoading, navigate])

  const total = cart.reduce((s, i) => s + i.product.price * i.qty, 0)
  const count = cart.reduce((s, i) => s + i.qty, 0)

  const removeItem = (id: number) => {
    const next = cart.filter(i => i.product.id !== id)
    setCart(next)
    localStorage.setItem(CART_KEY, JSON.stringify(next))
  }

  const selectedMethod = PAYMENT_METHODS.find(m => m.key === method)
  const instructions   = selectedMethod?.instructions(total)

  const handleConfirm = async () => {
    if (cart.length === 0 || !method || shipping.trim().length === 0) return
    setSubmitting(true)
    setError('')
    try {
      const res = await placeProductOrder({
        cart: cart.map(i => ({ id: i.product.id, quantity: i.qty })),
        shipping_address: shipping.trim(),
        notes: notes.trim() || undefined,
        payment_method: method,
      })
      setOrderNum(res.order_number)
      setOrderTotal(res.total_amount)
      setOrderId(res.order_id)
      localStorage.removeItem(CART_KEY)
      setStep('done')
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Failed to place order')
    } finally {
      setSubmitting(false)
    }
  }

  if (authLoading) return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center">
      <div className="w-8 h-8 border-2 border-gray-200 border-t-gray-600 rounded-full animate-spin" />
    </div>
  )

  if (step === 'done') return <SuccessScreen orderNumber={orderNum} total={orderTotal} orderId={orderId} />

  if (cart.length === 0) return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center p-6">
      <div className="bg-white rounded-3xl shadow-xl border border-gray-100 p-12 max-w-md w-full text-center">
        <p className="text-4xl mb-4">🛒</p>
        <h1 className="text-xl font-black text-gray-900 mb-2">Your cart is empty</h1>
        <p className="text-gray-400 text-sm mb-8">Add some products before checking out.</p>
        <Link to="/products" className="block bg-gray-900 hover:bg-gray-800 text-white font-bold py-3.5 rounded-xl text-sm transition-colors">
          Shop now
        </Link>
      </div>
    </div>
  )

  return (
    <div className="min-h-screen bg-[#f5f4f0]">
      {/* nav */}
      <nav className="bg-gray-950 border-b border-white/5 h-14 flex items-center px-6">
        <div className="max-w-6xl mx-auto w-full flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-xs">G</div>
            <span className="text-white font-bold text-sm tracking-wide">GIRA</span>
          </div>
          <Link to="/products" className="text-white/40 hover:text-white/70 text-xs transition-colors">
            ← Back to store
          </Link>
        </div>
      </nav>

      <div className="max-w-6xl mx-auto px-6 py-12 grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-10 items-start">

        {/* ── LEFT ─────────────────────────────────────── */}
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400 mb-2">Store checkout</p>
          <h1 className="text-3xl font-black text-gray-900 tracking-tight mb-8">
            Complete your order<span className="text-primary-500">.</span>
          </h1>

          {error && (
            <div className="flex items-start gap-3 bg-red-50 border border-red-100 text-red-600 rounded-2xl px-4 py-3.5 mb-6 text-sm">
              <span className="shrink-0 mt-0.5">⚠</span>{error}
            </div>
          )}

          {/* step indicator */}
          <div className="flex items-center gap-3 mb-8">
            {['Payment & shipping', 'Instructions', 'Confirm'].map((s, i) => {
              const stepIdx = step === 'select' ? 0 : 1
              const active  = i === stepIdx
              const done    = i < stepIdx
              return (
                <div key={s} className="flex items-center gap-2">
                  <div className={`w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-black transition-all ${
                    done   ? 'bg-emerald-500 text-white' :
                    active ? 'bg-gray-900 text-white' :
                             'bg-gray-200 text-gray-400'
                  }`}>
                    {done ? '✓' : i + 1}
                  </div>
                  <span className={`text-xs font-semibold ${active ? 'text-gray-900' : 'text-gray-400'}`}>{s}</span>
                  {i < 2 && <div className="w-8 h-px bg-gray-200 mx-1" />}
                </div>
              )
            })}
          </div>

          {/* STEP 1 — shipping + method */}
          {step === 'select' && (
            <div className="space-y-6">
              {/* shipping address */}
              <div className="bg-white rounded-2xl border border-gray-100 p-7">
                <h2 className="font-black text-gray-900 text-lg mb-1">Shipping details</h2>
                <p className="text-gray-400 text-xs mb-5">Where should we deliver your order?</p>
                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                  Shipping address <span className="text-red-400">*</span>
                </label>
                <textarea
                  value={shipping}
                  onChange={e => setShipping(e.target.value)}
                  rows={3}
                  placeholder="Street, district, city, phone…"
                  className="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-800 placeholder-gray-300 focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all resize-none"
                />
                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2 mt-4">
                  Notes <span className="text-gray-300 font-normal normal-case tracking-normal">(optional)</span>
                </label>
                <textarea
                  value={notes}
                  onChange={e => setNotes(e.target.value)}
                  rows={2}
                  placeholder="Anything else we should know…"
                  className="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-800 placeholder-gray-300 focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all resize-none"
                />
              </div>

              {/* payment method */}
              <div>
                <h2 className="font-black text-gray-900 text-lg mb-4">Payment method</h2>
                <div className="space-y-3">
                  {PAYMENT_METHODS.map(m => (
                    <button
                      key={m.key}
                      onClick={() => setMethod(m.key)}
                      className={`w-full flex items-center gap-5 p-5 rounded-2xl border-2 text-left transition-all ${
                        method === m.key
                          ? 'border-gray-900 bg-white shadow-md'
                          : 'border-gray-100 bg-white hover:border-gray-300'
                      }`}
                    >
                      <span className="text-3xl">{m.icon}</span>
                      <div className="flex-1">
                        <p className="font-bold text-gray-900 text-sm">{m.label}</p>
                        <p className="text-gray-400 text-xs mt-0.5">{m.sub}</p>
                      </div>
                      <div className={`w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-all ${
                        method === m.key ? 'border-gray-900 bg-gray-900' : 'border-gray-200'
                      }`}>
                        {method === m.key && <div className="w-2 h-2 rounded-full bg-white" />}
                      </div>
                    </button>
                  ))}
                </div>
              </div>

              <button
                onClick={() => method && shipping.trim() && setStep('instructions')}
                disabled={!method || shipping.trim().length === 0}
                className="w-full bg-gray-900 hover:bg-gray-800 disabled:bg-gray-200 disabled:cursor-not-allowed text-white font-bold py-4 rounded-2xl text-sm transition-all shadow-sm"
              >
                Continue →
              </button>
            </div>
          )}

          {/* STEP 2 — instructions */}
          {step === 'instructions' && instructions && (
            <div>
              <div className="bg-white rounded-2xl border border-gray-100 p-7 mb-5">
                <h2 className="font-black text-gray-900 text-lg mb-5">{instructions.title}</h2>
                <ol className="space-y-4">
                  {instructions.steps.map((s, i) => (
                    <li key={i} className="flex items-start gap-4">
                      <span className="w-6 h-6 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">
                        {i + 1}
                      </span>
                      <span className="text-gray-600 text-sm leading-relaxed">{s}</span>
                    </li>
                  ))}
                </ol>

                {instructions.whatsapp && (
                  <a
                    href={instructions.whatsapp}
                    target="_blank"
                    rel="noreferrer"
                    className="mt-6 flex items-center justify-center gap-3 bg-[#25D366] hover:bg-[#1ebe5d] text-white font-bold py-3.5 rounded-xl text-sm transition-colors w-full"
                  >
                    <span className="text-lg">💬</span> Send payment confirmation on WhatsApp
                  </a>
                )}
              </div>

              <div className="flex gap-3">
                <button
                  onClick={() => setStep('select')}
                  className="flex-1 bg-white border border-gray-200 hover:border-gray-400 text-gray-600 font-semibold py-3.5 rounded-xl text-sm transition-all"
                >
                  ← Back
                </button>
                <button
                  onClick={handleConfirm}
                  disabled={submitting}
                  className="flex-[2] bg-gray-900 hover:bg-gray-800 disabled:bg-gray-200 disabled:cursor-not-allowed text-white font-bold py-3.5 rounded-xl text-sm transition-all"
                >
                  {submitting ? (
                    <span className="flex items-center justify-center gap-2">
                      <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
                      Processing…
                    </span>
                  ) : 'I have paid — place order'}
                </button>
              </div>
            </div>
          )}
        </div>

        {/* ── RIGHT — order summary ─────────────────────── */}
        <div className="lg:sticky lg:top-8">
          <div className="bg-white rounded-3xl border border-gray-100 shadow-xl overflow-hidden">
            <div className="p-7">
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-4">
                Order summary · {count} item{count !== 1 ? 's' : ''}
              </p>

              <div className="space-y-4 divide-y divide-gray-50 mb-6">
                {cart.map(item => {
                  const img = item.product.image_url
                    ? (item.product.image_url.startsWith('http') ? item.product.image_url : `${BACKEND}/${item.product.image_url.replace(/^\//, '')}`)
                    : null
                  return (
                    <div key={item.product.id} className="flex items-center gap-3 pt-4 first:pt-0">
                      <div className="w-12 h-12 rounded-xl bg-gray-100 overflow-hidden shrink-0">
                        {img
                          ? <img src={img} alt={item.product.name} className="w-full h-full object-cover" />
                          : <div className="w-full h-full flex items-center justify-center text-gray-300 text-lg">📦</div>
                        }
                      </div>
                      <div className="flex-1 min-w-0">
                        <p className="text-xs font-bold text-gray-900 truncate">{item.product.name}</p>
                        <p className="text-[10px] text-gray-400">RWF {item.product.price.toLocaleString()} × {item.qty}</p>
                      </div>
                      <div className="flex items-center gap-2 shrink-0">
                        <span className="text-xs font-bold text-gray-900">RWF {(item.product.price * item.qty).toLocaleString()}</span>
                        <button
                          onClick={() => removeItem(item.product.id)}
                          className="text-gray-300 hover:text-red-400 transition-colors text-sm leading-none"
                          title="Remove item"
                        >×</button>
                      </div>
                    </div>
                  )
                })}
              </div>

              <div className="border-t border-gray-100 pt-5">
                <div className="flex items-end justify-between mb-1">
                  <span className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400">Total</span>
                  <span className="text-3xl font-black text-gray-900">
                    RWF {total.toLocaleString()}
                  </span>
                </div>
                <p className="text-xs text-gray-300 text-right">Final total computed server-side</p>
              </div>

              <div className="mt-6 bg-gray-50 rounded-2xl p-4 space-y-2">
                {['Stock reserved at checkout', 'Delivery across Rwanda', 'Secure payment confirmation'].map(b => (
                  <div key={b} className="flex items-center gap-2.5 text-xs text-gray-500">
                    <span className="text-emerald-500 font-bold">✓</span>{b}
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
