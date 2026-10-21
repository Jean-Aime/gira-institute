import { Link, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'
import NotificationBell from '@/components/NotificationBell'
import { usePageMeta } from '@/hooks/usePageMeta'

const NAV: { icon: string; label: string; to: string; external?: boolean }[] = [
  { icon: '▣', label: 'Dashboard',    to: '/admin'                  },
  { icon: '◉', label: 'Orders',       to: '/admin/orders'           },
  { icon: '◈', label: 'Courses',      to: '/admin/courses'          },
  { icon: '◎', label: 'Students',     to: '/admin/students'         },
  { icon: '◐', label: 'Categories',   to: '/admin/categories'       },
  { icon: '◧', label: 'Services',     to: '/admin/services'         },
  { icon: '◫', label: 'Publications', to: '/admin/publications'     },
  { icon: '◩', label: 'Banners',      to: '/admin/banners'          },
  { icon: '◑', label: 'Team',         to: '/admin/team'             },
  { icon: '▦', label: 'Analytics',    to: '/admin/analytics'        },
  { icon: '⊕', label: 'Settings',     to: '/admin/settings'         },
  { icon: '✉', label: 'Messages',     to: '/admin/messages'         },
  { icon: '◮', label: 'Svc Requests', to: '/admin/service-requests' },
  { icon: '◪', label: 'Enrollments',  to: '/admin/enrollments'      },
  { icon: '◭', label: 'Managers',     to: '/admin/managers'         },
  { icon: '◫', label: 'Products',      to: '/admin/products'          },
  { icon: '▤', label: 'Product Orders', to: '/admin/product-orders'   },
  { icon: '▶', label: 'Videos',        to: '/admin/videos'            },
  { icon: '◈', label: 'Resources',     to: '/admin/resources'         },
  { icon: '◉', label: 'Zoom',          to: '/admin/zoom'              },
  { icon: '◎', label: 'Svc Payments',  to: '/admin/service-payments'  },
  { icon: '✉', label: 'Chat',           to: '/admin/chat'              },
]

export default function AdminLayout() {
  const { user, logout } = useAuth()
  const { pathname } = useLocation()

  const section = NAV.find(({ to }) =>
    to === '/admin' ? pathname === '/admin' : pathname === to || pathname.startsWith(to),
  )
  usePageMeta(`${section?.label ?? 'Dashboard'} — Admin Portal`)

  return (
    <div className="flex min-h-screen bg-gray-950">
      {/* sidebar */}
      <aside className="w-[220px] shrink-0 bg-black/40 border-r border-white/5 flex flex-col">
        <div className="px-6 pt-7 pb-5 border-b border-white/5">
          <div className="flex items-center gap-2.5 mb-4">
            <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-red-500 to-orange-500 flex items-center justify-center text-white font-black text-xs shadow-lg">
              G
            </div>
            <span className="text-white font-bold text-sm tracking-wide">GIRA Admin</span>
          </div>
          <p className="text-white/25 text-[10px] uppercase tracking-widest">Admin Portal</p>
          <p className="text-white/60 text-xs font-medium truncate mt-0.5">{user?.full_name}</p>
        </div>

        <nav className="flex-1 px-3 py-4 space-y-0.5">
          {NAV.map(({ icon, label, to, external }) => {
            const active = !external && (pathname === to || (to !== '/admin' && pathname.startsWith(to)))
            const cls = `flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-medium transition-all ${
              active ? 'bg-white/10 text-white' : 'text-white/35 hover:text-white/70 hover:bg-white/5'
            }`
            return external ? (
              <a key={label} href={to} className={cls}>
                <span className="text-sm">{icon}</span>{label}
              </a>
            ) : (
              <Link key={label} to={to} className={cls}>
                <span className={`text-sm ${active ? 'text-orange-400' : ''}`}>{icon}</span>
                {label}
                {active && <span className="ml-auto w-1.5 h-1.5 rounded-full bg-orange-400" />}
              </Link>
            )
          })}
        </nav>

        <div className="px-3 pb-5 border-t border-white/5 pt-3">
          <div className="flex items-center justify-between px-3 py-2.5 mb-1">
            <Link to="/dashboard" className="flex items-center gap-3 text-white/30 hover:text-white/60 text-xs font-medium transition-all">
              <span>◈</span> Student view
            </Link>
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
