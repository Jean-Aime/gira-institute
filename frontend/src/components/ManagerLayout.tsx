import { Link, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'
import NotificationBell from '@/components/NotificationBell'
import { usePageMeta } from '@/hooks/usePageMeta'

const NAV = [
  { icon: '▣', label: 'Dashboard',   to: '/manager'               },
  { icon: '◉', label: 'Orders',      to: '/manager/orders'        },
  { icon: '◎', label: 'Students',    to: '/manager/students'      },
  { icon: '◪', label: 'Enrollments', to: '/manager/enrollments'   },
  { icon: '▦', label: 'Analytics',   to: '/manager/analytics'     },
  { icon: '✉', label: 'Chat',        to: '/manager/chat'          },
  { icon: '◧', label: 'Settings',    to: '/manager/settings'      },
]

export default function ManagerLayout() {
  const { user, logout } = useAuth()
  const { pathname } = useLocation()

  const section = NAV.find(({ to }) =>
    to === '/manager' ? pathname === '/manager' : pathname.startsWith(to),
  )
  usePageMeta(`${section?.label ?? 'Dashboard'} — Manager Portal`)

  return (
    <div className="flex min-h-screen bg-gray-950">
      {/* sidebar */}
      <aside className="w-[220px] shrink-0 bg-black/40 border-r border-white/5 flex flex-col">
        <div className="px-6 pt-7 pb-5 border-b border-white/5">
          <div className="flex items-center gap-2.5 mb-4">
            <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-cyan-500 flex items-center justify-center text-white font-black text-xs shadow-lg">
              G
            </div>
            <span className="text-white font-bold text-sm tracking-wide">GIRA Manager</span>
          </div>
          <p className="text-white/25 text-[10px] uppercase tracking-widest">Manager Portal</p>
          <p className="text-white/60 text-xs font-medium truncate mt-0.5">{user?.full_name}</p>
        </div>

        <nav className="flex-1 px-3 py-4 space-y-0.5">
          {NAV.map(({ icon, label, to }) => {
            const active = to === '/manager' ? pathname === '/manager' : pathname === to || pathname.startsWith(to)
            return (
              <Link
                key={label}
                to={to}
                className={`flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-medium transition-all ${
                  active ? 'bg-white/10 text-white' : 'text-white/35 hover:text-white/70 hover:bg-white/5'
                }`}
              >
                <span className={`text-sm ${active ? 'text-teal-400' : ''}`}>{icon}</span>
                {label}
                {active && <span className="ml-auto w-1.5 h-1.5 rounded-full bg-teal-400" />}
              </Link>
            )
          })}
        </nav>

        <div className="px-3 pb-5 border-t border-white/5 pt-3">
          <div className="flex items-center justify-between px-3 py-2.5 mb-1">
            <span className="text-white/25 text-xs font-medium">Notifications</span>
            <NotificationBell theme="dark" />
          </div>
          <button
            onClick={logout}
            className="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-white/25 hover:text-red-400 hover:bg-red-500/10 text-xs font-medium transition-all"
          >
            <span>⊗</span> Sign out
          </button>
        </div>
      </aside>

      {/* main */}
      <main className="flex-1 overflow-y-auto bg-[#0f1117]">
        <Outlet />
      </main>
    </div>
  )
}
