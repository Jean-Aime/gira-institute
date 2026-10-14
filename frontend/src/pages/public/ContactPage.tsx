import { useState } from 'react'
import { submitContact } from '@/api/public'

const CONTACT_INFO = [
  { icon: '✉', title: 'Email Us',  value: 'info@gira-institute.com', sub: "We'll respond within 24 hours", href: 'mailto:info@gira-institute.com', color: 'bg-primary-50 text-primary-600'  },
  { icon: '☎', title: 'Call Us',   value: '+250 788 663 754',         sub: 'Monday – Friday, 8AM – 6PM',   href: 'tel:+250788663754',             color: 'bg-emerald-50 text-emerald-600' },
  { icon: '⌖', title: 'Visit Us',  value: 'Kicukiro, Kigali',         sub: 'Near Mount Kigali University', href: null,                            color: 'bg-amber-50 text-amber-600'    },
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

  const inputCls = 'w-full bg-white border border-gray-200 rounded-2xl px-5 py-3.5 text-sm placeholder-gray-300 focus:outline-none focus:border-gray-400 transition-all'

  return (
    <div className="bg-[#f5f4f0]">

      {/* HERO */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_bottom_right,_rgba(99,102,241,0.2),_transparent_60%)]" />
        <div className="relative z-10 max-w-7xl mx-auto px-6">
          <div className="grid lg:grid-cols-[1fr_400px] gap-16 items-end">
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">Reach out</p>
              <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
                Get In<br />
                <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-emerald-400">Touch</span>
              </h1>
              <p className="text-white/45 text-lg leading-relaxed max-w-lg">
                We welcome your inquiries and look forward to collaborating with you on your next project.
              </p>
            </div>
            <div className="space-y-3">
              {CONTACT_INFO.map(c => (
                <div key={c.title} className="bg-white/5 border border-white/8 rounded-2xl px-5 py-4 flex items-center gap-4">
                  <div className="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white/60 shrink-0">{c.icon}</div>
                  <div className="flex-1 min-w-0">
                    <p className="text-white/30 text-[10px] font-bold uppercase tracking-wider">{c.title}</p>
                    {c.href
                      ? <a href={c.href} className="text-white font-bold text-sm hover:text-primary-400 transition-colors">{c.value}</a>
                      : <p className="text-white font-bold text-sm">{c.value}</p>
                    }
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* FORM + MAP */}
      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-2 gap-10 items-start">

            <div className="bg-white rounded-[2rem] p-10 shadow-sm border border-gray-100">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">Send a message</p>
              <h2 className="text-3xl font-black text-gray-900 mb-8">Let's talk</h2>

              {status === 'success' ? (
                <div className="text-center py-14">
                  <div className="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-3xl mx-auto mb-5">✓</div>
                  <h3 className="font-black text-gray-900 text-xl mb-2">Message Sent!</h3>
                  <p className="text-gray-400 text-sm mb-7">Thank you for reaching out. We'll get back to you within 24 hours.</p>
                  <button onClick={() => setStatus('idle')} className="bg-gray-900 text-white font-black px-7 py-3 rounded-2xl text-sm hover:bg-gray-800 transition-colors">
                    Send another
                  </button>
                </div>
              ) : (
                <form onSubmit={handleSubmit} className="space-y-5">
                  {status === 'error' && (
                    <div className="bg-red-50 border border-red-100 text-red-600 text-sm px-5 py-3.5 rounded-2xl">{errMsg}</div>
                  )}
                  <div className="grid sm:grid-cols-2 gap-4">
                    <div>
                      <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Full Name</label>
                      <input type="text" required value={form.name} onChange={set('name')} placeholder="Your full name" className={inputCls} />
                    </div>
                    <div>
                      <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Email Address</label>
                      <input type="email" required value={form.email} onChange={set('email')} placeholder="your@email.com" className={inputCls} />
                    </div>
                  </div>
                  <div>
                    <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Subject</label>
                    <input type="text" required value={form.subject} onChange={set('subject')} placeholder="What is this about?" className={inputCls} />
                  </div>
                  <div>
                    <label className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Message</label>
                    <textarea required rows={5} value={form.message} onChange={set('message')} placeholder="Tell us more about your inquiry…" className={`${inputCls} resize-none`} />
                  </div>
                  <button type="submit" disabled={status === 'loading'}
                    className="w-full bg-gray-900 hover:bg-gray-800 disabled:bg-gray-300 text-white font-black py-4 rounded-2xl transition-colors flex items-center justify-center gap-2 text-sm">
                    {status === 'loading'
                      ? <><span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" /> Sending…</>
                      : 'Send Message →'}
                  </button>
                </form>
              )}
            </div>

            <div className="space-y-5">
              <div className="rounded-[2rem] overflow-hidden h-80 shadow-xl border border-gray-100">
                <iframe
                  src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3987.5403737785!2d30.13263!3d-1.9441!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x19dca425e1a5c5b5%3A0x8b2f8b2f8b2f8b2f!2sMount%20Kigali%20University!5e0!3m2!1sen!2srw!4v1234567890123"
                  width="100%" height="100%" style={{ border: 0 }} allowFullScreen loading="lazy"
                  referrerPolicy="no-referrer-when-downgrade" title="GIRA Institute location"
                />
              </div>
              <div className="grid grid-cols-3 gap-3">
                {CONTACT_INFO.map(c => (
                  <div key={c.title} className="bg-white rounded-2xl p-5 text-center border border-gray-100 shadow-sm">
                    <div className={`w-10 h-10 rounded-xl ${c.color} flex items-center justify-center text-lg mx-auto mb-3`}>{c.icon}</div>
                    <p className="font-black text-gray-900 text-xs mb-1">{c.title}</p>
                    <p className="text-gray-400 text-[10px] leading-tight">{c.sub}</p>
                  </div>
                ))}
              </div>
              <div className="bg-gray-950 rounded-2xl p-6 text-sm text-white/40 space-y-2">
                <div className="flex items-center gap-3"><span className="text-primary-400">⌖</span> Kicukiro District, Kigali, Rwanda</div>
                <div className="flex items-center gap-3"><span className="text-primary-400">🏛</span> Near Mount Kigali University</div>
                <div className="flex items-center gap-3"><span className="text-primary-400">🕐</span> Mon – Fri: 8:00 AM – 6:00 PM</div>
              </div>
            </div>
          </div>
        </div>
      </section>

    </div>
  )
}
