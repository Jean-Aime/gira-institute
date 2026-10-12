import { useState, useEffect, useRef } from 'react'
import { Link, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'

const NAV_LINKS = [
  { to: '/',            label: 'Home'         },
  { to: '/about',       label: 'About'        },
  { to: '/services',    label: 'Services'     },
  { to: '/courses',     label: 'Training'     },
  { to: '/publications',label: 'Publications' },
  { to: '/contact',     label: 'Contact'      },
]

const SOCIAL = [
  { href: 'https://www.linkedin.com/in/gira-company-b44a1239a', icon: 'in',  label: 'LinkedIn'   },
  { href: 'https://x.com/Girainstitute1',                        icon: '𝕏',  label: 'X'          },
  { href: 'https://www.facebook.com/share/17ZAk1cN64/',          icon: 'f',   label: 'Facebook'   },
  { href: 'https://www.youtube.com/@globalaffairstv251',          icon: '▶',  label: 'YouTube'    },
  { href: 'https://www.instagram.com/globalaffairstv251',         icon: '◎',  label: 'Instagram'  },
]

export default function PublicLayout() {
  const { user, logout } = useAuth()
  const location         = useLocation()
  const navigate         = useNavigate()
  const [menuOpen, setMenuOpen] = useState(false)
  const [scrolled,  setScrolled] = useState(false)
  const menuRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 20)
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  useEffect(() => { setMenuOpen(false) }, [location.pathname])

  useEffect(() => {
    const handler = (e: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(e.target as Node)) setMenuOpen(false)
    }
    document.addEventListener('mousedown', handler)
    return () => document.removeEventListener('mousedown', handler)
  }, [])

  const handleLogout = async () => {
    await logout()
    navigate('/')
  }

  const dashboardPath = user?.role === 'admin' ? '/admin' : user?.role === 'manager' ? '/manager/orders' : '/dashboard'

  return (
    <div className="min-h-screen flex flex-col bg-white">

      {/* ── Top bar ── */}
      <div className="bg-gray-950 text-white/50 text-[11px] py-2 hidden sm:block">
        <div className="max-w-7xl mx-auto px-6 flex items-center justify-between">
          <span>Global Institute of Research &amp; Advisory — Kigali, Rwanda</span>
          <div className="flex items-center gap-4">
            <a href="mailto:info@gira-institute.com" className="hover:text-white/80 transition-colors">info@gira-institute.com</a>
            <span>|</span>
            <a href="tel:+250788663754" className="hover:text-white/80 transition-colors">+250 788 663 754</a>
          </div>
        </div>
      </div>

      {/* ── Main nav ── */}
      <header className={`sticky top-0 z-50 transition-all duration-300 ${scrolled ? 'bg-gray-950/95 backdrop-blur-md shadow-xl shadow-black/20' : 'bg-gray-950'}`}>
        <div className="max-w-7xl mx-auto px-6">
          <div className="flex items-center justify-between h-16">

            {/* Logo */}
            <Link to="/" className="flex items-center gap-3 shrink-0">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center font-black text-white text-sm shadow-lg shadow-amber-900/40">
                G
              </div>
              <div className="hidden sm:block">
                <p className="text-white font-black text-sm leading-none">GIRA</p>
                <p className="text-white/30 text-[10px] leading-none mt-0.5 tracking-wider">INSTITUTE</p>
              </div>
            </Link>

            {/* Desktop nav */}
            <nav className="hidden lg:flex items-center gap-1">
              {NAV_LINKS.map(({ to, label }) => {
                const active = to === '/' ? location.pathname === '/' : location.pathname.startsWith(to)
                return (
                  <Link
                    key={to}
                    to={to}
                    className={`px-3.5 py-2 rounded-lg text-sm font-semibold transition-all ${
                      active
                        ? 'bg-white/10 text-white'
                        : 'text-white/55 hover:text-white hover:bg-white/8'
                    }`}
                  >
                    {label}
                  </Link>
                )
              })}
            </nav>

            {/* Auth buttons */}
            <div className="hidden lg:flex items-center gap-2">
              {user ? (
                <>
                  <Link
                    to={dashboardPath}
                    className="text-white/60 hover:text-white text-sm font-semibold px-3.5 py-2 rounded-lg hover:bg-white/8 transition-all"
                  >
                    {user.role === 'admin' ? 'Admin' : user.role === 'manager' ? 'Manager' : 'My Learning'}
                  </Link>
                  <button
                    onClick={handleLogout}
                    className="text-white/40 hover:text-white/70 text-sm font-semibold px-3.5 py-2 rounded-lg hover:bg-white/8 transition-all"
                  >
                    Logout
                  </button>
                </>
              ) : (
                <>
                  <Link to="/login"    className="text-white/60 hover:text-white text-sm font-semibold px-3.5 py-2 rounded-lg hover:bg-white/8 transition-all">Login</Link>
                  <Link to="/register" className="bg-primary-500 hover:bg-primary-400 text-white text-sm font-bold px-4 py-2 rounded-xl transition-colors shadow-lg shadow-primary-900/30">Join Now</Link>
                </>
              )}
            </div>

            {/* Mobile hamburger */}
            <button
              onClick={() => setMenuOpen(v => !v)}
              className="lg:hidden flex flex-col gap-1.5 p-2 text-white/60 hover:text-white transition-colors"
              aria-label="Toggle menu"
            >
              <span className={`block w-5 h-0.5 bg-current transition-all duration-200 ${menuOpen ? 'rotate-45 translate-y-2' : ''}`} />
              <span className={`block w-5 h-0.5 bg-current transition-all duration-200 ${menuOpen ? 'opacity-0' : ''}`} />
              <span className={`block w-5 h-0.5 bg-current transition-all duration-200 ${menuOpen ? '-rotate-45 -translate-y-2' : ''}`} />
            </button>
          </div>
        </div>

        {/* Mobile menu */}
        {menuOpen && (
          <div ref={menuRef} className="lg:hidden bg-gray-900 border-t border-white/5 px-6 py-4 space-y-1">
            {NAV_LINKS.map(({ to, label }) => {
              const active = to === '/' ? location.pathname === '/' : location.pathname.startsWith(to)
              return (
                <Link
                  key={to}
                  to={to}
                  className={`block px-4 py-2.5 rounded-xl text-sm font-semibold transition-all ${
                    active ? 'bg-white/10 text-white' : 'text-white/55 hover:text-white hover:bg-white/8'
                  }`}
                >
                  {label}
                </Link>
              )
            })}
            <div className="pt-3 border-t border-white/5 flex gap-2">
              {user ? (
                <>
                  <Link to={dashboardPath} className="flex-1 text-center bg-white/10 text-white text-sm font-bold py-2.5 rounded-xl">Dashboard</Link>
                  <button onClick={handleLogout} className="flex-1 text-center bg-white/5 text-white/50 text-sm font-bold py-2.5 rounded-xl">Logout</button>
                </>
              ) : (
                <>
                  <Link to="/login"    className="flex-1 text-center bg-white/10 text-white text-sm font-bold py-2.5 rounded-xl">Login</Link>
                  <Link to="/register" className="flex-1 text-center bg-primary-500 text-white text-sm font-bold py-2.5 rounded-xl">Join Now</Link>
                </>
              )}
            </div>
          </div>
        )}
      </header>

      {/* ── Page content ── */}
      <main className="flex-1">
        <Outlet />
      </main>

      {/* ── Footer ── */}
      <footer className="bg-gray-950 text-white">
        <div className="max-w-7xl mx-auto px-6 py-14">
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-10">

            {/* Brand */}
            <div className="lg:col-span-2">
              <div className="flex items-center gap-3 mb-4">
                <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center font-black text-white text-sm">G</div>
                <div>
                  <p className="text-white font-black text-base leading-none">GIRA Institute</p>
                  <p className="text-white/30 text-[10px] mt-0.5 tracking-wider">GLOBAL INSTITUTE OF RESEARCH &amp; ADVISORY</p>
                </div>
              </div>
              <p className="text-white/40 text-sm leading-relaxed mb-5 max-w-xs">
                Empowering excellence through innovative research and strategic solutions across Africa and beyond.
              </p>
              <div className="space-y-2 text-sm text-white/40 mb-5">
                <p>✉ info@gira-institute.com</p>
                <p>☎ +250 788 663 754</p>
                <p>⌖ Kicukiro, Kigali, Rwanda</p>
              </div>
              <div className="flex gap-2">
                {SOCIAL.map(s => (
                  <a key={s.label} href={s.href} target="_blank" rel="noreferrer"
                    className="w-8 h-8 rounded-lg bg-white/8 hover:bg-white/15 flex items-center justify-center text-white/50 hover:text-white text-xs font-bold transition-all"
                    title={s.label}
                  >
                    {s.icon}
                  </a>
                ))}
              </div>
            </div>

            {/* Links */}
            {[
              { title: 'Learning', links: [['Training', '/courses'], ['Publications', '/publications'], ['My Courses', '/my-courses'], ['Certificates', '/certificates']] },
              { title: 'Services', links: [['Academic Writing', '/services'], ['Research & Data', '/services'], ['Consulting', '/services'], ['Training Programs', '/services']] },
              { title: 'Company',  links: [['About GIRA', '/about'], ['Contact Us', '/contact'], ['Services', '/services'], ['Privacy Policy', '#']] },
            ].map(col => (
              <div key={col.title}>
                <h4 className="text-white/80 font-bold text-xs uppercase tracking-[0.15em] mb-4">{col.title}</h4>
                <div className="space-y-2.5">
                  {col.links.map(([label, to]) => (
                    <Link key={label} to={to} className="block text-white/40 hover:text-white/70 text-sm transition-colors">{label}</Link>
                  ))}
                </div>
              </div>
            ))}
          </div>
        </div>

        <div className="border-t border-white/5">
          <div className="max-w-7xl mx-auto px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-white/25">
            <p>© {new Date().getFullYear()} Global Institute of Research &amp; Advisory. All rights reserved.</p>
            <div className="flex gap-4">
              <a href="#" className="hover:text-white/50 transition-colors">Privacy</a>
              <a href="#" className="hover:text-white/50 transition-colors">Terms</a>
              <a href="#" className="hover:text-white/50 transition-colors">Cookies</a>
            </div>
          </div>
        </div>
      </footer>
    </div>
  )
}
