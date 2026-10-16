import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import {
  fetchServicePayment, payServiceRequest,
  type ServicePaymentInfo,
} from '@/api/student'

const METHODS = [
  { value: 'mobile_money',  label: 'Mobile Money',    sub: 'MTN MoMo or Airtel Money — our team confirms within 24h', icon: '📱' },
  { value: 'bank_transfer', label: 'Bank Transfer',   sub: 'Bank details are shared after you select this method',      icon: '🏦' },
  { value: 'online',        label: 'Card / Online',   sub: 'Secure online payment handled by our finance team',         icon: '💳' },
] as const

export default function ServicePayPage() {
  const { id }   = useParams()
  const navigate = useNavigate()

  const [info, setInfo]     = useState<ServicePaymentInfo | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError]   = useState('')
  const [method, setMethod] = useState<'mobile_money' | 'bank_transfer' | 'online'>('mobile_money')
  const [paying, setPaying] = useState(false)
  const [reference, setReference] = useState<string | null>(null)

  useEffect(() => {
    fetchServicePayment(Number(id))
      .then(setInfo)
      .catch(err => setError(err instanceof Error ? err.message : 'Failed to load'))
      .finally(() => setLoading(false))
  }, [id])

  const handlePay = async () => {
    setPaying(true); setError('')
    try {
      const res = await payServiceRequest(Number(id), method)
      setReference(res.reference)
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Payment failed')
    } finally {
      setPaying(false)
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center">
        <div className="w-8 h-8 rounded-full border-2 border-primary-500 border-t-transparent animate-spin" />
      </div>
    )
  }

  // Paid — confirmation view
  if (reference) {
    return (
      <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center px-6">
        <div className="bg-white rounded-[2rem] border border-gray-100 shadow-sm p-12 max-w-md w-full text-center">
          <div className="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-3xl mx-auto mb-5">✓</div>
          <h1 className="text-2xl font-black text-gray-900 mb-2">Payment Recorded</h1>
          <p className="text-gray-400 text-sm mb-3">
            Reference <span className="font-bold text-gray-700">{reference}</span>
          </p>
          <p className="text-gray-400 text-sm mb-8">
            Our finance team will verify the payment and activate your service. You will see the
            status change under My Services.
          </p>
          <div className="flex gap-3 justify-center">
            <Link to="/my-services" className="bg-gray-900 text-white font-black px-6 py-3 rounded-2xl text-sm hover:bg-gray-800 transition-colors">
              Track My Services
            </Link>
            <Link to="/dashboard" className="border border-gray-200 text-gray-700 font-black px-6 py-3 rounded-2xl text-sm hover:bg-gray-50 transition-colors">
              Dashboard
            </Link>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-[#f5f4f0] py-16 px-6">
      <div className="max-w-4xl mx-auto">
        <button onClick={() => navigate(-1)} className="text-xs font-bold text-gray-400 hover:text-gray-700 mb-6 transition-colors">
          ← Back
        </button>

        <div className="grid md:grid-cols-[1fr_340px] gap-6 items-start">

          {/* Methods */}
          <div className="bg-white rounded-[2rem] border border-gray-100 shadow-sm p-8">
            <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">Service Payment</p>
            <h1 className="text-2xl font-black text-gray-900 mb-7">Choose a payment method</h1>

            {error && <div className="bg-red-50 border border-red-100 text-red-600 text-sm px-5 py-3.5 rounded-2xl mb-5">{error}</div>}

            {!info ? (
              <p className="text-gray-400 text-sm">Service request not found.</p>
            ) : info.payment_status === 'paid' ? (
              <div className="text-center py-8">
                <p className="text-emerald-600 font-black mb-2">Already paid</p>
                <Link to="/my-services" className="text-primary-600 text-sm font-bold hover:underline">Back to My Services →</Link>
              </div>
            ) : (
              <div className="space-y-3">
                {METHODS.map(m => (
                  <label key={m.value}
                    className={`flex items-start gap-4 p-5 rounded-2xl border cursor-pointer transition-all ${
                      method === m.value
                        ? 'border-primary-400 bg-primary-50/50 ring-1 ring-primary-200'
                        : 'border-gray-200 hover:border-gray-300'
                    }`}>
                    <input
                      type="radio" name="method" value={m.value}
                      checked={method === m.value}
                      onChange={() => setMethod(m.value)}
                      className="sr-only"
                    />
                    <span className="text-2xl leading-none pt-0.5">{m.icon}</span>
                    <span className="flex-1">
                      <span className="block font-black text-gray-900 text-sm">{m.label}</span>
                      <span className="block text-gray-400 text-xs mt-0.5 leading-relaxed">{m.sub}</span>
                    </span>
                    <span className={`w-4 h-4 rounded-full border-2 shrink-0 mt-1 ${
                      method === m.value ? 'border-primary-500 bg-primary-500' : 'border-gray-300'
                    }`} />
                  </label>
                ))}

                <button onClick={handlePay} disabled={paying}
                  className="w-full bg-gray-900 hover:bg-gray-800 disabled:bg-gray-300 text-white font-black py-4 rounded-2xl transition-colors flex items-center justify-center gap-2 text-sm mt-6">
                  {paying
                    ? <><span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" /> Processing…</>
                    : 'Confirm Payment →'}
                </button>
                <p className="text-gray-300 text-[11px] text-center leading-relaxed">
                  No funds are transferred on this screen. Your selection is recorded and our finance
                  team confirms the transfer before your service is activated.
                </p>
              </div>
            )}
          </div>

          {/* Summary */}
          <div className="bg-gray-900 rounded-[2rem] p-8 text-white sticky top-8">
            <p className="text-white/40 text-[10px] font-black uppercase tracking-[0.2em] mb-5">Order Summary</p>
            {info ? (
              <>
                <p className="font-black text-lg leading-snug mb-1">{info.service_name ?? info.title}</p>
                {info.category_name && <p className="text-white/35 text-xs uppercase tracking-widest font-bold mb-4">{info.category_name}</p>}
                <div className="space-y-2.5 text-sm border-t border-white/10 pt-4">
                  <div className="flex justify-between">
                    <span className="text-white/40">Request</span>
                    <span className="text-white/70 font-semibold">#{info.id}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-white/40">Submitted</span>
                    <span className="text-white/70 font-semibold">{new Date(info.created_at).toLocaleDateString()}</span>
                  </div>
                  <div className="flex justify-between items-center pt-3 border-t border-white/10">
                    <span className="text-white/40">Total</span>
                    <span className="text-2xl font-black text-white">RWF {Number(info.base_price).toLocaleString()}</span>
                  </div>
                </div>
              </>
            ) : (
              <div className="space-y-3">
                {[0, 1, 2].map(i => <div key={i} className="h-6 bg-white/5 rounded-lg animate-pulse" />)}
              </div>
            )}
          </div>

        </div>
      </div>
    </div>
  )
}
