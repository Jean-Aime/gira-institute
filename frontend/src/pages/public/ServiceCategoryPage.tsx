import { useEffect, useState } from 'react'
import { Link, useParams, useNavigate } from 'react-router-dom'
import { fetchServiceCategory } from '@/api/public'
import type { ServiceItem, ServiceCategoryData } from '@/api/public'

const PRICE_OPTS = [
  { value: '',          label: 'All Prices' },
  { value: '0-500000',  label: 'Under 500K' },
  { value: '500000-1m', label: '500K – 1M'  },
  { value: '1m+',       label: 'Above 1M'   },
]

function priceLabel(s: ServiceItem) {
  if (s.price_range_min && s.price_range_max && s.price_range_min !== s.price_range_max)
    return `RWF ${Number(s.price_range_min).toLocaleString()} – ${Number(s.price_range_max).toLocaleString()}`
  if (s.base_price > 0) return `RWF ${Number(s.base_price).toLocaleString()}`
  return 'Custom Quote'
}

export default function ServiceCategoryPage() {
  const { id }   = useParams<{ id: string }>()
  const navigate = useNavigate()
  const [data,    setData]    = useState<ServiceCategoryData | null>(null)
  const [search,  setSearch]  = useState('')
  const [price,   setPrice]   = useState('')
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    if (!id) return
    setLoading(true)
    const t = setTimeout(() => {
      fetchServiceCategory(Number(id), search, price)
        .then(setData)
        .catch(() => navigate('/services'))
        .finally(() => setLoading(false))
    }, search ? 300 : 0)
    return () => clearTimeout(t)
  }, [id, search, price]) // eslint-disable-line

  const cat      = data?.category
  const services = data?.services ?? []

  return (
    <div className="bg-[#f5f4f0]">

      {/* HERO */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,_rgba(20,184,166,0.15),_transparent_60%)]" />
        <div className="relative z-10 max-w-7xl mx-auto px-6">
          <Link to="/services" className="inline-flex items-center gap-2 text-white/30 hover:text-white/60 text-xs font-bold uppercase tracking-widest mb-8 transition-colors">
            ← Services
          </Link>
          <div className="grid lg:grid-cols-[1fr_300px] gap-12 items-end">
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-teal-400/70 mb-4">Service Category</p>
              <h1 className="text-[clamp(2.5rem,6vw,5rem)] font-black text-white leading-[0.95] tracking-tight mb-5">
                {loading ? <span className="opacity-20">Loading…</span> : cat?.name}
              </h1>
              {cat?.description && (
                <p className="text-white/45 text-lg leading-relaxed max-w-xl">{cat.description}</p>
              )}
            </div>
            <div className="bg-white/5 border border-white/8 rounded-2xl p-6 text-center">
              <p className="text-white text-4xl font-black mb-1">{services.length}</p>
              <p className="text-white/30 text-sm">services available</p>
            </div>
          </div>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* FILTERS + GRID */}
      <section className="py-16 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="flex flex-col sm:flex-row gap-3 mb-10">
            <div className="relative flex-1 max-w-sm">
              <span className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 text-sm">⌕</span>
              <input value={search} onChange={e => setSearch(e.target.value)}
                placeholder="Search services…"
                className="w-full bg-white border border-gray-200 rounded-2xl pl-10 pr-4 py-3 text-sm focus:outline-none focus:border-gray-400 transition-all shadow-sm"
              />
            </div>
            <div className="flex gap-2 flex-wrap">
              {PRICE_OPTS.map(o => (
                <button key={o.value} onClick={() => setPrice(o.value)}
                  className={`px-4 py-3 rounded-2xl text-xs font-black border transition-all ${
                    price === o.value ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-500 border-gray-200 hover:border-gray-400'
                  }`}>
                  {o.label}
                </button>
              ))}
            </div>
            <span className="text-gray-400 text-xs font-bold self-center ml-auto">{services.length} found</span>
          </div>

          {loading ? (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {[0,1,2,3,4,5].map(i => (
                <div key={i} className="bg-white rounded-3xl overflow-hidden animate-pulse">
                  <div className="h-32 bg-gray-100" />
                  <div className="p-6 space-y-2"><div className="h-4 bg-gray-100 rounded w-2/3" /><div className="h-3 bg-gray-50 rounded w-full" /></div>
                </div>
              ))}
            </div>
          ) : services.length === 0 ? (
            <div className="text-center py-24 bg-white rounded-3xl border border-gray-100">
              <p className="text-5xl mb-4">🛠</p>
              <p className="font-black text-gray-700 text-lg mb-2">No services found</p>
              <p className="text-gray-400 text-sm mb-6">Try adjusting your filters</p>
              <button onClick={() => { setSearch(''); setPrice('') }}
                className="bg-gray-900 text-white font-black px-7 py-3 rounded-2xl hover:bg-gray-800 transition-colors text-sm">
                Clear Filters
              </button>
            </div>
          ) : (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {services.map((s, i) => (
                <Link key={s.id} to={`/services/detail/${s.id}`}
                  className="group bg-white rounded-3xl overflow-hidden border border-gray-100 hover:border-gray-900 hover:shadow-2xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col">
                  <div className="relative bg-gray-950 p-7 overflow-hidden">
                    <div className={`absolute -top-8 -right-8 w-32 h-32 rounded-full opacity-10 ${
                      ['bg-teal-400','bg-primary-400','bg-amber-400','bg-indigo-400','bg-emerald-400','bg-rose-400'][i % 6]
                    }`} />
                    <div className="w-12 h-12 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center text-white font-black text-sm mb-4">
                      {(s.subservice_name ?? s.name).slice(0, 2).toUpperCase()}
                    </div>
                    <h3 className="font-black text-white text-sm leading-snug line-clamp-2">{s.subservice_name ?? s.name}</h3>
                    {s.subservice_name && <p className="text-teal-400/60 text-xs mt-1">{s.name}</p>}
                  </div>
                  <div className="p-6 flex flex-col flex-1">
                    <p className="text-gray-400 text-xs leading-relaxed line-clamp-3 flex-1 mb-5">{s.description}</p>
                    <div className="flex items-center justify-between pt-4 border-t border-gray-100">
                      <div>
                        <p className="text-[10px] text-gray-300 uppercase tracking-wider mb-0.5">Price</p>
                        <p className="font-black text-gray-900 text-sm">{priceLabel(s)}</p>
                        {s.pricing_unit && <p className="text-gray-300 text-[10px]">per {s.pricing_unit}</p>}
                      </div>
                      <span className="text-teal-600 text-xs font-black group-hover:translate-x-1 transition-transform">Details →</span>
                    </div>
                  </div>
                </Link>
              ))}
            </div>
          )}
        </div>
      </section>

      {/* CTA */}
      <section className="py-16 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="relative bg-gray-950 rounded-[2.5rem] p-12 text-center overflow-hidden">
            <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,_rgba(20,184,166,0.15),_transparent_70%)]" />
            <div className="relative z-10">
              <h2 className="text-3xl font-black text-white mb-3">Can't find what you need?</h2>
              <p className="text-white/40 text-sm mb-7">Contact us for a custom service tailored to your requirements</p>
              <Link to="/contact" className="inline-block bg-white text-gray-900 font-black px-8 py-4 rounded-2xl hover:bg-gray-100 transition-colors text-sm shadow-xl shadow-black/20">
                Request Custom Service →
              </Link>
            </div>
          </div>
        </div>
      </section>

    </div>
  )
}
