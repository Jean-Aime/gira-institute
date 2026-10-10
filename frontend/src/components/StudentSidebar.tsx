import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'

const NAV = [
  { icon: '▣',  label: 'Dashboard',    to: '/dashboard',                        internal: true  },
  { icon: '◈',  label: 'My Courses',   to: '/my-courses',                       internal: true  },
  { icon: '◎',  label: 'Certificates', to: '/certificates',                      internal: true  },
  { icon: '◉',  label: 'Orders',       to: '/orders',   internal: true  },
  { icon: '◐',  label: 'Profile',      to: '/profile',                          internal: true  },
  { icon: '⊕',  label: 'Browse',       to: '/courses',                          internal: true  },
]

export default function StudentSidebar() {
  const { user, logout } = useAuth()
  const { pathname } = useLocation()

  return (
    <aside className="w-[240px] shrink-0 bg-gray-950 min-h-screen flex flex-col">
      {/* brand */}
      <div className="px-7 pt-8 pb-6 border-b border-white/5">
        <div className="flex items-center gap-3 mb-4">
          <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-sm shadow-lg shadow-primary-900/50">
            G
          </div>
          <span className="text-white font-bold tracking-wide text-sm">GIRA</span>
        </div>
        <p className="text-white/40 text-xs uppercase tracking-widest mb-0.5">Student Portal</p>
        <p className="text-white/80 text-sm font-medium truncate">{user?.full_name}</p>
      </div>

      {/* nav */}
      <nav className="flex-1 px-3 py-5 space-y-0.5">
        {NAV.map(({ icon, label, to, internal }) => {
          const active = internal && pathname === to
          const cls = `flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 ${
            active
              ? 'bg-white/10 text-white'
              : 'text-white/40 hover:text-white/80 hover:bg-white/5'
          }`
          return internal ? (
            <Link key={label} to={to} className={cls}>
              <span className={`text-base ${active ? 'text-primary-400' : ''}`}>{icon}</span>
              {label}
              {active && <span className="ml-auto w-1.5 h-1.5 rounded-full bg-primary-400" />}
            </Link>
          ) : (
            <a key={label} href={to} className={cls}>
              <span className="text-base">{icon}</span>
              {label}
            </a>
          )
        })}
      </nav>

      {/* user footer */}
      <div className="px-3 pb-6 border-t border-white/5 pt-4">
        <button
          onClick={logout}
          className="w-full flex items-center gap-3 px-4 py-2.5 rounded-xl text-white/30 hover:text-red-400 hover:bg-red-500/10 text-sm font-medium transition-all"
        >
          <span>⊗</span> Sign out
        </button>
      </div>
    </aside>
  )
}
