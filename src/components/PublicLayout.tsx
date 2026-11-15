import { useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom';
import { ArrowRight, ChevronDown, Mail, Menu, Phone, Search, ShoppingBag, X } from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { useCart } from '../contexts/CartContext';
import { useSite } from '../contexts/SiteContext';
import { api } from '../lib/api';
import { hasAnalyticsConsent, openCookieConsent } from './CookieConsent';
import { Logo, SocialLinks } from './common';
import { ScrollProgress } from './motion';
import { cn } from './ui';

type NavLinkItem = { to: string; label: string; description: string };
type NavGroup = { label: string; to?: string; items?: NavLinkItem[] };

const NAV: NavGroup[] = [
  {
    label: 'Institute',
    items: [
      { to: '/about', label: 'About the institute', description: 'Identity, mission, principles and faculty.' },
      { to: '/focus-areas', label: 'Focus areas', description: 'Where our research and advisory work concentrates.' },
    ],
  },
  {
    label: 'Services',
    items: [
      { to: '/services/researchservices', label: 'Research Services (16)', description: 'Research design, field studies and evidence generation.' },
      { to: '/services/dataanalytics', label: 'Data Analytics (17)', description: 'Data management, statistical and quantitative analysis.' },
      { to: '/services/monitoringevaluationlearning', label: 'Monitoring, Evaluation&Learning (19)', description: 'Monitoring, evaluation, learning and performance measurement.' },
      { to: '/services/advisoryservices', label: 'Advisory Services (20)', description: 'Strategy, governance and institutional advisory.' },
      { to: '/services/editorialservices', label: 'Editorial Services (14)', description: 'Editing, review and editorial preparation.' },
      { to: '/services/writingservices', label: 'Writing Services (17)', description: 'Research, technical and institutional writing.' },
      { to: '/services/publicationsupport', label: 'Publication Support (10)', description: 'Manuscript preparation and publication readiness.' },
      { to: '/request-service', label: 'Request a project brief', description: 'Start an engagement with the advisory office.' },
    ],
  },
  {
    label: 'Training',
    items: [
      { to: '/courses', label: 'Professional training', description: 'Accredited short courses and full programmes.' },
      { to: '/support', label: 'Learner support', description: 'Help with access, assessments and payments.' },
    ],
  },
  { label: 'Products', to: '/products' },
  {
    label: 'Resources',
    items: [
      { to: '/publications?category=trade-briefs', label: 'Trade Briefs', description: 'Practical briefs on trade and institutional development.' },
      { to: '/publications?category=research-tips', label: 'Research Tips', description: 'Guidance for planning and conducting rigorous research.' },
      { to: '/publications?category=legal-tips', label: 'Legal Tips', description: 'Accessible legal insights and practical guidance.' },
      { to: '/publications?category=articles', label: 'Published Articles', description: 'Analysis and commentary from GLOBAL contributors.' },
      { to: '/publications?category=blog', label: 'Blog', description: 'Updates, ideas and perspectives from the institute.' },
    ],
  },
  { label: 'Contact', to: '/contact' },
];

const EXPLORE = [
  ['About the institute', '/about'],
  ['Focus areas', '/focus-areas'],
  ['Publications', '/publications'],
  ['Contact', '/contact'],
] as const;

const STUDY = [
  ['Professional training', '/courses'],
  ['Services', '/services/researchservices'],
  ['Products', '/products'],
  ['Learner support', '/support'],
] as const;

export function PublicLayout() {
  const { user, homePath } = useAuth();
  const { count } = useCart();
  const { site } = useSite();
  const settings = site?.settings ?? {};
  const [open, setOpen] = useState(false);
  const [openMenu, setOpenMenu] = useState<string | null>(null);
  const [scrolled, setScrolled] = useState(false);
  const location = useLocation();

  useEffect(() => {
    setOpen(false);
    setOpenMenu(null);
    window.scrollTo({ top: 0, behavior: 'instant' as ScrollBehavior });
    if (hasAnalyticsConsent()) {
      api.post('/analytics/pageview', { path: location.pathname + location.search }).catch(() => undefined);
    }
  }, [location.pathname]);

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 12);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  useEffect(() => {
    if (!open) return;
    const previous = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setOpen(false);
    };
    document.addEventListener('keydown', onKey);
    return () => {
      document.body.style.overflow = previous;
      document.removeEventListener('keydown', onKey);
    };
  }, [open]);

  const isGroupActive = (group: NavGroup) => {
    if (group.to) return location.pathname === group.to;
    return (group.items ?? []).some(
      (item) => {
        const path = item.to.split('?')[0];
        return location.pathname === path || location.pathname.startsWith(`${path}/`);
      },
    );
  };

  return (
    <div className="flex min-h-screen flex-col bg-[#fbfaf6]">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[70] focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:text-paper"
      >
        Skip to content
      </a>

      <div className="hidden bg-ink text-paper/60 md:block">
        <div className="shell flex items-center justify-between gap-6 py-2.5 font-mono text-[9px] font-semibold uppercase tracking-[0.16em]">
          <p className="truncate">
            <span className="text-paper/85">{settings.institution_full_name ?? 'Global Institute of Research & Advisory'}</span>
            <span className="mx-2.5 text-paper/25">/</span>
            {settings.contact_address ?? 'Kigali, Rwanda'}
          </p>
          <div className="flex shrink-0 items-center gap-6">
            {settings.contact_email ? (
              <a href={`mailto:${settings.contact_email}`} className="inline-flex items-center gap-2 transition hover:text-paper">
                <Mail className="h-3 w-3" strokeWidth={1.5} /> {settings.contact_email}
              </a>
            ) : null}
            {settings.contact_phone ? (
              <a href={`tel:${settings.contact_phone.replace(/\s+/g, '')}`} className="inline-flex items-center gap-2 transition hover:text-paper">
                <Phone className="h-3 w-3" strokeWidth={1.5} /> {settings.contact_phone}
              </a>
            ) : null}
          </div>
        </div>
      </div>

      <header
        className={cn(
          'sticky top-0 z-40 border-b bg-[#fbfaf6] transition-[background-color,border-color,box-shadow] duration-500',
          scrolled ? 'border-ink/10 shadow-[0_10px_30px_-24px_rgba(10,24,38,0.5)] backdrop-blur-md' : 'border-transparent',
        )}
      >
        <div className="shell flex h-16 items-center justify-between gap-4 lg:h-20">
          <Logo name="GLOBAL" />

          <nav className="hidden items-center gap-8 lg:flex" aria-label="Main navigation">
            {NAV.map((group) =>
              group.items ? (
                <div
                  key={group.label}
                  className="relative"
                  onMouseEnter={() => setOpenMenu(group.label)}
                  onMouseLeave={() => setOpenMenu(null)}
                  onBlur={(event) => {
                    if (!event.currentTarget.contains(event.relatedTarget as Node | null)) setOpenMenu(null);
                  }}
                  onKeyDown={(event) => {
                    if (event.key === 'Escape') setOpenMenu(null);
                  }}
                >
                  <button
                    type="button"
                    className={cn(
                      'flex items-center gap-1.5 py-2 font-mono text-[11px] font-bold uppercase tracking-[0.16em] transition',
                      isGroupActive(group) ? 'text-brass-700' : 'text-ink/75 hover:text-ink',
                    )}
                    aria-expanded={openMenu === group.label}
                    aria-haspopup="true"
                    onClick={() => setOpenMenu(group.label)}
                  >
                    {group.label}
                    <ChevronDown
                      className={cn('h-3 w-3 transition-transform duration-300', openMenu === group.label && 'rotate-180')}
                      strokeWidth={1.75}
                    />
                  </button>

                  {openMenu === group.label ? (
                    <div className="absolute left-1/2 top-full w-[52rem] max-w-[calc(100vw-2rem)] -translate-x-1/2 pt-3">
                      <div className="grid grid-cols-2 gap-1 border border-ink/10 bg-paper-light p-2 shadow-lift">
                        {group.items.map((item, index) => (
                          <Link
                            key={item.to}
                            to={item.to}
                            aria-current={location.pathname === item.to ? 'page' : undefined}
                            className="group flex items-start gap-4 px-4 py-3 transition-colors duration-300 hover:bg-paper"
                          >
                            <span className="mt-0.5 font-mono text-[9px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                            <span className="min-w-0">
                              <span className="block text-sm font-medium text-ink group-hover:text-brass-700">{item.label}</span>
                              <span className="mt-0.5 block text-xs leading-relaxed text-ink/50">{item.description}</span>
                            </span>
                          </Link>
                        ))}
                      </div>
                    </div>
                  ) : null}
                </div>
              ) : (
                <NavLink
                  key={group.to}
                  to={group.to!}
                  className={({ isActive }) =>
                    cn(
                      'py-2 font-mono text-[11px] font-bold uppercase tracking-[0.16em] transition',
                      isActive ? 'text-brass-700' : 'text-ink/75 hover:text-ink',
                    )
                  }
                >
                  {group.label}
                </NavLink>
              ),
            )}
          </nav>

          <div className="flex items-center gap-1">
            <Link to="/search" aria-label="Search the institute" className="p-2 text-ink/60 transition hover:text-ink">
              <Search className="h-[18px] w-[18px]" strokeWidth={1.5} />
            </Link>
            <Link
              to="/products"
              aria-label={`Shopping cart, ${count} items`}
              className="relative p-2 text-ink/60 transition hover:text-ink"
            >
              <ShoppingBag className="h-[18px] w-[18px]" strokeWidth={1.5} />
              {count > 0 ? (
                <span className="absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-brass-500 px-1 font-mono text-[9px] text-ink">
                  {count}
                </span>
              ) : null}
            </Link>

            {user ? (
              <Link
                to={homePath}
                className="ml-2 hidden items-center gap-2 bg-ink px-4 py-2.5 text-xs font-medium text-paper transition hover:bg-brass-400 hover:text-ink sm:inline-flex"
              >
                My portal <ArrowRight className="h-3.5 w-3.5" />
              </Link>
            ) : (
              <Link
                to="/get-started"
                className="group ml-2 hidden items-center gap-2 bg-ink px-5 py-2.5 text-xs font-bold text-paper transition hover:bg-brass-400 hover:text-ink sm:inline-flex"
              >
                Get started
                <ArrowRight
                  className="h-3.5 w-3.5 transition-transform duration-500 ease-editorial group-hover:translate-x-0.5"
                  strokeWidth={1.75}
                />
              </Link>
            )}

            <button
              type="button"
              className="ml-1 p-2 text-ink lg:hidden"
              onClick={() => setOpen(true)}
              aria-label="Open menu"
              aria-expanded={open}
            >
              <Menu className="h-5 w-5" strokeWidth={1.5} />
            </button>
          </div>
        </div>
        <ScrollProgress />
      </header>

      <main id="main-content" className="flex-1">
        <div key={location.pathname} className="page-enter">
          <Outlet />
        </div>
      </main>

      <footer className="relative overflow-hidden border-t border-ink/10 bg-paper text-ink grain">
        <div className="shell relative">
          <div className="grid gap-12 border-b border-ink/15 py-14 lg:grid-cols-12 lg:py-16">
            <div className="lg:col-span-5">
              <Logo />
              <p className="mt-6 max-w-sm text-sm leading-relaxed text-ink/65">
                {settings.institution_full_name ?? 'Global Institute of Research & Advisory'} — professional education,
                evidence-led research and institutional advisory services.
              </p>
              <div className="mt-8 flex flex-wrap gap-3">
                <Link
                  to="/contact"
                  className="inline-flex items-center gap-2 bg-ink px-5 py-3 text-xs font-medium text-paper transition hover:bg-brass-400 hover:text-ink"
                >
                  Start a conversation <ArrowRight className="h-3.5 w-3.5" />
                </Link>
                <Link
                  to="/request-service"
                  className="inline-flex items-center gap-2 bg-ink px-5 py-3 text-xs font-medium text-paper transition hover:bg-brass-400 hover:text-ink"
                >
                  Request a brief
                </Link>
              </div>
            </div>

            <div className="grid gap-10 sm:grid-cols-3 lg:col-span-7">
              <div>
                <p className="eyebrow text-brass-700">Explore</p>
                <ul className="mt-4 space-y-3 text-sm text-ink/70">
                  {EXPLORE.map(([label, to]) => (
                    <li key={to}>
                      <Link to={to} className="link-underline transition hover:text-ink">
                        {label}
                      </Link>
                    </li>
                  ))}
                </ul>
              </div>
              <div>
                <p className="eyebrow text-brass-700">Training &amp; engage</p>
                <ul className="mt-4 space-y-3 text-sm text-ink/70">
                  {STUDY.map(([label, to]) => (
                    <li key={to}>
                      <Link to={to} className="link-underline transition hover:text-ink">
                        {label}
                      </Link>
                    </li>
                  ))}
                </ul>
              </div>
              <div>
                <p className="eyebrow text-brass-700">Institute</p>
                <ul className="mt-4 space-y-3 text-sm text-ink/70">
                  {settings.contact_address ? <li className="leading-relaxed">{settings.contact_address}</li> : null}
                  {settings.contact_email ? (
                    <li>
                      <a href={`mailto:${settings.contact_email}`} className="link-underline transition hover:text-ink">
                        {settings.contact_email}
                      </a>
                    </li>
                  ) : null}
                  {settings.contact_phone ? (
                    <li>
                      <a href={`tel:${settings.contact_phone.replace(/\s+/g, '')}`} className="link-underline transition hover:text-ink">
                        {settings.contact_phone}
                      </a>
                    </li>
                  ) : null}
                  <li>
                    <Link to="/technical-support" className="link-underline transition hover:text-ink">
                      Technical support
                    </Link>
                  </li>
                </ul>
                <SocialLinks settings={settings} title="Social" className="mt-6" />
              </div>
            </div>
          </div>

          <div className="relative overflow-hidden py-10">
            <p
              aria-hidden="true"
              className="flex select-none items-baseline justify-between gap-4 font-display text-[clamp(2.6rem,10vw,9rem)] leading-[0.8] tracking-[-0.045em] text-ink/10"
            >
              <span>GLOBAL</span>
              <span className="italic">INSTITUTE</span>
            </p>
            <p className="mt-4 text-center font-mono text-[10px] tracking-[0.18em] text-ink/55">
              {settings.institution_full_name ?? 'Global Institute of Research & Advisory'}
            </p>
          </div>

          <div className="flex flex-col justify-between gap-4 border-t border-ink/15 py-5 font-mono text-[9px] uppercase tracking-[0.18em] text-ink/55 sm:flex-row sm:items-center">
            <p>
              © {new Date().getFullYear()} GLOBAL INSTITUTE · {settings.contact_address ?? 'Kigali, Rwanda'}
            </p>
            <div className="flex flex-wrap gap-5">
              <Link to="/privacy-policy" className="transition hover:text-ink">
                Privacy
              </Link>
              <Link to="/terms" className="transition hover:text-ink">
                Terms
              </Link>
              <Link to="/cookies" className="transition hover:text-ink">
                Cookies
              </Link>
              <button
                type="button"
                onClick={openCookieConsent}
                aria-haspopup="dialog"
                className="transition hover:text-ink"
              >
                Cookie settings
              </button>
            </div>
          </div>
        </div>
      </footer>

      {open ? (
        <div className="fixed inset-0 z-[60] flex flex-col bg-ink text-paper lg:hidden" role="dialog" aria-modal="true" aria-label="Site menu">
          <div className="shell flex h-16 shrink-0 items-center justify-between border-b border-paper/15">
            <Logo light name="GLOBAL" />
            <button
              type="button"
              onClick={() => setOpen(false)}
              aria-label="Close menu"
              className="p-2 text-paper/70 transition hover:text-paper"
              autoFocus
            >
              <X className="h-5 w-5" strokeWidth={1.5} />
            </button>
          </div>

          <nav className="flex-1 overflow-y-auto" aria-label="Mobile navigation">
            <div className="shell py-4">
              {NAV.map((group, groupIndex) => (
                <div key={group.label} className="border-b border-paper/10 py-5">
                  {group.items ? (
                    <>
                      <p className="eyebrow text-brass-300">
                        {String(groupIndex + 1).padStart(2, '0')} — {group.label}
                      </p>
                      <div className="mt-3 flex flex-col gap-2.5">
                        {group.items.map((item) => (
                          <Link
                            key={item.to}
                            to={item.to}
                            onClick={() => setOpen(false)}
                            className="font-display text-2xl leading-tight text-paper transition hover:text-brass-300"
                          >
                            {item.label}
                          </Link>
                        ))}
                      </div>
                    </>
                  ) : (
                    <Link
                      to={group.to!}
                      onClick={() => setOpen(false)}
                      className="flex items-baseline justify-between font-display text-2xl text-paper transition hover:text-brass-300"
                    >
                      {group.label}
                      <span className="font-mono text-[9px] uppercase tracking-[0.18em] text-paper/35">Enquiries</span>
                    </Link>
                  )}
                </div>
              ))}
            </div>
          </nav>

          <div className="shell shrink-0 border-t border-paper/15 py-5">
            <div className="flex gap-3">
              {user ? (
                <Link
                  to={homePath}
                  onClick={() => setOpen(false)}
                  className="flex flex-1 items-center justify-center gap-2 bg-ink px-4 py-3 text-sm font-medium text-paper transition hover:bg-brass-400 hover:text-ink"
                >
                  Open my portal <ArrowRight className="h-4 w-4" />
                </Link>
              ) : (
                <Link
                  to="/get-started"
                  onClick={() => setOpen(false)}
                  className="flex w-full items-center justify-center gap-2 bg-ink px-4 py-3 text-sm font-bold text-paper transition hover:bg-brass-400 hover:text-ink"
                >
                  Get started <ArrowRight className="h-4 w-4" />
                </Link>
              )}
            </div>
            <p className="mt-4 font-mono text-[9px] uppercase tracking-[0.18em] text-paper/35">
              {settings.contact_email ?? 'Global Institute'} · {settings.contact_phone ?? 'Kigali, Rwanda'}
            </p>
          </div>
        </div>
      ) : null}
    </div>
  );
}
