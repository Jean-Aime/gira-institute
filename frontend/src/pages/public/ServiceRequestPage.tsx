import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'
import { fetchServiceList, submitServiceRequest, type ServiceListItem, type ServiceRequestForm } from '@/api/public'

const URGENCY = [
  { value: 'low',    label: 'Low — within a few weeks' },
  { value: 'medium', label: 'Medium — within a week' },
  { value: 'high',   label: 'High — as soon as possible' },
] as const

const PROCESS = [
  ['01', 'Tell us what you need', 'Choose the closest service and describe your goals, scope, and constraints.'],
  ['02', 'We review & scope',     'Our advisory team assesses fit and follows up with clarifying questions.'],
  ['03', 'Proposal & kickoff',    'You receive a scoped proposal with timeline and pricing before any work begins.'],
] as const

export default function ServiceRequestPage() {
  const { user } = useAuth()

  const [services, setServices] = useState<ServiceListItem[]>([])
  const [form, setForm] = useState({
    service_id: '', title: '', description: '', requirements: '',
    urgency: 'medium', budget_range: '', deadline: '',
  })
  const [status, setStatus] = useState<'idle' | 'loading' | 'success' | 'error'>('idle')
  const [errMsg, setErrMsg] = useState('')
  const [requestId, setRequestId] = useState<number | null>(null)

  useEffect(() => { fetchServiceList().then(setServices).catch(() => setServices([])) }, [])

  const set = (k: keyof typeof form) => (
    e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>
  ) => setForm(f => ({ ...f, [k]: e.target.value }))

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setStatus('loading'); setErrMsg('')
    try {
      const res = await submitServiceRequest({
        service_id: Number(form.service_id) || 0,
        title: form.title,
        description: form.description,
        requirements: form.requirements,
        urgency: form.urgency as ServiceRequestForm['urgency'],
        budget_range: form.budget_range,
        deadline: form.deadline,
      })
      setRequestId(res.service_request_id ?? null)
      setStatus('success')
      setForm({ service_id: '', title: '', description: '', requirements: '', urgency: 'medium', budget_range: '', deadline: '' })
    } catch (err) {
      setStatus('error')
      setErrMsg(err instanceof Error ? err.message : 'Failed to submit request')
    }
  }

  const inputCls = 'w-full bg-white border border-gray-200 rounded-2xl px-5 py-3.5 text-sm placeholder-gray-300 focus:outline-none focus:border-gray-400 transition-all'

  return (
    <div className="bg-[#f5f4f0]">
      {/* HERO */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(201,176,114,0.18),_transparent_60%)]" />
        <div className="relative z-10 max-w-7xl mx-auto px-6">
          <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">Advisory Services</p>
          <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
            Request a<br />
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-amber-300 to-amber-500">Service</span>
          </h1>
          <p className="text-white/45 text-lg leading-relaxed max-w-xl">
            Tell us about your challenge and our advisory team will shape a proposal around your objectives.
          </p>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-[1fr_420px] gap-10 items-start">

            {/* FORM */}
            <div className="bg-white rounded-[2rem] p-10 shadow-sm border border-gray-100 order-2 lg:order-1">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">Service request</p>
              <h2 className="text-3xl font-black text-gray-900 mb-8">Describe your project</h2>

              {!user ? (
                <div className="text-center py-14">
                  <div className="w-16 h-16 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-3xl mx-auto mb-5">🔒</div>
                  <h3 className="font-black text-gray-900 text-xl mb-2">Sign in to submit a request</h3>
                  <p className="text-gray-400 text-sm mb-7 max-w-sm mx-auto">
                    Service requests are tied to your account so you can track status and invoices from your dashboard.
                  </p>
                  <div className="flex gap-3 justify-center">
                    <Link to="/login" className="bg-gray-900 text-white font-black px-7 py-3 rounded-2xl text-sm hover:bg-gray-800 transition-colors">Sign In</Link>
                    <Link to="/register" className="border border-gray-200 text-gray-700 font-black px-7 py-3 rounded-2xl text-sm hover:bg-gray-50 transition-colors">Create Account</Link>
                  </div>
                </div>
              ) : status === 'success' ? (
                <div className="text-center py-14">
                  <div className="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-3xl mx-auto mb-5">✓</div>
                  <h3 className="font-black text-gray-900 text-xl mb-2">Request Submitted</h3>
                  <p className="text-gray-400 text-sm mb-7">Our team will review your brief and contact you with next steps.</p>
                  <div className="flex flex-wrap gap-3 justify-center">
                    {requestId !== null && (
                      <Link to={`/service-pay/${requestId}`} className="bg-emerald-600 text-white font-black px-7 py-3 rounded-2xl text-sm hover:bg-emerald-500 transition-colors">
                        Pay Now →
                      </Link>
                    )}
                    <button onClick={() => { setStatus('idle'); setRequestId(null) }} className="bg-gray-900 text-white font-black px-7 py-3 rounded-2xl text-sm hover:bg-gray-800 transition-colors">New Request</button>
                    <Link to="/my-services" className="border border-gray-200 text-gray-700 font-black px-7 py-3 rounded-2xl text-sm hover:bg-gray-50 transition-colors">Track My Requests</Link>
                  </div>
                </div>
              ) : (
                <form onSubmit={handleSubmit} className="space-y-5" noValidate>
                  {status === 'error' && (
                    <div className="bg-red-50 border border-red-100 text-red-600 text-sm px-5 py-3.5 rounded-2xl">{errMsg}</div>
                  )}
                  <div>
                    <label htmlFor="sr-service" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Service</label>
                    <select id="sr-service" required value={form.service_id} onChange={set('service_id')} className={`${inputCls} appearance-none`}>
                      <option value="" disabled>Select the closest service…</option>
                      {services.map(s => (
                        <option key={s.id} value={s.id}>
                          {s.category_name ? `${s.category_name} — ` : ''}{s.subservice_name ?? s.name}
                        </option>
                      ))}
                    </select>
                  </div>
                  <div>
                    <label htmlFor="sr-title" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Request Title</label>
                    <input id="sr-title" type="text" required value={form.title} onChange={set('title')} placeholder="e.g. Feasibility study for a new logistics corridor" className={inputCls} />
                  </div>
                  <div>
                    <label htmlFor="sr-desc" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Description</label>
                    <textarea id="sr-desc" required rows={5} value={form.description} onChange={set('description')} placeholder="What are you trying to achieve? Include context, audience, and desired outcomes…" className={`${inputCls} resize-none`} />
                  </div>
                  <div>
                    <label htmlFor="sr-req" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Requirements <span className="normal-case font-medium text-gray-300">(optional)</span></label>
                    <textarea id="sr-req" rows={3} value={form.requirements} onChange={set('requirements')} placeholder="Deliverables, formats, standards, or constraints we should honor…" className={`${inputCls} resize-none`} />
                  </div>
                  <div className="grid sm:grid-cols-3 gap-4">
                    <div>
                      <label htmlFor="sr-urgency" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Urgency</label>
                      <select id="sr-urgency" value={form.urgency} onChange={set('urgency')} className={`${inputCls} appearance-none`}>
                        {URGENCY.map(u => <option key={u.value} value={u.value}>{u.label}</option>)}
                      </select>
                    </div>
                    <div>
                      <label htmlFor="sr-budget" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Budget Range <span className="normal-case font-medium text-gray-300">(optional)</span></label>
                      <input id="sr-budget" type="text" value={form.budget_range} onChange={set('budget_range')} placeholder="e.g. USD 5,000 – 10,000" className={inputCls} />
                    </div>
                    <div>
                      <label htmlFor="sr-deadline" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Deadline <span className="normal-case font-medium text-gray-300">(optional)</span></label>
                      <input id="sr-deadline" type="date" value={form.deadline} onChange={set('deadline')} className={inputCls} />
                    </div>
                  </div>
                  <button type="submit" disabled={status === 'loading'}
                    className="w-full bg-gray-900 hover:bg-gray-800 disabled:bg-gray-300 text-white font-black py-4 rounded-2xl transition-colors flex items-center justify-center gap-2 text-sm">
                    {status === 'loading'
                      ? <><span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" /> Submitting…</>
                      : 'Submit Request →'}
                  </button>
                </form>
              )}
            </div>

            {/* PROCESS */}
            <div className="order-1 lg:order-2">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-5">How it works</p>
              <div className="space-y-3">
                {PROCESS.map(([n, t, d]) => (
                  <div key={n} className="bg-white rounded-2xl border border-gray-100 p-6 flex gap-5">
                    <span className="font-black text-2xl text-amber-400 leading-none pt-0.5">{n}</span>
                    <div>
                      <h3 className="font-black text-gray-900 text-sm mb-1.5">{t}</h3>
                      <p className="text-gray-400 text-sm leading-relaxed">{d}</p>
                    </div>
                  </div>
                ))}
                <div className="bg-gray-900 rounded-2xl p-6">
                  <p className="text-white/40 text-[10px] font-black uppercase tracking-[0.15em] mb-2">Not sure where to start?</p>
                  <p className="text-white/70 text-sm">
                    Browse the <Link to="/services" className="text-amber-400 hover:text-amber-300 transition-colors">full service catalogue →</Link>
                  </p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </section>
    </div>
  )
}
