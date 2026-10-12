import { useEffect, useState } from 'react'
import { Link, useParams, useNavigate } from 'react-router-dom'
import { fetchServiceCategory } from '@/api/public'
import type { ServiceItem, ServiceCategoryData } from '@/api/public'

const PRICE_OPTS = [
  { value: '',           label: 'All Prices'    },
  { value: '0-500000',   label: 'Under 500K'    },
  { value: '500000-1m',  label: '500K – 1M'     },
  { value: '1m+',        label: 'Above 1M'      },
]

function priceLabel(s: ServiceItem) {
  if (s.price_range_min && s.price_range_max && s.price_range_min !== s.price_range_max)
    return `RWF ${Number(s.price_range_min).toLocaleString()} – ${Number(s.price_range_max).toLocaleString()}`
  if (s.base_price > 0) return `RWF ${Number(s.base_price).toLocaleString()}`
  return 'Custom Quote'
}

export default function ServiceCategoryPage() {
  const { id }     = useParams<{ id: string }>()
  const navigate   = useNavigate()
  const [data, setData]     = useState<ServiceCategoryData | null>(null)
  const [search, setSearch] = useState('')
  const [price, setPrice]   = useState('')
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
  }, [id, search, price])

  const cat      = data?.category
  const services = data?.services ?? []

  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden py-20">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,_var(--tw-gradient-stops))] from-teal-900/40 via-transparent to-transparent" />
        <div className="relative z-10 max-w-4xl mx-auto px-6">
          <Link to="/services" className="inline-flex items-center gap-2 text-white/40 hover:text-white/70 text-sm mb-6 transition-colors">
            ← Back to Services
          </Link>
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-teal-400/70 mb-3">Service Category</p>
          <h1 className="text-4xl md:text-5xl font-black text-white mb-4">
            {loading ? <span className="opacity-30">Loading…</span> : cat?.name}
          </h1>
          {cat?.description && (
            <p className="text-white/50 text-lg max-w-2xl">{cat.description}</p>
          )}
        </div>
      </section>

      {/* Filters + Grid */}
      <section className="bg-[#f5f4f0] py-16">
        <div className="max-w-7xl mx-auto px-6">
          {/* Filter bar */}
          <div className="flex flex-col sm:flex-row gap-3 mb-8">
            <div className="relative flex-1">
              <span className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-300 text-sm">🔍</span>
              <input value={search} onChange={e => setSearch(e.target.value)}
                placeholder="Search services…"
                className="w-full bg-white border border-gray-200 rounded-xl pl-9 pr-4 py-2.5 text-sm focus:outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100 transition-all"
              />
            </div>
            <div className="flex gap-2 flex-wrap">
              {PRICE_OPTS.map(o => (
                <button key={o.value} onClick={() => setPrice(o.value)}
                  className={`px-4 py-2.5 rounded-xl text-sm font-semibold border transition-all ${price === o.value ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-600 border-gray-200 hover:border-gray-400'}`}>
                  {o.label}
                </button>
              ))}
            </div>
            <span className="text-gray-400 text-sm self-center whitespace-nowrap">{services.length} found</span>
          </div>

          {loading ? (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {[0,1,2,3,4,5].map(i => (
                <div key={i} className="bg-white rounded-2xl p-6 animate-pulse">
                  <div className="h-4 bg-gray-100 rounded w-2/3 mb-3" />
                  <div className="h-3 bg-gray-50 rounded w-full mb-2" />
                  <div className="h-3 bg-gray-50 rounded w-4/5" />
                </div>
              ))}
            </div>
          ) : services.length === 0 ? (
            <div className="text-center py-20">
              <p className="text-5xl mb-4">🛠</p>
              <p className="font-black text-gray-700 text-lg mb-2">No services found</p>
              <p className="text-gray-400 text-sm mb-6">Try adjusting your filters</p>
              <button onClick={() => { setSearch(''); setPrice('') }}
                className="bg-gray-900 text-white font-bold px-6 py-3 rounded-xl hover:bg-gray-800 transition-colors">
                Clear Filters
              </button>
            </div>
          ) : (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {services.map(s => (
                <Link key={s.id} to={`/services/detail/${s.id}`}
                  className="group bg-white rounded-2xl overflow-hidden border border-gray-100 hover:shadow-2xl hover:-translate-y-1 transition-all duration-300 flex flex-col">
                  {/* Coloured header */}
                  <div className="bg-gradient-to-br from-gray-900 to-teal-900 p-6 relative overflow-hidden">
                    <div className="absolute top-0 right-0 w-24 h-24 bg-teal-400/10 rounded-full -translate-y-8 translate-x-8" />
                    <div className="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center text-white font-black text-sm mb-3">
                      {(s.subservice_name ?? s.name).slice(0,2).toUpperCase()}
                    </div>
                    <h3 className="font-black text-white text-sm leading-snug line-clamp-2">
                      {s.subservice_name ?? s.name}
                    </h3>
                    {s.subservice_name && (
                      <p className="text-teal-300/70 text-xs mt-1">{s.name}</p>
                    )}
                  </div>
                  {/* Body */}
                  <div className="p-5 flex flex-col flex-1">
                    <p className="text-gray-500 text-xs leading-relaxed line-clamp-3 flex-1 mb-4">
                      {s.description}
                    </p>
                    <div className="flex items-center justify-between pt-4 border-t border-gray-100">
                      <div>
                        <p className="text-[10px] text-gray-400 uppercase tracking-wider mb-0.5">Price</p>
                        <p className="font-black text-gray-900 text-sm">{priceLabel(s)}</p>
                        {s.pricing_unit && <p className="text-gray-400 text-[10px]">per {s.pricing_unit}</p>}
                      </div>
                      <span className="text-teal-600 text-xs font-bold group-hover:translate-x-1 transition-transform">View Details →</span>
                    </div>
                  </div>
                </Link>
              ))}
            </div>
          )}
        </div>
      </section>

      {/* CTA */}
      <section className="bg-gray-950 py-14">
        <div className="max-w-2xl mx-auto px-6 text-center">
          <h2 className="text-2xl font-black text-white mb-3">Can't find what you need?</h2>
          <p className="text-white/40 text-sm mb-6">Contact us for a custom service tailored to your requirements</p>
          <Link to="/contact" className="inline-block bg-teal-500 hover:bg-teal-400 text-white font-bold px-8 py-3.5 rounded-xl transition-colors">
            Request Custom Service
          </Link>
        </div>
      </section>
    </>
  )
}
