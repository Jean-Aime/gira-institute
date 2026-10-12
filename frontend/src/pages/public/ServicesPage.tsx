import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchServices } from '@/api/public'
import type { ServiceCategory } from '@/api/public'

const WHY = [
  { icon: '🎯', title: 'Expert Team',      desc: 'Our certified professionals bring years of experience and deep expertise to every project.' },
  { icon: '⚡', title: 'Fast Delivery',    desc: 'We understand deadlines matter. Get quality results delivered on time, every time.'         },
  { icon: '🛡️', title: 'Quality Assured', desc: 'Rigorous quality control processes ensure exceptional results that exceed expectations.'     },
]

const PROCESS = [
  { n: '1', title: 'Consultation', desc: 'We discuss your needs and requirements to understand your goals.'          },
  { n: '2', title: 'Planning',     desc: 'We create a detailed plan and timeline tailored to your project.'          },
  { n: '3', title: 'Execution',    desc: 'Our experts work diligently to deliver exceptional results.'               },
  { n: '4', title: 'Delivery',     desc: 'We deliver your completed project with full documentation and support.'    },
]

const IMPACT = [
  { value: '500+', label: 'Projects Completed',  sub: 'Successfully delivered across various industries' },
  { value: '98%',  label: 'Client Satisfaction', sub: 'Consistently exceeding expectations'             },
  { value: '24/7', label: 'Support Available',   sub: 'Round-the-clock assistance for all your needs'   },
  { value: '5+',   label: 'Years Experience',    sub: 'Proven track record of excellence'               },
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
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden py-20">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-teal-900/40 via-primary-950/30 to-transparent" />
        <div className="relative z-10 max-w-4xl mx-auto px-6 text-center">
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30 mb-4">Expert solutions</p>
          <h1 className="text-5xl font-black text-white mb-4">
            Professional <span className="text-transparent bg-clip-text bg-gradient-to-r from-teal-400 to-emerald-400">Services</span>
          </h1>
          <p className="text-white/50 text-lg max-w-xl mx-auto">
            Comprehensive solutions for academic, research, and professional development needs
          </p>
          <div className="flex gap-3 justify-center mt-7">
            <a href="#services" className="bg-white/10 hover:bg-white/15 border border-white/10 text-white font-bold px-6 py-3 rounded-xl transition-all">Explore Services</a>
            <Link to="/contact" className="bg-primary-500 hover:bg-primary-400 text-white font-bold px-6 py-3 rounded-xl transition-colors">Get Started</Link>
          </div>
        </div>
      </section>

      {/* Search + grid */}
      <section id="services" className="bg-[#f5f4f0] py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
            <div>
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">Browse</p>
              <h2 className="text-2xl font-black text-gray-900">Service Categories</h2>
            </div>
            <div className="relative w-full sm:w-72">
              <span className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-300 text-sm">🔍</span>
              <input
                type="text" value={search} onChange={e => setSearch(e.target.value)}
                placeholder="Search services…"
                className="w-full bg-white border border-gray-200 rounded-xl pl-9 pr-4 py-2.5 text-sm focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all"
              />
            </div>
          </div>

          {loading ? (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {[0,1,2,3,4,5].map(i => (
                <div key={i} className="bg-white rounded-2xl p-6 animate-pulse">
                  <div className="w-12 h-12 bg-gray-100 rounded-xl mb-4" />
                  <div className="h-4 bg-gray-100 rounded w-2/3 mb-2" />
                  <div className="h-3 bg-gray-50 rounded w-full" />
                </div>
              ))}
            </div>
          ) : categories.length === 0 ? (
            <div className="text-center py-16 text-gray-400">
              <p className="text-4xl mb-3">🔍</p>
              <p className="font-bold text-gray-600 mb-1">No services found</p>
              <p className="text-sm">Try a different search term</p>
            </div>
          ) : (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {categories.map(cat => (
                <Link
                  key={cat.id}
                  to={`/services/${cat.id}`}
                  className="group bg-white rounded-2xl p-6 border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300"
                >
                  <div className="w-12 h-12 rounded-xl bg-gray-900 group-hover:bg-primary-500 text-white flex items-center justify-center font-black text-sm mb-4 transition-colors">
                    {cat.name.slice(0, 2).toUpperCase()}
                  </div>
                  <h3 className="font-black text-gray-900 text-sm mb-2">{cat.name}</h3>
                  <p className="text-gray-400 text-xs leading-relaxed mb-4 line-clamp-2">
                    {cat.description ?? 'Explore our professional services in this category'}
                  </p>
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-bold text-gray-300 uppercase tracking-wider">{cat.service_count} services</span>
                    <span className="text-primary-500 text-xs font-bold group-hover:translate-x-1 transition-transform">→</span>
                  </div>
                </Link>
              ))}
            </div>
          )}
        </div>
      </section>

      {/* Why Choose GIRA */}
      <section className="bg-white py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="text-center mb-10">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">Why us</p>
            <h2 className="text-2xl font-black text-gray-900 mb-3">Why Choose GIRA?</h2>
            <p className="text-gray-400 text-sm max-w-md mx-auto">We deliver excellence through expertise, innovation, and commitment to your success</p>
          </div>
          <div className="grid sm:grid-cols-3 gap-6">
            {WHY.map(w => (
              <div key={w.title} className="text-center p-6 bg-[#f5f4f0] rounded-2xl">
                <div className="text-4xl mb-4">{w.icon}</div>
                <h3 className="font-black text-gray-900 text-sm mb-2">{w.title}</h3>
                <p className="text-gray-400 text-xs leading-relaxed">{w.desc}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Our Process */}
      <section className="bg-[#f5f4f0] py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="text-center mb-10">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">How it works</p>
            <h2 className="text-2xl font-black text-gray-900">Our Process</h2>
          </div>
          <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {PROCESS.map((p, i) => (
              <div key={p.n} className="bg-white rounded-2xl p-6 text-center shadow-sm relative">
                {i < PROCESS.length - 1 && (
                  <div className="hidden lg:block absolute top-8 -right-2.5 text-gray-200 text-lg z-10">→</div>
                )}
                <div className="w-12 h-12 rounded-full bg-gray-900 text-white flex items-center justify-center font-black text-lg mx-auto mb-4">{p.n}</div>
                <h4 className="font-black text-gray-900 text-sm mb-2">{p.title}</h4>
                <p className="text-gray-400 text-xs leading-relaxed">{p.desc}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Impact stats */}
      <section className="bg-gray-950 py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="text-center mb-10">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-2">Excellence delivered</p>
            <h2 className="text-2xl font-black text-white">Our Impact</h2>
          </div>
          <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {IMPACT.map(s => (
              <div key={s.label} className="bg-white/5 border border-white/8 rounded-2xl p-6 text-center">
                <p className="text-4xl font-black text-white mb-1">{s.value}</p>
                <p className="text-white/60 font-bold text-sm mb-1">{s.label}</p>
                <p className="text-white/25 text-xs">{s.sub}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* CTA */}
      <section className="bg-white py-16">
        <div className="max-w-3xl mx-auto px-6 text-center">
          <h2 className="text-2xl font-black text-gray-900 mb-3">Ready to Get Started?</h2>
          <p className="text-gray-400 text-sm mb-7">Contact us today to discuss your project and discover how we can help you achieve your goals</p>
          <div className="flex gap-3 justify-center flex-wrap">
            <Link to="/contact" className="bg-gray-900 hover:bg-gray-800 text-white font-bold px-7 py-3.5 rounded-xl transition-colors">Request a Service</Link>
            <Link to="/contact" className="bg-white border border-gray-200 hover:border-gray-400 text-gray-700 font-bold px-7 py-3.5 rounded-xl transition-colors">Get a Quote</Link>
          </div>
        </div>
      </section>
    </>
  )
}
