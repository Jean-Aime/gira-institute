import { useState, useEffect, useRef } from 'react'
import { Link, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'
import { usePageMeta } from '@/hooks/usePageMeta'

const PAGE_TITLES: Record<string, { title: string; description?: string }> = {
  '/':                  { title: 'Home', description: 'GIRA Institute — Global Institute of Research & Advisory. Courses, research services, publications and advisory across Africa.' },
  '/about':             { title: 'About Us' },
  '/focus-areas':       { title: 'Focus Areas' },
  '/contact':           { title: 'Contact' },
  '/services':          { title: 'Services' },
  '/services/':         { title: 'Service Category' },
  '/request-service':   { title: 'Request a Service' },
  '/support':           { title: 'Student Support' },
  '/technical-support': { title: 'Technical Support' },
  '/products':          { title: 'Products' },
  '/publications':      { title: 'Publications' },
  '/publications/':     { title: 'Publication' },
  '/courses':           { title: 'Training Courses' },
  '/courses/':          { title: 'Course Details' },
  '/search':            { title: 'Search' },
  '/privacy-policy':    { title: 'Privacy Policy' },
  '/terms':             { title: 'Terms of Service' },
  '/cookies':           { title: 'Cookie Policy' },
  '/login':             { title: 'Sign In' },
  '/register':          { title: 'Create Account' },
}

const NAV_LINKS = [
  { to: '/',             label: 'Home'         },
  { to: '/about',        label: 'About'        },
  { to: '/focus-areas',  label: 'Focus Areas'  },
  { to: '/services',     label: 'Services'     },
  { to: '/courses',      label: 'Training'     },
  { to: '/products',     label: 'Products'     },
  { to: '/publications', label: 'Publications' },
  { to: '/contact',      label: 'Contact'      },
]

const SOCIAL = [
  { href: 'https://www.linkedin.com/in/gira-company-b44a1239a', label: 'LinkedIn',   icon: 'in' },
  { href: 'https://x.com/Girainstitute1',                        label: 'X',          icon: '𝕏'  },
  { href: 'https://www.facebook.com/share/17ZAk1cN64/',          label: 'Facebook',   icon: 'f'  },
  { href: 'https://www.youtube.com/@globalaffairstv251',          label: 'YouTube',    icon: '▶'  },
  { href: 'https://www.instagram.com/globalaffairstv251',         label: 'Instagram',  icon: '◎'  },
  { href: 'https://www.tiktok.com/@girasportv',                   label: 'TikTok',     icon: '♪'  },
]

export default function PublicLayout() {
  const { user, logout }  = useAuth()
  const location          = useLocation()
  const navigate          = useNavigate()
  const [menuOpen,   setMenuOpen]   = useState(false)
  const [scrolled,   setScrolled]   = useState(false)
  const [searchOpen, setSearchOpen] = useState(false)
  const [searchVal,  setSearchVal]  = useState('')
  const menuRef   = useRef<HTMLDivElement>(null)
  const searchRef = useRef<HTMLInputElement>(null)

  const pageMeta =
    PAGE_TITLES[location.pathname] ??
    Object.entries(PAGE_TITLES).find(([route]) => route.endsWith('/') && location.pathname.startsWith(route))?.[1]
  usePageMeta(pageMeta?.title, pageMeta?.description)

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 20)
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  useEffect(() => { setMenuOpen(false); setSearchOpen(false) }, [location.pathname])

  useEffect(() => {
    const handler = (e: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(e.target as Node)) setMenuOpen(false)
    }
    document.addEventListener('mousedown', handler)
    return () => document.removeEventListener('mousedown', handler)
  }, [])

  useEffect(() => {
    if (searchOpen) setTimeout(() => searchRef.current?.focus(), 50)
  }, [searchOpen])

  const handleLogout = async () => { await logout(); navigate('/') }

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault()
    if (searchVal.trim()) {
      navigate(`/search?q=${encodeURIComponent(searchVal.trim())}`)
      setSearchOpen(false)
      setSearchVal('')
    }
  }

  const dashboardPath =
    user?.role === 'admin'   ? '/admin' :
    user?.role === 'manager' ? '/manager' : '/dashboard'

  return (
    <div className="min-h-screen flex flex-col bg-white">

      {/* ── Top info bar ── */}
      <div className="bg-gray-950 text-white/40 text-[11px] py-2 hidden sm:block">
        <div className="max-w-7xl mx-auto px-6 flex items-center justify-between">
          <span>Global Institute of Research &amp; Advisory — Kigali, Rwanda</span>
          <div className="flex items-center gap-4">
            <a href="mailto:info@gira-institute.com" className="hover:text-white/70 transition-colors">info@gira-institute.com</a>
            <span className="text-white/20">|</span>
            <a href="tel:+250788663754" className="hover:text-white/70 transition-colors">+250 788 663 754</a>
          </div>
        </div>
      </div>

      {/* ── Main nav ── */}
      <header className={`sticky top-0 z-50 transition-all duration-300 ${scrolled ? 'bg-gray-950/95 backdrop-blur-md shadow-xl shadow-black/20' : 'bg-gray-950'}`}>
        <div className="max-w-7xl mx-auto px-6">
          <div className="flex items-center justify-between h-14 gap-3">

            {/* Logo */}
            <Link to="/" className="flex items-center gap-2.5 shrink-0">
              <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center font-black text-white text-sm shadow-lg shadow-amber-900/40">
                G
              </div>
              <div className="hidden sm:block">
                <p className="text-white font-black text-sm leading-none">GIRA</p>
                <p className="text-white/25 text-[9px] leading-none mt-0.5 tracking-widest">INSTITUTE</p>
              </div>
            </Link>

            {/* Desktop nav — all 8 links */}
            <nav className="hidden xl:flex items-center gap-0.5 flex-1 justify-center">
              {NAV_LINKS.map(({ to, label }) => {
                const active = to === '/' ? location.pathname === '/' : location.pathname.startsWith(to)
                return (
                  <Link key={to} to={to}
                    className={`px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition-all whitespace-nowrap ${
                      active ? 'bg-white/10 text-white' : 'text-white/50 hover:text-white hover:bg-white/8'
                    }`}
                  >
                    {label}
                  </Link>
                )
              })}
            </nav>

            {/* Right side: search + auth */}
            <div className="hidden xl:flex items-center gap-1.5 shrink-0">
              {searchOpen ? (
                <form onSubmit={handleSearch} className="flex items-center gap-1">
                  <input
                    ref={searchRef}
                    type="text" value={searchVal} onChange={e => setSearchVal(e.target.value)}
                    placeholder="Search…"
                    className="bg-white/10 border border-white/15 rounded-xl px-3 py-1.5 text-white placeholder-white/30 text-xs w-40 focus:outline-none focus:border-primary-400 transition-all"
                  />
                  <button type="button" onClick={() => { setSearchOpen(false); setSearchVal('') }}
                    className="text-white/30 hover:text-white/60 text-base px-1 transition-colors">×</button>
                </form>
              ) : (
                <button onClick={() => setSearchOpen(true)}
                  className="text-white/40 hover:text-white/70 p-1.5 rounded-lg hover:bg-white/8 transition-all text-sm" title="Search">
                  🔍
                </button>
              )}

              {user ? (
                <>
                  <Link to={dashboardPath}
                    className="text-white/55 hover:text-white text-[11px] font-semibold px-2.5 py-1.5 rounded-lg hover:bg-white/8 transition-all">
                    {user.role === 'admin' ? 'Admin' : user.role === 'manager' ? 'Manager' : 'My Learning'}
                  </Link>
                  <button onClick={handleLogout}
                    className="text-white/35 hover:text-white/60 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg hover:bg-white/8 transition-all">
                    Logout
                  </button>
                </>
              ) : (
                <>
                  <Link to="/login"
                    className="text-white/55 hover:text-white text-[11px] font-semibold px-2.5 py-1.5 rounded-lg hover:bg-white/8 transition-all">
                    Login
                  </Link>
                  <Link to="/register"
                    className="bg-primary-500 hover:bg-primary-400 text-white text-[11px] font-bold px-3.5 py-1.5 rounded-xl transition-colors shadow-lg shadow-primary-900/30">
                    Join Now
                  </Link>
                </>
              )}
            </div>

            {/* Mobile: search icon + hamburger */}
            <div className="xl:hidden flex items-center gap-2">
              <button onClick={() => setSearchOpen(v => !v)}
                className="text-white/40 hover:text-white/70 p-1.5 text-sm transition-colors">🔍</button>
              <button onClick={() => setMenuOpen(v => !v)}
                className="flex flex-col gap-1.5 p-1.5 text-white/60 hover:text-white transition-colors" aria-label="Toggle menu">
                <span className={`block w-5 h-0.5 bg-current transition-all duration-200 ${menuOpen ? 'rotate-45 translate-y-2' : ''}`} />
                <span className={`block w-5 h-0.5 bg-current transition-all duration-200 ${menuOpen ? 'opacity-0' : ''}`} />
                <span className={`block w-5 h-0.5 bg-current transition-all duration-200 ${menuOpen ? '-rotate-45 -translate-y-2' : ''}`} />
              </button>
            </div>
          </div>

          {/* Mobile search bar */}
          {searchOpen && (
            <div className="xl:hidden pb-3">
              <form onSubmit={handleSearch} className="flex gap-2">
                <input
                  ref={searchRef}
                  type="text" value={searchVal} onChange={e => setSearchVal(e.target.value)}
                  placeholder="Search courses, services…"
                  className="flex-1 bg-white/10 border border-white/15 rounded-xl px-3 py-2 text-white placeholder-white/30 text-xs focus:outline-none focus:border-primary-400 transition-all"
                />
                <button type="submit" className="bg-primary-500 hover:bg-primary-400 text-white text-xs font-bold px-4 py-2 rounded-xl transition-colors">Go</button>
              </form>
            </div>
          )}
        </div>

        {/* Mobile menu */}
        {menuOpen && (
          <div ref={menuRef} className="xl:hidden bg-gray-900 border-t border-white/5 px-6 py-4">
            <div className="grid grid-cols-2 gap-1 mb-3">
              {NAV_LINKS.map(({ to, label }) => {
                const active = to === '/' ? location.pathname === '/' : location.pathname.startsWith(to)
                return (
                  <Link key={to} to={to}
                    className={`block px-3 py-2.5 rounded-xl text-xs font-semibold transition-all ${
                      active ? 'bg-white/10 text-white' : 'text-white/50 hover:text-white hover:bg-white/8'
                    }`}
                  >
                    {label}
                  </Link>
                )
              })}
            </div>
            <div className="pt-3 border-t border-white/5 flex gap-2">
              {user ? (
                <>
                  <Link to={dashboardPath} className="flex-1 text-center bg-white/10 text-white text-xs font-bold py-2.5 rounded-xl">Dashboard</Link>
                  <button onClick={handleLogout} className="flex-1 text-center bg-white/5 text-white/50 text-xs font-bold py-2.5 rounded-xl">Logout</button>
                </>
              ) : (
                <>
                  <Link to="/login"    className="flex-1 text-center bg-white/10 text-white text-xs font-bold py-2.5 rounded-xl">Login</Link>
                  <Link to="/register" className="flex-1 text-center bg-primary-500 text-white text-xs font-bold py-2.5 rounded-xl">Join Now</Link>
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
                  <p className="text-white/25 text-[9px] mt-0.5 tracking-widest uppercase">Global Institute of Research &amp; Advisory</p>
                </div>
              </div>
              <p className="text-white/35 text-sm leading-relaxed mb-5 max-w-xs">
                Empowering excellence through innovative research and strategic solutions across Africa and beyond.
              </p>
              <div className="space-y-1.5 text-sm text-white/35 mb-5">
                <p>✉ info@gira-institute.com</p>
                <p>☎ +250 788 663 754</p>
                <p>⌖ Kicukiro, Kigali, Rwanda</p>
              </div>
              <div className="flex gap-2 flex-wrap">
                {SOCIAL.map(s => (
                  <a key={s.label} href={s.href} target="_blank" rel="noreferrer"
                    className="w-8 h-8 rounded-lg bg-white/8 hover:bg-white/15 flex items-center justify-center text-white/45 hover:text-white text-xs font-bold transition-all"
                    title={s.label}>
                    {s.icon}
                  </a>
                ))}
              </div>
            </div>

            {/* Link columns */}
            {[
              { title: 'Learning',  links: [['Training', '/courses'], ['Publications', '/publications'], ['My Courses', '/my-courses'], ['Certificates', '/certificates']] },
              { title: 'Services',  links: [['Focus Areas', '/focus-areas'], ['All Services', '/services'], ['Request a Service', '/request-service'], ['Products', '/products']] },
              { title: 'Company',   links: [['About GIRA', '/about'], ['Contact Us', '/contact'], ['Student Support', '/support'], ['Technical Support', '/technical-support'], ['Privacy Policy', '/privacy-policy'], ['Search', '/search']] },
            ].map(col => (
              <div key={col.title}>
                <h4 className="text-white/70 font-bold text-[10px] uppercase tracking-[0.15em] mb-4">{col.title}</h4>
                <div className="space-y-2.5">
                  {col.links.map(([label, to]) => (
                    <Link key={label} to={to} className="block text-white/35 hover:text-white/65 text-sm transition-colors">{label}</Link>
                  ))}
                </div>
              </div>
            ))}
          </div>
        </div>

        <div className="border-t border-white/5">
          <div className="max-w-7xl mx-auto px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-white/20">
            <p>© {new Date().getFullYear()} Global Institute of Research &amp; Advisory. All rights reserved.</p>
            <div className="flex gap-4">
              <Link to="/privacy-policy" className="hover:text-white/45 transition-colors">Privacy</Link>
              <Link to="/terms" className="hover:text-white/45 transition-colors">Terms</Link>
              <Link to="/cookies" className="hover:text-white/45 transition-colors">Cookies</Link>
            </div>
          </div>
        </div>
      </footer>
    </div>
  )
}
