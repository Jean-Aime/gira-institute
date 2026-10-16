import { useState } from 'react'
import { submitContact } from '@/api/public'

const CONTACT_INFO = [
  { icon: '✉', title: 'Email Us',  value: 'info@gira-institute.com', sub: "We'll respond within 24 hours", href: 'mailto:info@gira-institute.com', color: 'bg-primary-50 text-primary-600'  },
  { icon: '☎', title: 'Call Us',   value: '+250 788 663 754',         sub: 'Monday – Friday, 8AM – 6PM',   href: 'tel:+250788663754',             color: 'bg-emerald-50 text-emerald-600' },
  { icon: '⌖', title: 'Visit Us',  value: 'Kicukiro, Kigali',         sub: 'Near Mount Kigali University', href: null,                            color: 'bg-amber-50 text-amber-600'    },
]

function InfoCard({ info }: { info: typeof CONTACT_INFO[number] }) {
  return (
    <div className="bg-white rounded-[1.5rem] p-6 shadow-sm border border-gray-100">
      <div className={`w-10 h-10 rounded-xl ${info.color} flex items-center justify-center mb-4`}>
        <span className="text-lg">{info.icon}</span>
      </div>
      <h3 className="font-black text-gray-900 text-sm mb-1">{info.title}</h3>
      {info.href
        ? <a href={info.href} className="text-gray-700 font-bold text-sm hover:text-primary-600 transition-colors">{info.value}</a>
        : <p className="text-gray-700 font-bold text-sm">{info.value}</p>
      }
      <p className="text-gray-400 text-xs mt-1">{info.sub}</p>
    </div>
  )
}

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
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(99,102,241,0.2),_transparent_70%)]" />
        <div className="relative z-10 max-w-4xl mx-auto px-6 text-center">
          <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">Get in touch</p>
          <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
            Contact Us Today
          </h1>
          <p className="text-white/45 text-lg">Reach out for inquiries, partnerships, or support. Our team typically responds within 24 hours.</p>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      <section className="py-16 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-2 gap-12 items-start">
            <div className="bg-white rounded-[2rem] p-10 shadow-sm border border-gray-100">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">Send a message</p>
              <h2 className="text-3xl font-black text-gray-900 mb-8">Let&apos;s talk</h2>

              {status === 'success' ? (
                <div className="text-center py-14">
                  <div className="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-3xl mx-auto mb-5">✓</div>
                  <h3 className="font-black text-gray-900 text-xl mb-2">Message Sent!</h3>
                  <p className="text-gray-400 text-sm mb-7">Thank you for reaching out. We&apos;ll get back to you within 24 hours.</p>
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

            <div className="space-y-6">
              <div className="w-full aspect-[4/3]">
                <iframe
                  title="GIRA contact map"
                  src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3988.5!2d30.07!3d-1.93!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMzDCsDEyJzE4LjMiTiAzMcKwMDAnMTIuMyJX!5e1!3m2!1sen!2sus!4v1699999999999"
                  className="w-full h-full rounded-[2rem] border-0 shadow-sm"
                  allowFullScreen
                  loading="lazy"
                />
              </div>
              <div className="grid grid-cols-2 gap-4">
                {CONTACT_INFO.map(c => <InfoCard key={c.title} info={c} />)}
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  )
}
