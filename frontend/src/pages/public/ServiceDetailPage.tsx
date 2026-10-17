import { useEffect, useState } from 'react'
import { Link, useParams, useNavigate } from 'react-router-dom'
import { fetchServiceDetail } from '@/api/public'
import type { ServiceDetail } from '@/api/public'
import { useAuth } from '@/contexts/AuthContext'

function priceLabel(s: ServiceDetail) {
  if (s.price_range_min && s.price_range_max && s.price_range_min !== s.price_range_max)
    return `RWF ${Number(s.price_range_min).toLocaleString()} – ${Number(s.price_range_max).toLocaleString()}`
  if (s.base_price > 0) return `RWF ${Number(s.base_price).toLocaleString()}`
  return 'Custom Quote'
}

type ReqForm = { requirements: string; urgency: string; deadline: string }

export default function ServiceDetailPage() {
  const { id }   = useParams<{ id: string }>()
  const navigate = useNavigate()
  const { user } = useAuth()

  const [service,    setService]    = useState<ServiceDetail | null>(null)
  const [loading,    setLoading]    = useState(true)
  const [modal,      setModal]      = useState(false)
  const [form,       setForm]       = useState<ReqForm>({ requirements: '', urgency: '', deadline: '' })
  const [submitting, setSubmitting] = useState(false)
  const [submitMsg,  setSubmitMsg]  = useState('')

  useEffect(() => {
    if (!id) return
    fetchServiceDetail(Number(id))
      .then(d => setService(d.service))
      .catch(() => navigate('/services'))
      .finally(() => setLoading(false))
  }, [id]) // eslint-disable-line

  const submit = async () => {
    if (!form.requirements || !form.urgency || !form.deadline) {
      setSubmitMsg('Please fill all required fields.'); return
    }
    setSubmitting(true)
    try {
      const fd = new FormData()
      fd.append('service_id',   String(service!.id))
      fd.append('title',        `Request for ${service!.subservice_name ?? service!.name}`)
      fd.append('description',  service!.description)
      fd.append('requirements', form.requirements)
      fd.append('urgency',      form.urgency)
      fd.append('deadline',     form.deadline)
      fd.append('budget_range', priceLabel(service!))
      const r = await fetch('/gira-institute/backend/api/submit-request.php', {
        method: 'POST', credentials: 'include', body: fd,
      })
      const d = await r.json()
      if (d.success) {
        setSubmitMsg('Request submitted! Redirecting…')
        setTimeout(() => {
          if (d.redirect) navigate(d.redirect)
          else setModal(false)
        }, 1500)
      } else {
        setSubmitMsg(d.message ?? 'Error submitting request.')
      }
    } finally { setSubmitting(false) }
  }

  if (loading) return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center">
      <div className="w-8 h-8 rounded-full border-2 border-teal-500 border-t-transparent animate-spin" />
    </div>
  )
  if (!service) return null

  const features = service.features ?? []

  return (
    <div className="bg-[#f5f4f0]">

      {/* HERO */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(20,184,166,0.15),_transparent_60%)]" />
        <div className="relative z-10 max-w-7xl mx-auto px-6">
          <nav className="flex items-center gap-2 text-xs text-white/30 mb-8">
            <Link to="/services" className="hover:text-white/60 transition-colors">Services</Link>
            <span>›</span>
            <Link to={`/services/${service.id}`} className="hover:text-white/60 transition-colors">{service.category_name}</Link>
            <span>›</span>
            <span className="text-white/60">{service.subservice_name ?? service.name}</span>
          </nav>
          <div className="grid lg:grid-cols-[1fr_360px] gap-12 items-end">
            <div>
              <span className="inline-block text-[10px] font-black uppercase tracking-[0.2em] text-teal-400 bg-teal-400/10 px-3 py-1.5 rounded-full mb-5">
                {service.category_name}
              </span>
              <h1 className="text-[clamp(2.5rem,6vw,4.5rem)] font-black text-white leading-[0.95] tracking-tight mb-5">
                {service.subservice_name ?? service.name}
              </h1>
              {service.subservice_name && (
                <p className="text-teal-300/50 text-lg mb-4">{service.name} Service</p>
              )}
              <p className="text-white/45 text-lg leading-relaxed max-w-xl">{service.description}</p>
            </div>

            {/* Sidebar card */}
            <div className="bg-white/8 border border-white/10 rounded-[1.5rem] p-7 backdrop-blur-sm">
              <p className="text-white/30 text-[10px] font-black uppercase tracking-wider mb-1">Starting from</p>
              <p className="text-4xl font-black text-white mb-1">{priceLabel(service)}</p>
              {service.pricing_unit && <p className="text-white/25 text-xs mb-6">per {service.pricing_unit}</p>}

              {user ? (
                <button onClick={() => { setModal(true); setSubmitMsg('') }}
                  className="w-full bg-teal-500 hover:bg-teal-400 text-white font-black py-4 rounded-2xl transition-colors mb-3 text-sm">
                  Request This Service
                </button>
              ) : (
                <Link to="/login" className="block w-full text-center bg-teal-500 hover:bg-teal-400 text-white font-black py-4 rounded-2xl transition-colors mb-3 text-sm">
                  Login to Request
                </Link>
              )}
              <Link to="/contact" className="block w-full text-center bg-white/8 hover:bg-white/14 border border-white/12 text-white/70 font-bold py-3 rounded-2xl transition-all text-sm">
                Get a Custom Quote
              </Link>

              {(service.duration || service.delivery_method) && (
                <div className="mt-6 pt-6 border-t border-white/10 space-y-3">
                  {service.duration && (
                    <div className="flex justify-between text-sm">
                      <span className="text-white/30">Duration</span>
                      <span className="text-white font-bold">{service.duration}</span>
                    </div>
                  )}
                  {service.delivery_method && (
                    <div className="flex justify-between text-sm">
                      <span className="text-white/30">Delivery</span>
                      <span className="text-white font-bold capitalize">{service.delivery_method}</span>
                    </div>
                  )}
                </div>
              )}
            </div>
          </div>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* BODY */}
      <section className="py-16 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-[1fr_320px] gap-10">
            <div className="space-y-5">
              {service.detailed_description && (
                <div className="bg-white rounded-3xl p-8 border border-gray-100 shadow-sm">
                  <h2 className="text-xl font-black text-gray-900 mb-5">Service Description</h2>
                  <p className="text-gray-500 leading-relaxed whitespace-pre-line text-sm">{service.detailed_description}</p>
                </div>
              )}

              {features.length > 0 && (
                <div className="bg-white rounded-3xl p-8 border border-gray-100 shadow-sm">
                  <h2 className="text-xl font-black text-gray-900 mb-6">Key Features</h2>
                  <ul className="space-y-3">
                    {features.map((f, i) => (
                      <li key={i} className="flex items-start gap-3">
                        <span className="w-5 h-5 rounded-full bg-teal-100 text-teal-600 flex items-center justify-center text-[10px] font-black shrink-0 mt-0.5">✓</span>
                        <span className="text-gray-600 text-sm leading-relaxed">{f}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              )}

              {service.requirements && (
                <div className="bg-white rounded-3xl p-8 border border-gray-100 shadow-sm">
                  <h2 className="text-xl font-black text-gray-900 mb-5">Requirements</h2>
                  <p className="text-gray-500 leading-relaxed whitespace-pre-line text-sm">{service.requirements}</p>
                </div>
              )}

              {service.pricing_notes && (
                <div className="bg-teal-50 border border-teal-100 rounded-3xl p-8">
                  <h2 className="text-xl font-black text-gray-900 mb-5">Pricing Information</h2>
                  <p className="text-gray-600 leading-relaxed whitespace-pre-line text-sm">{service.pricing_notes}</p>
                </div>
              )}
            </div>

            {/* Sticky sidebar */}
            <div className="space-y-5">
              <div className="bg-white rounded-3xl p-7 border border-gray-100 shadow-sm">
                <h3 className="font-black text-gray-900 mb-5">Why Choose This Service?</h3>
                {[
                  ['◈', 'Expert Delivery',  'Handled by certified professionals with deep domain expertise'],
                  ['◉', 'Fast Turnaround',  'Efficient processes to meet your deadlines without compromise'],
                  ['◎', 'Quality Assured',  'Rigorous QA at every stage for exceptional outcomes'],
                ].map(([icon, title, desc]) => (
                  <div key={title} className="flex gap-4 mb-5 last:mb-0">
                    <span className="text-teal-500 font-black text-lg shrink-0 mt-0.5">{icon}</span>
                    <div>
                      <p className="font-black text-gray-900 text-sm">{title}</p>
                      <p className="text-gray-400 text-xs leading-relaxed mt-0.5">{desc}</p>
                    </div>
                  </div>
                ))}
              </div>

              <div className="relative bg-gray-950 rounded-3xl p-7 text-center overflow-hidden">
                <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_rgba(20,184,166,0.15),_transparent)]" />
                <div className="relative z-10">
                  <p className="text-white font-black mb-2">Ready to start?</p>
                  <p className="text-white/35 text-xs mb-5">We'll respond within 24 hours</p>
                  <Link to="/contact" className="block w-full text-center bg-teal-500 hover:bg-teal-400 text-white font-black py-3 rounded-2xl transition-colors text-sm">
                    Contact Us →
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* REQUEST MODAL */}
      {modal && (
        <div className="fixed inset-0 bg-black/75 z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-[2rem] w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl">
            <div className="relative bg-gray-950 p-8 rounded-t-[2rem] overflow-hidden">
              <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(20,184,166,0.2),_transparent)]" />
              <div className="relative z-10">
                <h2 className="text-white font-black text-xl">Request Service</h2>
                <p className="text-teal-400/60 text-sm mt-1">{service.subservice_name ?? service.name}</p>
              </div>
              <button onClick={() => setModal(false)} className="absolute top-5 right-5 text-white/40 hover:text-white text-2xl leading-none transition-colors">✕</button>
            </div>
            <div className="p-8 space-y-5">
              {submitMsg && (
                <div className={`px-5 py-3.5 rounded-2xl text-sm font-bold ${submitMsg.includes('submitted') ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'}`}>
                  {submitMsg}
                </div>
              )}
              <div>
                <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Service</label>
                <input readOnly value={service.subservice_name ?? service.name}
                  className="w-full bg-gray-50 border border-gray-200 rounded-2xl px-5 py-3 text-sm text-gray-500" />
              </div>
              <div>
                <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Price</label>
                <input readOnly value={priceLabel(service)}
                  className="w-full bg-gray-50 border border-gray-200 rounded-2xl px-5 py-3 text-sm font-black text-teal-700" />
              </div>
              <div>
                <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Your Requirements *</label>
                <textarea value={form.requirements} onChange={e => setForm(f => ({ ...f, requirements: e.target.value }))} rows={4}
                  placeholder="Describe your specific requirements…"
                  className="w-full border border-gray-200 rounded-2xl px-5 py-3 text-sm focus:outline-none focus:border-teal-400 resize-none transition-all" />
              </div>
              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Urgency *</label>
                  <select value={form.urgency} onChange={e => setForm(f => ({ ...f, urgency: e.target.value }))}
                    className="w-full border border-gray-200 rounded-2xl px-5 py-3 text-sm focus:outline-none focus:border-teal-400 transition-all bg-white">
                    <option value="">Select…</option>
                    <option value="low">Low — No rush</option>
                    <option value="medium">Medium — Standard</option>
                    <option value="high">High — Priority</option>
                    <option value="urgent">Urgent — ASAP</option>
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Deadline *</label>
                  <input type="date" value={form.deadline} onChange={e => setForm(f => ({ ...f, deadline: e.target.value }))}
                    min={new Date(Date.now() + 86400000).toISOString().split('T')[0]}
                    className="w-full border border-gray-200 rounded-2xl px-5 py-3 text-sm focus:outline-none focus:border-teal-400 transition-all" />
                </div>
              </div>
              <div className="bg-teal-50 border border-teal-100 rounded-2xl p-4 text-sm text-teal-800">
                <strong>Payment Required</strong> — You will be redirected to complete payment after submitting.
              </div>
            </div>
            <div className="flex gap-3 p-8 pt-0">
              <button onClick={() => setModal(false)} className="flex-1 border border-gray-200 text-gray-600 font-black py-3.5 rounded-2xl hover:bg-gray-50 transition-colors text-sm">
                Cancel
              </button>
              <button onClick={submit} disabled={submitting}
                className="flex-1 bg-teal-500 hover:bg-teal-400 disabled:opacity-50 text-white font-black py-3.5 rounded-2xl transition-colors text-sm">
                {submitting ? 'Submitting…' : 'Submit & Pay'}
              </button>
            </div>
          </div>
        </div>
      )}

    </div>
  )
}
