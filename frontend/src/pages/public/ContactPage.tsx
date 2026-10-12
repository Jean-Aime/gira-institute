import { useState } from 'react'
import { submitContact } from '@/api/public'

const CONTACT_INFO = [
  { icon: '✉', title: 'Email Us',  value: 'info@gira-institute.com', sub: "We'll respond within 24 hours",           href: 'mailto:info@gira-institute.com' },
  { icon: '☎', title: 'Call Us',   value: '+250 788 663 754',         sub: 'Monday – Friday, 8AM – 6PM',             href: 'tel:+250788663754'              },
  { icon: '⌖', title: 'Visit Us',  value: 'Kicukiro District',        sub: 'Kigali, Rwanda — Near Mount Kigali Univ', href: null                            },
]

export default function ContactPage() {
  const [form, setForm]     = useState({ name: '', email: '', subject: '', message: '' })
  const [status, setStatus] = useState<'idle' | 'loading' | 'success' | 'error'>('idle')
  const [errMsg, setErrMsg] = useState('')

  const set = (k: keyof typeof form) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) =>
    setForm(f => ({ ...f, [k]: e.target.value }))

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setStatus('loading'); setErrMsg('')
    try {
      await submitContact(form)
      setStatus('success')
      setForm({ name: '', email: '', subject: '', message: '' })
    } catch (err: unknown) {
      setStatus('error')
      setErrMsg(err instanceof Error ? err.message : 'Failed to send message')
    }
  }

  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden py-20">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-indigo-900/50 to-transparent" />
        <div className="relative z-10 max-w-4xl mx-auto px-6 text-center">
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30 mb-4">Reach out</p>
          <h1 className="text-5xl font-black text-white mb-4">
            Get In <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-emerald-400">Touch</span>
          </h1>
          <p className="text-white/50 text-lg">We welcome your inquiries and look forward to collaborating with you</p>
        </div>
      </section>

      {/* Contact info cards */}
      <section className="bg-[#f5f4f0] py-14">
        <div className="max-w-7xl mx-auto px-6">
          <div className="grid sm:grid-cols-3 gap-5">
            {CONTACT_INFO.map(c => (
              <div key={c.title} className="bg-white rounded-3xl p-7 text-center border border-gray-100 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-200">
                <div className="w-14 h-14 rounded-2xl bg-gray-900 text-white flex items-center justify-center text-xl mx-auto mb-4">{c.icon}</div>
                <h3 className="font-black text-gray-900 text-sm mb-2">{c.title}</h3>
                {c.href
                  ? <a href={c.href} className="text-primary-600 font-bold text-sm hover:text-primary-700 transition-colors">{c.value}</a>
                  : <p className="text-primary-600 font-bold text-sm">{c.value}</p>
                }
                <p className="text-gray-400 text-xs mt-1">{c.sub}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Form + Map */}
      <section className="bg-white py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="text-center mb-10">
            <h2 className="text-2xl font-black text-gray-900 mb-2">Send Us a Message</h2>
            <p className="text-gray-400 text-sm">Fill in the form below and we'll get back to you shortly</p>
          </div>
          <div className="grid lg:grid-cols-2 gap-10 items-start">

            {/* Form */}
            <div className="bg-[#f5f4f0] rounded-3xl p-8">
              {status === 'success' ? (
                <div className="text-center py-10">
                  <div className="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-3xl mx-auto mb-4">✓</div>
                  <h3 className="font-black text-gray-900 text-lg mb-2">Message Sent!</h3>
                  <p className="text-gray-400 text-sm mb-6">Thank you for reaching out. We'll get back to you within 24 hours.</p>
                  <button onClick={() => setStatus('idle')} className="bg-gray-900 text-white font-bold px-6 py-2.5 rounded-xl text-sm hover:bg-gray-800 transition-colors">
                    Send another
                  </button>
                </div>
              ) : (
                <form onSubmit={handleSubmit} className="space-y-5">
                  {status === 'error' && (
                    <div className="bg-red-50 border border-red-100 text-red-600 text-sm px-4 py-3 rounded-xl">{errMsg}</div>
                  )}
                  <div className="grid sm:grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-bold text-gray-700 mb-1.5">Full Name</label>
                      <input type="text" required value={form.name} onChange={set('name')} placeholder="Your full name"
                        className="w-full bg-white border border-gray-200 rounded-xl px-4 py-3 text-sm placeholder-gray-300 focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all" />
                    </div>
                    <div>
                      <label className="block text-xs font-bold text-gray-700 mb-1.5">Email Address</label>
                      <input type="email" required value={form.email} onChange={set('email')} placeholder="your@email.com"
                        className="w-full bg-white border border-gray-200 rounded-xl px-4 py-3 text-sm placeholder-gray-300 focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all" />
                    </div>
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-gray-700 mb-1.5">Subject</label>
                    <input type="text" required value={form.subject} onChange={set('subject')} placeholder="What is this about?"
                      className="w-full bg-white border border-gray-200 rounded-xl px-4 py-3 text-sm placeholder-gray-300 focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all" />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-gray-700 mb-1.5">Message</label>
                    <textarea required rows={5} value={form.message} onChange={set('message')} placeholder="Tell us more about your inquiry..."
                      className="w-full bg-white border border-gray-200 rounded-xl px-4 py-3 text-sm placeholder-gray-300 focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all resize-none" />
                  </div>
                  <button type="submit" disabled={status === 'loading'}
                    className="w-full bg-gray-900 hover:bg-gray-800 disabled:bg-gray-400 text-white font-bold py-3.5 rounded-xl transition-colors flex items-center justify-center gap-2">
                    {status === 'loading'
                      ? <><span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" /> Sending…</>
                      : '→ Send Message'}
                  </button>
                </form>
              )}
            </div>

            {/* Map + info */}
            <div className="space-y-5">
              <div className="rounded-3xl overflow-hidden h-72 shadow-lg">
                <iframe
                  src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3987.5403737785!2d30.13263!3d-1.9441!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x19dca425e1a5c5b5%3A0x8b2f8b2f8b2f8b2f!2sMount%20Kigali%20University!5e0!3m2!1sen!2srw!4v1234567890123"
                  width="100%" height="100%" style={{ border: 0 }} allowFullScreen loading="lazy"
                  referrerPolicy="no-referrer-when-downgrade" title="GIRA Institute location"
                />
              </div>
              <div className="bg-[#f5f4f0] rounded-2xl p-5 space-y-3 text-sm text-gray-600">
                <div className="flex items-center gap-3"><span className="text-primary-500">⌖</span> Kicukiro District, Kigali, Rwanda</div>
                <div className="flex items-center gap-3"><span className="text-primary-500">🏛</span> Near Mount Kigali University</div>
                <div className="flex items-center gap-3"><span className="text-primary-500">🕐</span> Mon – Fri: 8:00 AM – 6:00 PM</div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  )
}
