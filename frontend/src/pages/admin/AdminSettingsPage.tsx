import { useEffect, useState, type FormEvent } from 'react'
import { useAuth } from '@/contexts/AuthContext'
import {
  fetchAdminSettings, updateAdminProfile, changeAdminPassword,
  type SettingsData,
} from '@/api/admin'

function Field({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <div>
      <label className="block text-[10px] font-bold uppercase tracking-widest text-white/30 mb-1.5">{label}</label>
      {children}
    </div>
  )
}

function Input(props: React.InputHTMLAttributes<HTMLInputElement>) {
  return (
    <input
      {...props}
      className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-white/20 focus:outline-none focus:border-orange-500/50"
    />
  )
}

function Flash({ msg, error }: { msg: string; error?: boolean }) {
  if (!msg) return null
  return (
    <div className={`px-4 py-3 rounded-xl text-xs font-bold mb-5 ${
      error
        ? 'bg-red-500/15 border border-red-500/30 text-red-400'
        : 'bg-emerald-500/15 border border-emerald-500/30 text-emerald-400'
    }`}>
      {msg}
    </div>
  )
}

export default function AdminSettingsPage() {
  const { user, setUser } = useAuth()
  const [data, setData]   = useState<SettingsData | null>(null)

  // profile form
  const [name,  setName]  = useState('')
  const [email, setEmail] = useState('')
  const [pFlash, setPFlash] = useState({ msg: '', error: false })
  const [pSaving, setPSaving] = useState(false)

  // password form
  const [cur,  setCur]  = useState('')
  const [nw,   setNw]   = useState('')
  const [conf, setConf] = useState('')
  const [showPw, setShowPw] = useState(false)
  const [wFlash, setWFlash] = useState({ msg: '', error: false })
  const [wSaving, setWSaving] = useState(false)

  function flash(set: typeof setPFlash, msg: string, error = false) {
    set({ msg, error })
    setTimeout(() => set({ msg: '', error: false }), 3000)
  }

  useEffect(() => {
    fetchAdminSettings().then(d => {
      setData(d)
      setName(d.profile.full_name)
      setEmail(d.profile.email)
    })
  }, [])

  async function handleProfile(e: FormEvent) {
    e.preventDefault()
    setPSaving(true)
    try {
      const res = await updateAdminProfile({ full_name: name, email })
      setData(d => d ? { ...d, profile: { ...d.profile, full_name: res.full_name, email: res.email } } : d)
      if (user) setUser({ ...user, full_name: res.full_name, email: res.email })
      flash(setPFlash, 'Profile updated.')
    } catch (err) {
      flash(setPFlash, err instanceof Error ? err.message : 'Failed', true)
    } finally {
      setPSaving(false)
    }
  }

  async function handlePassword(e: FormEvent) {
    e.preventDefault()
    if (nw !== conf) { flash(setWFlash, 'Passwords do not match', true); return }
    if (nw.length < 6) { flash(setWFlash, 'Password must be at least 6 characters', true); return }
    setWSaving(true)
    try {
      await changeAdminPassword(cur, nw)
      setCur(''); setNw(''); setConf('')
      flash(setWFlash, 'Password changed.')
    } catch (err) {
      flash(setWFlash, err instanceof Error ? err.message : 'Failed', true)
    } finally {
      setWSaving(false)
    }
  }

  const s = data?.stats

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">
          Settings<span className="text-orange-400">.</span>
        </h1>
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-[1fr_300px] gap-6">

        {/* ── left column ── */}
        <div className="space-y-6">

          {/* profile */}
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
            <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-5">Profile</p>
            <Flash msg={pFlash.msg} error={pFlash.error} />
            <form onSubmit={handleProfile} className="space-y-4">
              <div className="grid grid-cols-2 gap-4">
                <Field label="Full name">
                  <Input value={name} onChange={e => setName(e.target.value)} required placeholder="Your name" />
                </Field>
                <Field label="Email address">
                  <Input type="email" value={email} onChange={e => setEmail(e.target.value)} required placeholder="you@example.com" />
                </Field>
              </div>
              <button
                type="submit"
                disabled={pSaving}
                className="bg-orange-500 hover:bg-orange-400 disabled:opacity-40 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors"
              >
                {pSaving ? 'Saving…' : 'Update profile'}
              </button>
            </form>
          </div>

          {/* password */}
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
            <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-5">Change password</p>
            <Flash msg={wFlash.msg} error={wFlash.error} />
            <form onSubmit={handlePassword} className="space-y-4">
              <Field label="Current password">
                <div className="relative">
                  <Input
                    type={showPw ? 'text' : 'password'}
                    value={cur} onChange={e => setCur(e.target.value)}
                    required placeholder="••••••••"
                  />
                  <button type="button" onClick={() => setShowPw(v => !v)}
                    className="absolute right-4 top-1/2 -translate-y-1/2 text-white/25 hover:text-white/50 text-[10px] transition-colors">
                    {showPw ? 'hide' : 'show'}
                  </button>
                </div>
              </Field>
              <div className="grid grid-cols-2 gap-4">
                <Field label="New password">
                  <Input type={showPw ? 'text' : 'password'} value={nw} onChange={e => setNw(e.target.value)} required placeholder="min 6 chars" />
                </Field>
                <Field label="Confirm new password">
                  <Input type={showPw ? 'text' : 'password'} value={conf} onChange={e => setConf(e.target.value)} required placeholder="repeat password" />
                </Field>
              </div>
              <button
                type="submit"
                disabled={wSaving}
                className="bg-white/5 hover:bg-white/10 disabled:opacity-40 text-white/70 text-xs font-bold px-5 py-2.5 rounded-xl transition-colors border border-white/10"
              >
                {wSaving ? 'Saving…' : 'Change password'}
              </button>
            </form>
          </div>

          {/* system info */}
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
            <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-5">System information</p>
            {!data ? (
              <div className="space-y-3">{[0,1,2,3].map(i => <div key={i} className="h-8 bg-white/5 rounded-lg animate-pulse" />)}</div>
            ) : (
              <div className="grid grid-cols-2 gap-6">
                <div className="space-y-3">
                  {[
                    ['Platform', 'GIRA E-Learning'],
                    ['PHP version', data.server.php_version],
                    ['Server time', data.server.server_time],
                  ].map(([k, v]) => (
                    <div key={k} className="flex justify-between items-center py-2 border-b border-white/5 last:border-0">
                      <span className="text-white/30 text-xs">{k}</span>
                      <span className="text-white/70 text-xs font-semibold">{v}</span>
                    </div>
                  ))}
                </div>
                <div className="space-y-3">
                  {[
                    ['Students',    s?.total_students ?? '—'],
                    ['Courses',     s?.total_courses ?? '—'],
                    ['Enrollments', s?.total_enrollments ?? '—'],
                    ['Revenue',     `RWF ${Number(s?.total_revenue ?? 0).toLocaleString()}`],
                  ].map(([k, v]) => (
                    <div key={k} className="flex justify-between items-center py-2 border-b border-white/5 last:border-0">
                      <span className="text-white/30 text-xs">{k}</span>
                      <span className="text-white/70 text-xs font-semibold">{v}</span>
                    </div>
                  ))}
                </div>
              </div>
            )}
          </div>
        </div>

        {/* ── right column ── */}
        <div className="space-y-6">

          {/* avatar card */}
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6 text-center">
            <div className="w-16 h-16 rounded-2xl bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-black text-xl mx-auto mb-4 shadow-lg shadow-orange-900/30">
              {(name?.[0] ?? 'A').toUpperCase()}
            </div>
            <p className="text-white/80 font-bold text-sm">{name || '—'}</p>
            <p className="text-white/30 text-xs mt-0.5">{email || '—'}</p>
            {data && (
              <p className="text-white/20 text-[10px] mt-2 uppercase tracking-widest">
                Admin since {new Date(data.profile.created_at).toLocaleDateString('en', { month: 'short', year: 'numeric' })}
              </p>
            )}
          </div>

          {/* quick links */}
          <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
            <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-4">Quick links</p>
            <div className="space-y-1.5">
              {[
                ['/admin',            'Dashboard'],
                ['/admin/courses',    'Courses'],
                ['/admin/students',   'Students'],
                ['/admin/orders',     'Orders'],
                ['/admin/analytics',  'Analytics'],
                ['/admin/categories', 'Categories'],
              ].map(([to, label]) => (
                <a key={to} href={to}
                  className="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-white/5 text-white/40 hover:text-white/70 text-xs font-medium transition-colors">
                  {label} <span className="text-white/20">→</span>
                </a>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
