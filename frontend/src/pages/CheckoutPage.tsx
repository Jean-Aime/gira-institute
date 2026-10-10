import { useEffect, useState } from 'react'
import { useParams, useNavigate, Link } from 'react-router-dom'
import { fetchCourseDetail } from '@/api/courses'
import { enrollCourse } from '@/api/courses'
import { useAuth } from '@/contexts/AuthContext'
import type { Course } from '@/types/Course'

const BACKEND = '/gira-institute/backend'

const PAYMENT_METHODS = [
  {
    key:   'mobile_money',
    label: 'Mobile Money',
    sub:   'MTN MoMo · Airtel Money',
    icon:  '📱',
    instructions: (amount: number) => ({
      title: 'Pay via MTN Mobile Money',
      steps: [
        `Dial *182*1*1*0788663754*${amount.toLocaleString()}# on your phone`,
        'Enter your Mobile Money PIN to confirm',
        'Copy the transaction ID you receive',
        'Send it to us on WhatsApp to confirm your enrollment',
      ],
      whatsapp: `https://wa.me/250788663754?text=Payment%20Confirmation%0A%0AAmount%3A%20RWF%20${amount.toLocaleString()}%0AMethod%3A%20Mobile%20Money%0ATransaction%20ID%3A%20%5BEnter%20here%5D`,
    }),
  },
  {
    key:   'bank_transfer',
    label: 'Bank Transfer',
    sub:   'Bank of Kigali',
    icon:  '🏦',
    instructions: (amount: number) => ({
      title: 'Pay via Bank Transfer',
      steps: [
        'Transfer to: TUYISENGE THEONESTE',
        'Bank: Bank of Kigali',
        'RWF Account: 1001 8147 7487',
        `Amount: RWF ${amount.toLocaleString()}`,
        'Send your transfer receipt on WhatsApp to confirm',
      ],
      whatsapp: `https://wa.me/250788663754?text=Payment%20Confirmation%0A%0AAmount%3A%20RWF%20${amount.toLocaleString()}%0AMethod%3A%20Bank%20Transfer%0AReference%3A%20%5BEnter%20here%5D`,
    }),
  },
  {
    key:   'credit_card',
    label: 'Credit / Debit Card',
    sub:   'Visa · Mastercard',
    icon:  '💳',
    instructions: (_amount: number) => ({
      title: 'Card Payment',
      steps: [
        'Online card payment is coming soon.',
        'Please use Mobile Money or Bank Transfer for now.',
      ],
      whatsapp: null,
    }),
  },
]

/* ── success screen ─────────────────────────────────────── */
function SuccessScreen({ orderNumber, courseTitle, courseId }: { orderNumber: string; courseTitle: string; courseId: number }) {
  return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center p-6">
      <div className="bg-white rounded-3xl shadow-xl border border-gray-100 p-12 max-w-md w-full text-center">
        <div className="w-20 h-20 rounded-full bg-emerald-50 border-2 border-emerald-200 flex items-center justify-center mx-auto mb-6">
          <span className="text-4xl">✓</span>
        </div>
        <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-emerald-500 mb-2">Enrollment confirmed</p>
        <h1 className="text-2xl font-black text-gray-900 mb-3">{courseTitle}</h1>
        <p className="text-gray-400 text-sm mb-2">Order number</p>
        <p className="font-mono font-bold text-gray-700 text-lg mb-8">{orderNumber}</p>
        <p className="text-gray-400 text-sm mb-8 leading-relaxed">
          Your enrollment is pending payment confirmation. Send your payment proof on WhatsApp and we'll activate your access within minutes.
        </p>
        <div className="flex flex-col gap-3">
          <Link
            to={`/learn/${courseId}`}
            className="block bg-gray-900 hover:bg-gray-800 text-white font-bold py-3.5 rounded-xl text-sm transition-colors text-center"
          >
            Go to course
          </Link>
          <Link to="/my-courses" className="block bg-gray-50 hover:bg-gray-100 text-gray-700 font-semibold py-3.5 rounded-xl text-sm transition-colors">
            My courses
          </Link>
        </div>
      </div>
    </div>
  )
}

/* ── main page ──────────────────────────────────────────── */
export default function CheckoutPage() {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const { user, loading: authLoading } = useAuth()

  const [course,    setCourse]    = useState<Course | null>(null)
  const [method,    setMethod]    = useState('')
  const [step,      setStep]      = useState<'select' | 'instructions' | 'done'>('select')
  const [loading,   setLoading]   = useState(true)
  const [submitting,setSubmitting]= useState(false)
  const [error,     setError]     = useState('')
  const [orderNum,  setOrderNum]  = useState('')

  useEffect(() => { if (!authLoading && !user) navigate('/login') }, [user, authLoading, navigate])

  useEffect(() => {
    if (!id) return
    fetchCourseDetail(Number(id))
      .then(d => {
        if (d.is_enrolled) navigate(`/courses/${id}`)
        setCourse(d.course)
      })
      .catch(() => setError('Course not found'))
      .finally(() => setLoading(false))
  }, [id, navigate])

  const selectedMethod = PAYMENT_METHODS.find(m => m.key === method)

  const handleConfirm = async () => {
    if (!course || !method) return
    setSubmitting(true)
    setError('')
    try {
      const res = await enrollCourse(course.id, method)
      setOrderNum(res.order_number ?? '')
      setStep('done')
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Enrollment failed')
    } finally {
      setSubmitting(false)
    }
  }

  if (authLoading || loading) return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center">
      <div className="w-8 h-8 border-2 border-gray-200 border-t-gray-600 rounded-full animate-spin" />
    </div>
  )

  if (step === 'done' && course) return (
    <SuccessScreen orderNumber={orderNum} courseTitle={course.title} courseId={course.id} />
  )

  if (!course) return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center">
      <p className="text-gray-400">{error || 'Course not found'}</p>
    </div>
  )

  const img = course.image_url ? `${BACKEND}/${course.image_url.replace(/^\//, '')}` : null
  const instructions = selectedMethod?.instructions(course.price)

  return (
    <div className="min-h-screen bg-[#f5f4f0]">
      {/* nav */}
      <nav className="bg-gray-950 border-b border-white/5 h-14 flex items-center px-6">
        <div className="max-w-6xl mx-auto w-full flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-xs">G</div>
            <span className="text-white font-bold text-sm tracking-wide">GIRA</span>
          </div>
          <Link to={`/courses/${course.id}`} className="text-white/40 hover:text-white/70 text-xs transition-colors">
            ← Back to course
          </Link>
        </div>
      </nav>

      <div className="max-w-6xl mx-auto px-6 py-12 grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-10 items-start">

        {/* ── LEFT ─────────────────────────────────────── */}
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400 mb-2">Enrollment</p>
          <h1 className="text-3xl font-black text-gray-900 tracking-tight mb-8">
            Complete your enrollment<span className="text-primary-500">.</span>
          </h1>

          {error && (
            <div className="flex items-start gap-3 bg-red-50 border border-red-100 text-red-600 rounded-2xl px-4 py-3.5 mb-6 text-sm">
              <span className="shrink-0 mt-0.5">⚠</span>{error}
            </div>
          )}

          {/* step indicator */}
          <div className="flex items-center gap-3 mb-8">
            {['Payment method', 'Instructions', 'Confirm'].map((s, i) => {
              const stepIdx = step === 'select' ? 0 : step === 'instructions' ? 1 : 2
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

          {/* STEP 1 — method selection */}
          {step === 'select' && (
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

              <button
                onClick={() => method && setStep('instructions')}
                disabled={!method}
                className="w-full mt-4 bg-gray-900 hover:bg-gray-800 disabled:bg-gray-200 disabled:cursor-not-allowed text-white font-bold py-4 rounded-2xl text-sm transition-all shadow-sm"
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
                  disabled={submitting || method === 'credit_card'}
                  className="flex-[2] bg-gray-900 hover:bg-gray-800 disabled:bg-gray-200 disabled:cursor-not-allowed text-white font-bold py-3.5 rounded-xl text-sm transition-all"
                >
                  {submitting ? (
                    <span className="flex items-center justify-center gap-2">
                      <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
                      Processing…
                    </span>
                  ) : 'I have paid — confirm enrollment'}
                </button>
              </div>
            </div>
          )}
        </div>

        {/* ── RIGHT — order summary ─────────────────────── */}
        <div className="lg:sticky lg:top-8">
          <div className="bg-white rounded-3xl border border-gray-100 shadow-xl overflow-hidden">
            {img && <img src={img} alt={course.title} className="w-full h-44 object-cover" />}
            <div className="p-7">
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">
                {course.category_name ?? 'Course'}
              </p>
              <h3 className="font-black text-gray-900 text-base leading-snug mb-5">{course.title}</h3>

              <div className="space-y-0 divide-y divide-gray-50 mb-6">
                {[
                  course.duration     && ['⏱', 'Duration',  course.duration],
                  course.course_level && ['◉', 'Level',     course.course_level],
                  course.delivery_mode&& ['◎', 'Delivery',  course.delivery_mode],
                ].filter((x): x is [string,string,string] => Boolean(x)).map(([icon, label, val]) => (
                  <div key={label} className="flex justify-between py-2.5 text-sm">
                    <span className="text-gray-400 flex items-center gap-2"><span>{icon}</span>{label}</span>
                    <span className="font-semibold text-gray-700 capitalize">{val}</span>
                  </div>
                ))}
              </div>

              <div className="border-t border-gray-100 pt-5">
                <div className="flex items-end justify-between mb-1">
                  <span className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400">Total</span>
                  <span className="text-3xl font-black text-gray-900">
                    RWF {course.price.toLocaleString()}
                  </span>
                </div>
                <p className="text-xs text-gray-300 text-right">One-time payment · Lifetime access</p>
              </div>

              <div className="mt-6 bg-gray-50 rounded-2xl p-4 space-y-2">
                {['Lifetime course access', 'Certificate of completion', '30-day money-back guarantee'].map(b => (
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
