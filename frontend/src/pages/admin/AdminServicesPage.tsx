import { useEffect, useState } from 'react'

const BASE    = '/gira-institute/backend/api/admin/services.php'

type Service = {
  id: number; name: string; subservice_name: string; description: string
  base_price: string; price_range_min: string; price_range_max: string
  pricing_unit: string; is_active: number; category_name: string
  request_count: number; created_at: string
}

function price(s: Service) {
  if (s.price_range_min && s.price_range_max && s.price_range_min !== s.price_range_max)
    return `RWF ${Number(s.price_range_min).toLocaleString()} – ${Number(s.price_range_max).toLocaleString()}`
  return `RWF ${Number(s.base_price).toLocaleString()}`
}

export default function AdminServicesPage() {
  const [services, setServices] = useState<Service[]>([])
  const [loading,  setLoading]  = useState(true)
  const [search,   setSearch]   = useState('')
  const [flash,    setFlash]    = useState('')
  const [toggling, setToggling] = useState<number | null>(null)

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const load = async (q = '') => {
    setLoading(true)
    try {
      const r = await fetch(`${BASE}${q ? `?search=${encodeURIComponent(q)}` : ''}`, { credentials: 'include' })
      const d = await r.json()
      setServices(d.services ?? [])
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { load() }, [])

  const toggle = async (id: number) => {
    setToggling(id)
    try {
      await fetch(`${BASE}?id=${id}`, { method: 'DELETE', credentials: 'include' })
      showFlash('Status updated')
      load(search)
    } finally {
      setToggling(null)
    }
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
        <a
          href="/gira-institute/backend/admin/service-add.php"
          target="_blank"
          rel="noreferrer"
          className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors"
        >
          + Add service
        </a>
      </div>

      {/* flash */}
      {flash && (
        <div className="flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 bg-emerald-500/15 border border-emerald-500/20 text-emerald-400">
          <span>✓</span>{flash}
        </div>
      )}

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
                        <a
                          href={`/gira-institute/backend/admin/service-edit.php?id=${s.id}`}
                          target="_blank"
                          rel="noreferrer"
                          className="text-[10px] font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-3 py-1.5 rounded-lg transition-colors"
                        >
                          Edit →
                        </a>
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
    </div>
  )
}
