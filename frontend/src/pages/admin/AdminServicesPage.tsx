import { useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import {
  fetchAdminServices, fetchAdminService, saveAdminService, toggleAdminService,
  SERVICE_PRICING_UNITS, SERVICE_DELIVERY_MODES,
} from '@/api/admin'
import type { AdminService, AdminServiceCategory, AdminServiceDraft } from '@/api/admin'

const INPUT =
  'w-full bg-white/5 border border-white/10 rounded-xl px-3.5 py-2.5 text-xs text-white/80 ' +
  'placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40'

const LABEL = 'block text-[10px] font-bold uppercase tracking-[0.12em] text-white/25 mb-1.5'

function price(s: AdminService) {
  const min = s.price_range_min
  const max = s.price_range_max
  if (min && max && min !== max)
    return `RWF ${Number(min).toLocaleString()} – ${Number(max).toLocaleString()}`
  return `RWF ${Number(s.base_price).toLocaleString()}`
}

/* ── Editor ─────────────────────────────────────────── */

interface Draft {
  category_id: string
  name: string
  subservice_name: string
  description: string
  detailed_description: string
  base_price: string
  price_range_min: string
  price_range_max: string
  pricing_unit: string
  pricing_notes: string
  duration: string
  delivery_method: string
  requirements: string
  features: string
}

const EMPTY: Draft = {
  category_id: '', name: '', subservice_name: '', description: '', detailed_description: '',
  base_price: '', price_range_min: '', price_range_max: '', pricing_unit: '',
  pricing_notes: '', duration: '', delivery_method: '', requirements: '', features: '',
}

function toDraft(s: AdminService): Draft {
  return {
    category_id:     s.category_id ? String(s.category_id) : '',
    name:            s.name ?? '',
    subservice_name: s.subservice_name ?? '',
    description:     s.description ?? '',
    detailed_description: s.detailed_description ?? '',
    base_price:      s.base_price === null || s.base_price === undefined ? '' : String(s.base_price),
    price_range_min: s.price_range_min === null ? '' : String(s.price_range_min),
    price_range_max: s.price_range_max === null ? '' : String(s.price_range_max),
    pricing_unit:    s.pricing_unit ?? '',
    pricing_notes:   s.pricing_notes ?? '',
    duration:        s.duration ?? '',
    delivery_method: s.delivery_method ?? '',
    requirements:    s.requirements ?? '',
    features:        (s.features ?? []).join('\n'),
  }
}

/** '' => null, otherwise the parsed number (NaN when the text is not numeric). */
function parseOptional(raw: string): number | null {
  if (raw.trim() === '') return null
  const value = Number(raw)
  return Number.isFinite(value) ? value : NaN
}

function ServiceEditor({ serviceId, categories, onSaved, onCancel }: {
  serviceId: number | null
  categories: AdminServiceCategory[]
  onSaved: (message: string) => void
  onCancel: () => void
}) {
  const [draft,   setDraft]   = useState<Draft>(EMPTY)
  const [loading, setLoading] = useState(serviceId !== null)
  const [saving,  setSaving]  = useState(false)
  const [error,   setError]   = useState('')

  useEffect(() => {
    if (serviceId === null) return
    let alive = true
    setLoading(true)
    fetchAdminService(serviceId)
      .then(d => { if (alive) setDraft(toDraft(d.service)) })
      .catch(() => { if (alive) setError('Could not load this service') })
      .finally(() => { if (alive) setLoading(false) })
    return () => { alive = false }
  }, [serviceId])

  const set = (key: keyof Draft) =>
    (e: { target: { value: string } }) => setDraft(d => ({ ...d, [key]: e.target.value }))

  const submit = async (e: FormEvent) => {
    e.preventDefault()
    setError('')

    if (!draft.name.trim())        { setError('Service name is required'); return }
    if (!draft.category_id)        { setError('Choose a category'); return }
    if (!draft.description.trim()) { setError('Short description is required'); return }

    const basePrice = Number(draft.base_price)
    if (draft.base_price.trim() === '' || !Number.isFinite(basePrice) || basePrice < 0) {
      setError('Base price must be a number of 0 or more'); return
    }

    const rangeMin = parseOptional(draft.price_range_min)
    const rangeMax = parseOptional(draft.price_range_max)
    if ((rangeMin !== null && Number.isNaN(rangeMin)) || (rangeMax !== null && Number.isNaN(rangeMax))) {
      setError('Price range must be numeric'); return
    }
    if (rangeMin !== null && rangeMax !== null && rangeMin > rangeMax) {
      setError('Range minimum cannot be greater than the maximum'); return
    }

    const payload: AdminServiceDraft = {
      id: serviceId ?? undefined,
      category_id:          Number(draft.category_id),
      name:                 draft.name.trim(),
      subservice_name:      draft.subservice_name.trim(),
      description:          draft.description.trim(),
      detailed_description: draft.detailed_description.trim(),
      base_price:           basePrice,
      price_range_min:      rangeMin,
      price_range_max:      rangeMax,
      pricing_unit:         draft.pricing_unit,
      pricing_notes:        draft.pricing_notes.trim(),
      duration:             draft.duration.trim(),
      delivery_method:      draft.delivery_method,
      requirements:         draft.requirements.trim(),
      features:             draft.features.split('\n').map(f => f.trim()).filter(Boolean),
    }

    setSaving(true)
    try {
      await saveAdminService(payload)
      onSaved(serviceId === null ? 'Service created' : 'Service updated')
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Could not save the service')
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="bg-white/5 border border-white/8 rounded-2xl p-6 space-y-3">
        {[0, 1, 2, 3, 4].map(i => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}
      </div>
    )
  }

  return (
    <form onSubmit={submit} className="space-y-5">
      <div className="flex items-center justify-between">
        <button
          type="button"
          onClick={onCancel}
          className="text-[10px] font-bold uppercase tracking-[0.12em] text-white/30 hover:text-white/70 transition-colors"
        >
          ← Back to services
        </button>
        <p className="text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">
          {serviceId === null ? 'New service' : `Editing service #${serviceId}`}
        </p>
      </div>

      {error && (
        <div className="flex items-center gap-3 px-5 py-3.5 rounded-2xl text-xs font-semibold bg-red-500/15 border border-red-500/25 text-red-300">
          <span>⚠</span>{error}
        </div>
      )}

      {/* basics */}
      <section className="bg-white/5 border border-white/8 rounded-2xl p-6 space-y-4">
        <h2 className="text-xs font-black uppercase tracking-[0.14em] text-white/40">Basics</h2>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label className={LABEL} htmlFor="svc-name">Service name *</label>
            <input id="svc-name" className={INPUT} value={draft.name} onChange={set('name')} placeholder="e.g. Data Analysis" />
          </div>
          <div>
            <label className={LABEL} htmlFor="svc-sub">Sub-service name</label>
            <input id="svc-sub" className={INPUT} value={draft.subservice_name} onChange={set('subservice_name')} placeholder="Optional qualifier" />
          </div>
          <div>
            <label className={LABEL} htmlFor="svc-cat">Category *</label>
            <select id="svc-cat" className={INPUT} value={draft.category_id} onChange={set('category_id')}>
              <option value="">Select category</option>
              {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </div>
          <div>
            <label className={LABEL} htmlFor="svc-duration">Duration</label>
            <input id="svc-duration" className={INPUT} value={draft.duration} onChange={set('duration')} placeholder="e.g. 2-4 weeks" />
          </div>
        </div>

        <div>
          <label className={LABEL} htmlFor="svc-desc">Short description *</label>
          <textarea id="svc-desc" rows={3} className={INPUT} value={draft.description} onChange={set('description')} />
        </div>
        <div>
          <label className={LABEL} htmlFor="svc-long">Detailed description</label>
          <textarea id="svc-long" rows={6} className={INPUT} value={draft.detailed_description} onChange={set('detailed_description')} />
        </div>
      </section>

      {/* pricing */}
      <section className="bg-white/5 border border-white/8 rounded-2xl p-6 space-y-4">
        <h2 className="text-xs font-black uppercase tracking-[0.14em] text-white/40">Pricing</h2>

        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label className={LABEL} htmlFor="svc-base">Base price (RWF) *</label>
            <input id="svc-base" type="number" min={0} step={1000} className={INPUT} value={draft.base_price} onChange={set('base_price')} />
          </div>
          <div>
            <label className={LABEL} htmlFor="svc-min">Range min</label>
            <input id="svc-min" type="number" min={0} step={1000} className={INPUT} value={draft.price_range_min} onChange={set('price_range_min')} />
          </div>
          <div>
            <label className={LABEL} htmlFor="svc-max">Range max</label>
            <input id="svc-max" type="number" min={0} step={1000} className={INPUT} value={draft.price_range_max} onChange={set('price_range_max')} />
          </div>
          <div>
            <label className={LABEL} htmlFor="svc-unit">Pricing unit</label>
            <select id="svc-unit" className={INPUT} value={draft.pricing_unit} onChange={set('pricing_unit')}>
              <option value="">Select unit</option>
              {SERVICE_PRICING_UNITS.map(u => <option key={u} value={u}>{u}</option>)}
            </select>
          </div>
        </div>

        <div>
          <label className={LABEL} htmlFor="svc-pricing-notes">Pricing notes</label>
          <textarea id="svc-pricing-notes" rows={2} className={INPUT} value={draft.pricing_notes} onChange={set('pricing_notes')} />
        </div>
      </section>

      {/* delivery */}
      <section className="bg-white/5 border border-white/8 rounded-2xl p-6 space-y-4">
        <h2 className="text-xs font-black uppercase tracking-[0.14em] text-white/40">Delivery</h2>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label className={LABEL} htmlFor="svc-delivery">Delivery method</label>
            <select id="svc-delivery" className={INPUT} value={draft.delivery_method} onChange={set('delivery_method')}>
              <option value="">Select method</option>
              {SERVICE_DELIVERY_MODES.map(m => <option key={m} value={m}>{m}</option>)}
            </select>
          </div>
          <div>
            <label className={LABEL} htmlFor="svc-features">Features (one per line)</label>
            <textarea id="svc-features" rows={4} className={INPUT} value={draft.features} onChange={set('features')}
              placeholder={'Feature 1\nFeature 2'} />
          </div>
        </div>

        <div>
          <label className={LABEL} htmlFor="svc-req">Requirements</label>
          <textarea id="svc-req" rows={3} className={INPUT} value={draft.requirements} onChange={set('requirements')} />
        </div>
      </section>

      <div className="flex items-center justify-end gap-3">
        <button
          type="button"
          onClick={onCancel}
          className="text-xs font-bold px-5 py-2.5 rounded-xl text-white/40 hover:text-white/70 bg-white/5 hover:bg-white/10 transition-colors"
        >
          Cancel
        </button>
        <button
          type="submit"
          disabled={saving}
          className="text-xs font-bold px-6 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-400 text-white transition-colors disabled:opacity-40"
        >
          {saving ? 'Saving…' : serviceId === null ? 'Create service' : 'Save changes'}
        </button>
      </div>
    </form>
  )
}

/* ── Page ───────────────────────────────────────────── */

export default function AdminServicesPage() {
  const [services,   setServices]   = useState<AdminService[]>([])
  const [categories, setCategories] = useState<AdminServiceCategory[]>([])
  const [loading,    setLoading]    = useState(true)
  const [search,     setSearch]     = useState('')
  const [flash,      setFlash]      = useState('')
  const [toggling,   setToggling]   = useState<number | null>(null)
  /** null = table view, 0 = new service, >0 = editing that service. */
  const [editing,    setEditing]    = useState<number | null>(null)
  const [formOpen,   setFormOpen]   = useState(false)

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const load = async (q = '') => {
    setLoading(true)
    try {
      const data = await fetchAdminServices(q)
      setServices(data.services ?? [])
      setCategories(data.categories ?? [])
    } catch {
      setServices([])
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { load() }, [])

  const toggle = async (id: number) => {
    setToggling(id)
    try {
      const res = await toggleAdminService(id)
      setServices(list => list.map(s => s.id === id ? { ...s, is_active: res.is_active } : s))
      showFlash(res.is_active ? 'Service activated' : 'Service deactivated')
    } finally {
      setToggling(null)
    }
  }

  const closeEditor = () => { setFormOpen(false); setEditing(null) }

  const handleSaved = (message: string) => {
    closeEditor()
    showFlash(message)
    load(search)
  }

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="flex items-end justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">
            Services<span className="text-orange-400">.</span>
          </h1>
        </div>
        {!formOpen && (
          <button
            onClick={() => { setEditing(null); setFormOpen(true) }}
            className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors"
          >
            + Add service
          </button>
        )}
      </div>

      {/* flash */}
      {flash && (
        <div className="flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 bg-emerald-500/15 border border-emerald-500/20 text-emerald-400">
          <span>✓</span>{flash}
        </div>
      )}

      {formOpen ? (
        <ServiceEditor
          serviceId={editing}
          categories={categories}
          onSaved={handleSaved}
          onCancel={closeEditor}
        />
      ) : (
        <>
          {/* search */}
          <div className="flex gap-3 mb-6">
            <input
              value={search}
              onChange={e => { setSearch(e.target.value); load(e.target.value) }}
              placeholder="Search services…"
              className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-72"
            />
            <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
              {loading ? 'Loading…' : `${services.length} services`}
            </p>
          </div>

          {/* table */}
          <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
            {loading ? (
              <div className="p-6 space-y-3">
                {[0,1,2,3].map(i => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}
              </div>
            ) : services.length === 0 ? (
              <div className="py-24 text-center">
                <p className="text-4xl mb-4">🛠</p>
                <p className="text-white/20 text-sm">No services found</p>
              </div>
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full text-sm">
                  <thead>
                    <tr className="border-b border-white/5">
                      {['Service', 'Category', 'Price', 'Requests', 'Status', ''].map(h => (
                        <th key={h} className="px-5 py-3.5 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                      ))}
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-white/5">
                    {services.map(s => (
                      <tr key={s.id} className="hover:bg-white/3 transition-colors">
                        <td className="px-5 py-3.5">
                          <p className="text-white/80 font-semibold text-xs">{s.name}</p>
                          {s.subservice_name && (
                            <p className="text-orange-400 text-[10px] mt-0.5">{s.subservice_name}</p>
                          )}
                          {s.description && (
                            <p className="text-white/25 text-[10px] mt-0.5 max-w-[220px] truncate">{s.description}</p>
                          )}
                        </td>
                        <td className="px-5 py-3.5 text-white/35 text-xs">{s.category_name ?? '—'}</td>
                        <td className="px-5 py-3.5">
                          <p className="text-emerald-400 font-bold text-xs">{price(s)}</p>
                          {s.pricing_unit && (
                            <p className="text-white/25 text-[10px]">per {s.pricing_unit}</p>
                          )}
                        </td>
                        <td className="px-5 py-3.5 text-white font-black text-sm">{s.request_count}</td>
                        <td className="px-5 py-3.5">
                          <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${
                            s.is_active ? 'bg-emerald-500/20 text-emerald-400' : 'bg-white/8 text-white/25'
                          }`}>
                            {s.is_active ? 'Active' : 'Inactive'}
                          </span>
                        </td>
                        <td className="px-5 py-3.5">
                          <div className="flex items-center gap-2">
                            <button
                              onClick={() => { setEditing(s.id); setFormOpen(true) }}
                              className="text-[10px] font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-3 py-1.5 rounded-lg transition-colors"
                            >
                              Edit →
                            </button>
                            <button
                              onClick={() => toggle(s.id)}
                              disabled={toggling === s.id}
                              className={`text-[10px] font-bold px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40 ${
                                s.is_active
                                  ? 'text-white/25 hover:text-orange-400 bg-white/5 hover:bg-orange-500/10'
                                  : 'text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20'
                              }`}
                            >
                              {toggling === s.id ? '…' : s.is_active ? 'Deactivate' : 'Activate'}
                            </button>
                          </div>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </>
      )}
    </div>
  )
}
