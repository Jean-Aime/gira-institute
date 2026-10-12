import { useEffect, useState } from 'react'

const BASE = '/gira-institute/backend/api/admin/services.php'

type Service = {
  id: number; name: string; subservice_name: string; description: string
  base_price: string; price_range_min: string; price_range_max: string
  pricing_unit: string; is_active: number; category_name: string
  request_count: number; created_at: string
}

export default function AdminServicesPage() {
  const [services, setServices] = useState<Service[]>([])
  const [search, setSearch]     = useState('')
  const [msg, setMsg]           = useState('')

  const load = async (q = '') => {
    const r = await fetch(`${BASE}${q ? `?search=${encodeURIComponent(q)}` : ''}`, { credentials:'include' })
    const d = await r.json()
    setServices(d.services ?? [])
  }

  useEffect(() => { load() }, [])

  const toggle = async (id: number) => {
    await fetch(`${BASE}?id=${id}`, { method:'DELETE', credentials:'include' })
    setMsg('Status updated'); load(search)
  }

  const price = (s: Service) => {
    if (s.price_range_min && s.price_range_max && s.price_range_min !== s.price_range_max)
      return `RWF ${Number(s.price_range_min).toLocaleString()} – ${Number(s.price_range_max).toLocaleString()}`
    return `RWF ${Number(s.base_price).toLocaleString()}`
  }

  return (
    <div className="p-6 text-white">
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-xl font-bold">Services</h1>
          <p className="text-white/40 text-sm">Manage advisory &amp; training services</p>
        </div>
        <a href="/gira-institute/backend/admin/service-add.php" target="_blank"
          className="px-4 py-2 bg-orange-500 hover:bg-orange-600 rounded-lg text-sm font-medium transition-colors">
          + Add Service
        </a>
      </div>

      {msg && <div className="mb-4 px-4 py-2 bg-emerald-500/20 text-emerald-400 rounded-lg text-sm">{msg}</div>}

      <input value={search} onChange={e => { setSearch(e.target.value); load(e.target.value) }}
        placeholder="Search services…"
        className="w-full mb-4 bg-white/5 border border-white/10 rounded-lg px-4 py-2 text-sm text-white placeholder-white/30 focus:outline-none focus:border-orange-500/50"
      />

      <div className="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-white/10 text-white/40 text-xs uppercase tracking-wider">
              <th className="text-left px-4 py-3">Service</th>
              <th className="text-left px-4 py-3 hidden md:table-cell">Category</th>
              <th className="text-left px-4 py-3 hidden lg:table-cell">Price</th>
              <th className="text-left px-4 py-3 hidden lg:table-cell">Requests</th>
              <th className="text-left px-4 py-3">Status</th>
              <th className="text-right px-4 py-3">Actions</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-white/5">
            {services.map(s => (
              <tr key={s.id} className="hover:bg-white/5 transition-colors">
                <td className="px-4 py-3">
                  <p className="font-medium">{s.name}</p>
                  {s.subservice_name && <p className="text-orange-400 text-xs">{s.subservice_name}</p>}
                  <p className="text-white/40 text-xs line-clamp-1">{s.description?.slice(0,60)}</p>
                </td>
                <td className="px-4 py-3 text-white/60 hidden md:table-cell">{s.category_name ?? '—'}</td>
                <td className="px-4 py-3 text-white/60 hidden lg:table-cell">
                  <p>{price(s)}</p>
                  {s.pricing_unit && <p className="text-white/30 text-xs">per {s.pricing_unit}</p>}
                </td>
                <td className="px-4 py-3 text-white/60 hidden lg:table-cell">{s.request_count}</td>
                <td className="px-4 py-3">
                  <span className={`text-[10px] px-2 py-0.5 rounded-full font-medium ${s.is_active ? 'bg-emerald-500/20 text-emerald-400' : 'bg-red-500/20 text-red-400'}`}>
                    {s.is_active ? 'Active' : 'Inactive'}
                  </span>
                </td>
                <td className="px-4 py-3 text-right">
                  <div className="flex items-center justify-end gap-2">
                    <a href={`/gira-institute/backend/admin/service-edit.php?id=${s.id}`} target="_blank"
                      className="text-xs px-3 py-1 bg-white/10 hover:bg-white/20 rounded-lg transition-colors">
                      Edit
                    </a>
                    <button onClick={() => toggle(s.id)}
                      className={`text-xs px-3 py-1 rounded-lg transition-colors ${s.is_active ? 'bg-yellow-500/20 hover:bg-yellow-500/30 text-yellow-400' : 'bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-400'}`}>
                      {s.is_active ? 'Deactivate' : 'Activate'}
                    </button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {services.length === 0 && (
          <div className="text-center py-16 text-white/30">
            <div className="text-4xl mb-3">🛠</div>
            <p>No services found</p>
          </div>
        )}
      </div>
    </div>
  )
}
