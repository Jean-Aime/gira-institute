import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { apiRegister } from '@/api/auth'
import { useAuth } from '@/contexts/AuthContext'
import { captureEvent, identifyUser } from '@/utils/analytics'

const STEPS = [
  'Create your account',
  'Access 100+ expert courses',
  'Earn recognised certificates',
]

function passwordStrength(pw: string): { score: number; label: string; color: string } {
  let score = 0
  if (pw.length >= 8)          score++
  if (/[A-Z]/.test(pw))        score++
  if (/[0-9]/.test(pw))        score++
  if (/[^A-Za-z0-9]/.test(pw)) score++
  const map = [
    { label: '',        color: 'bg-gray-100'    },
    { label: 'Weak',    color: 'bg-red-400'     },
    { label: 'Fair',    color: 'bg-amber-400'   },
    { label: 'Good',    color: 'bg-primary-400' },
    { label: 'Strong',  color: 'bg-emerald-400' },
  ]
  return { score, ...map[score] }
}

export default function RegisterPage() {
  const { setUser } = useAuth()
  const navigate    = useNavigate()

  const [fullName,  setFullName]  = useState('')
  const [email,     setEmail]     = useState('')
  const [password,  setPassword]  = useState('')
  const [confirm,   setConfirm]   = useState('')
  const [showPw,    setShowPw]    = useState(false)
  const [error,     setError]     = useState('')
  const [loading,   setLoading]   = useState(false)

  const strength = passwordStrength(password)
  const pwMatch  = confirm.length > 0 && password === confirm

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault()
    if (password !== confirm) { setError('Passwords do not match'); return }
    setError('')
    setLoading(true)
    try {
      const user = await apiRegister(fullName, email, password, confirm)
      setUser(user)
      // Identify before the event so the signup is counted on the new person.
      identifyUser({ id: user.id, email: user.email, role: user.role })
      captureEvent('signup_completed', { role: user.role })
      navigate('/dashboard')
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Registration failed')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen flex">

      {/* ── LEFT PANEL ─────────────────────────────────── */}
      <div className="hidden lg:flex lg:w-[52%] bg-gray-950 flex-col justify-between p-14 relative overflow-hidden">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_80%_70%_at_110%_-10%,_var(--tw-gradient-stops))] from-indigo-900/60 via-primary-950/40 to-transparent" />
        <div className="absolute bottom-0 right-0 w-96 h-96 bg-gradient-to-tl from-emerald-500/10 to-transparent rounded-tl-full" />

        {/* brand */}
        <div className="relative z-10 flex items-center gap-3">
          <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-sm shadow-lg shadow-primary-900/60">
            G
          </div>
          <span className="text-white font-bold tracking-wide">GIRA Institute</span>
        </div>

        {/* headline */}
        <div className="relative z-10">
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30 mb-4">
            Start your journey today
          </p>
          <h2 className="text-5xl font-black text-white leading-[1.05] tracking-tight mb-6">
            Your future<br />
            <span className="bg-gradient-to-r from-emerald-400 to-primary-400 bg-clip-text text-transparent">
              starts here.
            </span>
          </h2>
          <p className="text-white/40 text-base leading-relaxed max-w-sm">
            Create a free account and get instant access to our full course library.
          </p>

          {/* steps */}
          <div className="mt-10 space-y-4">
            {STEPS.map((step, i) => (
              <div key={step} className="flex items-center gap-4">
                <div className="w-7 h-7 rounded-full bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white text-xs font-black shrink-0 shadow-md shadow-primary-900/40">
                  {i + 1}
                </div>
                <p className="text-white/60 text-sm">{step}</p>
              </div>
            ))}
          </div>

          {/* social proof */}
          <div className="mt-12 flex items-center gap-4">
            <div className="flex -space-x-2">
              {['#3b82f6','#10b981','#f59e0b','#8b5cf6'].map(c => (
                <div key={c} className="w-8 h-8 rounded-full border-2 border-gray-950" style={{ background: c }} />
              ))}
            </div>
            <p className="text-white/30 text-xs">
              Join <span className="text-white/60 font-semibold">2,400+</span> students already enrolled
            </p>
          </div>
        </div>

        <div className="relative z-10">
          <div className="h-px w-12 bg-white/10 mb-5" />
          <p className="text-white/20 text-xs">© {new Date().getFullYear()} GIRA Institute. All rights reserved.</p>
        </div>
      </div>

      {/* ── RIGHT PANEL ────────────────────────────────── */}
      <div className="flex-1 bg-[#f5f4f0] flex items-center justify-center p-8 overflow-y-auto">
        <div className="w-full max-w-[400px] py-8">

          {/* mobile brand */}
          <div className="flex items-center gap-3 mb-10 lg:hidden">
            <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-xs">
              G
            </div>
            <span className="font-bold text-gray-900 tracking-wide">GIRA Institute</span>
          </div>

          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400 mb-2">Get started — it's free</p>
          <h1 className="text-3xl font-black text-gray-900 tracking-tight mb-8">
            Create account<span className="text-primary-500">.</span>
          </h1>

          {error && (
            <div className="flex items-start gap-3 bg-red-50 border border-red-100 text-red-600 rounded-2xl px-4 py-3.5 mb-6 text-sm">
              <span className="mt-0.5 shrink-0">⚠</span>
              <span>{error}</span>
            </div>
          )}

          <form onSubmit={handleSubmit} className="space-y-4">
            {/* full name */}
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">
                Full name
              </label>
              <input
                type="text"
                value={fullName}
                onChange={e => setFullName(e.target.value)}
                required
                placeholder="Jean-Aime Uwimana"
                className="w-full bg-white border border-gray-200 rounded-xl px-4 py-3.5 text-sm text-gray-900 placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-200 focus:border-primary-400 transition-all shadow-sm"
              />
            </div>

            {/* email */}
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">
                Email address
              </label>
              <input
                type="email"
                value={email}
                onChange={e => setEmail(e.target.value)}
                required
                placeholder="you@example.com"
                className="w-full bg-white border border-gray-200 rounded-xl px-4 py-3.5 text-sm text-gray-900 placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-200 focus:border-primary-400 transition-all shadow-sm"
              />
            </div>

            {/* password */}
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">
                Password
              </label>
              <div className="relative">
                <input
                  type={showPw ? 'text' : 'password'}
                  value={password}
                  onChange={e => setPassword(e.target.value)}
                  required
                  minLength={8}
                  placeholder="Min. 8 characters"
                  className="w-full bg-white border border-gray-200 rounded-xl px-4 py-3.5 pr-12 text-sm text-gray-900 placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-200 focus:border-primary-400 transition-all shadow-sm"
                />
                <button
                  type="button"
                  onClick={() => setShowPw(s => !s)}
                  className="absolute right-4 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-600 text-xs transition-colors"
                >
                  {showPw ? 'hide' : 'show'}
                </button>
              </div>

              {/* strength bar */}
              {password.length > 0 && (
                <div className="mt-2">
                  <div className="flex gap-1 mb-1">
                    {[1,2,3,4].map(n => (
                      <div
                        key={n}
                        className={`h-1 flex-1 rounded-full transition-all duration-300 ${n <= strength.score ? strength.color : 'bg-gray-100'}`}
                      />
                    ))}
                  </div>
                  {strength.label && (
                    <p className="text-[10px] text-gray-400">{strength.label} password</p>
                  )}
                </div>
              )}
            </div>

            {/* confirm password */}
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">
                Confirm password
              </label>
              <div className="relative">
                <input
                  type={showPw ? 'text' : 'password'}
                  value={confirm}
                  onChange={e => setConfirm(e.target.value)}
                  required
                  minLength={8}
                  placeholder="Repeat your password"
                  className={`w-full bg-white border rounded-xl px-4 py-3.5 pr-10 text-sm text-gray-900 placeholder-gray-300 focus:outline-none focus:ring-2 transition-all shadow-sm ${
                    confirm.length > 0
                      ? pwMatch
                        ? 'border-emerald-300 focus:ring-emerald-100 focus:border-emerald-400'
                        : 'border-red-200 focus:ring-red-100 focus:border-red-400'
                      : 'border-gray-200 focus:ring-primary-200 focus:border-primary-400'
                  }`}
                />
                {confirm.length > 0 && (
                  <span className={`absolute right-4 top-1/2 -translate-y-1/2 text-sm ${pwMatch ? 'text-emerald-500' : 'text-red-400'}`}>
                    {pwMatch ? '✓' : '✗'}
                  </span>
                )}
              </div>
            </div>

            <button
              type="submit"
              disabled={loading}
              className="w-full bg-gray-900 hover:bg-gray-800 disabled:bg-gray-300 text-white font-bold py-3.5 rounded-xl text-sm transition-all shadow-sm hover:shadow-md disabled:cursor-not-allowed mt-2"
            >
              {loading ? (
                <span className="flex items-center justify-center gap-2">
                  <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
                  Creating account…
                </span>
              ) : 'Create account'}
            </button>
          </form>

          <div className="flex items-center gap-3 my-6">
            <div className="flex-1 h-px bg-gray-200" />
            <span className="text-[10px] text-gray-300 uppercase tracking-widest">or</span>
            <div className="flex-1 h-px bg-gray-200" />
          </div>

          <p className="text-center text-sm text-gray-400">
            Already have an account?{' '}
            <Link to="/login" className="text-gray-900 font-bold hover:text-primary-600 transition-colors">
              Sign in →
            </Link>
          </p>

          <p className="text-center mt-6">
            <Link to="/courses" className="text-[10px] text-gray-300 hover:text-gray-500 uppercase tracking-widest transition-colors">
              ← Browse courses without signing in
            </Link>
          </p>
        </div>
      </div>
    </div>
  )
}
