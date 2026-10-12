import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { fetchPublications } from '@/api/public'
import type { Publication } from '@/api/public'

const BACKEND = '/gira-institute/backend'

const CATEGORIES = [
  { value: '',         label: 'All'      },
  { value: 'news',     label: 'News'     },
  { value: 'events',   label: 'Events'   },
  { value: 'research', label: 'Research' },
  { value: 'blog',     label: 'Blog'     },
]

const CAT_COLORS: Record<string, string> = {
  news:     'bg-blue-50 text-blue-600',
  events:   'bg-purple-50 text-purple-600',
  research: 'bg-emerald-50 text-emerald-600',
  blog:     'bg-amber-50 text-amber-600',
}

function PubCard({ pub, featured = false }: { pub: Publication; featured?: boolean }) {
  const img = pub.featured_image
    ? (pub.featured_image.startsWith('http') ? pub.featured_image : `${BACKEND}/${pub.featured_image.replace(/^\//, '')}`)
    : null
  const date = new Date(pub.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
  const catColor = CAT_COLORS[pub.category] ?? 'bg-gray-100 text-gray-600'

  return (
    <div className={`group bg-white rounded-2xl overflow-hidden border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 ${featured ? 'flex flex-col' : ''}`}>
      <div className={`relative overflow-hidden bg-gray-100 ${featured ? 'h-52' : 'h-40'}`}>
        {img
          ? <img src={img} alt={pub.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
          : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-5xl font-black select-none">📰</div>
        }
        <span className={`absolute top-3 left-3 text-[10px] font-bold px-2.5 py-1 rounded-full capitalize ${catColor}`}>
          {pub.category}
        </span>
      </div>
      <div className="p-5 flex flex-col flex-1">
        <div className="flex items-center gap-2 text-[10px] text-gray-300 mb-2">
          <span>{date}</span>
          <span>·</span>
          <span>By {pub.author}</span>
        </div>
        <h3 className={`font-black text-gray-900 leading-snug mb-2 line-clamp-2 ${featured ? 'text-base' : 'text-sm'}`}>{pub.title}</h3>
        <p className="text-gray-400 text-xs leading-relaxed line-clamp-3 flex-1">{pub.excerpt}</p>
      </div>
    </div>
  )
}

export default function PublicationsPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const category = searchParams.get('category') ?? ''
  const search   = searchParams.get('search')   ?? ''

  const [data,    setData]    = useState<{ publications: Publication[]; featured: Publication[] } | null>(null)
  const [loading, setLoading] = useState(true)
  const [input,   setInput]   = useState(search)

  useEffect(() => {
    setLoading(true)
    fetchPublications(category, search)
      .then(setData)
      .catch(() => setData({ publications: [], featured: [] }))
      .finally(() => setLoading(false))
  }, [category, search])

  // debounce search input
  useEffect(() => {
    const t = setTimeout(() => {
      const p = new URLSearchParams(searchParams)
      if (input) p.set('search', input); else p.delete('search')
      setSearchParams(p, { replace: true })
    }, 350)
    return () => clearTimeout(t)
  }, [input])

  const setCategory = (val: string) => {
    const p = new URLSearchParams(searchParams)
    if (val) p.set('category', val); else p.delete('category')
    p.delete('search')
    setInput('')
    setSearchParams(p, { replace: true })
  }

  const pubs     = data?.publications ?? []
  const featured = data?.featured     ?? []
  const nonFeatured = pubs.filter(p => !p.is_featured || category || search)

  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden py-20">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-indigo-900/50 to-transparent" />
        <div className="relative z-10 max-w-4xl mx-auto px-6 text-center">
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30 mb-4">Stay informed</p>
          <h1 className="text-5xl font-black text-white mb-4">
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-emerald-400">Publications</span>
          </h1>
          <p className="text-white/50 text-lg">Latest news, events, research, and insights from GIRA Institute</p>
        </div>
      </section>

      {/* Filters */}
      <section className="bg-white border-b border-gray-100 sticky top-16 z-30">
        <div className="max-w-7xl mx-auto px-6 py-3 flex flex-col sm:flex-row items-start sm:items-center gap-3">
          <div className="flex gap-1 flex-wrap">
            {CATEGORIES.map(c => (
              <button
                key={c.value}
                onClick={() => setCategory(c.value)}
                className={`px-4 py-1.5 rounded-full text-xs font-bold transition-all ${
                  category === c.value
                    ? 'bg-gray-900 text-white'
                    : 'bg-gray-100 text-gray-500 hover:bg-gray-200'
                }`}
              >
                {c.label}
              </button>
            ))}
          </div>
          <div className="relative sm:ml-auto w-full sm:w-64">
            <span className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-xs">🔍</span>
            <input
              type="text" value={input} onChange={e => setInput(e.target.value)}
              placeholder="Search publications…"
              className="w-full bg-gray-50 border border-gray-200 rounded-xl pl-8 pr-4 py-2 text-xs focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all"
            />
          </div>
        </div>
      </section>

      <div className="bg-[#f5f4f0] min-h-screen py-12">
        <div className="max-w-7xl mx-auto px-6">

          {/* Featured */}
          {featured.length > 0 && !category && !search && (
            <div className="mb-12">
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-5">Featured</p>
              <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                {featured.map(p => <PubCard key={p.id} pub={p} featured />)}
              </div>
            </div>
          )}

          {/* All publications */}
          <div>
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-5">
              {loading ? 'Loading…' : `${pubs.length} publication${pubs.length !== 1 ? 's' : ''}`}
            </p>

            {loading ? (
              <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                {[0,1,2,3,4,5].map(i => (
                  <div key={i} className="bg-white rounded-2xl overflow-hidden animate-pulse">
                    <div className="h-40 bg-gray-100" />
                    <div className="p-5 space-y-2">
                      <div className="h-4 bg-gray-100 rounded w-3/4" />
                      <div className="h-3 bg-gray-50 rounded w-full" />
                    </div>
                  </div>
                ))}
              </div>
            ) : nonFeatured.length === 0 ? (
              <div className="bg-white rounded-3xl p-16 text-center border border-gray-100">
                <p className="text-4xl mb-3">📰</p>
                <h3 className="font-bold text-gray-700 mb-2">No publications found</h3>
                <p className="text-gray-400 text-sm">
                  {search || category ? 'Try adjusting your filters.' : 'Check back soon for new content.'}
                </p>
              </div>
            ) : (
              <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                {nonFeatured.map(p => <PubCard key={p.id} pub={p} />)}
              </div>
            )}
          </div>
        </div>
      </div>
    </>
  )
}
