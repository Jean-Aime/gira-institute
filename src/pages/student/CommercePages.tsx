import type * as React from 'react';
import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  ArrowLeft,
  CheckCircle2,
  Download,
  ExternalLink,
  FileText,
  Package,
  ReceiptText,
  ShoppingBag,
  Wallet,
} from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useCart } from '../../contexts/CartContext';
import { ApiError, api } from '../../lib/api';
import { currency, formatDate, titleCase } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import { orderInvoicePath, orderPaymentPath, servicePaymentPath } from '../../lib/orderLinks';
import type { Course, Order, ProductOrder, ServiceRequest } from '../../types';
import { EmptyBlock, ErrorBlock, LoadingBlock, PageHeader, StatusBadge } from '../../components/common';
import { openWhatsApp, WHATSAPP_CONTACTS } from '../../components/WhatsAppLinks';
import { Alert, Badge, Button, Card, Field, Input, Modal, Select, Textarea, useToast } from '../../components/ui';

interface PaymentInfo {
  method: string;
  instructions: string;
  amount?: number;
  currency?: string;
}

export function CheckoutPage() {
  const { id } = useParams();
  const courseKey = String(id ?? '');
  const { data: course, loading, error } = useApi<Course>(/^[a-z0-9][a-z0-9-]*$/i.test(courseKey) ? `/courses/${courseKey}` : null);
  const [method, setMethod] = useState<'mobile_money' | 'bank_transfer'>('mobile_money');
  const [result, setResult] = useState<{ order: Order; payment: PaymentInfo; reused: boolean } | null>(null);
  const [failure, setFailure] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setFailure(null);
    try {
      const targetCourseId = course?.id;
      if (!targetCourseId) {
        setFailure('This course could not be loaded. Reload the page and try again.');
        return;
      }
      const response = await api.post<any>('/me/enrollments', { course_id: targetCourseId, payment_method: method });
      setResult(response);
      openWhatsApp(
        WHATSAPP_CONTACTS[0].number,
        `Hello, I placed course order ${response.order.reference} for "${course.title}". Please assist me with my enrolment.`,
      );
    } catch (err) {
      setFailure(err instanceof ApiError ? err.message : 'Enrolment could not be created.');
    } finally {
      setBusy(false);
    }
  };

  if (loading) return <LoadingBlock />;
  if (!/^[a-z0-9][a-z0-9-]*$/i.test(courseKey)) return <div className="mx-auto max-w-3xl"><ErrorBlock message="This course address is not valid. Open the course from the catalogue and try again." /></div>;
  if (error || !course) return <div className="mx-auto max-w-3xl"><ErrorBlock message={error ?? 'Course not found.'} /></div>;

  if (result) {
    return (
      <div className="mx-auto max-w-2xl space-y-4">
        <PageHeader title="Enrolment created" description="Your place is reserved while the institute confirms your payment." />
        <Card className="p-6 text-center">
          <CheckCircle2 className="mx-auto h-12 w-12 text-emerald-600" />
          <h2 className="mt-3 font-serif text-2xl font-semibold">{course.title}</h2>
          <p className="mt-1 text-sm text-navy-500">Order <strong>{result.order.reference}</strong> · {currency(course.price, course.currency)}</p>
          <div className="mt-5 rounded-lg bg-navy-50 p-4 text-left text-sm text-navy-700">
            <p className="font-medium">Payment instructions</p>
            <p className="mt-1 whitespace-pre-line">{result.payment.instructions}</p>
          </div>
          <div className="mt-4 rounded-lg border border-royal-200 bg-royal-50/50 p-4 text-left">
            <p className="text-sm font-medium text-navy-900">Already paid? Tell the institute.</p>
            <p className="mt-1 text-xs text-navy-600">Send the Mobile Money or bank reference so staff can match your transfer. Your course unlocks the moment they confirm it.</p>
            <Link to={orderPaymentPath(result.order)} className="mt-3 inline-flex"><Button size="sm">Report my payment</Button></Link>
          </div>
          <p className="mt-3 text-xs text-navy-400">Course access is granted after an authorised staff member confirms your payment.</p>
          <div className="mt-4 rounded-lg border border-navy-100 p-4 text-left">
            <p className="text-sm font-medium text-navy-900">Need help with your enrolment?</p>
            <p className="mt-1 text-xs text-navy-500">Your prepared WhatsApp message should open automatically. If it was blocked, use the button below.</p>
            <Button
              size="sm"
              className="mt-3"
              onClick={() => openWhatsApp(
                WHATSAPP_CONTACTS[0].number,
                `Hello, I placed course order ${result.order.reference} for "${course.title}". Please assist me with my enrolment.`,
              )}
            >
              Open WhatsApp
            </Button>
          </div>
          <div className="mt-5 flex flex-wrap justify-center gap-2">
            <Link to="/orders"><Button>View my orders</Button></Link>
            <a href={`/api/me/invoices/${result.order.id}`} target="_blank" rel="noreferrer"><Button variant="secondary">Open invoice</Button></a>
            <Link to="/my-courses"><Button variant="ghost">My courses</Button></Link>
          </div>
        </Card>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-3xl space-y-5">
      <Link to={`/courses/${course.slug ?? course.id}`} className="inline-flex items-center gap-1 text-sm text-navy-500 hover:text-royal-700"><ArrowLeft className="h-4 w-4" /> Back to course</Link>
      <PageHeader title="Course checkout" description="Confirm your enrolment and choose a payment method." />
      <div className="grid gap-4 md:grid-cols-[1.2fr_0.8fr]">
        <Card className="p-5">
          <form onSubmit={submit} className="space-y-4">
            {failure ? <Alert tone="danger">{failure}</Alert> : null}
            <div className="rounded-lg border border-navy-100 p-4">
              <p className="font-medium text-navy-900">{course.title}</p>
              <p className="mt-1 text-sm text-navy-500">{course.summary}</p>
              <p className="mt-2 text-xs text-navy-400">{course.duration ?? 'Flexible duration'} · {titleCase(course.level)} · {titleCase(course.delivery_mode)}</p>
            </div>
            <div>
              <p className="text-sm font-medium text-navy-800">Payment method</p>
              <div className="mt-2 space-y-2">
                {[
                  ['mobile_money', 'Mobile Money', 'MTN MoMo Pay or Airtel Money'],
                  ['bank_transfer', 'Bank transfer', 'Bank of Kigali, BCR or COGEBANK'],
                ].map(([value, label, hint]) => (
                  <label key={value} className={`flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm ${method === value ? 'border-royal-500 bg-royal-50/60' : 'border-navy-200'}`}>
                    <input type="radio" name="payment" value={value} checked={method === value} onChange={() => setMethod(value as typeof method)} className="mt-1" />
                    <span>
                      <span className="block font-medium text-navy-800">{label}</span>
                      <span className="block text-xs text-navy-500">{hint}</span>
                    </span>
                  </label>
                ))}
              </div>
            </div>
            <p className="text-xs text-navy-400">The institute calculates the payable amount on the server. Payments are confirmed manually — no card details are collected.</p>
            <Button type="submit" className="w-full" loading={busy}>Create enrolment</Button>
          </form>
        </Card>
        <Card className="h-fit p-5">
          <p className="text-xs uppercase tracking-wide text-navy-400">Amount due</p>
          <p className="mt-1 font-serif text-3xl font-semibold text-navy-950">{currency(course.price, course.currency)}</p>
          <ul className="mt-4 space-y-2 border-t border-navy-100 pt-4 text-xs text-navy-600">
            <li className="flex gap-2"><CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> Full course access after confirmation</li>
            <li className="flex gap-2"><CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> Invoice issued immediately</li>
            <li className="flex gap-2"><CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> Certificate on completion</li>
          </ul>
        </Card>
      </div>
    </div>
  );
}

export function ProductCheckoutPage() {
  const { lines, total, clear } = useCart();
  const { user } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({ shipping_address: '', payment_method: 'mobile_money', notes: '' });
  const [result, setResult] = useState<{ order: { id: number; reference: string; total: number }; payment: PaymentInfo } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const response = await api.post<any>('/me/product-orders', {
        items: lines.map((line) => ({ product_id: line.product.id, quantity: line.quantity })),
        shipping_address: form.shipping_address,
        payment_method: form.payment_method,
        notes: form.notes,
      });
      setResult(response);
      clear();
      openWhatsApp(
        WHATSAPP_CONTACTS[0].number,
        `Hello, I placed product order ${response.order.reference}. Please assist me with my order.`,
      );
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Your order could not be placed.');
    } finally {
      setBusy(false);
    }
  };

  if (!user) {
    return <EmptyBlock title="Sign in to complete your order" action={<Link to={`/login?next=${encodeURIComponent('/checkout/products')}`}><Button>Sign in</Button></Link>} />;
  }

  if (result) {
    return (
      <div className="mx-auto max-w-2xl space-y-4">
        <Card className="p-6 text-center">
          <CheckCircle2 className="mx-auto h-12 w-12 text-emerald-600" />
          <h1 className="mt-3 font-serif text-2xl font-semibold">Order placed</h1>
          <p className="mt-1 text-sm text-navy-500">Reference <strong>{result.order.reference}</strong> · {currency(result.order.total)}</p>
          <div className="mt-4 rounded-lg bg-navy-50 p-4 text-left text-sm text-navy-700">
            <p className="font-medium">Payment instructions</p>
            <p className="mt-1 whitespace-pre-line">{result.payment.instructions}</p>
          </div>
          <p className="mt-3 text-xs text-navy-400">Your order will be processed after payment confirmation. Shipping details are managed by institute staff.</p>
          <div className="mt-4 rounded-lg border border-navy-100 p-4 text-left">
            <p className="text-sm font-medium text-navy-900">Need help with your order?</p>
            <p className="mt-1 text-xs text-navy-500">Your prepared WhatsApp message should open automatically. If it was blocked, use the button below.</p>
            <Button
              size="sm"
              className="mt-3"
              onClick={() => openWhatsApp(
                WHATSAPP_CONTACTS[0].number,
                `Hello, I placed product order ${result.order.reference}. Please assist me with my order.`,
              )}
            >
              Open WhatsApp
            </Button>
          </div>
          <div className="mt-5 flex justify-center gap-2">
            <Button onClick={() => navigate('/orders')}>View my orders</Button>
            <a href={`/api/me/invoices/${result.order.id}?type=product`} target="_blank" rel="noreferrer"><Button variant="secondary">Open invoice</Button></a>
          </div>
        </Card>
      </div>
    );
  }

  if (lines.length === 0) {
    return <EmptyBlock title="Your cart is empty" description="Add products from the institutional store to continue." action={<Link to="/products"><Button>Browse products</Button></Link>} />;
  }

  return (
    <div className="space-y-5">
      <PageHeader title="Product checkout" description="Confirm your order and payment method." actions={<Link to="/products"><Button variant="secondary">Continue shopping</Button></Link>} />
      <div className="grid gap-5 lg:grid-cols-[1.2fr_0.8fr]">
        <Card className="p-5">
          <form onSubmit={submit} className="space-y-4">
            {error ? <Alert tone="danger">{error}</Alert> : null}
            <div className="rounded-lg border border-navy-100">
              {lines.map((line) => (
                <div key={line.product.id} className="flex items-center justify-between gap-3 border-b border-navy-50 px-3 py-2.5 text-sm last:border-0">
                  <div>
                    <p className="font-medium text-navy-800">{line.product.name}</p>
                    <p className="text-xs text-navy-400">{line.quantity} × {currency(line.product.price, line.product.currency)}</p>
                  </div>
                  <span className="font-medium text-navy-800">{currency(line.product.price * line.quantity)}</span>
                </div>
              ))}
            </div>
            <Field label="Delivery / shipping address" required>
              <Textarea rows={3} value={form.shipping_address} onChange={(event) => setForm({ ...form, shipping_address: event.target.value })} required minLength={10} placeholder="Recipient, institution, street, district, city" />
            </Field>
            <Field label="Payment method">
              <Select value={form.payment_method} onChange={(event) => setForm({ ...form, payment_method: event.target.value })}>
                <option value="mobile_money">Mobile Money</option>
                <option value="bank_transfer">Bank transfer</option>
              </Select>
            </Field>
            <Field label="Order notes">
              <Textarea rows={3} value={form.notes} onChange={(event) => setForm({ ...form, notes: event.target.value })} placeholder="Delivery instructions or institutional purchase reference" />
            </Field>
            <Button type="submit" className="w-full" loading={busy}>Place order</Button>
            <p className="text-xs text-navy-400">Stock and prices are verified by the server when the order is created.</p>
          </form>
        </Card>
        <Card className="h-fit p-5">
          <p className="flex items-center gap-2 font-serif text-lg font-semibold"><ShoppingBag className="h-4 w-4" /> Order summary</p>
          <div className="mt-3 space-y-1.5 text-sm">
            {lines.map((line) => <div key={line.product.id} className="flex justify-between gap-3"><span className="truncate text-navy-500">{line.product.name} × {line.quantity}</span><span className="text-navy-800">{currency(line.product.price * line.quantity)}</span></div>)}
          </div>
          <div className="mt-3 flex justify-between border-t border-navy-100 pt-3 font-semibold"><span>Total</span><span>{currency(total)}</span></div>
        </Card>
      </div>
    </div>
  );
}

export function OrdersPage() {
  const [tab, setTab] = useState<'orders' | 'products'>('orders');
  const { data, loading, error, reload } = useApi<{ orders: Order[]; product_orders: ProductOrder[] }>('/me/orders');

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={reload} />;

  return (
    <div className="space-y-5">
      <PageHeader title="Orders & invoices" description="Course, advisory and product transactions recorded against your account." />
      <div className="flex gap-2">
        <Button variant={tab === 'orders' ? 'primary' : 'secondary'} size="sm" onClick={() => setTab('orders')}>Course & service orders</Button>
        <Button variant={tab === 'products' ? 'primary' : 'secondary'} size="sm" onClick={() => setTab('products')}>Product orders</Button>
      </div>

      {tab === 'orders' ? (
        (data?.orders.length ?? 0) === 0 ? <EmptyBlock title="No course or service orders yet" /> : (
          <div className="overflow-x-auto rounded-xl border border-navy-100 bg-white shadow-card">
            <table className="w-full min-w-[720px] text-left text-sm">
              <thead><tr className="border-b border-navy-100 bg-navy-50/60 text-xs uppercase tracking-wide text-navy-500">
                <th className="px-4 py-3">Reference</th><th className="px-4 py-3">Item</th><th className="px-4 py-3">Amount</th><th className="px-4 py-3">Payment</th><th className="px-4 py-3">Status</th><th className="px-4 py-3">Date</th><th className="px-4 py-3" />
              </tr></thead>
              <tbody>
                {data?.orders.map((order) => (
                  <tr key={order.id} className="border-b border-navy-50">
                    <td className="px-4 py-3 font-medium text-navy-800">{order.reference}</td>
                    <td className="px-4 py-3">{order.course_title ?? order.service_name ?? titleCase(order.type)}</td>
                    <td className="px-4 py-3">{currency(order.amount, order.currency)}</td>
                    <td className="px-4 py-3">
                      <StatusBadge value={order.payment_status} />
                      <p className="mt-1 text-[11px] text-navy-500">{order.payment_stage}</p>
                    </td>
                    <td className="px-4 py-3"><StatusBadge value={order.order_status} /></td>
                    <td className="px-4 py-3 text-xs text-navy-500">{formatDate(order.created_at)}</td>
                    <td className="px-4 py-3">
                      <div className="flex gap-2">
                        <Link to={orderInvoicePath(order)} className="text-xs font-medium text-royal-700 hover:underline">Invoice</Link>
                        {order.payment_status !== 'paid' ? <Link to={orderPaymentPath(order)} className="text-xs font-medium text-gold-700 hover:underline">Payment</Link> : null}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )
      ) : (data?.product_orders.length ?? 0) === 0 ? <EmptyBlock title="No product orders yet" description="Products purchased from the store will appear here." action={<Link to="/products"><Button size="sm">Visit the store</Button></Link>} /> : (
        <div className="space-y-3">
          {data?.product_orders.map((order) => (
            <Card key={order.id} className="p-4">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="flex items-start gap-3">
                  <span className="rounded-lg bg-royal-50 p-2 text-royal-700"><Package className="h-4 w-4" /></span>
                  <div>
                    <p className="font-medium text-navy-900">{order.reference}</p>
                    <p className="text-xs text-navy-400">{formatDate(order.created_at)} · {titleCase(order.payment_method)}</p>
                    <p className="mt-1 text-sm text-navy-600">{order.shipping_address}</p>
                  </div>
                </div>
                <div className="text-right">
                  <p className="font-semibold text-navy-900">{currency(order.total, order.currency)}</p>
                  <div className="mt-1 flex gap-1"><StatusBadge value={order.payment_status} /><StatusBadge value={order.status} /></div>
                </div>
              </div>
              <div className="mt-3 border-t border-navy-50 pt-2 text-right">
                <a href={`/api/me/invoices/${order.id}?type=product`} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-xs font-medium text-royal-700 hover:underline"><ReceiptText className="h-3.5 w-3.5" /> Open printable invoice</a>
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}

export function InvoicePage() {
  const { id: key } = useParams();
  const id = key ?? '';
  const numericId = Number(id);
  const isNumeric = Number.isInteger(numericId) && numericId > 0;
  const orders = useApi<{ orders: Order[] }>(!isNumeric && id ? '/me/orders' : null);
  const orderId = isNumeric
    ? numericId
    : orders.data?.orders.find((order) => order.course_slug === id || order.service_slug === id)?.id;
  const { data, loading, error } = useApi<Order>(orderId ? `/me/orders/${orderId}` : null);

  if (loading || (!isNumeric && orders.loading)) return <LoadingBlock />;
  if (error || !data) return <ErrorBlock message={error ?? 'Order not found.'} />;

  return (
    <div className="mx-auto max-w-2xl space-y-4">
      <PageHeader title={`Invoice ${data.reference}`} description="Printable institutional invoice and payment record." actions={<Link to="/orders"><Button variant="secondary">Back to orders</Button></Link>} />
      <Card className="p-6">
        <div className="flex items-start justify-between gap-4 border-b border-navy-100 pb-4">
          <div className="flex items-center gap-3">
            <img src="/logo-512.png" alt="" className="h-10 w-10" />
            <div><p className="font-serif font-semibold">GLOBAL Institute</p><p className="text-xs text-navy-400">Global Institute of Research & Advisory</p></div>
          </div>
          <StatusBadge value={data.payment_status} />
        </div>
        <dl className="mt-4 space-y-2 text-sm">
          <div className="flex justify-between gap-3"><dt className="text-navy-400">Item</dt><dd className="text-right font-medium text-navy-800">{data.course_title ?? data.service_name ?? titleCase(data.type)}</dd></div>
          <div className="flex justify-between gap-3"><dt className="text-navy-400">Amount</dt><dd className="font-medium text-navy-900">{currency(data.amount, data.currency)}</dd></div>
          <div className="flex justify-between gap-3"><dt className="text-navy-400">Payment method</dt><dd className="capitalize text-navy-800">{titleCase(data.payment_method)}</dd></div>
          <div className="flex justify-between gap-3"><dt className="text-navy-400">Order status</dt><dd><StatusBadge value={data.order_status} /></dd></div>
          <div className="flex justify-between gap-3"><dt className="text-navy-400">Created</dt><dd className="text-navy-800">{formatDate(data.created_at, true)}</dd></div>
        </dl>
        <div className="mt-5 flex flex-wrap gap-2">
          <a href={`/api/me/invoices/${data.id}`} target="_blank" rel="noreferrer"><Button><ExternalLink className="h-4 w-4" /> Open printable invoice</Button></a>
          {data.course_id ? <Link to={`/learn/${data.course_slug ?? data.course_id}`}><Button variant="secondary">Go to course</Button></Link> : null}
        </div>
        <p className="mt-4 text-xs text-navy-400">The printable invoice includes official payment instructions and can be saved as PDF using your browser print dialog.</p>
      </Card>
    </div>
  );
}

export function MyServicesPage() {
  const { data, loading, error, reload } = useApi<ServiceRequest[]>('/me/service-requests');
  const [active, setActive] = useState<ServiceRequest | null>(null);
  const [detail, setDetail] = useState<ServiceRequest | null>(null);
  const [detailLoading, setDetailLoading] = useState(false);

  const open = async (request: ServiceRequest) => {
    setActive(request);
    setDetail(null);
    setDetailLoading(true);
    try {
      setDetail(await api.get<ServiceRequest>(`/me/service-requests/${request.id}`));
    } catch {
      setDetail(null);
    } finally {
      setDetailLoading(false);
    }
  };

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={reload} />;

  return (
    <div className="space-y-5">
      <PageHeader title="My advisory services" description="Track requests, payments and delivered work." actions={<Link to="/request-service"><Button>New request</Button></Link>} />
      {(data ?? []).length === 0 ? (
        <EmptyBlock title="No advisory requests yet" description="Submit a project brief to start an engagement with the institute." action={<Link to="/request-service"><Button size="sm">Request a service</Button></Link>} />
      ) : (
        <div className="grid gap-4 md:grid-cols-2">
          {data?.map((request) => (
            <Card key={request.id} className="p-4">
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                  <p className="text-xs font-medium uppercase tracking-wide text-royal-600">{request.reference}</p>
                  <h3 className="mt-0.5 truncate font-serif text-lg font-semibold text-navy-950">{request.title}</h3>
                  <p className="text-xs text-navy-500">{request.service_name ?? 'Advisory service'} · {formatDate(request.created_at)}</p>
                </div>
                <StatusBadge value={request.status} />
              </div>
              <p className="mt-2 line-clamp-2 text-sm text-navy-500">{request.description}</p>
              <div className="mt-3 flex items-center justify-between border-t border-navy-50 pt-2.5">
                <StatusBadge value={`payment ${request.payment_status}`} />
                <div className="flex gap-2">
                  <button type="button" onClick={() => void open(request)} className="text-sm font-medium text-royal-700 hover:underline">Details</button>
                  {request.payment_status !== 'paid' && request.base_price ? <Link to={servicePaymentPath(request)} className="text-sm font-medium text-gold-700 hover:underline">Pay</Link> : null}
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}

      <Modal open={active !== null} onClose={() => setActive(null)} title={active?.title ?? 'Request'} description={active ? `${active.reference} · ${active.service_name ?? 'Advisory'}` : undefined} size="lg">
        {detailLoading ? <LoadingBlock /> : detail ? (
          <div className="space-y-4">
            <div className="flex flex-wrap gap-2"><StatusBadge value={detail.status} /><StatusBadge value={`payment ${detail.payment_status}`} /><Badge tone="neutral">{titleCase(detail.urgency)} priority</Badge></div>
            <div><p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Brief</p><p className="mt-1 whitespace-pre-line text-sm text-navy-700">{detail.description}</p></div>
            {detail.requirements ? <div><p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Requirements</p><p className="mt-1 whitespace-pre-line text-sm text-navy-700">{detail.requirements}</p></div> : null}
            <div className="grid grid-cols-2 gap-3 text-sm">
              <div><p className="text-xs text-navy-400">Budget range</p><p className="text-navy-800">{detail.budget_range ?? 'Not specified'}</p></div>
              <div><p className="text-xs text-navy-400">Deadline</p><p className="text-navy-800">{detail.deadline ? formatDate(detail.deadline) : 'Not specified'}</p></div>
            </div>
            <div>
              <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Progress updates</p>
              {(detail.timeline ?? []).length === 0 ? <p className="mt-1 text-sm text-navy-400">No updates yet.</p> : (
                <ol className="mt-2 space-y-2">
                  {detail.timeline?.map((item, index) => (
                    <li key={index} className="border-l-2 border-royal-200 pl-3">
                      <p className="text-sm text-navy-700">{item.description}</p>
                      <p className="text-[10px] uppercase tracking-wide text-navy-400">{formatDate(item.created_at, true)}</p>
                    </li>
                  ))}
                </ol>
              )}
            </div>
            {(detail.deliverables ?? []).length > 0 ? (
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Deliverables</p>
                <ul className="mt-2 space-y-1.5">
                  {detail.deliverables?.map((item) => (
                    <li key={item.id} className="flex items-center justify-between gap-2 rounded border border-navy-100 px-3 py-2 text-sm">
                      <span className="flex items-center gap-2"><FileText className="h-4 w-4 text-royal-600" /> {item.title}</span>
                      {item.file_id ? <a href={`/api/files/${item.file_id}`} className="inline-flex items-center gap-1 text-xs font-medium text-royal-700 hover:underline"><Download className="h-3.5 w-3.5" /> Download</a> : null}
                    </li>
                  ))}
                </ul>
              </div>
            ) : null}
            {(detail.documents ?? []).length > 0 ? (
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Submitted documents</p>
                <ul className="mt-2 space-y-1 text-sm">
                  {detail.documents?.map((doc) => <li key={doc.id} className="flex justify-between"><span>{doc.document_name}</span>{doc.file_id ? <a className="text-royal-700 hover:underline" href={`/api/files/${doc.file_id}`}>Open</a> : null}</li>)}
                </ul>
              </div>
            ) : null}
            {detail.payment_status !== 'paid' && detail.base_price ? (
              <Link to={servicePaymentPath(detail)} onClick={() => setActive(null)}><Button className="w-full">Record a payment</Button></Link>
            ) : null}
          </div>
        ) : <p className="text-sm text-navy-500">The request detail could not be loaded.</p>}
      </Modal>
    </div>
  );
}

export function ServicePayPage() {
  const { id: key } = useParams();
  const id = key ?? '';
  const numericId = Number(id);
  const isNumeric = Number.isInteger(numericId) && numericId > 0;
  const requests = useApi<ServiceRequest[]>(!isNumeric && id ? '/me/service-requests' : null);
  const requestId = isNumeric ? numericId : requests.data?.find((item) => item.service_slug === id)?.id;
  const navigate = useNavigate();
  const { data: request, loading, error } = useApi<ServiceRequest>(requestId ? `/me/service-requests/${requestId}` : null);
  const [method, setMethod] = useState<'mobile_money' | 'bank_transfer'>('mobile_money');
  const [reference, setReference] = useState('');
  const [result, setResult] = useState<{ amount: number; currency: string; instructions: string } | null>(null);
  const [failure, setFailure] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const { push } = useToast();

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setFailure(null);
    try {
      const response = await api.post<any>(`/me/service-requests/${requestId ?? id}/payments`, { payment_method: method, reference });
      setResult(response);
      push('Payment recorded for staff confirmation.');
    } catch (err) {
      setFailure(err instanceof ApiError ? err.message : 'Payment could not be recorded.');
    } finally {
      setBusy(false);
    }
  };

  if (loading || (!isNumeric && requests.loading)) return <LoadingBlock />;
  if (error || !request) return <ErrorBlock message={error ?? 'Request not found.'} />;

  if (result) {
    return (
      <div className="mx-auto max-w-xl">
        <Card className="p-6 text-center">
          <Wallet className="mx-auto h-10 w-10 text-royal-600" />
          <h1 className="mt-3 font-serif text-2xl font-semibold">Payment recorded</h1>
          <p className="mt-1 text-sm text-navy-500">The institute will verify your payment and update the request.</p>
          <div className="mt-4 rounded-lg bg-navy-50 p-4 text-left text-sm text-navy-700"><p className="whitespace-pre-line">{result.instructions}</p></div>
          <Button className="mt-5" onClick={() => navigate('/my-services')}>Back to my services</Button>
        </Card>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-xl space-y-4">
      <PageHeader title="Service payment" description={request.reference} actions={<Link to="/my-services"><Button variant="secondary">Cancel</Button></Link>} />
      <Card className="p-5">
        <div className="rounded-lg border border-navy-100 p-4">
          <p className="font-medium text-navy-900">{request.title}</p>
          <p className="text-sm text-navy-500">{request.service_name ?? 'Advisory service'}</p>
          <p className="mt-2 font-serif text-2xl font-semibold">{currency(request.base_price ?? 0, request.currency)}</p>
        </div>
        <form onSubmit={submit} className="mt-4 space-y-4">
          {failure ? <Alert tone="danger">{failure}</Alert> : null}
          <Field label="Payment method">
            <Select value={method} onChange={(event) => setMethod(event.target.value as typeof method)}>
              <option value="mobile_money">Mobile Money</option>
              <option value="bank_transfer">Bank transfer</option>
            </Select>
          </Field>
          <Field label="Payment reference" hint="The transaction reference from your Mobile Money or bank transfer.">
            <Input value={reference} onChange={(event) => setReference(event.target.value)} placeholder="e.g. MP2601.1234.A56789" />
          </Field>
          <Alert tone="info">Fees are confirmed by the institute before work begins. This form records your payment for staff verification.</Alert>
          <Button type="submit" className="w-full" loading={busy}>Record payment</Button>
        </form>
      </Card>
    </div>
  );
}


