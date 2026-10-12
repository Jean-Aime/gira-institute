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

  const [service, setService]   = useState<ServiceDetail | null>(null)
  const [loading, setLoading]   = useState(true)
  const [modal, setModal]       = useState(false)
  const [form, setForm]         = useState<ReqForm>({ requirements:'', urgency:'', deadline:'' })
  const [submitting, setSubmitting] = useState(false)
  const [submitMsg, setSubmitMsg]   = useState('')

  useEffect(() => {
    if (!id) return
    fetchServiceDetail(Number(id))
      .then(d => setService(d.service))
      .catch(() => navigate('/services'))
      .finally(() => setLoading(false))
  }, [id])

  const submit = async () => {
    if (!form.requirements || !form.urgency || !form.deadline) {
      setSubmitMsg('Please fill all required fields.'); return
    }
    setSubmitting(true)
    try {
      const fd = new FormData()
      fd.append('service_id', String(service!.id))
      fd.append('title', `Request for ${service!.subservice_name ?? service!.name}`)
      fd.append('description', service!.description)
      fd.append('requirements', form.requirements)
      fd.append('urgency', form.urgency)
      fd.append('deadline', form.deadline)
      fd.append('budget_range', priceLabel(service!))
      const r = await fetch('/gira-institute/backend/api/submit-request.php', {
        method:'POST', credentials:'include', body: fd
      })
      const d = await r.json()
      if (d.success) {
        setSubmitMsg('Request submitted! Redirecting…')
        setTimeout(() => { if (d.redirect) window.location.href = d.redirect; else setModal(false) }, 1500)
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
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden py-20">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-teal-900/30 via-transparent to-transparent" />
        <div className="relative z-10 max-w-6xl mx-auto px-6">
          <div className="flex items-center gap-2 mb-6">
            <Link to="/services" className="text-white/40 hover:text-white/70 text-sm transition-colors">Services</Link>
            <span className="text-white/20">›</span>
            <Link to={`/services/${service.id}`} className="text-white/40 hover:text-white/70 text-sm transition-colors">{service.category_name}</Link>
            <span className="text-white/20">›</span>
            <span className="text-white/60 text-sm">{service.subservice_name ?? service.name}</span>
          </div>
          <div className="grid lg:grid-cols-[1fr_340px] gap-10 items-start">
            <div>
              <span className="inline-block text-[10px] font-bold uppercase tracking-[0.2em] text-teal-400 bg-teal-400/10 px-3 py-1 rounded-full mb-4">
                {service.category_name}
              </span>
              <h1 className="text-4xl md:text-5xl font-black text-white leading-tight mb-3">
                {service.subservice_name ?? service.name}
              </h1>
              {service.subservice_name && (
                <p className="text-teal-300/60 text-lg mb-4">{service.name} Service</p>
              )}
              <p className="text-white/50 text-base leading-relaxed max-w-2xl">{service.description}</p>
            </div>

            {/* Sidebar card */}
            <div className="bg-white/5 border border-white/10 rounded-2xl p-6 backdrop-blur-sm">
              <p className="text-white/40 text-xs uppercase tracking-wider mb-1">Starting from</p>
              <p className="text-3xl font-black text-white mb-1">{priceLabel(service)}</p>
              {service.pricing_unit && <p className="text-white/30 text-xs mb-5">per {service.pricing_unit}</p>}

              {user ? (
                <button onClick={() => { setModal(true); setSubmitMsg('') }}
                  className="w-full bg-teal-500 hover:bg-teal-400 text-white font-bold py-3.5 rounded-xl transition-colors mb-3">
                  Request This Service
                </button>
              ) : (
                <Link to="/login" className="block w-full text-center bg-teal-500 hover:bg-teal-400 text-white font-bold py-3.5 rounded-xl transition-colors mb-3">
                  Login to Request
                </Link>
              )}
              <Link to="/contact" className="block w-full text-center bg-white/5 hover:bg-white/10 border border-white/10 text-white/70 font-semibold py-3 rounded-xl transition-colors text-sm">
                Get a Custom Quote
              </Link>

              {/* Meta */}
              <div className="mt-5 space-y-3 border-t border-white/10 pt-5">
                {service.duration && (
                  <div className="flex justify-between text-sm">
                    <span className="text-white/40">Duration</span>
                    <span className="text-white font-semibold">{service.duration}</span>
                  </div>
                )}
                {service.delivery_method && (
                  <div className="flex justify-between text-sm">
                    <span className="text-white/40">Delivery</span>
                    <span className="text-white font-semibold capitalize">{service.delivery_method}</span>
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Body */}
      <section className="bg-[#f5f4f0] py-16">
        <div className="max-w-6xl mx-auto px-6">
          <div className="grid lg:grid-cols-[1fr_340px] gap-10">
            <div className="space-y-8">
              {service.detailed_description && (
                <div className="bg-white rounded-2xl p-8 shadow-sm">
                  <h2 className="text-lg font-black text-gray-900 mb-4">Service Description</h2>
                  <p className="text-gray-600 leading-relaxed whitespace-pre-line">{service.detailed_description}</p>
                </div>
              )}

              {features.length > 0 && (
                <div className="bg-white rounded-2xl p-8 shadow-sm">
                  <h2 className="text-lg font-black text-gray-900 mb-5">Key Features</h2>
                  <ul className="space-y-3">
                    {features.map((f, i) => (
                      <li key={i} className="flex items-start gap-3">
                        <span className="w-5 h-5 rounded-full bg-teal-100 text-teal-600 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">✓</span>
                        <span className="text-gray-700 text-sm leading-relaxed">{f}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              )}

              {service.requirements && (
                <div className="bg-white rounded-2xl p-8 shadow-sm">
                  <h2 className="text-lg font-black text-gray-900 mb-4">Requirements</h2>
                  <p className="text-gray-600 leading-relaxed whitespace-pre-line">{service.requirements}</p>
                </div>
              )}

              {service.pricing_notes && (
                <div className="bg-gradient-to-br from-teal-50 to-emerald-50 border border-teal-100 rounded-2xl p-8">
                  <h2 className="text-lg font-black text-gray-900 mb-4">Pricing Information</h2>
                  <p className="text-gray-600 leading-relaxed whitespace-pre-line">{service.pricing_notes}</p>
                </div>
              )}
            </div>

            {/* Sticky sidebar */}
            <div className="space-y-5">
              <div className="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <h3 className="font-black text-gray-900 mb-4">Why Choose This Service?</h3>
                {[
                  ['🎯', 'Expert Delivery', 'Handled by certified professionals with deep domain expertise'],
                  ['⚡', 'Fast Turnaround', 'Efficient processes to meet your deadlines without compromise'],
                  ['🛡', 'Quality Assured', 'Rigorous QA at every stage for exceptional outcomes'],
                ].map(([icon, title, desc]) => (
                  <div key={title as string} className="flex gap-3 mb-4 last:mb-0">
                    <span className="text-xl shrink-0">{icon}</span>
                    <div>
                      <p className="font-bold text-gray-900 text-sm">{title as string}</p>
                      <p className="text-gray-400 text-xs leading-relaxed">{desc as string}</p>
                    </div>
                  </div>
                ))}
              </div>

              <div className="bg-gray-900 rounded-2xl p-6 text-center">
                <p className="text-white font-black mb-2">Ready to start?</p>
                <p className="text-white/40 text-xs mb-4">Get in touch and we'll respond within 24 hours</p>
                <Link to="/contact" className="block w-full text-center bg-teal-500 hover:bg-teal-400 text-white font-bold py-3 rounded-xl transition-colors text-sm">
                  Contact Us
                </Link>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Request Modal */}
      {modal && (
        <div className="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl">
            {/* Modal header */}
            <div className="bg-gradient-to-r from-gray-900 to-teal-900 p-6 rounded-t-2xl relative">
              <h2 className="text-white font-black text-lg">Request Service</h2>
              <p className="text-teal-300/70 text-sm mt-1">{service.subservice_name ?? service.name}</p>
              <button onClick={() => setModal(false)} className="absolute top-4 right-4 text-white/50 hover:text-white text-2xl leading-none">✕</button>
            </div>
            <div className="p-6 space-y-4">
              {submitMsg && (
                <div className={`px-4 py-3 rounded-xl text-sm font-medium ${submitMsg.includes('submitted') ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'}`}>
                  {submitMsg}
                </div>
              )}
              <div>
                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Service</label>
                <input readOnly value={service.subservice_name ?? service.name}
                  className="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-500" />
              </div>
              <div>
                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Price</label>
                <input readOnly value={priceLabel(service)}
                  className="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm font-bold text-teal-700" />
              </div>
              <div>
                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Your Requirements *</label>
                <textarea value={form.requirements} onChange={e => setForm(f=>({...f,requirements:e.target.value}))} rows={4}
                  placeholder="Describe your specific requirements, modifications, or special instructions…"
                  className="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100 resize-none transition-all" />
              </div>
              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Urgency *</label>
                  <select value={form.urgency} onChange={e => setForm(f=>({...f,urgency:e.target.value}))}
                    className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-teal-400 transition-all bg-white">
                    <option value="">Select…</option>
                    <option value="low">Low — No rush</option>
                    <option value="medium">Medium — Standard</option>
                    <option value="high">High — Priority</option>
                    <option value="urgent">Urgent — ASAP</option>
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Deadline *</label>
                  <input type="date" value={form.deadline} onChange={e => setForm(f=>({...f,deadline:e.target.value}))}
                    min={new Date(Date.now()+86400000).toISOString().split('T')[0]}
                    className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-teal-400 transition-all" />
                </div>
              </div>
              <div className="bg-teal-50 border border-teal-100 rounded-xl p-4 text-sm text-teal-800">
                <strong>Payment Required</strong> — You will be redirected to complete payment after submitting.
              </div>
            </div>
            <div className="flex gap-3 p-6 border-t border-gray-100">
              <button onClick={() => setModal(false)} className="flex-1 border border-gray-200 text-gray-600 font-bold py-3 rounded-xl hover:bg-gray-50 transition-colors text-sm">
                Cancel
              </button>
              <button onClick={submit} disabled={submitting}
                className="flex-1 bg-teal-500 hover:bg-teal-400 disabled:opacity-50 text-white font-bold py-3 rounded-xl transition-colors text-sm">
                {submitting ? 'Submitting…' : 'Submit & Pay'}
              </button>
            </div>
          </div>
        </div>
      )}
    </>
  )
}
