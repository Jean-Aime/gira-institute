import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { useSearchParams, Link } from 'react-router-dom'
import { fetchSearch } from '@/api/public'
import type { SearchData } from '@/api/public'

const BACKEND = BACKEND_ROOT

export default function SearchPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const query = searchParams.get('q') ?? ''

  const [input,   setInput]   = useState(query)
  const [data,    setData]    = useState<SearchData | null>(null)
  const [loading, setLoading] = useState(false)

  // Run search when query param changes
  useEffect(() => {
    if (!query) { setData(null); return }
    setLoading(true)
    fetchSearch(query)
      .then(setData)
      .catch(() => setData({ courses: [], services: [], query }))
      .finally(() => setLoading(false))
  }, [query])

  // Debounce input → update URL param
  useEffect(() => {
    const t = setTimeout(() => {
      if (input.trim()) setSearchParams({ q: input.trim() }, { replace: true })
      else setSearchParams({}, { replace: true })
    }, 400)
    return () => clearTimeout(t)
  }, [input])

  const courses  = data?.courses  ?? []
  const services = data?.services ?? []
  const total    = courses.length + services.length

  return (
    <>
      {/* Hero / Search bar */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(99,102,241,0.15),_transparent_60%)]" />
        <div className="relative z-10 max-w-2xl mx-auto px-6 text-center">
          <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">Search</p>
          <h1 className="text-[clamp(3rem,7vw,5rem)] font-black text-white leading-[0.95] tracking-tight mb-10">Find anything</h1>
          <div className="relative">
            <span className="absolute left-5 top-1/2 -translate-y-1/2 text-white/30 text-lg">⌕</span>
            <input
              type="text"
              value={input}
              onChange={e => setInput(e.target.value)}
              placeholder="Search courses, services…"
              autoFocus
              className="w-full bg-white/10 border border-white/15 rounded-2xl pl-14 pr-5 py-5 text-white placeholder-white/30 text-base focus:outline-none focus:border-white/30 focus:bg-white/15 transition-all"
            />
          </div>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* Results */}
      <section className="bg-[#f5f4f0] min-h-[60vh] py-12">
        <div className="max-w-7xl mx-auto px-6">

          {!query && (
            <div className="text-center py-24 bg-white rounded-3xl border border-gray-100">
              <p className="text-4xl mb-3">⌕</p>
              <p className="font-black text-gray-700 mb-1">Start typing to search</p>
              <p className="text-sm text-gray-400">Search across courses and professional services</p>
            </div>
          )}

          {query && loading && (
            <div className="text-center py-20">
              <div className="w-8 h-8 rounded-full border-2 border-primary-500 border-t-transparent animate-spin mx-auto" />
            </div>
          )}

          {query && !loading && total === 0 && (
            <div className="text-center py-24 bg-white rounded-3xl border border-gray-100">
              <p className="text-4xl mb-3">😕</p>
              <p className="font-black text-gray-700 mb-1">No results for "{query}"</p>
              <p className="text-sm text-gray-400">Try different keywords or browse our courses and services</p>
              <div className="flex gap-3 justify-center mt-6">
                <Link to="/courses"  className="bg-gray-900 text-white font-black px-6 py-3 rounded-2xl text-sm hover:bg-gray-800 transition-colors">Browse Courses</Link>
                <Link to="/services" className="bg-white border border-gray-200 text-gray-700 font-black px-6 py-3 rounded-2xl text-sm hover:border-gray-400 transition-colors">Browse Services</Link>
              </div>
            </div>
          )}

          {query && !loading && total > 0 && (
            <>
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-8">
                {total} result{total !== 1 ? 's' : ''} for "{query}"
              </p>

              {/* Courses */}
              {courses.length > 0 && (
                <div className="mb-12">
                  <div className="flex items-center justify-between mb-5">
                    <h2 className="font-black text-gray-900 text-base">Courses <span className="text-gray-300 font-normal text-sm">({courses.length})</span></h2>
                    <Link to="/courses" className="text-[10px] font-bold text-primary-600 hover:text-primary-700 uppercase tracking-[0.15em]">View all →</Link>
                  </div>
                  <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    {courses.map(c => {
                      const img = c.image_url ? (c.image_url.startsWith('http') ? c.image_url : `${BACKEND}/${c.image_url.replace(/^\//, '')}`) : null
                      return (
                        <Link key={c.id} to={`/courses/${c.id}`}
                          className="group bg-white rounded-2xl overflow-hidden border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                          <div className="h-40 bg-gray-100 overflow-hidden relative">
                            {img
                              ? <img src={img} alt={c.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                              : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-5xl font-black">{c.title[0]}</div>
                            }
                            {c.category_name && (
                              <span className="absolute top-2 left-2 bg-white/90 text-gray-700 text-[10px] font-bold px-2 py-0.5 rounded-full">{c.category_name}</span>
                            )}
                          </div>
                          <div className="p-4">
                            <h3 className="font-bold text-gray-900 text-sm leading-snug mb-2 line-clamp-2">{c.title}</h3>
                            <div className="flex items-center justify-between">
                              <span className="text-gray-400 text-[10px]">{c.student_count} students</span>
                              <span className="font-black text-gray-900 text-sm">RWF {c.price.toLocaleString()}</span>
                            </div>
                          </div>
                        </Link>
                      )
                    })}
                  </div>
                </div>
              )}

              {/* Services */}
              {services.length > 0 && (
                <div>
                  <div className="flex items-center justify-between mb-5">
                    <h2 className="font-black text-gray-900 text-base">Services <span className="text-gray-300 font-normal text-sm">({services.length})</span></h2>
                    <Link to="/services" className="text-[10px] font-bold text-primary-600 hover:text-primary-700 uppercase tracking-[0.15em]">View all →</Link>
                  </div>
                  <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    {services.map(s => (
                      <Link key={s.id} to="/services"
                        className="group bg-white rounded-2xl p-6 border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">
                        <div className="w-10 h-10 rounded-xl bg-gray-900 group-hover:bg-primary-500 text-white flex items-center justify-center font-black text-sm mb-3 transition-colors">
                          {s.name.slice(0, 2).toUpperCase()}
                        </div>
                        <h3 className="font-bold text-gray-900 text-sm mb-1">{s.name}</h3>
                        {s.category_name && <p className="text-[10px] text-primary-500 font-bold uppercase tracking-wider mb-2">{s.category_name}</p>}
                        {s.description && <p className="text-gray-400 text-xs leading-relaxed line-clamp-2">{s.description}</p>}
                        {s.base_price > 0 && (
                          <p className="font-black text-gray-900 text-sm mt-3">RWF {s.base_price.toLocaleString()}</p>
                        )}
                      </Link>
                    ))}
                  </div>
                </div>
              )}
            </>
          )}
        </div>
      </section>
    </>
  )
}
