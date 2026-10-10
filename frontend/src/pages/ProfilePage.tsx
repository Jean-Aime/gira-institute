import { useEffect, useState, type FormEvent } from 'react'
import { useAuth } from '@/contexts/AuthContext'
import { fetchProfile, updateProfile, changePassword } from '@/api/student'
import type { ProfileData, ProfileUser } from '@/api/student'

/* ── helpers ────────────────────────────────────────────── */
function initials(name: string) {
  return name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase()
}

function Field({
  label, value, onChange, type = 'text', placeholder = '', textarea = false,
}: {
  label: string; value: string; onChange: (v: string) => void
  type?: string; placeholder?: string; textarea?: boolean
}) {
  const cls = 'w-full bg-[#f5f4f0] border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-900 placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-200 focus:border-primary-400 transition-all'
  return (
    <div>
      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">{label}</label>
      {textarea
        ? <textarea value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} rows={3} className={cls} />
        : <input type={type} value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} className={cls} />
      }
    </div>
  )
}

function StatPill({ value, label }: { value: string | number; label: string }) {
  return (
    <div className="text-center px-5 py-4 border-r border-white/10 last:border-0">
      <p className="text-white font-black text-2xl leading-none mb-1">{value}</p>
      <p className="text-white/40 text-[10px] uppercase tracking-widest">{label}</p>
    </div>
  )
}

/* ── page ───────────────────────────────────────────────── */
export default function ProfilePage() {
  const { user: authUser, setUser } = useAuth()

  const [data,    setData]    = useState<ProfileData | null>(null)
  const [tab,     setTab]     = useState<'info' | 'password' | 'activity'>('info')
  const [saving,  setSaving]  = useState(false)
  const [msg,     setMsg]     = useState<{ type: 'ok' | 'err'; text: string } | null>(null)

  // profile form state
  const [form, setForm] = useState<Partial<ProfileUser>>({})

  // password form state
  const [pw, setPw] = useState({ current: '', next: '', confirm: '' })
  const [showPw, setShowPw] = useState(false)

  useEffect(() => {
    if (!authUser) return
    fetchProfile().then(d => {
      setData(d)
      setForm({
        full_name: d.user.full_name,
        email:     d.user.email,
        phone:     d.user.phone    ?? '',
        address:   d.user.address  ?? '',
        bio:       d.user.bio      ?? '',
      })
    }).catch(() => {})
  }, [authUser])

  const flash = (type: 'ok' | 'err', text: string) => {
    setMsg({ type, text })
    setTimeout(() => setMsg(null), 4000)
  }

  const handleProfileSave = async (e: FormEvent) => {
    e.preventDefault()
    setSaving(true)
    try {
      const res = await updateProfile(form)
      if (res.full_name && authUser) setUser({ ...authUser, full_name: res.full_name })
      flash('ok', 'Profile updated successfully')
    } catch (err) {
      flash('err', err instanceof Error ? err.message : 'Update failed')
    } finally {
      setSaving(false)
    }
  }

  const handlePasswordSave = async (e: FormEvent) => {
    e.preventDefault()
    setSaving(true)
    try {
      await changePassword(pw.current, pw.next, pw.confirm)
      setPw({ current: '', next: '', confirm: '' })
      flash('ok', 'Password changed successfully')
    } catch (err) {
      flash('err', err instanceof Error ? err.message : 'Password change failed')
    } finally {
      setSaving(false)
    }
  }

  if (!authUser) return null

  const u = data?.user
  const s = data?.stats

  return (
    <>
      <div className="px-10 pt-9 pb-0">
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">Account</p>
          <h1 className="text-3xl font-black text-gray-900 tracking-tight">
            Profile<span className="text-primary-500">.</span>
          </h1>
        </div>

        {/* hero card */}
        <div className="mx-10 mt-6 rounded-3xl bg-gray-900 overflow-hidden relative">
          <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_bottom_left,_var(--tw-gradient-stops))] from-primary-900/50 via-indigo-950/30 to-transparent" />
          <div className="relative z-10 px-10 py-8 flex flex-col sm:flex-row items-start sm:items-center gap-6">
            {/* avatar */}
            <div className="relative shrink-0">
              <div className="w-20 h-20 rounded-2xl bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white text-2xl font-black shadow-xl shadow-primary-900/40">
                {u ? initials(u.full_name) : '…'}
              </div>
              <div className="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-emerald-400 border-2 border-gray-900" />
            </div>

            {/* name + meta */}
            <div className="flex-1">
              <p className="text-white font-black text-2xl leading-tight">{u?.full_name ?? authUser.full_name}</p>
              <p className="text-white/40 text-sm mt-0.5">{u?.email ?? authUser.email}</p>
              {u?.created_at && (
                <p className="text-white/25 text-[10px] uppercase tracking-widest mt-2">
                  Member since {new Date(u.created_at).toLocaleDateString('en-US', { month: 'long', year: 'numeric' })}
                </p>
              )}
            </div>

            {/* stat pills */}
            <div className="flex bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
              <StatPill value={s?.total_courses ?? 0}    label="Courses"      />
              <StatPill value={s?.certificates ?? 0}     label="Certs"        />
              <StatPill value={`${s?.avg_progress ?? 0}%`} label="Progress"   />
              <StatPill value={`RWF ${(s?.total_spent ?? 0).toLocaleString()}`} label="Invested" />
            </div>
          </div>
        </div>

        {/* flash message */}
        {msg && (
          <div className={`mx-10 mt-5 flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium ${
            msg.type === 'ok'
              ? 'bg-emerald-50 border border-emerald-100 text-emerald-700'
              : 'bg-red-50 border border-red-100 text-red-600'
          }`}>
            <span>{msg.type === 'ok' ? '✓' : '⚠'}</span>
            {msg.text}
          </div>
        )}

        {/* tab bar */}
        <div className="mx-10 mt-7 flex bg-white border border-gray-100 rounded-xl p-1 shadow-sm gap-1 w-fit">
          {([
            ['info',     'Personal info'],
            ['password', 'Password'],
            ['activity', 'Activity'],
          ] as [typeof tab, string][]).map(([key, label]) => (
            <button
              key={key}
              onClick={() => setTab(key)}
              className={`px-5 py-2 rounded-lg text-xs font-bold transition-all ${
                tab === key ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-400 hover:text-gray-700'
              }`}
            >
              {label}
            </button>
          ))}
        </div>

        {/* tab content */}
        <div className="mx-10 mt-5 mb-14">

          {/* ── INFO TAB ─────────────────────────────────── */}
          {tab === 'info' && (
            <div className="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-5">
              <form onSubmit={handleProfileSave} className="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm space-y-5">
                <div>
                  <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-5">Personal information</p>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <Field label="Full name"  value={form.full_name ?? ''} onChange={v => setForm(f => ({ ...f, full_name: v }))} />
                    <Field label="Email"      value={form.email     ?? ''} onChange={v => setForm(f => ({ ...f, email: v }))}     type="email" />
                    <Field label="Phone"      value={form.phone     ?? ''} onChange={v => setForm(f => ({ ...f, phone: v }))}     placeholder="+250 7XX XXX XXX" />
                    <Field label="Address"    value={form.address   ?? ''} onChange={v => setForm(f => ({ ...f, address: v }))}   placeholder="City, Country" />
                  </div>
                  <div className="mt-4">
                    <Field label="About me" value={form.bio ?? ''} onChange={v => setForm(f => ({ ...f, bio: v }))} placeholder="Tell us about yourself…" textarea />
                  </div>
                </div>

                <div className="flex items-center gap-3 pt-4 border-t border-gray-50">
                  <button
                    type="submit"
                    disabled={saving}
                    className="bg-gray-900 hover:bg-gray-800 disabled:bg-gray-200 text-white font-bold px-6 py-3 rounded-xl text-sm transition-all"
                  >
                    {saving ? (
                      <span className="flex items-center gap-2">
                        <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
                        Saving…
                      </span>
                    ) : 'Save changes'}
                  </button>
                  <button
                    type="button"
                    onClick={() => u && setForm({ full_name: u.full_name, email: u.email, phone: u.phone ?? '', address: u.address ?? '', bio: u.bio ?? '' })}
                    className="text-gray-400 hover:text-gray-700 text-sm font-medium transition-colors"
                  >
                    Reset
                  </button>
                </div>
              </form>

              {/* analytics sidebar */}
              <div className="space-y-4">
                <div className="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                  <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-5">Learning analytics</p>
                  <div className="space-y-4">
                    {[
                      ['Total courses',  s?.total_courses ?? 0,    `${s?.active_courses ?? 0} active`],
                      ['Completed',      s?.completed_courses ?? 0, 'courses finished'],
                      ['Avg progress',   `${s?.avg_progress ?? 0}%`, 'across all courses'],
                      ['Certificates',   s?.certificates ?? 0,      'earned'],
                      ['Total invested', `RWF ${(s?.total_spent ?? 0).toLocaleString()}`, 'in education'],
                    ].map(([label, val, sub]) => (
                      <div key={String(label)} className="flex items-center justify-between py-3 border-b border-gray-50 last:border-0">
                        <div>
                          <p className="text-sm font-semibold text-gray-700">{label}</p>
                          <p className="text-[10px] text-gray-300 mt-0.5">{sub}</p>
                        </div>
                        <p className="text-lg font-black text-gray-900">{val}</p>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* ── PASSWORD TAB ─────────────────────────────── */}
          {tab === 'password' && (
            <div className="max-w-md">
              <form onSubmit={handlePasswordSave} className="bg-white rounded-3xl border border-gray-100 p-8 shadow-sm space-y-5">
                <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">Change password</p>

                <div className="space-y-4">
                  {([
                    ['Current password', 'current', 'Enter current password'],
                    ['New password',     'next',    'Min. 6 characters'],
                    ['Confirm new',      'confirm', 'Repeat new password'],
                  ] as [string, keyof typeof pw, string][]).map(([label, key, ph]) => (
                    <div key={key}>
                      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">{label}</label>
                      <div className="relative">
                        <input
                          type={showPw ? 'text' : 'password'}
                          value={pw[key]}
                          onChange={e => setPw(p => ({ ...p, [key]: e.target.value }))}
                          placeholder={ph}
                          required
                          className="w-full bg-[#f5f4f0] border border-gray-200 rounded-xl px-4 py-3 pr-12 text-sm text-gray-900 placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-200 focus:border-primary-400 transition-all"
                        />
                        {key === 'current' && (
                          <button type="button" onClick={() => setShowPw(s => !s)}
                            className="absolute right-4 top-1/2 -translate-y-1/2 text-[10px] text-gray-300 hover:text-gray-600 transition-colors">
                            {showPw ? 'hide' : 'show'}
                          </button>
                        )}
                        {key === 'confirm' && pw.confirm.length > 0 && (
                          <span className={`absolute right-4 top-1/2 -translate-y-1/2 text-sm ${pw.next === pw.confirm ? 'text-emerald-500' : 'text-red-400'}`}>
                            {pw.next === pw.confirm ? '✓' : '✗'}
                          </span>
                        )}
                      </div>
                    </div>
                  ))}
                </div>

                <div className="bg-gray-50 rounded-2xl p-4 text-xs text-gray-400 space-y-1">
                  {['At least 6 characters', 'Mix of letters and numbers recommended', 'Avoid using your name or email'].map(t => (
                    <p key={t} className="flex items-center gap-2"><span className="text-gray-300">·</span>{t}</p>
                  ))}
                </div>

                <button
                  type="submit"
                  disabled={saving}
                  className="w-full bg-gray-900 hover:bg-gray-800 disabled:bg-gray-200 text-white font-bold py-3.5 rounded-xl text-sm transition-all"
                >
                  {saving ? (
                    <span className="flex items-center justify-center gap-2">
                      <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
                      Updating…
                    </span>
                  ) : 'Update password'}
                </button>
              </form>
            </div>
          )}

          {/* ── ACTIVITY TAB ─────────────────────────────── */}
          {tab === 'activity' && (
            <div className="max-w-2xl">
              <div className="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div className="px-8 py-6 border-b border-gray-50">
                  <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400">Recent activity</p>
                </div>
                {!data || data.activity.length === 0 ? (
                  <div className="px-8 py-14 text-center">
                    <p className="text-3xl mb-3">📋</p>
                    <p className="text-gray-400 text-sm">No activity yet</p>
                  </div>
                ) : (
                  <div className="divide-y divide-gray-50">
                    {data.activity.map((a, i) => (
                      <div key={i} className="flex items-center gap-4 px-8 py-4 hover:bg-gray-50 transition-colors">
                        <div className={`w-9 h-9 rounded-xl flex items-center justify-center text-sm shrink-0 ${
                          a.type === 'course' ? 'bg-primary-50 text-primary-600' : 'bg-amber-50 text-amber-600'
                        }`}>
                          {a.type === 'course' ? '◈' : '◉'}
                        </div>
                        <div className="flex-1 min-w-0">
                          <p className="text-sm font-semibold text-gray-800 truncate">
                            {a.type === 'course' ? 'Accessed' : 'Ordered'}: {a.item}
                          </p>
                          <p className="text-[10px] text-gray-300 mt-0.5">
                            {new Date(a.at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })}
                          </p>
                        </div>
                        <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${
                          a.type === 'course' ? 'bg-primary-50 text-primary-600' : 'bg-amber-50 text-amber-600'
                        }`}>
                          {a.type}
                        </span>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            </div>
          )}
        </div>
    </>
  )
}
