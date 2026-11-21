import { useEffect, useState, type ReactNode } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import {
  Bell,
  BookOpen,
  CalendarClock,
  CheckCircle2,
  ChevronDown,
  CreditCard,
  FileText,
  FolderOpen,
  GraduationCap,
  LayoutDashboard,
  LogOut,
  Mail,
  Menu,
  MessageSquare,
  Package,
  ReceiptText,
  Settings,
  ShieldCheck,
  ShoppingCart,
  Users,
  Wallet,
  X,
} from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { api } from '../lib/api';
import { relativeTime } from '../lib/format';
import type { Notification } from '../types';
import { Avatar, LoadingBlock } from './common';
import { Button, cn } from './ui';

interface NavItem {
  to: string;
  label: string;
  icon: ReactNode;
  permission?: string;
  end?: boolean;
}

interface NavGroup {
  label: string;
  items: NavItem[];
}

const studentNav: NavGroup[] = [
  {
    label: 'Learning',
    items: [
      { to: '/dashboard', label: 'Dashboard', icon: <LayoutDashboard className="h-4 w-4" />, end: true },
      { to: '/my-courses', label: 'My courses', icon: <BookOpen className="h-4 w-4" /> },
      { to: '/resources', label: 'Resources', icon: <FolderOpen className="h-4 w-4" /> },
      { to: '/zoom-classes', label: 'Live classes', icon: <CalendarClock className="h-4 w-4" /> },
      { to: '/certificates', label: 'Certificates', icon: <GraduationCap className="h-4 w-4" /> },
    ],
  },
  {
    label: 'Account',
    items: [
      { to: '/my-services', label: 'My services', icon: <ShieldCheck className="h-4 w-4" /> },
      { to: '/orders', label: 'Orders & invoices', icon: <ReceiptText className="h-4 w-4" /> },
      { to: '/chat', label: 'Messages', icon: <MessageSquare className="h-4 w-4" /> },
      { to: '/profile', label: 'Profile', icon: <Settings className="h-4 w-4" /> },
    ],
  },
];

const adminNav: NavGroup[] = [
  {
    label: 'Overview',
    items: [
      { to: '/admin', label: 'Dashboard', icon: <LayoutDashboard className="h-4 w-4" />, end: true },
      { to: '/admin/analytics', label: 'Analytics', icon: <BookOpen className="h-4 w-4" />, permission: 'view_analytics' },
    ],
  },
  {
    label: 'Operations',
    items: [
      { to: '/admin/orders', label: 'Orders', icon: <ReceiptText className="h-4 w-4" />, permission: 'manage_orders' },
      { to: '/admin/payments', label: 'Payments to confirm', icon: <Wallet className="h-4 w-4" />, permission: 'manage_payments' },
      { to: '/admin/enrollments', label: 'Enrollments', icon: <GraduationCap className="h-4 w-4" />, permission: 'manage_enrollments' },
      { to: '/admin/service-requests', label: 'Service requests', icon: <ShieldCheck className="h-4 w-4" />, permission: 'manage_service_requests' },
      { to: '/admin/service-payments', label: 'Service payments', icon: <Wallet className="h-4 w-4" />, permission: 'manage_payments' },
      { to: '/admin/product-orders', label: 'Product orders', icon: <Package className="h-4 w-4" />, permission: 'manage_product_orders' },
      { to: '/admin/students', label: 'Students', icon: <Users className="h-4 w-4" />, permission: 'manage_students' },
    ],
  },
  {
    label: 'Catalogue',
    items: [
      { to: '/admin/courses', label: 'Courses', icon: <BookOpen className="h-4 w-4" />, permission: 'manage_courses' },
      { to: '/admin/categories', label: 'Course categories', icon: <FolderOpen className="h-4 w-4" />, permission: 'manage_categories' },
      { to: '/admin/service-categories', label: 'Service categories', icon: <FolderOpen className="h-4 w-4" />, permission: 'manage_categories' },
      { to: '/admin/services', label: 'Services', icon: <ShieldCheck className="h-4 w-4" />, permission: 'manage_services' },
      { to: '/admin/products', label: 'Products', icon: <ShoppingCart className="h-4 w-4" />, permission: 'manage_products' },
      { to: '/admin/zoom', label: 'Zoom schedule', icon: <CalendarClock className="h-4 w-4" />, permission: 'manage_zoom' },
    ],
  },
  {
    label: 'Institution',
    items: [
      { to: '/admin/publications', label: 'Publications', icon: <FileText className="h-4 w-4" />, permission: 'manage_publications' },
      { to: '/admin/banners', label: 'Banners', icon: <FileText className="h-4 w-4" />, permission: 'manage_banners' },
      { to: '/admin/team', label: 'Team', icon: <Users className="h-4 w-4" />, permission: 'manage_team' },
      { to: '/admin/videos', label: 'Videos', icon: <BookOpen className="h-4 w-4" />, permission: 'manage_videos' },
      { to: '/admin/resources', label: 'Student resources', icon: <FolderOpen className="h-4 w-4" />, permission: 'manage_resources' },
      { to: '/admin/messages', label: 'Messages', icon: <Mail className="h-4 w-4" />, permission: 'manage_messages' },
      { to: '/admin/managers', label: 'Managers', icon: <Users className="h-4 w-4" />, permission: 'manage_managers' },
      { to: '/admin/settings', label: 'Settings', icon: <Settings className="h-4 w-4" />, permission: 'manage_settings' },
      { to: '/admin/chat', label: 'Staff chat', icon: <MessageSquare className="h-4 w-4" />, permission: 'chat' },
    ],
  },
];

const managerNav: NavGroup[] = [
  {
    label: 'Overview',
    items: [
      { to: '/manager', label: 'Dashboard', icon: <LayoutDashboard className="h-4 w-4" />, end: true },
      { to: '/manager/analytics', label: 'Analytics', icon: <BookOpen className="h-4 w-4" />, permission: 'view_analytics' },
    ],
  },
  {
    label: 'Operations',
    items: [
      { to: '/manager/courses', label: 'Courses', icon: <BookOpen className="h-4 w-4" />, permission: 'manage_courses' },
      { to: '/manager/zoom', label: 'Zoom schedule', icon: <CalendarClock className="h-4 w-4" />, permission: 'manage_zoom' },
      { to: '/manager/orders', label: 'Orders', icon: <ReceiptText className="h-4 w-4" />, permission: 'manage_orders' },
      { to: '/manager/payments', label: 'Payments to confirm', icon: <Wallet className="h-4 w-4" />, permission: 'manage_payments' },
      { to: '/manager/students', label: 'Students', icon: <Users className="h-4 w-4" />, permission: 'manage_students' },
      { to: '/manager/enrollments', label: 'Enrollments', icon: <GraduationCap className="h-4 w-4" />, permission: 'manage_enrollments' },
      { to: '/manager/chat', label: 'Messages', icon: <MessageSquare className="h-4 w-4" />, permission: 'chat' },
      { to: '/manager/settings', label: 'Settings', icon: <Settings className="h-4 w-4" /> },
    ],
  },
];

export function PortalLayout() {
  const { user, loading, logout, can } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [unread, setUnread] = useState(0);
  const [notifOpen, setNotifOpen] = useState(false);
  const [menuOpen, setMenuOpen] = useState(false);

  useEffect(() => {
    setDrawerOpen(false);
    setNotifOpen(false);
    setMenuOpen(false);
    window.scrollTo({ top: 0, behavior: 'instant' as ScrollBehavior });
  }, [location.pathname]);

  const loadNotifications = () => {
    api
      .get<{ items: Notification[]; unread: number }>('/notifications')
      .then((result) => {
        setNotifications(result.items);
        setUnread(result.unread);
      })
      .catch(() => undefined);
  };

  useEffect(() => {
    if (!user) return;
    loadNotifications();
    const timer = window.setInterval(loadNotifications, 60000);
    return () => window.clearInterval(timer);
  }, [user]);

  if (loading) return <LoadingBlock label="Preparing your portal…" className="min-h-screen" />;
  if (!user) return null;

  const groups = user.role === 'admin' ? adminNav : user.role === 'manager' ? managerNav : studentNav;
  const roleLabel = user.role === 'admin' ? 'Administrator' : user.role === 'manager' ? 'Manager' : 'Student';

  const visibleGroups = groups
    .map((group) => ({ ...group, items: group.items.filter((item) => !item.permission || can(item.permission)) }))
    .filter((group) => group.items.length > 0);

  const markAllRead = async () => {
    await api.post('/notifications/read-all').catch(() => undefined);
    loadNotifications();
  };

  const sidebar = (
    <div className="flex h-full flex-col">
      <div className="border-b border-white/10 px-5 py-4">
        <Link to="/" className="flex items-center gap-2.5">
          <img src="/logo-512.png" alt="" className="h-9 w-9 rounded-full" />
          <span>
            <span className="block font-serif text-base font-semibold text-white">GLOBAL Institute</span>
            <span className="block text-[10px] uppercase tracking-[0.16em] text-white/50">{roleLabel} portal</span>
          </span>
        </Link>
      </div>
      <nav className="flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Portal navigation">
        {visibleGroups.map((group) => (
          <div key={group.label}>
            <p className="px-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-white/40">{group.label}</p>
            <div className="mt-1.5 space-y-0.5">
              {group.items.map((item) => (
                <NavLink
                  key={item.to}
                  to={item.to}
                  end={item.end}
                  className={({ isActive }) =>
                    cn(
                      'flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm transition',
                      isActive ? 'bg-white/10 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white',
                    )
                  }
                >
                  {item.icon}
                  {item.label}
                </NavLink>
              ))}
            </div>
          </div>
        ))}
      </nav>
      <div className="border-t border-white/10 p-3">
        <Link to="/" className="flex items-center gap-2 rounded-lg px-2.5 py-2 text-sm text-white/60 hover:bg-white/5 hover:text-white">
          <LayoutDashboard className="h-4 w-4" /> Public website
        </Link>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen bg-navy-50">
      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 bg-navy-950 lg:block">{sidebar}</aside>

      {drawerOpen ? (
        <div className="fixed inset-0 z-40 lg:hidden">
          <div className="absolute inset-0 bg-navy-950/60" onClick={() => setDrawerOpen(false)} />
          <aside className="absolute inset-y-0 left-0 w-72 bg-navy-950">
            <button
              type="button"
              onClick={() => setDrawerOpen(false)}
              className="absolute right-2 top-3 rounded p-2 text-white/70"
              aria-label="Close navigation"
            >
              <X className="h-5 w-5" />
            </button>
            {sidebar}
          </aside>
        </div>
      ) : null}

      <div className="lg:pl-64">
        <header className="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-navy-100 bg-white px-4 sm:px-6">
          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={() => setDrawerOpen(true)}
              className="rounded-lg p-2 text-navy-600 hover:bg-navy-50 lg:hidden"
              aria-label="Open navigation"
            >
              <Menu className="h-5 w-5" />
            </button>
            <p className="text-sm text-navy-500">
              {roleLabel} workspace
              <span className="ml-2 hidden text-xs text-navy-400 sm:inline">Signed in as {user.email}</span>
            </p>
          </div>

          <div className="flex items-center gap-1.5">
            <div className="relative">
              <button
                type="button"
                onClick={() => setNotifOpen((value) => !value)}
                className="relative rounded-lg p-2 text-navy-600 hover:bg-navy-50"
                aria-label={`Notifications, ${unread} unread`}
              >
                <Bell className="h-5 w-5" />
                {unread > 0 ? (
                  <span className="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-gold-500 px-1 text-[10px] font-semibold text-navy-950">
                    {unread}
                  </span>
                ) : null}
              </button>
              {notifOpen ? (
                <div className="absolute right-0 mt-2 w-80 overflow-hidden rounded-xl border border-navy-100 bg-white shadow-xl">
                  <div className="flex items-center justify-between border-b border-navy-100 px-3 py-2">
                    <p className="text-sm font-semibold text-navy-800">Notifications</p>
                    <button type="button" onClick={markAllRead} className="text-xs font-medium text-royal-700 hover:underline">
                      Mark all read
                    </button>
                  </div>
                  <div className="max-h-80 overflow-y-auto">
                    {notifications.length === 0 ? (
                      <p className="px-3 py-6 text-center text-sm text-navy-400">No notifications yet.</p>
                    ) : (
                      notifications.slice(0, 12).map((item) => (
                        <Link
                          key={item.id}
                          to={item.link || '#'}
                          onClick={() => {
                            if (!item.is_read) api.post(`/notifications/${item.id}/read`).then(loadNotifications).catch(() => undefined);
                            setNotifOpen(false);
                          }}
                          className={cn('block border-b border-navy-50 px-3 py-2.5 hover:bg-navy-50', !item.is_read && 'bg-royal-50/40')}
                        >
                          <p className="text-sm font-medium text-navy-800">{item.title}</p>
                          <p className="mt-0.5 line-clamp-2 text-xs text-navy-500">{item.message}</p>
                          <p className="mt-1 text-[10px] uppercase tracking-wide text-navy-400">{relativeTime(item.created_at)}</p>
                        </Link>
                      ))
                    )}
                  </div>
                </div>
              ) : null}
            </div>

            <div className="relative">
              <button
                type="button"
                onClick={() => setMenuOpen((value) => !value)}
                className="flex items-center gap-2 rounded-lg px-1.5 py-1.5 hover:bg-navy-50"
                aria-label="Account menu"
              >
                <Avatar name={user.full_name} />
                <span className="hidden text-left sm:block">
                  <span className="block max-w-[10rem] truncate text-sm font-medium text-navy-800">{user.full_name}</span>
                  <span className="block text-[10px] uppercase tracking-wide text-navy-400">{roleLabel}</span>
                </span>
                <ChevronDown className="hidden h-3.5 w-3.5 text-navy-400 sm:block" />
              </button>
              {menuOpen ? (
                <div className="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-navy-100 bg-white py-1 shadow-xl">
                  <Link to={user.role === 'admin' ? '/admin/settings' : user.role === 'manager' ? '/manager/settings' : '/profile'} className="block px-3 py-2 text-sm text-navy-700 hover:bg-navy-50">
                    Account settings
                  </Link>
                  <button
                    type="button"
                    onClick={async () => {
                      await logout();
                      navigate('/login');
                    }}
                    className="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50"
                  >
                    <LogOut className="h-4 w-4" /> Sign out
                  </button>
                </div>
              ) : null}
            </div>
          </div>
        </header>

        <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:py-8">
          <Outlet />
        </main>
      </div>
    </div>
  );
}

export function PortalSection({ title, action, children }: { title: string; action?: ReactNode; children: ReactNode }) {
  return (
    <section>
      <div className="mb-3 flex items-center justify-between gap-3">
        <h2 className="font-serif text-lg font-semibold text-navy-950">{title}</h2>
        {action}
      </div>
      {children}
    </section>
  );
}

export function PortalButtonLink({ to, children }: { to: string; children: ReactNode }) {
  return (
    <Link to={to} className="text-sm font-medium text-royal-700 hover:underline">
      {children}
    </Link>
  );
}

export function PaymentIcon() {
  return <CreditCard className="h-4 w-4" />;
}

export function CheckMark({ done }: { done: boolean }) {
  return <CheckCircle2 className={cn('h-4 w-4', done ? 'text-emerald-600' : 'text-navy-300')} />;
}

export function PortalLinkButton({ to, children }: { to: string; children: ReactNode }) {
  return (
    <Link to={to}>
      <Button variant="secondary" size="sm">
        {children}
      </Button>
    </Link>
  );
}
