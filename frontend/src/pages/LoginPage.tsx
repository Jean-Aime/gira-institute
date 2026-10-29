import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { apiLogin } from '@/api/auth'
import { useAuth } from '@/contexts/AuthContext'
import { captureEvent, identifyUser } from '@/utils/analytics'

const FEATURES = [
  ['◈', 'World-class curriculum',    'Courses built by industry practitioners'],
  ['◎', 'Learn at your own pace',    'Access content anytime, anywhere'],
  ['◉', 'Earn certificates',         'Recognised credentials for your career'],
]

export default function LoginPage() {
  const { setUser } = useAuth()
  const navigate    = useNavigate()

  const [email,    setEmail]    = useState('')
  const [password, setPassword] = useState('')
  const [show,     setShow]     = useState(false)
  const [error,    setError]    = useState('')
  const [loading,  setLoading]  = useState(false)

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault()
    setError('')
    setLoading(true)
    try {
      const user = await apiLogin(email, password)
      setUser(user)
      identifyUser({ id: user.id, email: user.email, role: user.role })
      captureEvent('login_completed', { role: user.role })
      if (user.role === 'admin') {
        navigate('/admin')
      } else if (user.role === 'manager') {
        navigate('/manager')
      } else {
        navigate('/dashboard')
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Login failed')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen flex">

      {/* ── LEFT PANEL ─────────────────────────────────── */}
      <div className="hidden lg:flex lg:w-[52%] bg-gray-950 flex-col justify-between p-14 relative overflow-hidden">
        {/* background texture */}
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_80%_70%_at_-10%_110%,_var(--tw-gradient-stops))] from-primary-900/70 via-indigo-950/40 to-transparent" />
        <div className="absolute top-0 right-0 w-96 h-96 bg-gradient-to-bl from-emerald-500/10 to-transparent rounded-bl-full" />
        <div className="absolute bottom-0 left-0 w-[600px] h-px bg-gradient-to-r from-white/10 to-transparent" />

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
            Global Institute of Research & Advisory
          </p>
          <h2 className="text-5xl font-black text-white leading-[1.05] tracking-tight mb-6">
            Unlock your<br />
            <span className="bg-gradient-to-r from-primary-400 to-indigo-400 bg-clip-text text-transparent">
              full potential.
            </span>
          </h2>
          <p className="text-white/40 text-base leading-relaxed max-w-sm">
            Join thousands of professionals advancing their careers through expert-led courses.
          </p>

          {/* feature list */}
          <div className="mt-10 space-y-5">
            {FEATURES.map(([icon, title, sub]) => (
              <div key={title} className="flex items-start gap-4">
                <div className="w-9 h-9 rounded-xl bg-white/5 border border-white/10 flex items-center justify-center text-primary-400 text-sm shrink-0">
                  {icon}
                </div>
                <div>
                  <p className="text-white/80 text-sm font-semibold">{title}</p>
                  <p className="text-white/30 text-xs mt-0.5">{sub}</p>
                </div>
              </div>
            ))}
          </div>
        </div>

        {/* bottom quote */}
        <div className="relative z-10">
          <div className="h-px w-12 bg-white/10 mb-5" />
          <p className="text-white/20 text-xs leading-relaxed max-w-xs">
            "Education is the most powerful weapon which you can use to change the world."
          </p>
          <p className="text-white/15 text-[10px] mt-2 uppercase tracking-widest">— Nelson Mandela</p>
        </div>
      </div>

      {/* ── RIGHT PANEL ────────────────────────────────── */}
      <div className="flex-1 bg-[#f5f4f0] flex items-center justify-center p-8">
        <div className="w-full max-w-[400px]">

          {/* mobile brand */}
          <div className="flex items-center gap-3 mb-10 lg:hidden">
            <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-xs">
              G
            </div>
            <span className="font-bold text-gray-900 tracking-wide">GIRA Institute</span>
          </div>

          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400 mb-2">Welcome back</p>
          <h1 className="text-3xl font-black text-gray-900 tracking-tight mb-8">
            Sign in<span className="text-primary-500">.</span>
          </h1>

          {error && (
            <div className="flex items-start gap-3 bg-red-50 border border-red-100 text-red-600 rounded-2xl px-4 py-3.5 mb-6 text-sm">
              <span className="mt-0.5 shrink-0">⚠</span>
              <span>{error}</span>
            </div>
          )}

          <form onSubmit={handleSubmit} className="space-y-4">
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

            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">
                Password
              </label>
              <div className="relative">
                <input
                  type={show ? 'text' : 'password'}
                  value={password}
                  onChange={e => setPassword(e.target.value)}
                  required
                  placeholder="••••••••"
                  className="w-full bg-white border border-gray-200 rounded-xl px-4 py-3.5 pr-12 text-sm text-gray-900 placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-200 focus:border-primary-400 transition-all shadow-sm"
                />
                <button
                  type="button"
                  onClick={() => setShow(s => !s)}
                  className="absolute right-4 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-600 text-xs transition-colors"
                >
                  {show ? 'hide' : 'show'}
                </button>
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
                  Signing in…
                </span>
              ) : 'Sign in'}
            </button>
          </form>

          <div className="flex items-center gap-3 my-6">
            <div className="flex-1 h-px bg-gray-200" />
            <span className="text-[10px] text-gray-300 uppercase tracking-widest">or</span>
            <div className="flex-1 h-px bg-gray-200" />
          </div>

          <p className="text-center text-sm text-gray-400">
            Don't have an account?{' '}
            <Link to="/register" className="text-gray-900 font-bold hover:text-primary-600 transition-colors">
              Create one →
            </Link>
          </p>

          <p className="text-center mt-8">
            <Link to="/courses" className="text-[10px] text-gray-300 hover:text-gray-500 uppercase tracking-widest transition-colors">
              ← Browse courses without signing in
            </Link>
          </p>
        </div>
      </div>
    </div>
  )
}
