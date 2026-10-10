import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'

export default function NotFoundPage() {
  const { user } = useAuth()
  const { pathname } = useLocation()

  const isAdmin   = pathname.startsWith('/admin')
  const isManager = pathname.startsWith('/manager') || user?.role === 'manager'
  const isStudent = user && !isAdmin && !isManager

  return (
    <div className={`min-h-screen flex flex-col items-center justify-center px-6 ${isAdmin || isManager ? 'bg-[#0f1117]' : 'bg-[#f5f4f0]'}`}>

      {/* brand */}
      <div className="flex items-center gap-3 mb-12">
        <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-sm shadow-lg">
          G
        </div>
        <span className={`font-bold tracking-wide text-sm ${isAdmin || isManager ? 'text-white' : 'text-gray-900'}`}>
          GIRA Institute
        </span>
      </div>

      {/* big 404 */}
      <div className="relative mb-8 select-none">
        <p className={`text-[160px] font-black leading-none tracking-tighter ${isAdmin || isManager ? 'text-white/5' : 'text-gray-100'}`}>
          404
        </p>
        <div className="absolute inset-0 flex items-center justify-center">
          <div className={`w-20 h-20 rounded-2xl flex items-center justify-center text-4xl ${isAdmin || isManager ? 'bg-white/5 border border-white/10' : 'bg-white border border-gray-100 shadow-sm'}`}>
            🔍
          </div>
        </div>
      </div>

      <p className={`text-[10px] font-bold uppercase tracking-[0.2em] mb-3 ${isAdmin || isManager ? 'text-white/25' : 'text-gray-400'}`}>
        Page not found
      </p>
      <h1 className={`text-2xl font-black tracking-tight mb-3 ${isAdmin || isManager ? 'text-white' : 'text-gray-900'}`}>
        This page doesn't exist<span className={isAdmin ? 'text-orange-400' : isManager ? 'text-teal-400' : 'text-primary-500'}></span>
      </h1>
      <p className={`text-sm mb-10 max-w-xs text-center leading-relaxed ${isAdmin || isManager ? 'text-white/30' : 'text-gray-400'}`}>
        The URL <code className={`font-mono text-xs px-1.5 py-0.5 rounded ${isAdmin || isManager ? 'bg-white/10 text-white/50' : 'bg-gray-100 text-gray-600'}`}>{pathname}</code> could not be found.
      </p>

      {/* actions */}
      <div className="flex flex-wrap gap-3 justify-center">
        {isAdmin ? (
          <>
            <Link to="/admin" className="bg-orange-500 hover:bg-orange-400 text-white text-sm font-bold px-6 py-3 rounded-xl transition-colors">
              ← Admin dashboard
            </Link>
            <Link to="/courses" className="bg-white/5 hover:bg-white/10 text-white/60 text-sm font-bold px-6 py-3 rounded-xl transition-colors border border-white/10">
              Browse courses
            </Link>
          </>
        ) : isManager ? (
          <>
            <Link to="/manager/orders" className="bg-teal-500 hover:bg-teal-400 text-white text-sm font-bold px-6 py-3 rounded-xl transition-colors">
              ← Manager portal
            </Link>
            <Link to="/courses" className="bg-white/5 hover:bg-white/10 text-white/60 text-sm font-bold px-6 py-3 rounded-xl transition-colors border border-white/10">
              Browse courses
            </Link>
          </>
        ) : isStudent ? (
          <>
            <Link to="/dashboard" className="bg-gray-900 hover:bg-gray-800 text-white text-sm font-bold px-6 py-3 rounded-xl transition-colors">
              ← Dashboard
            </Link>
            <Link to="/courses" className="bg-white border border-gray-200 hover:border-gray-400 text-gray-700 text-sm font-semibold px-6 py-3 rounded-xl transition-colors">
              Browse courses
            </Link>
          </>
        ) : (
          <>
            <Link to="/courses" className="bg-gray-900 hover:bg-gray-800 text-white text-sm font-bold px-6 py-3 rounded-xl transition-colors">
              ← Browse courses
            </Link>
            <Link to="/login" className="bg-white border border-gray-200 hover:border-gray-400 text-gray-700 text-sm font-semibold px-6 py-3 rounded-xl transition-colors">
              Sign in
            </Link>
          </>
        )}
      </div>
    </div>
  )
}
