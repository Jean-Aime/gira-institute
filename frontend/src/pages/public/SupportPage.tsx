import { useState } from 'react'
import { Link } from 'react-router-dom'
import { submitSupport } from '@/api/public'

interface Props { variant: 'student' | 'technical' }

const CONTENT = {
  student: {
    kicker: 'Student Support',
    title: "We're Here\nto Help",
    subtitle: 'Get help with enrollment, progress tracking, certificates, or anything about your learning journey.',
    promise: 'Our support team responds within 24 hours.',
    topics: [
      ['Course Access',   'Trouble opening an enrolled course? Confirm your enrollment is active on your dashboard.'],
      ['Progress Tracking', 'Lesson progress saves automatically — refresh the page if your percentage looks stale.'],
      ['Video Playback',  'A stable connection helps. Switch to a lower quality if a video keeps buffering.'],
      ['Certificates',    'Certificates unlock at 100% course completion and appear under Certificates.'],
    ],
    subjectLabel: 'Subject',
    subjectPlaceholder: 'What do you need help with?',
    messageLabel: 'How can we help?',
    messagePlaceholder: 'Describe your issue so we can route it to the right person…',
  },
  technical: {
    kicker: 'Technical Support',
    title: 'Technical\nTroubles?',
    subtitle: 'Report login problems, playback errors, upload failures, or anything else that is not working as expected.',
    promise: 'Our technical team responds within 4 hours on business days.',
    topics: [
      ['Login & Account',  'Locked out or password issues? Reset from the login page or write to us here.'],
      ['Video & Media',    'Tell us which course and lesson fails, plus your browser and connection type.'],
      ['Uploads',          'Include the file name and size when reporting resource or assignment upload errors.'],
      ['Browser Tips',     'Current Chrome, Edge, or Firefox on desktop gives the most reliable experience.'],
    ],
    subjectLabel: 'Issue type',
    subjectPlaceholder: 'Select the closest category',
    messageLabel: 'Describe the issue',
    messagePlaceholder: 'What happened, where, and what did you expect? Include browser/OS if you can…',
  },
} as const

const ISSUE_TYPES = ['Login / Account', 'Video Playback', 'Upload Failure', 'Payment / Checkout', 'Website Error', 'Other']

export default function SupportPage({ variant }: Props) {
  const c = CONTENT[variant]
  const isTech = variant === 'technical'

  const [form, setForm]     = useState({ name: '', email: '', subject: '', message: '' })
  const [status, setStatus] = useState<'idle' | 'loading' | 'success' | 'error'>('idle')
  const [errMsg, setErrMsg] = useState('')
  const [ticketId, setTicketId] = useState<number | null>(null)

  const set = (k: keyof typeof form) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) =>
    setForm(f => ({ ...f, [k]: e.target.value }))

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setStatus('loading'); setErrMsg('')
    try {
      const res = await submitSupport({ type: variant, ...form })
      setTicketId(res.id)
      setStatus('success')
      setForm({ name: '', email: '', subject: '', message: '' })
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
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,_rgba(16,185,129,0.16),_transparent_60%)]" />
        <div className="relative z-10 max-w-7xl mx-auto px-6">
          <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">{c.kicker}</p>
          <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight mb-8 whitespace-pre-line">
            {c.title}
          </h1>
          <div className="grid lg:grid-cols-[1fr_360px] gap-12 items-end">
            <p className="text-white/45 text-lg leading-relaxed max-w-xl">{c.subtitle}</p>
            <div className="bg-white/5 border border-white/8 rounded-2xl px-5 py-4 flex items-center gap-4">
              <div className="w-10 h-10 rounded-xl bg-emerald-500/15 flex items-center justify-center text-emerald-400 shrink-0">⏱</div>
              <p className="text-white/60 text-sm font-medium">{c.promise}</p>
            </div>
          </div>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* FORM + TOPICS */}
      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-[1fr_420px] gap-10 items-start">

            <div className="bg-white rounded-[2rem] p-10 shadow-sm border border-gray-100 order-2 lg:order-1">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">Submit a request</p>
              <h2 className="text-3xl font-black text-gray-900 mb-8">{isTech ? 'Report an issue' : 'Tell us how we can help'}</h2>

              {status === 'success' ? (
                <div className="text-center py-14">
                  <div className="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-3xl mx-auto mb-5">✓</div>
                  <h3 className="font-black text-gray-900 text-xl mb-2">Request Received</h3>
                  <p className="text-gray-400 text-sm mb-2">
                    {isTech ? 'Our technical team will contact you within 4 hours.' : 'Our support team will get back to you within 24 hours.'}
                  </p>
                  {ticketId && <p className="text-gray-300 text-xs mb-7">Reference #{ticketId}</p>}
                  <button onClick={() => setStatus('idle')} className="bg-gray-900 text-white font-black px-7 py-3 rounded-2xl text-sm hover:bg-gray-800 transition-colors">
                    Submit another
                  </button>
                </div>
              ) : (
                <form onSubmit={handleSubmit} className="space-y-5" noValidate>
                  {status === 'error' && (
                    <div className="bg-red-50 border border-red-100 text-red-600 text-sm px-5 py-3.5 rounded-2xl">{errMsg}</div>
                  )}
                  <div className="grid sm:grid-cols-2 gap-4">
                    <div>
                      <label htmlFor="sp-name" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Full Name</label>
                      <input id="sp-name" type="text" required value={form.name} onChange={set('name')} placeholder="Your full name" className={inputCls} />
                    </div>
                    <div>
                      <label htmlFor="sp-email" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">Email Address</label>
                      <input id="sp-email" type="email" required value={form.email} onChange={set('email')} placeholder="your@email.com" className={inputCls} />
                    </div>
                  </div>
                  <div>
                    <label htmlFor="sp-subject" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">{c.subjectLabel}</label>
                    {isTech ? (
                      <select id="sp-subject" required value={form.subject} onChange={set('subject')} className={`${inputCls} appearance-none`}>
                        <option value="" disabled>{c.subjectPlaceholder}</option>
                        {ISSUE_TYPES.map(t => <option key={t} value={t}>{t}</option>)}
                      </select>
                    ) : (
                      <input id="sp-subject" type="text" required value={form.subject} onChange={set('subject')} placeholder={c.subjectPlaceholder} className={inputCls} />
                    )}
                  </div>
                  <div>
                    <label htmlFor="sp-message" className="block text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-2">{c.messageLabel}</label>
                    <textarea id="sp-message" required rows={6} value={form.message} onChange={set('message')} placeholder={c.messagePlaceholder} className={`${inputCls} resize-none`} />
                  </div>
                  <button type="submit" disabled={status === 'loading'}
                    className="w-full bg-gray-900 hover:bg-gray-800 disabled:bg-gray-300 text-white font-black py-4 rounded-2xl transition-colors flex items-center justify-center gap-2 text-sm">
                    {status === 'loading'
                      ? <><span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" /> Sending…</>
                      : isTech ? 'Send Report →' : 'Submit Request →'}
                  </button>
                </form>
              )}
            </div>

            {/* Known topics */}
            <div className="order-1 lg:order-2">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-5">{isTech ? 'Before you report' : 'Common topics'}</p>
              <div className="space-y-3">
                {c.topics.map(([t, d]) => (
                  <div key={t} className="bg-white rounded-2xl border border-gray-100 p-6">
                    <h3 className="font-black text-gray-900 text-sm mb-1.5">{t}</h3>
                    <p className="text-gray-400 text-sm leading-relaxed">{d}</p>
                  </div>
                ))}
                <div className="bg-gray-900 rounded-2xl p-6">
                  <p className="text-white/40 text-[10px] font-black uppercase tracking-[0.15em] mb-2">Other channels</p>
                  <p className="text-white/70 text-sm">✉ <a href="mailto:tech-support@gira.org" className="hover:text-emerald-400 transition-colors">tech-support@gira.org</a></p>
                  <p className="text-white/70 text-sm mt-1">Prefer self-service? <Link to="/search" className="text-emerald-400 hover:text-emerald-300 transition-colors">Search our help content →</Link></p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </section>
    </div>
  )
}
