import { useState } from 'react';
import { Link } from 'react-router-dom';
import { BadgeCheck, CheckCircle2, Download, ReceiptText, Wallet, XCircle } from 'lucide-react';
import { api } from '../../lib/api';
import { currency, formatDate, titleCase } from '../../lib/format';
import { useAction, useApi } from '../../lib/hooks';
import { EmptyBlock, ErrorBlock, LoadingBlock, PageHeader, TableShell, Td, Th } from '../../components/common';
import { Alert, Badge, Button, Card, Field, Modal, Textarea, useToast } from '../../components/ui';

interface QueueOrder {
  id: number;
  reference: string;
  type: string;
  student?: string | null;
  student_email?: string | null;
  course_title?: string | null;
  service_name?: string | null;
  amount: number;
  currency: string;
  payment_status: string;
  payment_stage: string;
  payment_method?: string | null;
  payment_reference?: string | null;
  payment_date?: string | null;
  payment_declared_at?: string | null;
  payer_name?: string | null;
  payer_phone?: string | null;
  payment_note?: string | null;
  reject_reason?: string | null;
  created_at: string;
}

interface QueueResponse {
  awaiting_confirmation: QueueOrder[];
  awaiting_payment: QueueOrder[];
  recently_decided: QueueOrder[];
  counts: { awaiting_confirmation: number; awaiting_payment: number };
}

const METHOD_LABELS: Record<string, string> = {
  mobile_money: 'Mobile Money',
  bank_transfer: 'Bank transfer',
};

/**
 * Staff half of a manual payment. The queue is ordered oldest-reported first so
 * nobody waits longer than necessary, and every row shows exactly what the
 * student said they paid, against the amount the server calculated.
 */
export function AdminPaymentsPage() {
  const { data, loading, error, reload } = useApi<QueueResponse>('/admin/payments/queue');
  const action = useAction();
  const { push } = useToast();
  const [decision, setDecision] = useState<{ order: QueueOrder; status: 'paid' | 'failed' } | null>(null);
  const [note, setNote] = useState('');

  const decide = async () => {
    if (!decision) return;
    await action.run(
      () => api.post(`/admin/orders/${decision.order.id}/payment`, { payment_status: decision.status, note }),
      () => {
        push(decision.status === 'paid' ? 'Payment confirmed and access granted.' : 'Payment marked as not confirmed.');
        setDecision(null);
        setNote('');
        reload();
      },
    );
  };

  const open = (order: QueueOrder, status: 'paid' | 'failed') => {
    setDecision({ order, status });
    setNote('');
  };

  return (
    <div className="space-y-5">
      <PageHeader
        title="Payments to confirm"
        description="Every course order that has been reported as paid, plus the ones still waiting. Verify the transfer, then confirm to unlock the course."
      />

      {loading ? <LoadingBlock label="Loading payments…" /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (
        <>
          <div className="grid gap-3 sm:grid-cols-2">
            <Card className="flex items-center gap-3 p-4">
              <span className="flex h-10 w-10 items-center justify-center rounded-lg bg-gold-50 text-gold-700"><Wallet className="h-5 w-5" /></span>
              <div>
                <p className="text-xs font-medium uppercase tracking-wide text-navy-500">Reported by students</p>
                <p className="font-serif text-2xl font-semibold text-navy-950">{data?.counts.awaiting_confirmation ?? 0}</p>
                <p className="text-xs text-navy-500">verify these first</p>
              </div>
            </Card>
            <Card className="flex items-center gap-3 p-4">
              <span className="flex h-10 w-10 items-center justify-center rounded-lg bg-navy-100 text-navy-700"><ReceiptText className="h-5 w-5" /></span>
              <div>
                <p className="text-xs font-medium uppercase tracking-wide text-navy-500">Awaiting student payment</p>
                <p className="font-serif text-2xl font-semibold text-navy-950">{data?.counts.awaiting_payment ?? 0}</p>
                <p className="text-xs text-navy-500">enrolled, nothing reported yet</p>
              </div>
            </Card>
          </div>

          <section className="space-y-3">
            <div className="flex items-center gap-2">
              <h2 className="font-serif text-lg font-semibold text-navy-950">1. Reported — confirm or reject</h2>
              <Badge tone="warning">{data?.awaiting_confirmation.length ?? 0}</Badge>
            </div>
            <p className="-mt-1 text-sm text-navy-500">
              Check that the reference below appears in the institute Mobile Money wallet or bank statement before confirming. Confirming unlocks the course immediately.
            </p>
            {action.error ? <Alert tone="danger">{action.error}</Alert> : null}
            {(data?.awaiting_confirmation.length ?? 0) === 0 ? (
              <EmptyBlock title="Nothing waiting for confirmation" description="New student payment reports appear here automatically." />
            ) : (
              <div className="space-y-3">
                {data?.awaiting_confirmation.map((order) => (
                  <Card key={order.id} className="p-4">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                      <div className="min-w-0">
                        <p className="text-xs uppercase tracking-wide text-navy-400">{order.reference} · {titleCase(order.type)}</p>
                        <h3 className="mt-0.5 truncate font-serif text-base font-semibold text-navy-950">{order.course_title ?? order.service_name ?? 'Order'}</h3>
                        <p className="mt-0.5 text-sm text-navy-600">{order.student ?? 'Student'}{order.student_email ? ` · ${order.student_email}` : ''}</p>
                      </div>
                      <div className="text-right">
                        <p className="font-serif text-xl font-semibold text-navy-950">{currency(order.amount, order.currency)}</p>
                        <Badge tone="warning">awaiting confirmation</Badge>
                      </div>
                    </div>

                    <dl className="mt-3 grid gap-2 rounded-lg bg-navy-50 p-3 text-sm sm:grid-cols-2">
                      <div><dt className="text-xs text-navy-400">Reference reported</dt><dd className="font-medium text-navy-900">{order.payment_reference ?? '—'}</dd></div>
                      <div><dt className="text-xs text-navy-400">Method</dt><dd className="text-navy-800">{METHOD_LABELS[order.payment_method ?? ''] ?? titleCase(order.payment_method ?? '—')}</dd></div>
                      <div><dt className="text-xs text-navy-400">Date paid</dt><dd className="text-navy-800">{order.payment_date ? formatDate(order.payment_date) : '—'}</dd></div>
                      <div><dt className="text-xs text-navy-400">Reported</dt><dd className="text-navy-800">{order.payment_declared_at ? formatDate(order.payment_declared_at, true) : '—'}</dd></div>
                      <div><dt className="text-xs text-navy-400">Payer name</dt><dd className="text-navy-800">{order.payer_name ?? '—'}</dd></div>
                      <div><dt className="text-xs text-navy-400">Payer phone</dt><dd className="text-navy-800">{order.payer_phone ?? '—'}</dd></div>
                      {order.payment_note ? <div className="sm:col-span-2"><dt className="text-xs text-navy-400">Student note</dt><dd className="text-navy-800">{order.payment_note}</dd></div> : null}
                    </dl>

                    <div className="mt-3 flex flex-wrap items-center gap-2">
                      <Button size="sm" onClick={() => open(order, 'paid')}><CheckCircle2 className="h-3.5 w-3.5" /> Confirm payment</Button>
                      <Button size="sm" variant="secondary" onClick={() => open(order, 'failed')}><XCircle className="h-3.5 w-3.5" /> Reject</Button>
                      <a href={`/api/me/invoices/${order.id}`} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-xs font-medium text-royal-700 hover:underline"><Download className="h-3.5 w-3.5" /> Invoice</a>
                      <Link to={`/admin/orders?q=${encodeURIComponent(order.reference)}`} className="text-xs font-medium text-royal-700 hover:underline">Open in orders</Link>
                    </div>
                  </Card>
                ))}
              </div>
            )}
          </section>

          <section className="space-y-3">
            <h2 className="font-serif text-lg font-semibold text-navy-950">2. Enrolled, payment not reported</h2>
            <p className="-mt-1 text-sm text-navy-500">These students created an order but have not sent a reference yet. Nothing to confirm — follow up only if they say they paid.</p>
            {(data?.awaiting_payment.length ?? 0) === 0 ? (
              <EmptyBlock title="No outstanding payments" />
            ) : (
              <TableShell>
                <thead><tr><Th>Reference</Th><Th>Student</Th><Th>Course</Th><Th>Amount</Th><Th>Created</Th><Th /></tr></thead>
                <tbody>
                  {data?.awaiting_payment.map((order) => (
                    <tr key={order.id}>
                      <Td className="font-medium">{order.reference}</Td>
                      <Td>{order.student ?? '—'}</Td>
                      <Td>{order.course_title ?? order.service_name ?? titleCase(order.type)}</Td>
                      <Td>{currency(order.amount, order.currency)}</Td>
                      <Td className="text-xs">{formatDate(order.created_at)}</Td>
                      <Td><Link to={`/admin/orders?q=${encodeURIComponent(order.reference)}`} className="text-xs font-medium text-royal-700 hover:underline">Details</Link></Td>
                    </tr>
                  ))}
                </tbody>
              </TableShell>
            )}
          </section>

          <section className="space-y-3">
            <h2 className="font-serif text-lg font-semibold text-navy-950">Recently decided</h2>
            {(data?.recently_decided.length ?? 0) === 0 ? (
              <EmptyBlock title="No decisions yet" />
            ) : (
              <div className="space-y-2">
                {data?.recently_decided.map((order) => (
                  <Card key={order.id} className="flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
                    <div className="flex items-center gap-2">
                      {order.payment_status === 'paid' ? <BadgeCheck className="h-4 w-4 text-emerald-600" /> : <XCircle className="h-4 w-4 text-red-500" />}
                      <span className="font-medium text-navy-900">{order.reference}</span>
                      <span className="text-navy-500">{order.student}</span>
                    </div>
                    <div className="flex items-center gap-3">
                      <span className="text-xs text-navy-500">{order.payment_stage}</span>
                      <Badge tone={order.payment_status === 'paid' ? 'success' : 'danger'}>{order.payment_status}</Badge>
                    </div>
                  </Card>
                ))}
              </div>
            )}
          </section>
        </>
      )}

      <Modal
        open={decision !== null}
        onClose={() => setDecision(null)}
        title={decision?.status === 'paid' ? `Confirm payment ${decision?.order.reference ?? ''}` : `Reject payment ${decision?.order.reference ?? ''}`}
        description={decision ? `${decision.order.student ?? 'Student'} · ${currency(decision.order.amount, decision.order.currency)}` : undefined}
      >
        {decision ? (
          <div className="space-y-3">
            {action.error ? <Alert tone="danger">{action.error}</Alert> : null}
            <div className="rounded-lg bg-navy-50 p-3 text-sm text-navy-700">
              <p>Reference reported: <strong>{decision.order.payment_reference ?? '—'}</strong></p>
              <p>Method: {METHOD_LABELS[decision.order.payment_method ?? ''] ?? '—'} · paid {decision.order.payment_date ? formatDate(decision.order.payment_date) : '—'}</p>
              <p className="mt-1 text-xs text-navy-500">
                {decision.status === 'paid'
                  ? 'Only confirm after you have matched this transfer in the institute account. The student is notified and gains course access immediately.'
                  : 'The student is told the payment was not confirmed and can resubmit the reference.'}
              </p>
            </div>
            <Field label={decision.status === 'paid' ? 'Confirmation note (optional)' : 'Reason shown to the student'}>
              <Textarea
                rows={3}
                value={note}
                onChange={(event) => setNote(event.target.value)}
                placeholder={decision.status === 'paid' ? 'e.g. matched to MoMo statement 11/11' : 'e.g. The reference was not found on the institute statement.'}
              />
            </Field>
            <div className="flex gap-2">
              <Button onClick={decide} loading={action.pending} variant={decision.status === 'paid' ? 'primary' : 'secondary'}>
                {decision.status === 'paid' ? 'Confirm and grant access' : 'Mark as not confirmed'}
              </Button>
              <Button variant="ghost" onClick={() => setDecision(null)}>Cancel</Button>
            </div>
          </div>
        ) : null}
      </Modal>
    </div>
  );
}
