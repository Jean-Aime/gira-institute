import type * as React from 'react';
import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, Clock3, Wallet } from 'lucide-react';
import { ApiError, api } from '../../lib/api';
import { currency, formatDate, titleCase } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import { orderInvoicePath } from '../../lib/orderLinks';
import type { Order } from '../../types';
import { ErrorBlock, LoadingBlock, PageHeader, StatusBadge } from '../../components/common';
import { Alert, Button, Card, Field, Input, Select, Textarea, useToast } from '../../components/ui';

interface OrderDetail extends Order {
  payment_instructions?: string;
}

const METHOD_LABELS: Record<string, string> = {
  mobile_money: 'Mobile Money',
  bank_transfer: 'Bank transfer',
};

/**
 * The student half of a manual payment: pay outside the platform, then record
 * the transfer reference here. Access is only granted when staff confirm it.
 */
export function PaymentPage() {
  // The panel address names the course or service; a numeric order id is still accepted.
  const { id: key } = useParams();
  const id = key ?? '';
  const numericId = Number(id);
  const isNumeric = Number.isInteger(numericId) && numericId > 0;
  const orders = useApi<{ orders: Order[] }>(!isNumeric && id ? '/me/orders' : null);
  const orderId = isNumeric
    ? numericId
    : orders.data?.orders.find((order) => order.course_slug === id || order.service_slug === id)?.id;
  const { data, loading, error, reload } = useApi<OrderDetail>(orderId ? `/me/orders/${orderId}` : null);
  const { push } = useToast();
  const [form, setForm] = useState({
    payment_method: 'mobile_money',
    reference: '',
    paid_on: new Date().toISOString().slice(0, 10),
    payer_name: '',
    payer_phone: '',
    note: '',
  });
  const [failure, setFailure] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  if (loading || (!isNumeric && orders.loading)) return <LoadingBlock label="Loading your payment details…" />;
  if (error || !data) return <div className="mx-auto max-w-3xl"><ErrorBlock message={error ?? 'This order could not be found.'} onRetry={reload} /></div>;

  const paid = data.payment_status === 'paid';
  const reported = !paid && Boolean(data.payment_reference);
  const rejected = !paid && data.payment_status === 'failed';

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setFailure(null);
    try {
      await api.post(`/me/orders/${data.id}/payment`, form);
      push('Payment details sent. The institute will confirm them.');
      reload();
    } catch (err) {
      setFailure(err instanceof ApiError ? err.message : 'Your payment details could not be sent.');
    } finally {
      setBusy(false);
    }
  };

  const steps = [
    { label: 'Enrolment created', detail: formatDate(data.created_at), done: true },
    { label: 'Payment sent', detail: reported || paid ? `Reference ${data.payment_reference}` : 'Send the money, then report the reference below', done: reported || paid },
    { label: 'Institute confirms', detail: paid ? `Confirmed${data.paid_at ? ' ' + formatDate(data.paid_at) : ''}` : reported ? 'Waiting for staff to check the transfer' : 'Not started', done: paid },
    { label: 'Course access', detail: paid ? 'Your course is unlocked' : 'Unlocks automatically after confirmation', done: paid },
  ];

  return (
    <div className="mx-auto max-w-3xl space-y-5">
      <Link to="/orders" className="inline-flex items-center gap-1 text-sm text-navy-500 hover:text-royal-700">
        <ArrowLeft className="h-4 w-4" /> Back to my orders
      </Link>
      <PageHeader
        title={paid ? 'Payment confirmed' : 'Complete your payment'}
        description={paid ? 'The institute has confirmed your payment and your access is active.' : 'Pay by Mobile Money or bank transfer, then tell us the reference so staff can confirm it.'}
      />

      <Card className="p-5">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <p className="text-xs uppercase tracking-wide text-navy-400">Order {data.reference}</p>
            <h2 className="mt-1 font-serif text-xl font-semibold text-navy-950">{data.course_title ?? data.service_name ?? titleCase(data.type)}</h2>
            <p className="mt-1 text-sm text-navy-500">{METHOD_LABELS[data.payment_method ?? ''] ?? titleCase(data.payment_method ?? 'Not selected')}</p>
          </div>
          <div className="text-right">
            <p className="font-serif text-2xl font-semibold text-navy-950">{currency(data.amount, data.currency)}</p>
            <div className="mt-1 flex justify-end gap-1"><StatusBadge value={data.payment_status} /></div>
          </div>
        </div>
        <p className="mt-3 rounded-lg bg-navy-50 px-3 py-2 text-sm font-medium text-navy-700">{data.payment_stage}</p>
      </Card>

      <Card className="p-5">
        <h3 className="font-serif text-lg font-semibold text-navy-950">Where things stand</h3>
        <ol className="mt-3 space-y-3">
          {steps.map((step, index) => (
            <li key={step.label} className="flex items-start gap-3">
              <span className="mt-0.5">
                {step.done ? <CheckCircle2 className="h-5 w-5 text-emerald-600" /> : index === 1 && reported ? <Clock3 className="h-5 w-5 text-gold-600" /> : <Clock3 className="h-5 w-5 text-navy-300" />}
              </span>
              <div>
                <p className={`text-sm font-medium ${step.done ? 'text-navy-900' : 'text-navy-600'}`}>{step.label}</p>
                <p className="text-xs text-navy-500">{step.detail}</p>
              </div>
            </li>
          ))}
        </ol>
      </Card>

      {paid ? (
        <Card className="p-5 text-center">
          <CheckCircle2 className="mx-auto h-10 w-10 text-emerald-600" />
          <p className="mt-2 font-serif text-lg font-semibold text-navy-950">You have full access</p>
          <p className="mt-1 text-sm text-navy-500">Your enrolment is active and the course is waiting for you.</p>
          <div className="mt-4 flex justify-center gap-2">
            {data.course_id ? <Link to={`/learn/${data.course_slug ?? data.course_id}`}><Button>Start learning</Button></Link> : <Link to="/my-courses"><Button>My courses</Button></Link>}
            <Link to={orderInvoicePath(data)}><Button variant="secondary">Open invoice</Button></Link>
          </div>
        </Card>
      ) : (
        <>
          {rejected ? (
            <Alert tone="danger">
              <strong>Payment not confirmed.</strong> {data.reject_reason ?? 'Please check the reference and send it again.'}
            </Alert>
          ) : null}

          <Card className="p-5">
            <h3 className="flex items-center gap-2 font-serif text-lg font-semibold text-navy-950"><Wallet className="h-4 w-4" /> How to pay</h3>
            <p className="mt-2 whitespace-pre-line rounded-lg bg-navy-50 p-3 text-sm text-navy-700">{data.payment_instructions}</p>
            <p className="mt-2 text-xs text-navy-400">Quote order <strong>{data.reference}</strong> exactly as the payment reference so staff can match the transfer.</p>
          </Card>

          <Card className="p-5">
            <h3 className="font-serif text-lg font-semibold text-navy-950">{reported ? 'Update your payment details' : 'I have paid — send the details'}</h3>
            <p className="mt-1 text-sm text-navy-500">
              Enter the reference from the Mobile Money message or the bank slip. Staff check it against the institute account and unlock the course.
            </p>
            {reported ? (
              <div className="mt-3 rounded-lg border border-gold-200 bg-gold-50/60 p-3 text-sm text-navy-700">
                <p className="font-medium">Reported {data.payment_declared_at ? formatDate(data.payment_declared_at, true) : ''}</p>
                <p className="mt-1 text-xs text-navy-600">
                  {METHOD_LABELS[data.payment_method ?? ''] ?? ''} · reference <strong>{data.payment_reference}</strong>
                  {data.payment_date ? ` · paid ${formatDate(data.payment_date)}` : ''}
                  {data.payer_name ? ` · payer ${data.payer_name}` : ''}
                </p>
                <p className="mt-1 text-xs text-navy-500">You can resubmit if anything above is wrong.</p>
              </div>
            ) : null}
            <form onSubmit={submit} className="mt-4 space-y-3">
              {failure ? <Alert tone="danger">{failure}</Alert> : null}
              <div className="grid gap-3 sm:grid-cols-2">
                <Field label="Payment method" required>
                  <Select value={form.payment_method} onChange={(event) => setForm({ ...form, payment_method: event.target.value })}>
                    <option value="mobile_money">Mobile Money</option>
                    <option value="bank_transfer">Bank transfer</option>
                  </Select>
                </Field>
                <Field label="Amount due">
                  <Input value={currency(data.amount, data.currency)} readOnly />
                </Field>
                <Field label="Transaction / reference number" required>
                  <Input
                    value={form.reference}
                    onChange={(event) => setForm({ ...form, reference: event.target.value })}
                    placeholder="e.g. MP260311.1432.A12345"
                    required
                    minLength={3}
                    maxLength={100}
                  />
                </Field>
                <Field label="Date paid" required>
                  <Input type="date" value={form.paid_on} onChange={(event) => setForm({ ...form, paid_on: event.target.value })} required max={new Date().toISOString().slice(0, 10)} />
                </Field>
                <Field label="Name on the payment">
                  <Input value={form.payer_name} onChange={(event) => setForm({ ...form, payer_name: event.target.value })} placeholder="As it appears on the transfer" maxLength={255} />
                </Field>
                <Field label="Payer phone">
                  <Input value={form.payer_phone} onChange={(event) => setForm({ ...form, payer_phone: event.target.value })} placeholder="Number used to pay" maxLength={40} />
                </Field>
              </div>
              <Field label="Note for the finance team">
                <Textarea rows={2} value={form.note} onChange={(event) => setForm({ ...form, note: event.target.value })} placeholder="Anything staff should know when matching this payment" maxLength={1000} />
              </Field>
              <Button type="submit" loading={busy}>{reported ? 'Resubmit payment details' : 'Send payment details'}</Button>
              <p className="text-xs text-navy-400">Nothing is charged here. Your access is granted manually once the transfer is verified.</p>
            </form>
          </Card>
        </>
      )}
    </div>
  );
}
