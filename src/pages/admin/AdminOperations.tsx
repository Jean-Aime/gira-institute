import type * as React from 'react';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Download, Eye, Mail, Search, ShieldCheck, Upload, UserCheck } from 'lucide-react';
import { ApiError, api, queryString } from '../../lib/api';
import { currency, formatDate, titleCase } from '../../lib/format';
import { useAction, useApi } from '../../lib/hooks';
import type { ServiceRequest } from '../../types';
import { EmptyBlock, ErrorBlock, LoadingBlock, PageHeader, Pagination, StatusBadge, TableShell, Td, Th } from '../../components/common';
import { Alert, Badge, Button, Card, Checkbox, Field, Input, Modal, Select, Textarea, useToast } from '../../components/ui';
import { useAuth } from '../../contexts/AuthContext';

function Toolbar({ value, onChange, children }: { value: string; onChange: (value: string) => void; children?: React.ReactNode }) {
  return (
    <div className="flex flex-wrap items-center gap-2">
      <div className="relative min-w-52 flex-1 sm:max-w-xs">
        <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-navy-400" />
        <Input value={value} onChange={(event) => onChange(event.target.value)} placeholder="Search…" className="pl-9" />
      </div>
      {children}
    </div>
  );
}

export function AdminOrdersPage() {
  const [query, setQuery] = useState('');
  const [payment, setPayment] = useState('');
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const path = `/admin/orders${queryString({ q: query, payment_status: payment, order_status: status, page, per_page: 20 })}`;
  const { data, loading, error, reload } = useApi<{ items: any[]; meta: { page: number; pages: number; total: number } }>(path, [path]);
  const [active, setActive] = useState<any | null>(null);
  const [paymentValue, setPaymentValue] = useState('paid');
  const [statusValue, setStatusValue] = useState('confirmed');
  const [note, setNote] = useState('');
  const action = useAction();
  const { push } = useToast();

  const open = async (order: any) => {
    setActive(order);
    setPaymentValue(order.payment_status);
    setStatusValue(order.order_status);
    setNote('');
    try {
      setActive(await api.get(`/admin/orders/${order.id}`));
    } catch {
      /* keep the list row */
    }
  };

  const savePayment = async () => {
    await action.run(
      () => api.post(`/admin/orders/${active.id}/payment`, { payment_status: paymentValue, note }),
      () => {
        push('Payment status updated.');
        setActive(null);
        reload();
      },
    );
  };

  const saveStatus = async () => {
    await action.run(
      () => api.post(`/admin/orders/${active.id}/status`, { order_status: statusValue, note }),
      () => {
        push('Order status updated.');
        setActive(null);
        reload();
      },
    );
  };

  return (
    <div className="space-y-4">
      <PageHeader title="Orders" description="Course and advisory orders with manual payment confirmation." />
      <Toolbar value={query} onChange={(value) => { setQuery(value); setPage(1); }}>
        <Select value={payment} onChange={(event) => { setPayment(event.target.value); setPage(1); }} className="w-40">
          <option value="">All payments</option><option value="pending">Pending</option><option value="paid">Paid</option><option value="failed">Failed</option><option value="refunded">Refunded</option>
        </Select>
        <Select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="w-40">
          <option value="">All statuses</option><option value="pending">Pending</option><option value="confirmed">Confirmed</option><option value="in_progress">In progress</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option>
        </Select>
      </Toolbar>
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (data?.items.length ?? 0) === 0 ? <EmptyBlock title="No orders match these filters" /> : (
        <>
          <TableShell>
            <thead><tr><Th>Reference</Th><Th>Student</Th><Th>Item</Th><Th>Amount</Th><Th>Payment</Th><Th>Status</Th><Th>Date</Th><Th /></tr></thead>
            <tbody>
              {data?.items.map((order) => (
                <tr key={order.id}>
                  <Td className="font-medium">{order.reference}</Td>
                  <Td>{order.student ?? '—'}</Td>
                  <Td>{order.course_title ?? order.service_name ?? titleCase(order.type)}</Td>
                  <Td>{currency(order.amount, order.currency)}</Td>
                  <Td><StatusBadge value={order.payment_status} /></Td>
                  <Td><StatusBadge value={order.order_status} /></Td>
                  <Td className="text-xs">{formatDate(order.created_at)}</Td>
                  <Td><button type="button" onClick={() => open(order)} className="inline-flex items-center gap-1 text-xs font-medium text-royal-700 hover:underline"><Eye className="h-3.5 w-3.5" /> Manage</button></Td>
                </tr>
              ))}
            </tbody>
          </TableShell>
          <Pagination page={data?.meta.page ?? 1} pages={data?.meta.pages ?? 1} onChange={setPage} />
        </>
      )}

      <Modal open={active !== null} onClose={() => setActive(null)} title={`Order ${active?.reference ?? ''}`} description={active?.student ? `${active.student} · ${active.student_email ?? ''}` : undefined} size="lg">
        {active ? (
          <div className="space-y-4">
            {action.error ? <Alert tone="danger">{action.error}</Alert> : null}
            <div className="grid gap-3 sm:grid-cols-2">
              <div className="rounded-lg border border-navy-100 p-3 text-sm">
                <p className="text-xs text-navy-400">Item</p>
                <p className="font-medium text-navy-800">{active.course_title ?? active.service_name ?? titleCase(active.type)}</p>
                <p className="mt-2 text-xs text-navy-400">Amount</p>
                <p className="font-serif text-xl font-semibold">{currency(active.amount, active.currency)}</p>
                <p className="mt-2 text-xs text-navy-400">Created</p>
                <p>{formatDate(active.created_at, true)}</p>
              </div>
              <div className="rounded-lg border border-navy-100 p-3 text-sm">
                <p className="text-xs text-navy-400">Enrollment</p>
                <p>{active.enrollment ? `${titleCase(active.enrollment.status)} · ${active.enrollment.progress_percentage}%` : 'Not applicable'}</p>
                <p className="mt-2 text-xs text-navy-400">Access granted</p>
                <p>{active.enrollment?.access_granted ? 'Yes' : 'No'}</p>
                <div className="mt-2 flex gap-2">
                  <StatusBadge value={active.payment_status} />
                  <StatusBadge value={active.order_status} />
                </div>
              </div>
            </div>

            {active.audit?.length ? (
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Audit trail</p>
                <ul className="mt-1 space-y-1 text-xs text-navy-500">
                  {active.audit.slice(0, 5).map((item: any, index: number) => <li key={index}>{formatDate(item.created_at, true)} · {item.action}{item.admin ? ` — ${item.admin}` : ''}</li>)}
                </ul>
              </div>
            ) : null}

            <div className="grid gap-4 border-t border-navy-100 pt-4 sm:grid-cols-2">
              <div className="space-y-2">
                <Field label="Payment status"><Select value={paymentValue} onChange={(event) => setPaymentValue(event.target.value)}>
                  <option value="pending">Pending</option><option value="paid">Paid</option><option value="failed">Failed</option><option value="refunded">Refunded</option>
                </Select></Field>
                <Button className="w-full" size="sm" onClick={savePayment} loading={action.pending}>Update payment</Button>
                <p className="text-[11px] text-navy-400">Marking paid activates course access and notifies the student.</p>
              </div>
              <div className="space-y-2">
                <Field label="Order status"><Select value={statusValue} onChange={(event) => setStatusValue(event.target.value)}>
                  <option value="pending">Pending</option><option value="confirmed">Confirmed</option><option value="in_progress">In progress</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option>
                </Select></Field>
                <Button className="w-full" size="sm" variant="secondary" onClick={saveStatus} loading={action.pending}>Update status</Button>
              </div>
            </div>
            <Field label="Internal note"><Textarea rows={2} value={note} onChange={(event) => setNote(event.target.value)} /></Field>
            <a href={`/api/me/invoices/${active.id}`} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-sm font-medium text-royal-700 hover:underline"><Download className="h-4 w-4" /> Open invoice</a>
          </div>
        ) : null}
      </Modal>
    </div>
  );
}

export function AdminEnrollmentsPage() {
  const { data, loading, error, reload } = useApi<any[]>('/admin/enrollments');
  const [search, setSearch] = useState('');
  const [busyId, setBusyId] = useState<number | null>(null);
  const { push } = useToast();

  const update = async (id: number, payload: Record<string, unknown>) => {
    setBusyId(id);
    try {
      await api.patch(`/admin/enrollments/${id}`, payload);
      push('Enrollment updated.');
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Update failed.', 'error');
    } finally {
      setBusyId(null);
    }
  };

  const rows = (data ?? []).filter((row) => !search || `${row.student} ${row.email} ${row.course_title}`.toLowerCase().includes(search.toLowerCase()));

  return (
    <div className="space-y-4">
      <PageHeader title="Enrollments" description="Review enrollment and access status. Payment confirmation also activates access from the order screen." />
      <Toolbar value={search} onChange={setSearch} />
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : rows.length === 0 ? <EmptyBlock title="No enrollments found" /> : (
        <TableShell>
          <thead><tr><Th>Student</Th><Th>Course</Th><Th>Status</Th><Th>Payment</Th><Th>Access</Th><Th>Progress</Th><Th>Enrolled</Th></tr></thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.id}>
                <Td><p className="font-medium">{row.student}</p><p className="text-xs text-navy-400">{row.email}</p></Td>
                <Td>{row.course_title}</Td>
                <Td>
                  <Select value={row.status} disabled={busyId === row.id} onChange={(event) => void update(row.id, { status: event.target.value })} className="w-32 py-1.5 text-xs">
                    {['pending', 'active', 'paused', 'completed', 'cancelled'].map((value) => <option key={value} value={value}>{titleCase(value)}</option>)}
                  </Select>
                </Td>
                <Td>
                  <Select value={row.payment_status} disabled={busyId === row.id} onChange={(event) => void update(row.id, { payment_status: event.target.value })} className="w-28 py-1.5 text-xs">
                    {['pending', 'completed', 'failed'].map((value) => <option key={value} value={value}>{titleCase(value)}</option>)}
                  </Select>
                </Td>
                <Td><Checkbox label="" checked={row.access_granted} disabled={busyId === row.id} onChange={(event) => void update(row.id, { access_granted: event.target.checked })} /></Td>
                <Td>{row.progress}%</Td>
                <Td className="text-xs">{formatDate(row.enrolled_at)}</Td>
              </tr>
            ))}
          </tbody>
        </TableShell>
      )}
    </div>
  );
}

export function AdminStudentsPage() {
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const path = `/admin/students${queryString({ q: search, status })}`;
  const { data, loading, error, reload } = useApi<any[]>(path, [path]);
  const [active, setActive] = useState<any | null>(null);
  const { push } = useToast();
  const [busy, setBusy] = useState(false);

  const open = async (student: any) => {
    setActive(student);
    try {
      setActive(await api.get(`/admin/students/${student.id}`));
    } catch {
      /* list row */
    }
  };

  const toggle = async () => {
    if (!active?.student) return;
    setBusy(true);
    try {
      await api.patch(`/admin/students/${active.student.id}`, { is_active: active.student.is_active ? 0 : 1 });
      push('Student account updated.');
      setActive(null);
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Update failed.', 'error');
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-4">
      <PageHeader title="Students" description="Student directory with enrollment, order and advisory history." />
      <Toolbar value={search} onChange={setSearch}>
        <Select value={status} onChange={(event) => setStatus(event.target.value)} className="w-36"><option value="">All accounts</option><option value="active">Active</option><option value="inactive">Inactive</option></Select>
      </Toolbar>
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (data ?? []).length === 0 ? <EmptyBlock title="No students found" /> : (
        <TableShell>
          <thead><tr><Th>Student</Th><Th>Contact</Th><Th>Enrollments</Th><Th>Spent</Th><Th>Status</Th><Th>Joined</Th><Th /></tr></thead>
          <tbody>
            {data?.map((student) => (
              <tr key={student.id}>
                <Td><p className="font-medium">{student.full_name}</p><p className="text-xs text-navy-400">@{student.username}</p></Td>
                <Td className="text-xs">{student.email}<br />{student.phone ?? '—'}</Td>
                <Td>{student.enrollments}</Td>
                <Td>{currency(student.spent)}</Td>
                <Td><Badge tone={student.is_active ? 'success' : 'danger'}>{student.is_active ? 'Active' : 'Inactive'}</Badge></Td>
                <Td className="text-xs">{formatDate(student.created_at)}</Td>
                <Td><button type="button" onClick={() => void open(student)} className="text-xs font-medium text-royal-700 hover:underline">View</button></Td>
              </tr>
            ))}
          </tbody>
        </TableShell>
      )}

      <Modal open={active !== null} onClose={() => setActive(null)} title={active?.student?.full_name ?? active?.full_name ?? 'Student'} description={active?.student?.email ?? active?.email} size="lg">
        {active ? (
          <div className="space-y-4">
            <div className="grid grid-cols-2 gap-3 text-sm">
              <div className="rounded border border-navy-100 p-3"><p className="text-xs text-navy-400">Telephone</p><p>{active.student?.phone ?? active.phone ?? '—'}</p></div>
              <div className="rounded border border-navy-100 p-3"><p className="text-xs text-navy-400">Joined</p><p>{formatDate(active.student?.created_at ?? active.created_at)}</p></div>
            </div>
            {active.enrollments ? (
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Enrollments</p>
                <ul className="mt-1 space-y-1 text-sm">
                  {active.enrollments.map((item: any) => <li key={item.id} className="flex justify-between gap-2"><span>{item.title}</span><span className="text-xs text-navy-500">{titleCase(item.status)} · {item.progress_percentage}%</span></li>)}
                  {active.enrollments.length === 0 ? <li className="text-navy-400">None</li> : null}
                </ul>
              </div>
            ) : null}
            {active.orders ? (
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Orders</p>
                <ul className="mt-1 space-y-1 text-sm">
                  {active.orders.map((order: any) => <li key={order.id} className="flex justify-between gap-2"><span>{order.invoice_number}</span><span>{currency(order.amount, order.currency)} · {titleCase(order.payment_status)}</span></li>)}
                  {active.orders.length === 0 ? <li className="text-navy-400">None</li> : null}
                </ul>
              </div>
            ) : null}
            {active.service_requests ? (
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Advisory requests</p>
                <ul className="mt-1 space-y-1 text-sm">
                  {active.service_requests.map((request: any) => <li key={request.id} className="flex justify-between gap-2"><span>{request.title}</span><span className="text-xs">{titleCase(request.status)}</span></li>)}
                  {active.service_requests.length === 0 ? <li className="text-navy-400">None</li> : null}
                </ul>
              </div>
            ) : null}
            <Button variant={active.student?.is_active ? 'danger' : 'primary'} size="sm" onClick={toggle} loading={busy}>
              {active.student?.is_active ? 'Deactivate account' : 'Activate account'}
            </Button>
          </div>
        ) : null}
      </Modal>
    </div>
  );
}

export function AdminServiceRequestsPage() {
  const [status, setStatus] = useState('');
  const { data, loading, error, reload } = useApi<ServiceRequest[]>(`/admin/service-requests${queryString({ status })}`, [status]);
  const [active, setActive] = useState<any | null>(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [note, setNote] = useState('');
  const [deliverable, setDeliverable] = useState({ title: '', file: null as File | null });
  const [uploading, setUploading] = useState(false);
  const { user } = useAuth();
  const { push } = useToast();
  const action = useAction();

  const open = async (request: ServiceRequest) => {
    setActive(request);
    setDetailLoading(true);
    try {
      setActive(await api.get(`/admin/service-requests/${request.id}`));
    } catch {
      /* keep row */
    } finally {
      setDetailLoading(false);
    }
  };

  const update = async (payload: Record<string, unknown>) => {
    if (!active) return;
    await action.run(() => api.patch(`/admin/service-requests/${active.id}`, payload), () => {
      push('Request updated.');
      setActive(null);
      reload();
    });
  };

  const addNote = async () => {
    if (!active || !note.trim()) return;
    await action.run(() => api.post(`/admin/service-requests/${active.id}/updates`, { description: note }), () => {
      push('Client update recorded.');
      setNote('');
      void open(active);
    });
  };

  const upload = async () => {
    if (!active || !deliverable.file || !deliverable.title.trim()) {
      push('Provide a title and choose a file.', 'error');
      return;
    }
    setUploading(true);
    try {
      const form = new FormData();
      form.append('title', deliverable.title);
      form.append('description', '');
      form.append('file', deliverable.file);
      await api.post(`/admin/service-requests/${active.id}/deliverables`, form);
      push('Deliverable uploaded.');
      setDeliverable({ title: '', file: null });
      void open(active);
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Deliverable upload failed.', 'error');
    } finally {
      setUploading(false);
    }
  };

  return (
    <div className="space-y-4">
      <PageHeader title="Service requests" description="Advisory workflow: briefs, assignment, status, client updates and deliverables." />
      <div className="flex flex-wrap gap-2">
        {['', 'pending', 'assigned', 'in_progress', 'completed', 'cancelled'].map((value) => (
          <Button key={value || 'all'} size="sm" variant={status === value ? 'primary' : 'secondary'} onClick={() => setStatus(value)}>{value ? titleCase(value) : 'All'}</Button>
        ))}
      </div>
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (data ?? []).length === 0 ? <EmptyBlock title="No service requests" /> : (
        <div className="space-y-3">
          {data?.map((request) => (
            <Card key={request.id} className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
              <div className="min-w-0">
                <p className="text-xs font-medium uppercase tracking-wide text-royal-600">{request.reference}</p>
                <p className="truncate font-medium text-navy-900">{request.title}</p>
                <p className="text-xs text-navy-500">{request.client ?? 'Client'} · {request.service_name ?? 'Advisory'} · {formatDate(request.created_at)}</p>
              </div>
              <div className="flex flex-wrap items-center gap-2">
                <StatusBadge value={request.status} />
                <StatusBadge value={`payment ${request.payment_status}`} />
                {request.assignee ? <Badge tone="info">{request.assignee}</Badge> : null}
                <Button size="sm" variant="secondary" onClick={() => void open(request)}>Open</Button>
              </div>
            </Card>
          ))}
        </div>
      )}

      <Modal open={active !== null} onClose={() => setActive(null)} title={active?.title ?? 'Request'} description={active ? `${active.reference} · ${active.client ?? ''}` : undefined} size="xl">
        {detailLoading ? <LoadingBlock /> : active ? (
          <div className="space-y-4">
            {action.error ? <Alert tone="danger">{action.error}</Alert> : null}
            <div className="grid gap-3 sm:grid-cols-2">
              <div className="rounded border border-navy-100 p-3 text-sm">
                <p className="text-xs text-navy-400">Brief</p>
                <p className="mt-1 whitespace-pre-line">{active.description}</p>
                {active.requirements ? <><p className="mt-2 text-xs text-navy-400">Requirements</p><p className="whitespace-pre-line">{active.requirements}</p></> : null}
              </div>
              <div className="space-y-2 rounded border border-navy-100 p-3 text-sm">
                <div className="flex gap-2"><StatusBadge value={active.status} /><StatusBadge value={`payment ${active.payment_status}`} /></div>
                <p className="text-xs text-navy-400">Deadline: <span className="text-navy-700">{active.deadline ? formatDate(active.deadline) : 'Not set'}</span></p>
                <Field label="Status"><Select value={active.status} onChange={(event) => setActive({ ...active, status: event.target.value })}>
                  {['pending', 'assigned', 'in_progress', 'completed', 'cancelled'].map((value) => <option key={value} value={value}>{titleCase(value)}</option>)}
                </Select></Field>
                <Field label="Payment status"><Select value={active.payment_status} onChange={(event) => setActive({ ...active, payment_status: event.target.value })}>
                  {['pending', 'paid', 'failed'].map((value) => <option key={value} value={value}>{titleCase(value)}</option>)}
                </Select></Field>
                <div className="flex gap-2">
                  <Button size="sm" onClick={() => update({ status: active.status, payment_status: active.payment_status, admin_notes: active.admin_notes ?? '' })} loading={action.pending}>Save changes</Button>
                  <Button size="sm" variant="secondary" onClick={() => update({ assigned_to: user?.id })}><UserCheck className="h-3.5 w-3.5" /> Assign to me</Button>
                </div>
              </div>
            </div>

            <Field label="Internal notes"><Textarea rows={2} value={active.admin_notes ?? ''} onChange={(event) => setActive({ ...active, admin_notes: event.target.value })} /></Field>

            <div>
              <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Timeline</p>
              <ul className="mt-1 space-y-1 text-sm">
                {(active.timeline ?? []).map((item: any, index: number) => <li key={index} className="flex justify-between gap-2 border-l-2 border-royal-100 pl-2"><span>{item.description}</span><span className="shrink-0 text-[10px] text-navy-400">{formatDate(item.created_at)}</span></li>)}
                {(active.timeline ?? []).length === 0 ? <li className="text-navy-400">No updates.</li> : null}
              </ul>
              <div className="mt-2 flex gap-2">
                <Input value={note} onChange={(event) => setNote(event.target.value)} placeholder="Add a client-visible update…" />
                <Button size="sm" onClick={addNote} loading={action.pending}>Post</Button>
              </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <div className="rounded border border-navy-100 p-3">
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Deliverables</p>
                <ul className="mt-1 space-y-1 text-sm">
                  {(active.deliverables ?? []).map((item: any) => <li key={item.id} className="flex justify-between gap-2"><span>{item.title}</span>{item.file_id ? <a className="text-royal-700 hover:underline" href={`/api/files/${item.file_id}`}>Download</a> : null}</li>)}
                  {(active.deliverables ?? []).length === 0 ? <li className="text-navy-400">None uploaded.</li> : null}
                </ul>
                <div className="mt-2 space-y-2">
                  <Input value={deliverable.title} onChange={(event) => setDeliverable({ ...deliverable, title: event.target.value })} placeholder="Deliverable title" />
                  <Input type="file" onChange={(event) => setDeliverable({ ...deliverable, file: event.target.files?.[0] ?? null })} />
                  <Button size="sm" variant="secondary" onClick={upload} loading={uploading}><Upload className="h-3.5 w-3.5" /> Upload deliverable</Button>
                </div>
              </div>
              <div className="rounded border border-navy-100 p-3">
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-400">Payments</p>
                <ul className="mt-1 space-y-1 text-sm">
                  {(active.payments ?? []).map((payment: any) => <li key={payment.id} className="flex justify-between gap-2"><span>{currency(payment.amount)} · {titleCase(payment.payment_method)}</span><StatusBadge value={payment.status} /></li>)}
                  {(active.payments ?? []).length === 0 ? <li className="text-navy-400">No payments recorded.</li> : null}
                </ul>
              </div>
            </div>
          </div>
        ) : null}
      </Modal>
    </div>
  );
}

export function AdminServicePaymentsPage() {
  const { data, loading, error, reload } = useApi<{ items: any[]; currency: string }>('/admin/service-payments');
  const { push } = useToast();

  const confirm = async (id: number) => {
    try {
      await api.post(`/admin/service-payments/${id}/confirm`, { status: 'completed' });
      push('Payment confirmed.');
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Confirmation failed.', 'error');
    }
  };

  return (
    <div className="space-y-4">
      <PageHeader title="Service payments" description="Manual confirmation of advisory payments recorded by clients." />
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (data?.items.length ?? 0) === 0 ? <EmptyBlock title="No service payments recorded" /> : (
        <TableShell>
          <thead><tr><Th>Client</Th><Th>Request</Th><Th>Amount</Th><Th>Method</Th><Th>Reference</Th><Th>Date</Th><Th>Status</Th><Th /></tr></thead>
          <tbody>
            {data?.items.map((payment) => (
              <tr key={payment.id}>
                <Td>{payment.client ?? '—'}</Td>
                <Td><p className="font-medium">{payment.request_title ?? '—'}</p><p className="text-xs text-navy-400">{payment.request_reference}</p></Td>
                <Td>{currency(payment.amount, payment.currency)}</Td>
                <Td className="capitalize">{titleCase(payment.payment_method)}</Td>
                <Td className="text-xs">{payment.payment_reference ?? '—'}</Td>
                <Td className="text-xs">{formatDate(payment.payment_date)}</Td>
                <Td><StatusBadge value={payment.status} /></Td>
                <Td>{payment.status !== 'completed' ? <Button size="sm" onClick={() => confirm(payment.id)}>Confirm</Button> : null}</Td>
              </tr>
            ))}
          </tbody>
        </TableShell>
      )}
    </div>
  );
}

export function AdminProductOrdersPage() {
  const { data, loading, error, reload } = useApi<{ items: any[] }>('/admin/product-orders');
  const [active, setActive] = useState<any | null>(null);
  const action = useAction();
  const { push } = useToast();

  const update = async (status: string, paymentStatus: string) => {
    if (!active) return;
    await action.run(() => api.patch(`/admin/product-orders/${active.id}`, { status, payment_status: paymentStatus }), () => {
      push('Order updated.');
      setActive(null);
      reload();
    });
  };

  return (
    <div className="space-y-4">
      <PageHeader title="Product orders" description="Payment and fulfilment are tracked as separate statuses." />
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (data?.items.length ?? 0) === 0 ? <EmptyBlock title="No product orders" /> : (
        <div className="space-y-3">
          {data?.items.map((order) => (
            <Card key={order.id} className="p-4">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="font-medium text-navy-900">{order.order_number}</p>
                  <p className="text-xs text-navy-500">{order.customer ?? 'Customer'} · {order.email} · {formatDate(order.created_at)}</p>
                  <ul className="mt-2 text-sm text-navy-600">{order.items?.map((item: any) => <li key={item.id}>{item.name} × {item.quantity} — {currency(item.total_price)}</li>)}</ul>
                  <p className="mt-1 text-xs text-navy-400">Ship to: {order.shipping_address}</p>
                </div>
                <div className="text-right">
                  <p className="font-semibold">{currency(order.total_amount)}</p>
                  <div className="mt-1 flex justify-end gap-1"><StatusBadge value={order.payment_status} /><StatusBadge value={order.status} /></div>
                  <Button size="sm" variant="secondary" className="mt-2" onClick={() => setActive(order)}>Manage</Button>
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}

      <Modal open={active !== null} onClose={() => setActive(null)} title={`Product order ${active?.order_number ?? ''}`}>
        {active ? (
          <div className="space-y-4">
            {action.error ? <Alert tone="danger">{action.error}</Alert> : null}
            <div className="grid gap-3 sm:grid-cols-2">
              <Field label="Fulfilment status"><Select value={active.status} onChange={(event) => setActive({ ...active, status: event.target.value })}>
                {['pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'].map((value) => <option key={value} value={value}>{titleCase(value)}</option>)}
              </Select></Field>
              <Field label="Payment status"><Select value={active.payment_status} onChange={(event) => setActive({ ...active, payment_status: event.target.value })}>
                {['pending', 'paid', 'failed', 'refunded'].map((value) => <option key={value} value={value}>{titleCase(value)}</option>)}
              </Select></Field>
            </div>
            <Field label="Internal notes"><Textarea rows={2} value={active.notes ?? ''} onChange={(event) => setActive({ ...active, notes: event.target.value })} /></Field>
            <Button onClick={() => update(active.status, active.payment_status)} loading={action.pending}>Save order</Button>
          </div>
        ) : null}
      </Modal>
    </div>
  );
}

const PERMISSIONS = [
  'manage_courses', 'manage_categories', 'manage_services', 'manage_products', 'manage_publications', 'manage_banners',
  'manage_team', 'manage_videos', 'manage_resources', 'manage_zoom', 'manage_students', 'manage_enrollments',
  'manage_orders', 'manage_product_orders', 'manage_service_requests', 'manage_payments', 'view_analytics',
  'manage_settings', 'manage_managers', 'manage_messages', 'chat',
];

export function AdminManagersPage() {
  const { data, loading, error, reload } = useApi<any[]>('/admin/managers');
  const [editing, setEditing] = useState<any | null>(null);
  const [creating, setCreating] = useState(false);
  const [form, setForm] = useState({ full_name: '', email: '', password: '', phone: '', permissions: [] as string[] });
  const [fields, setFields] = useState<Record<string, string>>({});
  const [failure, setFailure] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const { push } = useToast();

  const startCreate = () => {
    setForm({ full_name: '', email: '', password: '', phone: '', permissions: [] });
    setFields({});
    setFailure(null);
    setCreating(true);
    setEditing(null);
  };

  const startEdit = (manager: any) => {
    setForm({ full_name: manager.full_name, email: manager.email, password: '', phone: manager.phone ?? '', permissions: manager.permissions ?? [] });
    setFields({});
    setFailure(null);
    setEditing(manager);
    setCreating(false);
  };

  const togglePermission = (permission: string) => {
    setForm((current) => ({
      ...current,
      permissions: current.permissions.includes(permission)
        ? current.permissions.filter((item) => item !== permission)
        : [...current.permissions, permission],
    }));
  };

  const save = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setFailure(null);
    setFields({});
    try {
      if (editing) {
        await api.patch(`/admin/managers/${editing.id}`, {
          full_name: form.full_name,
          phone: form.phone,
          permissions: form.permissions,
          ...(form.password ? { password: form.password } : {}),
        });
        push('Manager updated.');
      } else {
        await api.post('/admin/managers', { ...form, password_confirmation: form.password });
        push('Manager account created.');
      }
      setEditing(null);
      setCreating(false);
      reload();
    } catch (err) {
      if (err instanceof ApiError) {
        setFailure(err.message);
        setFields(err.fields);
      } else {
        setFailure('The manager account could not be saved.');
      }
    } finally {
      setBusy(false);
    }
  };

  const toggle = async (manager: any) => {
    try {
      await api.post(`/admin/managers/${manager.id}/toggle`);
      push('Manager access updated.');
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Update failed.', 'error');
    }
  };

  return (
    <div className="space-y-4">
      <PageHeader title="Managers" description="Operational accounts limited to explicitly assigned permissions." actions={<Button onClick={startCreate}>Create manager</Button>} />
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (data ?? []).length === 0 ? <EmptyBlock title="No manager accounts" /> : (
        <TableShell>
          <thead><tr><Th>Manager</Th><Th>Email</Th><Th>Permissions</Th><Th>Status</Th><Th>Created</Th><Th /></tr></thead>
          <tbody>
            {data?.map((manager) => (
              <tr key={manager.id}>
                <Td className="font-medium">{manager.full_name}</Td>
                <Td className="text-xs">{manager.email}</Td>
                <Td><div className="flex max-w-sm flex-wrap gap-1">{(manager.permissions ?? []).slice(0, 4).map((permission: string) => <Badge key={permission} tone="neutral">{titleCase(permission)}</Badge>)}{(manager.permissions ?? []).length > 4 ? <Badge tone="info">+{manager.permissions.length - 4}</Badge> : null}</div></Td>
                <Td><Badge tone={manager.is_active ? 'success' : 'danger'}>{manager.is_active ? 'Active' : 'Inactive'}</Badge></Td>
                <Td className="text-xs">{formatDate(manager.created_at)}</Td>
                <Td>
                  <div className="flex gap-2">
                    <button type="button" onClick={() => startEdit(manager)} className="text-xs font-medium text-royal-700 hover:underline">Edit</button>
                    <button type="button" onClick={() => toggle(manager)} className="text-xs font-medium text-navy-600 hover:underline">{manager.is_active ? 'Disable' : 'Enable'}</button>
                  </div>
                </Td>
              </tr>
            ))}
          </tbody>
        </TableShell>
      )}

      <Modal open={creating || editing !== null} onClose={() => { setCreating(false); setEditing(null); }} title={editing ? 'Edit manager' : 'Create manager account'} size="lg">
        <form onSubmit={save} className="space-y-4">
          {failure ? <Alert tone="danger">{failure}</Alert> : null}
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Full name" required error={fields.full_name}><Input value={form.full_name} onChange={(event) => setForm({ ...form, full_name: event.target.value })} required /></Field>
            <Field label="Email" required error={fields.email}><Input type="email" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} required disabled={Boolean(editing)} /></Field>
            <Field label={editing ? 'New password (optional)' : 'Password'} required={!editing} error={fields.password}><Input type="password" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} required={!editing} minLength={8} /></Field>
            <Field label="Telephone"><Input value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} /></Field>
          </div>
          <div>
            <p className="text-sm font-medium text-navy-800">Permissions</p>
            <div className="mt-2 grid max-h-64 gap-2 overflow-y-auto rounded-lg border border-navy-100 p-3 sm:grid-cols-2">
              {PERMISSIONS.map((permission) => (
                <Checkbox key={permission} label={titleCase(permission)} checked={form.permissions.includes(permission)} onChange={() => togglePermission(permission)} />
              ))}
            </div>
          </div>
          <div className="flex justify-end gap-2 border-t border-navy-100 pt-3">
            <Button type="button" variant="secondary" onClick={() => { setCreating(false); setEditing(null); }}>Cancel</Button>
            <Button type="submit" loading={busy}>{editing ? 'Save manager' : 'Create manager'}</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
}

export function AdminMessagesPage() {
  const { data, loading, error, reload } = useApi<{ messages: any[]; tickets: any[] }>('/admin/messages');
  const [tab, setTab] = useState<'messages' | 'tickets'>('messages');
  const [replyFor, setReplyFor] = useState<any | null>(null);
  const [reply, setReply] = useState('');
  const [busy, setBusy] = useState(false);
  const { push } = useToast();

  const setStatus = async (id: number, status: string) => {
    try {
      await api.patch(`/admin/messages/${id}`, { status });
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Update failed.', 'error');
    }
  };

  const sendReply = async () => {
    if (!replyFor || !reply.trim()) return;
    setBusy(true);
    try {
      await api.post(`/admin/support-tickets/${replyFor.id}/reply`, { message: reply });
      push('Reply recorded and the client notified.');
      setReplyFor(null);
      setReply('');
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Reply failed.', 'error');
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-4">
      <PageHeader title="Messages & support" description="Public enquiries and student support requests recorded by the platform." />
      <div className="flex gap-2">
        <Button size="sm" variant={tab === 'messages' ? 'primary' : 'secondary'} onClick={() => setTab('messages')}>Contact messages ({data?.messages.length ?? 0})</Button>
        <Button size="sm" variant={tab === 'tickets' ? 'primary' : 'secondary'} onClick={() => setTab('tickets')}>Support tickets ({data?.tickets.length ?? 0})</Button>
      </div>
      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : tab === 'messages' ? (
        (data?.messages.length ?? 0) === 0 ? <EmptyBlock title="No contact messages" /> : (
          <div className="space-y-3">
            {data?.messages.map((message) => (
              <Card key={message.id} className="p-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                  <div><p className="font-medium text-navy-900">{message.subject}</p><p className="text-xs text-navy-500">{message.name} · {message.email} · {formatDate(message.created_at, true)}</p></div>
                  <div className="flex items-center gap-2">
                    <StatusBadge value={message.status} />
                    <Select value={message.status} onChange={(event) => void setStatus(message.id, event.target.value)} className="w-28 py-1.5 text-xs">
                      {['unread', 'read', 'replied'].map((value) => <option key={value} value={value}>{titleCase(value)}</option>)}
                    </Select>
                  </div>
                </div>
                <p className="mt-2 whitespace-pre-line text-sm text-navy-600">{message.message}</p>
                <a href={`mailto:${message.email}?subject=Re: ${encodeURIComponent(message.subject)}`} className="mt-2 inline-flex items-center gap-1 text-xs font-medium text-royal-700 hover:underline"><Mail className="h-3.5 w-3.5" /> Reply by email</a>
              </Card>
            ))}
          </div>
        )
      ) : (data?.tickets.length ?? 0) === 0 ? <EmptyBlock title="No support tickets" /> : (
        <div className="space-y-3">
          {data?.tickets.map((ticket) => (
            <Card key={ticket.id} className="p-4">
              <div className="flex flex-wrap items-start justify-between gap-2">
                <div><p className="font-medium text-navy-900">{ticket.subject}</p><p className="text-xs text-navy-500">{ticket.name} · {ticket.email} · {titleCase(ticket.category)} · {formatDate(ticket.created_at, true)}</p></div>
                <div className="flex items-center gap-2"><Badge tone="neutral">{titleCase(ticket.priority)}</Badge><StatusBadge value={ticket.status} /></div>
              </div>
              <p className="mt-2 whitespace-pre-line text-sm text-navy-600">{ticket.message}</p>
              <Button size="sm" variant="secondary" className="mt-2" onClick={() => { setReplyFor(ticket); setReply(''); }}>Reply to student</Button>
            </Card>
          ))}
        </div>
      )}

      <Modal open={replyFor !== null} onClose={() => setReplyFor(null)} title={`Reply: ${replyFor?.subject ?? ''}`}>
        <div className="space-y-3">
          <p className="rounded bg-navy-50 p-3 text-sm text-navy-600">{replyFor?.message}</p>
          <Field label="Reply message" required><Textarea rows={5} value={reply} onChange={(event) => setReply(event.target.value)} /></Field>
          <Button onClick={sendReply} loading={busy}>Send reply</Button>
        </div>
      </Modal>
    </div>
  );
}

export function StaffQuickLinks() {
  return (
    <div className="flex flex-wrap gap-2">
      {[
        ['/admin/orders', 'Orders', ShieldCheck],
        ['/admin/service-requests', 'Service requests', ShieldCheck],
        ['/admin/messages', 'Messages', Mail],
      ].map(([to, label, Icon]) => (
        <Link key={to as string} to={to as string} className="inline-flex items-center gap-1.5 rounded-lg border border-navy-200 bg-white px-3 py-2 text-sm text-navy-700 hover:border-royal-300">
          <Icon className="h-4 w-4" /> {label as string}
        </Link>
      ))}
    </div>
  );
}
