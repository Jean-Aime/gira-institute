import { useEffect, useState, useCallback, useRef } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { API_ROOT, BACKEND_ROOT } from '@/api/config'
import { fetchMyServices, cancelServiceRequest, type ServiceRequest, type MyServicesData } from '@/api/student'

const STATUS_TABS = [
  { key: '',            label: 'All'         },
  { key: 'pending',     label: 'Pending'     },
  { key: 'in_progress', label: 'In Progress' },
  { key: 'completed',   label: 'Completed'   },
  { key: 'cancelled',   label: 'Cancelled'   },
]

const STATUS_STYLE: Record<string, string> = {
  pending:     'bg-amber-50 text-amber-700 border-amber-100',
  assigned:    'bg-blue-50 text-blue-700 border-blue-100',
  in_progress: 'bg-primary-50 text-primary-700 border-primary-100',
  completed:   'bg-emerald-50 text-emerald-700 border-emerald-100',
  cancelled:   'bg-gray-100 text-gray-500 border-gray-200',
}

const URGENCY_STYLE: Record<string, string> = {
  low:    'bg-gray-100 text-gray-500',
  medium: 'bg-amber-50 text-amber-600',
  high:   'bg-red-50 text-red-600',
  urgent: 'bg-red-100 text-red-700',
}

const STEPS = [
  { statuses: ['pending', 'assigned', 'in_progress', 'completed'], label: 'Submitted',    icon: '📝' },
  { statuses: ['assigned', 'in_progress', 'completed'],            label: 'Under Review', icon: '👀' },
  { statuses: ['in_progress', 'completed'],                        label: 'In Progress',  icon: '🔄' },
  { statuses: ['completed'],                                        label: 'Completed',    icon: '✅' },
]

function ProgressStepper({ status }: { status: string }) {
  if (status === 'cancelled') return (
    <div className="mt-4 pt-4 border-t border-gray-100">
      <span className="text-xs text-gray-400 italic">This request was cancelled</span>
    </div>
  )
  return (
    <div className="flex items-center mt-4 pt-4 border-t border-gray-100">
      {STEPS.map((step, i) => {
        const done    = step.statuses.includes(status)
        const current = done && (i === STEPS.length - 1 || !STEPS[i + 1].statuses.includes(status))
        return (
          <div key={step.label} className="flex items-center flex-1 last:flex-none">
            <div className="flex flex-col items-center gap-1">
              <div className={`w-8 h-8 rounded-full flex items-center justify-center text-sm transition-all ${
                current ? 'bg-primary-500 text-white shadow-md shadow-primary-200'
                : done   ? 'bg-emerald-100 text-emerald-600'
                         : 'bg-gray-100 text-gray-300'
              }`}>
                {done && !current ? '✓' : step.icon}
              </div>
              <span className={`text-[9px] font-bold uppercase tracking-wider whitespace-nowrap ${
                current ? 'text-primary-600' : done ? 'text-emerald-600' : 'text-gray-300'
              }`}>{step.label}</span>
            </div>
            {i < STEPS.length - 1 && (
              <div className={`flex-1 h-0.5 mx-1 mb-4 rounded-full ${
                STEPS[i + 1].statuses.includes(status) ? 'bg-emerald-200' : 'bg-gray-100'
              }`} />
            )}
          </div>
        )
      })}
    </div>
  )
}

interface ServiceFile {
  id: number
  title: string
  description: string | null
  file_path: string | null
  file_type: string | null
  shared_by_name: string | null
  shared_by_role: 'admin' | 'student'
  created_at: string
}

/** Files exchanged on one request — loaded on first open, not for every card. */
function ServiceFiles({ requestId, canUpload }: { requestId: number; canUpload: boolean }) {
  const [open,    setOpen]    = useState(false)
  const [files,   setFiles]   = useState<ServiceFile[]>([])
  const [loaded,  setLoaded]  = useState(false)
  const [busy,    setBusy]    = useState(false)
  const [title,   setTitle]   = useState('')
  const [error,   setError]   = useState('')
  const fileRef               = useRef<HTMLInputElement>(null)

  const load = () => {
    fetch(`${API_ROOT}/student/service-resources.php?request_id=${requestId}`, { credentials: 'include' })
      .then(r => r.json())
      .then(d => setFiles(d.resources ?? []))
      .catch(() => setFiles([]))
      .finally(() => setLoaded(true))
  }

  const toggle = () => {
    setOpen(v => !v)
    if (!loaded) load()
  }

  const upload = async () => {
    const file = fileRef.current?.files?.[0]
    if (!title.trim() || !file) { setError('A title and a file are required'); return }
    setBusy(true); setError('')
    try {
      const fd = new FormData()
      fd.append('service_request_id', String(requestId))
      fd.append('title', title.trim())
      fd.append('file', file)
      const res = await fetch(`${API_ROOT}/student/service-resources.php`, { method: 'POST', credentials: 'include', body: fd })
      const data = await res.json()
      if (!res.ok) throw new Error(data.error ?? 'Upload failed')
      setTitle(''); if (fileRef.current) fileRef.current.value = ''
      load()
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Upload failed')
    } finally { setBusy(false) }
  }

  return (
    <div className="mt-4 pt-4 border-t border-gray-100">
      <button onClick={toggle} className="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-gray-400 hover:text-gray-700 transition-colors">
        📎 {open ? 'Hide files' : 'Files'}{loaded && files.length > 0 ? ` (${files.length})` : ''}
      </button>

      {open && (
        <div className="mt-3 space-y-2">
          {!loaded ? (
            <p className="text-xs text-gray-300">Loading…</p>
          ) : files.length === 0 ? (
            <p className="text-xs text-gray-400">No files on this request yet.</p>
          ) : (
            files.map(f => (
              <div key={f.id} className="flex items-center justify-between gap-3 bg-gray-50 rounded-xl px-3 py-2">
                <div className="min-w-0">
                  <p className="text-xs font-semibold text-gray-700 truncate">{f.title}</p>
                  <p className="text-[10px] text-gray-400">
                    {f.shared_by_role === 'admin' ? 'From GIRA' : 'From you'} · {new Date(f.created_at).toLocaleDateString()}
                  </p>
                </div>
                {f.file_path && (
                  <a href={`${BACKEND_ROOT}/${f.file_path}`} target="_blank" rel="noreferrer"
                    className="shrink-0 text-[10px] font-bold bg-gray-900 text-white px-3 py-1.5 rounded-lg hover:bg-gray-700 transition-colors">
                    Open
                  </a>
                )}
              </div>
            ))
          )}

          {canUpload && (
            <div className="bg-gray-50 rounded-xl p-3 space-y-2">
              <p className="text-[10px] font-bold uppercase tracking-wider text-gray-400">Attach a file</p>
              <input value={title} onChange={e => setTitle(e.target.value)} placeholder="File title"
                className="w-full border border-gray-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-gray-900" />
              <input ref={fileRef} type="file"
                className="w-full text-gray-500 text-xs file:mr-2 file:bg-white file:border file:border-gray-200 file:text-gray-600 file:px-2.5 file:py-1.5 file:rounded-lg file:text-[11px]" />
              {error && <p className="text-red-500 text-[10px]">{error}</p>}
              <button onClick={upload} disabled={busy}
                className="w-full bg-gray-900 hover:bg-gray-700 disabled:opacity-50 text-white text-[11px] font-bold py-2 rounded-lg transition-colors">
                {busy ? 'Uploading…' : 'Upload'}
              </button>
            </div>
          )}
        </div>
      )}
    </div>
  )
}

function RequestCard({ req, onCancel, cancelling }: {
  req: ServiceRequest
  onCancel: (id: number) => void
  cancelling: boolean
}) {
  const [expanded, setExpanded] = useState(false)
  const navigate = useNavigate()
  const needsPayment = req.payment_status !== 'paid' && req.status !== 'cancelled'

  return (
    <div className="bg-white rounded-2xl border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
      <div className="p-5">
        <div className="flex items-start justify-between gap-3 mb-2">
          <div className="flex-1 min-w-0">
            <h3 className="font-bold text-gray-900 text-sm leading-snug line-clamp-1">
              {req.service_name ?? req.title}
            </h3>
            {req.category_name && (
              <p className="text-[10px] font-bold uppercase tracking-wider text-primary-500 mt-0.5">
                {req.category_name}
              </p>
            )}
          </div>
          <div className="flex items-center gap-2 shrink-0">
            {req.urgency && req.urgency !== 'normal' && (
              <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full capitalize ${URGENCY_STYLE[req.urgency] ?? 'bg-gray-100 text-gray-500'}`}>
                {req.urgency}
              </span>
            )}
            <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full border capitalize ${STATUS_STYLE[req.status] ?? 'bg-gray-50 text-gray-500 border-gray-100'}`}>
              {req.status.replace('_', ' ')}
            </span>
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-3 text-xs text-gray-400 mb-3">
          <span className="font-bold text-gray-700">RWF {req.base_price.toLocaleString()}</span>
          <span>· {new Date(req.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</span>
          {req.deadline && (
            <span>· Deadline {new Date(req.deadline).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</span>
          )}
        </div>

        {req.description && (
          <p className="text-gray-500 text-xs leading-relaxed line-clamp-2 mb-3">{req.description}</p>
        )}

        {req.admin_notes && (
          <div className="bg-primary-50 border border-primary-100 rounded-xl px-4 py-3 mb-3">
            <p className="text-[10px] font-bold uppercase tracking-wider text-primary-500 mb-1">Note from GIRA</p>
            <p className="text-primary-700 text-xs leading-relaxed">{req.admin_notes}</p>
          </div>
        )}

        <ProgressStepper status={req.status} />

        <ServiceFiles requestId={req.id} canUpload={['assigned', 'in_progress', 'completed'].includes(req.status)} />

        {req.requirements && (
          <button
            onClick={() => setExpanded(v => !v)}
            className="mt-3 text-[10px] font-bold text-gray-400 hover:text-gray-600 uppercase tracking-wider transition-colors"
          >
            {expanded ? '▲ Less details' : '▼ More details'}
          </button>
        )}

        {expanded && req.requirements && (
          <div className="mt-3 bg-gray-50 rounded-xl px-4 py-3">
            <p className="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Requirements</p>
            <p className="text-gray-600 text-xs leading-relaxed whitespace-pre-line">{req.requirements}</p>
          </div>
        )}
      </div>

      {(req.status === 'pending' || needsPayment) && (
        <div className="px-5 pb-5 space-y-2">
          {needsPayment && Number(req.base_price) > 0 && (
            <button
              onClick={() => navigate(`/service-pay/${req.id}`)}
              className="w-full text-xs font-bold py-2.5 rounded-xl bg-primary-500 hover:bg-primary-600 text-white transition-colors flex items-center justify-center gap-1.5"
            >
              Pay RWF {Number(req.base_price).toLocaleString()} →
            </button>
          )}
          {req.status === 'pending' && (
            <button
              onClick={() => onCancel(req.id)}
              disabled={cancelling}
              className="w-full text-xs font-bold py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-100 transition-colors disabled:opacity-50"
            >
              {cancelling ? 'Cancelling…' : 'Cancel request'}
            </button>
          )}
        </div>
      )}
    </div>
  )
}

function SkeletonCard() {
  return (
    <div className="bg-white rounded-2xl border border-gray-100 p-5 animate-pulse">
      <div className="flex justify-between mb-3">
        <div className="h-4 bg-gray-100 rounded-lg w-1/2" />
        <div className="h-5 bg-gray-100 rounded-full w-16" />
      </div>
      <div className="h-3 bg-gray-50 rounded-lg w-3/4 mb-2" />
      <div className="h-3 bg-gray-50 rounded-lg w-full mb-4" />
      <div className="h-8 bg-gray-100 rounded-xl" />
    </div>
  )
}

export default function MyServicesPage() {
  const [filter,     setFilter]     = useState('')
  const [data,       setData]       = useState<MyServicesData | null>(null)
  const [loading,    setLoading]    = useState(true)
  const [cancelling, setCancelling] = useState<number | null>(null)
  const [flash,      setFlash]      = useState<{ type: 'ok' | 'err'; text: string } | null>(null)

  const load = useCallback(() => {
    setLoading(true)
    fetchMyServices(filter)
      .then(setData).catch(() => {}).finally(() => setLoading(false))
  }, [filter])

  useEffect(() => { load() }, [load])

  const handleCancel = async (id: number) => {
    if (!confirm('Cancel this service request?')) return
    setCancelling(id)
    try {
      await cancelServiceRequest(id)
      setFlash({ type: 'ok', text: 'Request cancelled successfully' })
      setTimeout(() => setFlash(null), 3000)
      load()
    } catch {
      setFlash({ type: 'err', text: 'Failed to cancel — please try again' })
      setTimeout(() => setFlash(null), 3000)
    } finally {
      setCancelling(null)
    }
  }

  const s        = data?.stats
  const requests = data?.requests ?? []

  return (
    <>
      {/* header */}
      <div className="px-10 pt-9 pb-0 flex items-end justify-between">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">Student portal</p>
          <h1 className="text-3xl font-black text-gray-900 tracking-tight">
            My Services<span className="text-primary-500">.</span>
          </h1>
        </div>
        <Link
          to="/services"
          className="flex items-center gap-2 bg-gray-900 text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-gray-800 transition-colors"
        >
          <span className="text-primary-400">+</span> Browse services
        </Link>
      </div>

      {/* hero banner */}
      <div className="mx-10 mt-6 rounded-3xl bg-gray-900 overflow-hidden relative min-h-[140px]">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-primary-800/50 via-indigo-900/30 to-transparent" />
        <div className="absolute bottom-0 right-0 w-56 h-56 bg-gradient-to-tl from-teal-500/10 to-transparent rounded-tl-full" />
        <div className="relative z-10 px-10 py-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
          <div>
            <p className="text-white/40 text-[10px] uppercase tracking-[0.15em] mb-2">Total requests</p>
            <p className="text-white text-5xl font-black leading-none">{loading ? '—' : s?.total ?? 0}</p>
            <p className="text-white/40 text-sm mt-2">service requests submitted</p>
          </div>
          <div className="flex gap-8">
            {[
              [s?.pending     ?? 0, 'Pending'],
              [s?.in_progress ?? 0, 'In Progress'],
              [s?.completed   ?? 0, 'Completed'],
            ].map(([val, lbl]) => (
              <div key={String(lbl)} className="text-center">
                <p className="text-white text-2xl font-black">{val}</p>
                <p className="text-white/30 text-[10px] uppercase tracking-[0.12em] mt-1">{lbl}</p>
              </div>
            ))}
          </div>
        </div>
      </div>

      {/* flash */}
      {flash && (
        <div className={`mx-10 mt-5 flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium ${
          flash.type === 'ok'
            ? 'bg-emerald-50 border border-emerald-100 text-emerald-700'
            : 'bg-red-50 border border-red-100 text-red-600'
        }`}>
          <span>{flash.type === 'ok' ? '✓' : '⚠'}</span>{flash.text}
        </div>
      )}

      {/* filter tabs */}
      <div className="mx-10 mt-7 flex bg-white border border-gray-100 rounded-xl p-1 shadow-sm gap-1 w-fit flex-wrap">
        {STATUS_TABS.map(t => {
          const count =
            t.key === ''            ? s?.total
            : t.key === 'pending'     ? s?.pending
            : t.key === 'in_progress' ? s?.in_progress
            : t.key === 'completed'   ? s?.completed
            : s?.cancelled
          return (
            <button
              key={t.key}
              onClick={() => setFilter(t.key)}
              className={`flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all ${
                filter === t.key ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-400 hover:text-gray-700'
              }`}
            >
              {t.label}
              {count !== undefined && (
                <span className={`text-[10px] px-1.5 py-0.5 rounded-full font-black ${
                  filter === t.key ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'
                }`}>{count}</span>
              )}
            </button>
          )
        })}
      </div>

      <p className="mx-10 mt-4 text-[10px] font-bold uppercase tracking-[0.15em] text-gray-300">
        {loading ? 'Loading…' : `${requests.length} request${requests.length !== 1 ? 's' : ''}`}
      </p>

      {/* list */}
      <div className="mx-10 mt-4 mb-14">
        {loading ? (
          <div className="space-y-4">{[0, 1, 2].map(i => <SkeletonCard key={i} />)}</div>
        ) : requests.length === 0 ? (
          <div className="bg-white rounded-3xl border border-gray-100 p-16 text-center">
            <p className="text-5xl mb-4">🛠️</p>
            <h3 className="font-bold text-gray-700 mb-2">
              {filter ? 'No requests with this status' : 'No service requests yet'}
            </h3>
            <p className="text-gray-400 text-sm mb-6">
              {filter ? 'Try a different filter above' : 'Request a professional service to get expert help'}
            </p>
            {!filter && (
              <Link to="/services" className="inline-block bg-gray-900 text-white px-6 py-3 rounded-xl text-sm font-semibold hover:bg-gray-800 transition-colors">
                Browse services
              </Link>
            )}
          </div>
        ) : (
          <div className="space-y-4">
            {requests.map(req => (
              <RequestCard
                key={req.id}
                req={req}
                onCancel={handleCancel}
                cancelling={cancelling === req.id}
              />
            ))}
          </div>
        )}
      </div>
    </>
  )
}
