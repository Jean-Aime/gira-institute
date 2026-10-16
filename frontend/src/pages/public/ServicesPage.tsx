import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchServices } from '@/api/public'
import type { ServiceCategory } from '@/api/public'

const PROCESS = [
  { n: '01', title: 'Consultation', desc: 'We discuss your needs and requirements to understand your goals.'       },
  { n: '02', title: 'Planning',     desc: 'We create a detailed plan and timeline tailored to your project.'       },
  { n: '03', title: 'Execution',    desc: 'Our experts work diligently to deliver exceptional results.'            },
  { n: '04', title: 'Delivery',     desc: 'We deliver your completed project with full documentation and support.' },
]

const IMPACT = [
  { value: '500+', label: 'Projects Completed'  },
  { value: '98%',  label: 'Client Satisfaction' },
  { value: '24/7', label: 'Support Available'   },
  { value: '5+',   label: 'Years Experience'    },
]

export default function ServicesPage() {
  const [categories, setCategories] = useState<ServiceCategory[]>([])
  const [search, setSearch]         = useState('')
  const [loading, setLoading]       = useState(true)

  useEffect(() => {
    setLoading(true)
    const t = setTimeout(() => {
      fetchServices(search).then(d => setCategories(d.categories)).catch(() => {}).finally(() => setLoading(false))
    }, search ? 300 : 0)
    return () => clearTimeout(t)
  }, [search])

  return (
    <div className="bg-[#f5f4f0]">

      {/* ── HERO ─────────────────────────────────────────────── */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(20,184,166,0.15),_transparent_60%)]" />
        <div className="absolute bottom-0 left-0 w-96 h-96 bg-gradient-to-tr from-primary-900/20 to-transparent rounded-tr-full" />
        <div className="relative z-10 max-w-7xl mx-auto px-6">
          <div className="grid lg:grid-cols-[1fr_360px] gap-16 items-end">
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">Expert solutions</p>
              <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
                Professional<br />
                <span className="text-transparent bg-clip-text bg-gradient-to-r from-teal-400 to-emerald-400">Services</span>
              </h1>
              <p className="text-white/45 text-lg leading-relaxed max-w-xl mb-8">
                Comprehensive solutions for academic, research, and professional development needs.
              </p>
              <div className="flex gap-3">
                <a href="#services" className="bg-white text-gray-900 font-black px-7 py-3.5 rounded-2xl hover:bg-gray-100 transition-colors text-sm">Explore Services</a>
                <Link to="/contact" className="bg-white/8 hover:bg-white/14 border border-white/12 text-white font-bold px-7 py-3.5 rounded-2xl transition-all text-sm">Get Started</Link>
              </div>
            </div>
            <div className="grid grid-cols-2 gap-3">
              {IMPACT.map(({ value, label }) => (
                <div key={label} className="bg-white/5 border border-white/8 rounded-2xl p-5 text-center">
                  <p className="text-white text-2xl font-black mb-1">{value}</p>
                  <p className="text-white/30 text-[10px] font-medium leading-tight">{label}</p>
                </div>
              ))}
            </div>
          </div>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* ── SERVICE GRID ─────────────────────────────────────── */}
      <section id="services" className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 mb-12">
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">Browse</p>
              <h2 className="text-4xl font-black text-gray-900 leading-tight">Service<br />Categories</h2>
            </div>
            <div className="relative w-full sm:w-72">
              <span className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 text-sm">⌕</span>
              <input
                type="text" value={search} onChange={e => setSearch(e.target.value)}
                placeholder="Search services…"
                className="w-full bg-white border border-gray-200 rounded-2xl pl-10 pr-4 py-3 text-sm focus:outline-none focus:border-gray-400 transition-all shadow-sm"
              />
            </div>
          </div>

          {loading ? (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {[0,1,2,3,4,5].map(i => (
                <div key={i} className="bg-white rounded-3xl p-7 animate-pulse">
                  <div className="w-11 h-11 bg-gray-100 rounded-2xl mb-5" />
                  <div className="h-4 bg-gray-100 rounded w-2/3 mb-2" />
                  <div className="h-3 bg-gray-50 rounded w-full" />
                </div>
              ))}
            </div>
          ) : categories.length === 0 ? (
            <div className="text-center py-20 bg-white rounded-3xl border border-gray-100">
              <p className="text-4xl mb-3">⌕</p>
              <p className="font-black text-gray-700 mb-1">No services found</p>
              <p className="text-gray-400 text-sm">Try a different search term</p>
            </div>
          ) : (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {categories.map((cat, i) => (
                <Link key={cat.id} to={`/services/${cat.id}`}
                  className="group relative bg-white rounded-3xl p-7 border border-gray-100 hover:border-gray-900 hover:shadow-2xl hover:-translate-y-1.5 transition-all duration-300 overflow-hidden"
                >
                  <div className={`absolute -top-8 -right-8 w-32 h-32 rounded-full opacity-0 group-hover:opacity-5 transition-opacity ${
                    ['bg-primary-500','bg-emerald-500','bg-amber-500','bg-indigo-500','bg-teal-500','bg-rose-500'][i % 6]
                  }`} />
                  <div className="w-11 h-11 rounded-2xl bg-gray-900 group-hover:bg-primary-500 text-white flex items-center justify-center font-black text-xs mb-5 transition-colors">
                    {cat.name.slice(0, 2).toUpperCase()}
                  </div>
                  <h3 className="font-black text-gray-900 text-base mb-2">{cat.name}</h3>
                  <p className="text-gray-400 text-sm leading-relaxed mb-5 line-clamp-2">
                    {cat.description ?? 'Explore our professional services in this category'}
                  </p>
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-black text-gray-300 uppercase tracking-wider">{cat.service_count} services</span>
                    <span className="text-primary-500 text-sm font-black group-hover:translate-x-1 transition-transform">→</span>
                  </div>
                </Link>
              ))}
            </div>
          )}
        </div>
      </section>

      {/* ── PROCESS ──────────────────────────────────────────── */}
      <section className="py-24 px-6 bg-white" id="process">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-[280px_1fr] gap-16 items-start">
            <div className="lg:sticky lg:top-24">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-3">How it works</p>
              <h2 className="text-4xl font-black text-gray-900 leading-tight">Our<br />Process</h2>
            </div>
            <div className="space-y-4">
              {PROCESS.map((p, i) => (
                <div key={p.n} className="flex items-start gap-6 bg-[#f5f4f0] rounded-3xl p-7 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">
                  <div className="w-14 h-14 rounded-2xl bg-gray-900 text-white flex items-center justify-center font-black text-lg shrink-0">{p.n}</div>
                  <div className="flex-1 pt-1">
                    <h4 className="font-black text-gray-900 text-base mb-1">{p.title}</h4>
                    <p className="text-gray-400 text-sm leading-relaxed">{p.desc}</p>
                  </div>
                  {i < PROCESS.length - 1 && (
                    <div className="hidden lg:flex items-center self-center text-gray-200 text-2xl font-black shrink-0">→</div>
                  )}
                </div>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* ── CTA ──────────────────────────────────────────────── */}
      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="relative bg-gray-950 rounded-[2.5rem] overflow-hidden p-12 lg:p-16 text-center">
            <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,_rgba(99,102,241,0.2),_transparent_70%)]" />
            <div className="relative z-10">
              <h2 className="text-4xl font-black text-white mb-4">Ready to Get Started?</h2>
              <p className="text-white/40 text-sm mb-8 max-w-md mx-auto">Contact us today to discuss your project and discover how we can help you achieve your goals.</p>
              <div className="flex gap-3 justify-center flex-wrap">
                <Link to="/contact" className="bg-white text-gray-900 font-black px-8 py-4 rounded-2xl hover:bg-gray-100 transition-colors text-sm shadow-xl shadow-black/20">Request a Service</Link>
                <Link to="/contact" className="bg-white/8 hover:bg-white/14 border border-white/12 text-white font-bold px-8 py-4 rounded-2xl transition-all text-sm">Get a Quote</Link>
              </div>
            </div>
          </div>
        </div>
      </section>

    </div>
  )
}
