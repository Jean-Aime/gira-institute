import { useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom';
import { ArrowRight, Mail, Menu, Phone, ShoppingBag, X } from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { useCart } from '../contexts/CartContext';
import { useSite } from '../contexts/SiteContext';
import { api } from '../lib/api';
import { Logo } from './common';
import { Button, cn } from './ui';

const NAV = [
  { to: '/', label: 'Home', end: true },
  { to: '/about', label: 'About' },
  { to: '/focus-areas', label: 'Focus Areas' },
  { to: '/courses', label: 'Training' },
  { to: '/services', label: 'Advisory' },
  { to: '/publications', label: 'Publications' },
  { to: '/products', label: 'Store' },
  { to: '/contact', label: 'Contact' },
];

export function PublicLayout() {
  const { user, homePath } = useAuth();
  const { count } = useCart();
  const { site } = useSite();
  const settings = site?.settings ?? {};
  const [open, setOpen] = useState(false);
  const location = useLocation();

  useEffect(() => {
    setOpen(false);
    window.scrollTo({ top: 0, behavior: 'instant' as ScrollBehavior });
    api.post('/analytics/pageview', { path: location.pathname + location.search }).catch(() => undefined);
  }, [location.pathname]);

  return (
    <div className="flex min-h-screen flex-col bg-white">
      <div className="hidden bg-navy-950 text-white/80 md:block">
        <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-2 text-xs">
          <p className="tracking-wide">Global Institute of Research &amp; Advisory · Kigali, Rwanda</p>
          <div className="flex items-center gap-5">
            {settings.contact_email ? (
              <a href={`mailto:${settings.contact_email}`} className="inline-flex items-center gap-1.5 hover:text-white">
                <Mail className="h-3.5 w-3.5" /> {settings.contact_email}
              </a>
            ) : null}
            {settings.contact_phone ? (
              <a href={`tel:${settings.contact_phone}`} className="inline-flex items-center gap-1.5 hover:text-white">
                <Phone className="h-3.5 w-3.5" /> {settings.contact_phone}
              </a>
            ) : null}
          </div>
        </div>
      </div>

      <header className="sticky top-0 z-40 border-b border-navy-100 bg-white/95 backdrop-blur">
        <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
          <Logo />
          <nav className="hidden items-center gap-1 lg:flex" aria-label="Main navigation">
            {NAV.map((item) => (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.end}
                className={({ isActive }) =>
                  cn(
                    'rounded-md px-3 py-2 text-sm font-medium transition',
                    isActive ? 'bg-royal-50 text-royal-700' : 'text-navy-700 hover:bg-navy-50 hover:text-navy-950',
                  )
                }
              >
                {item.label}
              </NavLink>
            ))}
          </nav>

          <div className="flex items-center gap-2">
            <Link
              to="/products"
              className="relative rounded-lg p-2 text-navy-600 hover:bg-navy-50"
              aria-label={`Shopping cart, ${count} items`}
            >
              <ShoppingBag className="h-5 w-5" />
              {count > 0 ? (
                <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-gold-500 px-1 text-[10px] font-semibold text-navy-950">
                  {count}
                </span>
              ) : null}
            </Link>
            {user ? (
              <Link to={homePath} className="hidden sm:block">
                <Button size="sm">
                  My portal <ArrowRight className="h-3.5 w-3.5" />
                </Button>
              </Link>
            ) : (
              <>
                <Link to="/login" className="hidden text-sm font-medium text-navy-700 hover:text-royal-700 sm:block">
                  Sign in
                </Link>
                <Link to="/register" className="hidden sm:block">
                  <Button size="sm">Create account</Button>
                </Link>
              </>
            )}
            <button
              type="button"
              className="rounded-lg p-2 text-navy-700 hover:bg-navy-50 lg:hidden"
              onClick={() => setOpen((value) => !value)}
              aria-label={open ? 'Close menu' : 'Open menu'}
              aria-expanded={open}
            >
              {open ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
            </button>
          </div>
        </div>

        {open ? (
          <div className="border-t border-navy-100 bg-white px-4 py-3 lg:hidden">
            <nav className="flex flex-col" aria-label="Mobile navigation">
              {NAV.map((item) => (
                <NavLink
                  key={item.to}
                  to={item.to}
                  end={item.end}
                  className={({ isActive }) =>
                    cn('rounded-md px-3 py-2.5 text-sm font-medium', isActive ? 'bg-royal-50 text-royal-700' : 'text-navy-700')
                  }
                >
                  {item.label}
                </NavLink>
              ))}
            </nav>
            <div className="mt-3 flex gap-2 border-t border-navy-100 pt-3">
              {user ? (
                <Link to={homePath} className="flex-1">
                  <Button className="w-full">Open my portal</Button>
                </Link>
              ) : (
                <>
                  <Link to="/login" className="flex-1">
                    <Button variant="secondary" className="w-full">
                      Sign in
                    </Button>
                  </Link>
                  <Link to="/register" className="flex-1">
                    <Button className="w-full">Create account</Button>
                  </Link>
                </>
              )}
            </div>
          </div>
        ) : null}
      </header>

      <main className="flex-1">
        <Outlet />
      </main>

      <footer className="border-t border-navy-100 bg-navy-950 text-white">
        <div className="mx-auto grid max-w-7xl gap-10 px-6 py-14 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <Logo light />
            <p className="mt-4 max-w-xs text-sm leading-relaxed text-white/60">
              {settings.institution_full_name ?? 'Global Institute of Research & Advisory'} — professional education, evidence-led
              research, and institutional advisory services.
            </p>
          </div>
          <div>
            <p className="text-xs font-semibold uppercase tracking-[0.16em] text-gold-400">Explore</p>
            <ul className="mt-3 space-y-2 text-sm text-white/70">
              {[
                ['About the institute', '/about'],
                ['Focus areas', '/focus-areas'],
                ['Publications', '/publications'],
                ['Contact', '/contact'],
              ].map(([label, to]) => (
                <li key={to}>
                  <Link to={to} className="hover:text-white">
                    {label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <p className="text-xs font-semibold uppercase tracking-[0.16em] text-gold-400">Study &amp; engage</p>
            <ul className="mt-3 space-y-2 text-sm text-white/70">
              {[
                ['Professional training', '/courses'],
                ['Advisory services', '/services'],
                ['Institutional store', '/products'],
                ['Support', '/support'],
              ].map(([label, to]) => (
                <li key={to}>
                  <Link to={to} className="hover:text-white">
                    {label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <p className="text-xs font-semibold uppercase tracking-[0.16em] text-gold-400">Contact</p>
            <ul className="mt-3 space-y-2 text-sm text-white/70">
              {settings.contact_address ? <li>{settings.contact_address}</li> : null}
              {settings.contact_email ? (
                <li>
                  <a href={`mailto:${settings.contact_email}`} className="hover:text-white">
                    {settings.contact_email}
                  </a>
                </li>
              ) : null}
              {settings.contact_phone ? (
                <li>
                  <a href={`tel:${settings.contact_phone}`} className="hover:text-white">
                    {settings.contact_phone}
                  </a>
                </li>
              ) : null}
            </ul>
          </div>
        </div>
        <div className="border-t border-white/10">
          <div className="mx-auto flex max-w-7xl flex-col gap-2 px-6 py-5 text-xs text-white/50 sm:flex-row sm:items-center sm:justify-between">
            <p>© {new Date().getFullYear()} GIRA Institute. All rights reserved.</p>
            <div className="flex gap-4">
              <Link to="/privacy-policy" className="hover:text-white">
                Privacy
              </Link>
              <Link to="/terms" className="hover:text-white">
                Terms
              </Link>
              <Link to="/cookies" className="hover:text-white">
                Cookies
              </Link>
            </div>
          </div>
        </div>
      </footer>
    </div>
  );
}
