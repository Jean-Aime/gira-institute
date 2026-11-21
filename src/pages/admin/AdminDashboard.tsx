import type * as React from 'react';
import { useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { BookOpen, CreditCard, GraduationCap, Package, ReceiptText, ShieldCheck, TrendingUp, Users, Wallet } from 'lucide-react';
import { api } from '../../lib/api';
import { compactCurrency, currency, relativeTime, titleCase } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import type { DashboardStats } from '../../types';
import { BarList, LineChart } from '../../components/charts';
import { EmptyBlock, ErrorBlock, LoadingBlock, PageHeader, StatCard, TableShell, Td, Th } from '../../components/common';
import { useToast, Button, Card, Field, Select, Textarea, Input } from '../../components/ui';
import { useAuth } from '../../contexts/AuthContext';

interface DashboardData {
  stats: DashboardStats;
  recent_orders: { id: number; invoice_number: string; amount: number; currency: string; payment_status: string; order_status: string; order_type: string; created_at: string; student: string | null; course_title: string | null }[];
  recent_activity: { id?: number; action: string; created_at: string; admin?: string; user_id?: number }[];
  monthly_revenue: { month: string; revenue: number }[];
}

export function AdminDashboardPage() {
  const { user } = useAuth();
  const location = useLocation();
  const base = location.pathname.startsWith('/manager') ? '/manager' : '/admin';
  const { data, loading, error, reload } = useApi<DashboardData>('/admin/dashboard');

  if (loading) return <LoadingBlock label="Loading operational data…" />;
  if (error || !data) return <ErrorBlock message={error ?? 'Dashboard unavailable.'} onRetry={reload} />;
  const stats = data.stats;

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow={user?.role === 'manager' ? 'Manager portal' : 'Administrator portal'}
        title="Institute operations"
        description="Live operational indicators from the institution database."
        actions={<Link to={`${base}/analytics`}><Button variant="secondary">Open analytics</Button></Link>}
      />

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Students" value={stats.students ?? 0} hint={`${stats.students_active ?? 0} active`} icon={<Users className="h-4 w-4" />} />
        <StatCard label="Enrollments" value={stats.enrollments ?? 0} hint={`${stats.enrollments_pending ?? 0} pending`} icon={<GraduationCap className="h-4 w-4" />} tone="cyan" />
        <StatCard label="Revenue confirmed" value={compactCurrency(stats.revenue)} hint="Paid course & service orders" icon={<Wallet className="h-4 w-4" />} tone="gold" />
        <StatCard label="Pending payments" value={stats.payments_pending ?? 0} hint={`${stats.payments_awaiting_confirmation ?? 0} reported by students`} icon={<CreditCard className="h-4 w-4" />} tone="navy" />
      </div>

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Active courses" value={stats.courses_active ?? 0} hint={`${stats.courses ?? 0} in catalogue`} icon={<BookOpen className="h-4 w-4" />} />
        <StatCard label="Service requests" value={stats.service_requests_open ?? 0} hint={`${stats.service_requests ?? 0} all time`} icon={<ShieldCheck className="h-4 w-4" />} tone="cyan" />
        <StatCard label="Product orders" value={stats.product_orders ?? 0} hint={`${stats.low_stock ?? 0} low-stock products`} icon={<Package className="h-4 w-4" />} tone="gold" />
        <StatCard label="Unread messages" value={stats.unread_messages ?? 0} hint={`${stats.open_tickets ?? 0} open support tickets`} icon={<ReceiptText className="h-4 w-4" />} tone="navy" />
      </div>

      <div className="grid gap-5 lg:grid-cols-[1.3fr_0.7fr]">
        <Card className="p-5">
          <div className="flex items-center justify-between">
            <h2 className="font-serif text-lg font-semibold">Revenue trend</h2>
            <span className="text-xs text-navy-400">Confirmed payments by month</span>
          </div>
          <LineChart
            className="mt-4"
            points={data.monthly_revenue.map((point) => ({ label: point.month.slice(5), value: point.revenue }))}
            format={(value) => currency(value)}
          />
        </Card>
        <Card className="p-5">
          <h2 className="font-serif text-lg font-semibold">Operational health</h2>
          <div className="mt-4 space-y-4">
            <BarList
              points={[
                { label: 'Pending payments', value: stats.payments_pending ?? 0 },
                { label: 'Pending enrollments', value: stats.enrollments_pending ?? 0 },
                { label: 'Open service requests', value: stats.service_requests_open ?? 0 },
                { label: 'Unread contact messages', value: stats.unread_messages ?? 0 },
              ]}
              emptyLabel="No outstanding work."
            />
          </div>
          <div className="mt-5 border-t border-navy-100 pt-4">
            <Link to={`${base}/payments`} className="block text-sm font-medium text-royal-700 hover:underline">Confirm payments ({stats.payments_awaiting_confirmation ?? 0} waiting) →</Link>
            <Link to={`${base}/orders`} className="mt-2 block text-sm font-medium text-royal-700 hover:underline">Review orders →</Link>
          </div>
        </Card>
      </div>

      <div className="grid gap-5 lg:grid-cols-[1.4fr_0.6fr]">
        <Card className="overflow-hidden">
          <div className="flex items-center justify-between px-5 py-4">
            <h2 className="font-serif text-lg font-semibold">Recent orders</h2>
            <Link to={`${base}/orders`} className="text-sm font-medium text-royal-700 hover:underline">All orders</Link>
          </div>
          {data.recent_orders.length === 0 ? (
            <p className="px-5 pb-6 text-sm text-navy-400">No orders recorded.</p>
          ) : (
            <TableShell className="rounded-none border-x-0 border-b-0 shadow-none">
              <thead><tr><Th>Reference</Th><Th>Customer</Th><Th>Item</Th><Th>Amount</Th><Th>Payment</Th></tr></thead>
              <tbody>
                {data.recent_orders.map((order) => (
                  <tr key={order.id}>
                    <Td><Link to={`${base}/orders?q=${order.invoice_number}`} className="font-medium text-royal-700 hover:underline">{order.invoice_number || `#${order.id}`}</Link></Td>
                    <Td>{order.student ?? '—'}</Td>
                    <Td>{order.course_title ?? titleCase(order.order_type)}</Td>
                    <Td>{currency(order.amount, order.currency)}</Td>
                    <Td className="capitalize">{order.payment_status}</Td>
                  </tr>
                ))}
              </tbody>
            </TableShell>
          )}
        </Card>

        <Card className="p-5">
          <h2 className="font-serif text-lg font-semibold">Recent activity</h2>
          {data.recent_activity.length === 0 ? (
            <p className="mt-3 text-sm text-navy-400">No audit records yet.</p>
          ) : (
            <ul className="mt-3 space-y-3">
              {data.recent_activity.map((item, index) => (
                <li key={index} className="border-l-2 border-royal-100 pl-3">
                  <p className="text-sm text-navy-700">{titleCase(item.action.replace(/[._]/g, ' '))}</p>
                  <p className="text-xs text-navy-400">{item.admin ? `${item.admin} · ` : ''}{relativeTime(item.created_at)}</p>
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>
    </div>
  );
}

interface AnalyticsData {
  range_days: number;
  totals: { revenue: number; orders: number; enrollments: number; new_students: number; page_views: number };
  series: {
    orders: { day: string; orders: number; revenue: number }[];
    enrollments: { day: string; total: number }[];
    page_views: { day: string; total: number }[];
  };
  top_pages: { page_url: string; views: number }[];
  top_courses: { id: number; title: string; enrollments: number; revenue: number }[];
  top_services: { id: number; name: string; requests: number }[];
  product_sales: { id: number; name: string; units_sold: number; revenue: number }[];
}

export function AdminAnalyticsPage() {
  const [range, setRange] = useState(30);
  const { data, loading, error, reload } = useApi<AnalyticsData>(`/admin/analytics?range=${range}`, [range]);

  return (
    <div className="space-y-5">
      <PageHeader
        title="Analytics"
        description="Reporting based on recorded institutional activity. No estimated or fabricated figures."
        actions={
          <Select value={range} onChange={(event) => setRange(Number(event.target.value))} className="w-36">
            <option value={7}>Last 7 days</option>
            <option value={30}>Last 30 days</option>
            <option value={90}>Last 90 days</option>
            <option value={365}>Last year</option>
          </Select>
        }
      />
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : data ? (
        <>
          <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <StatCard label="Confirmed revenue" value={compactCurrency(data.totals.revenue)} icon={<Wallet className="h-4 w-4" />} tone="gold" />
            <StatCard label="Orders" value={data.totals.orders} icon={<ReceiptText className="h-4 w-4" />} />
            <StatCard label="Enrollments" value={data.totals.enrollments} icon={<GraduationCap className="h-4 w-4" />} tone="cyan" />
            <StatCard label="New students" value={data.totals.new_students} icon={<Users className="h-4 w-4" />} tone="navy" />
            <StatCard label="Page views" value={data.totals.page_views} icon={<TrendingUp className="h-4 w-4" />} />
          </div>

          <div className="grid gap-5 lg:grid-cols-2">
            <Card className="p-5">
              <h2 className="font-serif text-lg font-semibold">Confirmed revenue</h2>
              <LineChart className="mt-3" points={data.series.orders.map((point) => ({ label: point.day.slice(5), value: Number(point.revenue) }))} format={(value) => currency(value)} />
            </Card>
            <Card className="p-5">
              <h2 className="font-serif text-lg font-semibold">Enrollments</h2>
              <LineChart className="mt-3" points={data.series.enrollments.map((point) => ({ label: point.day.slice(5), value: Number(point.total) }))} />
            </Card>
            <Card className="p-5">
              <h2 className="font-serif text-lg font-semibold">Website traffic</h2>
              <LineChart className="mt-3" points={data.series.page_views.map((point) => ({ label: point.day.slice(5), value: Number(point.total) }))} />
            </Card>
            <Card className="p-5">
              <h2 className="font-serif text-lg font-semibold">Top pages</h2>
              <div className="mt-3"><BarList points={data.top_pages.map((page) => ({ label: page.page_url, value: Number(page.views) }))} /></div>
            </Card>
          </div>

          <div className="grid gap-5 lg:grid-cols-3">
            <Card className="p-5">
              <h2 className="font-serif text-lg font-semibold">Course demand</h2>
              <div className="mt-3"><BarList points={data.top_courses.map((course) => ({ label: course.title, value: Number(course.enrollments) }))} /></div>
            </Card>
            <Card className="p-5">
              <h2 className="font-serif text-lg font-semibold">Advisory demand</h2>
              <div className="mt-3"><BarList points={data.top_services.map((service) => ({ label: service.name, value: Number(service.requests) }))} /></div>
            </Card>
            <Card className="p-5">
              <h2 className="font-serif text-lg font-semibold">Product performance</h2>
              <div className="mt-3"><BarList points={data.product_sales.map((product) => ({ label: product.name, value: Number(product.units_sold) }))} /></div>
            </Card>
          </div>
          {data.top_pages.length === 0 && data.top_courses.length === 0 ? (
            <EmptyBlock title="Analytics will populate as activity is recorded" description="Page views, enrolments and orders are counted from the institution database." />
          ) : null}
        </>
      ) : null}
    </div>
  );
}

const LONG_KEYS = new Set(['about_intro', 'about_mission', 'about_vision', 'about_values', 'mobile_money_details', 'bank_details', 'payment_instructions_note', 'privacy_policy', 'terms_of_service', 'cookie_policy', 'homepage_intro']);
const ADDITIONAL_CONTENT_SETTINGS: Record<string, string> = {
  about_intro: '',
  homepage_intro: '',
  privacy_policy: '',
  terms_of_service: '',
  cookie_policy: '',
};

export function AdminSettingsPage() {
  const { data, loading, error, reload } = useApi<{ settings: Record<string, string> }>('/admin/settings');
  const [values, setValues] = useState<Record<string, string> | null>(null);
  const [busy, setBusy] = useState(false);
  const { push } = useToast();

  const settings = values ?? { ...ADDITIONAL_CONTENT_SETTINGS, ...(data?.settings ?? {}) };
  const keys = Object.keys(settings).sort();

  const save = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    try {
      const response = await api.put<{ settings: Record<string, string> }>('/admin/settings', { settings });
      setValues(response.settings);
      push('Settings saved.');
      reload();
    } catch (err) {
      push(err instanceof Error ? err.message : 'Settings could not be saved.', 'error');
    } finally {
      setBusy(false);
    }
  };

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={reload} />;

  return (
    <div className="space-y-5">
      <PageHeader title="Platform settings" description="Institutional identity, contact details, payment instructions and policy content used across the platform." />
      <form onSubmit={save}>
        <Card className="p-5">
          <div className="grid gap-4 md:grid-cols-2">
            {keys.map((key) => (
              <Field key={key} label={titleCase(key)} className={LONG_KEYS.has(key) ? 'md:col-span-2' : undefined}>
                {LONG_KEYS.has(key) ? (
                  <Textarea rows={key.startsWith('about') ? 4 : 3} value={settings[key]} onChange={(event) => setValues({ ...settings, [key]: event.target.value })} />
                ) : (
                  <Input value={settings[key]} onChange={(event) => setValues({ ...settings, [key]: event.target.value })} />
                )}
              </Field>
            ))}
          </div>
          <div className="mt-5 flex items-center justify-between border-t border-navy-100 pt-4">
            <p className="text-xs text-navy-400">Changes are written to the institution database and audited.</p>
            <Button type="submit" loading={busy}>Save settings</Button>
          </div>
        </Card>
      </form>
    </div>
  );
}
