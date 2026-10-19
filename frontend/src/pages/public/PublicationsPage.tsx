import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useRef } from 'react'
import { useSearchParams } from 'react-router-dom'
import { fetchPublications, type Publication } from '@/api/public'

const BACKEND = BACKEND_ROOT

const CATEGORIES = [
  { value: '',         label: 'All'      },
  { value: 'news',     label: 'News'     },
  { value: 'events',   label: 'Events'   },
  { value: 'research', label: 'Research' },
  { value: 'blog',     label: 'Blog'     },
]

const CAT_COLORS: Record<string, string> = {
  news:     'bg-blue-50 text-blue-700',
  events:   'bg-violet-50 text-violet-700',
  research: 'bg-emerald-50 text-emerald-700',
  blog:     'bg-amber-50 text-amber-700',
}

function PubCard({ pub, large = false }: { pub: Publication; large?: boolean }) {
  const link = useRef<string | null>(null)

  useEffect(() => { if (pub.id) { link.current = `/publication/${pub.id}` } }, [pub.id])

  const handleClick = () => { if (link.current) window.open(link.current, '_self') }

  const img = pub.featured_image
    ? (pub.featured_image.startsWith('http') ? pub.featured_image : `${BACKEND}/${pub.featured_image.replace(/^\//, '')}`)
    : null
  const date = new Date(pub.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
  const catColor = CAT_COLORS[pub.category] ?? 'bg-gray-100 text-gray-600'

  if (large) {
    return (
      <div className="group bg-white rounded-[2rem] overflow-hidden border border-gray-100 hover:shadow-2xl transition-all duration-300 grid lg:grid-cols-[1fr_420px]">
        <div className="relative h-64 lg:h-auto overflow-hidden bg-gray-100">
          {img
            ? <img src={img} alt={pub.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" />
            : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-8xl font-black select-none">📰</div>
          }
          <div className="absolute inset-0 bg-gradient-to-r from-transparent to-black/20" />
        </div>
        <div className="p-10 flex flex-col justify-center cursor-pointer" onClick={handleClick}>
          <span className={`inline-block text-[10px] font-black px-3 py-1 rounded-full capitalize mb-4 w-fit ${catColor}`}>{pub.category}</span>
          <h3 className="font-black text-gray-900 text-2xl leading-tight mb-3">{pub.title}</h3>
          <p className="text-gray-400 text-sm leading-relaxed mb-5 line-clamp-3">{pub.excerpt}</p>
          <div className="flex items-center gap-3 text-[10px] text-gray-300 font-medium">
            <span>{date}</span>
            <span>·</span>
            <span>By {pub.author}</span>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="group bg-white rounded-3xl overflow-hidden border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col cursor-pointer" onClick={handleClick}>
      <div className="relative h-44 overflow-hidden bg-gray-100 shrink-0">
        {img
          ? <img src={img} alt={pub.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" />
          : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-5xl font-black select-none">📰</div>
        }
        <span className={`absolute top-3 left-3 text-[10px] font-black px-2.5 py-1 rounded-full capitalize ${catColor}`}>{pub.category}</span>
      </div>
      <div className="p-6 flex flex-col flex-1">
        <div className="flex items-center gap-2 text-[10px] text-gray-300 font-medium mb-2">
          <span>{date}</span><span>·</span><span>By {pub.author}</span>
        </div>
        <h3 className="font-black text-gray-900 text-sm leading-snug mb-2 line-clamp-2 flex-1">{pub.title}</h3>
        <p className="text-gray-400 text-xs leading-relaxed line-clamp-2">{pub.excerpt}</p>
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

  useEffect(() => {
    const t = setTimeout(() => {
      const p = new URLSearchParams(searchParams)
      if (input) p.set('search', input); else p.delete('search')
      setSearchParams(p, { replace: true })
    }, 350)
    return () => clearTimeout(t)
  }, [input]) // eslint-disable-line

  const setCategory = (val: string) => {
    const p = new URLSearchParams(searchParams)
    if (val) p.set('category', val); else p.delete('category')
    p.delete('search'); setInput('')
    setSearchParams(p, { replace: true })
  }

  const pubs        = data?.publications ?? []
  const featured    = data?.featured     ?? []
  const nonFeatured = pubs.filter(p => !p.is_featured || category || search)

  return (
    <div className="bg-[#f5f4f0]">

      {/* HERO */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,_rgba(99,102,241,0.2),_transparent_60%)]" />
        <div className="relative z-10 max-w-7xl mx-auto px-6">
          <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">Stay informed</p>
          <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight">
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-emerald-400">Publications</span>
          </h1>
          <p className="text-white/45 text-lg mt-6 max-w-xl">Latest news, events, research, and insights from GIRA Institute.</p>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* STICKY FILTER BAR */}
      <div className="sticky top-16 z-30 bg-[#f5f4f0]/95 backdrop-blur-sm border-b border-gray-200/60 py-3 px-6">
        <div className="max-w-7xl mx-auto flex flex-col sm:flex-row items-start sm:items-center gap-3">
          <div className="flex gap-1.5 flex-wrap">
            {CATEGORIES.map(c => (
              <button key={c.value} onClick={() => setCategory(c.value)}
                className={`px-4 py-2 rounded-xl text-xs font-black transition-all ${
                  category === c.value ? 'bg-gray-900 text-white shadow-sm' : 'bg-white text-gray-500 hover:bg-gray-100 border border-gray-200'
                }`}>
                {c.label}
              </button>
            ))}
          </div>
          <div className="relative sm:ml-auto w-full sm:w-64">
            <span className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 text-xs">⌕</span>
            <input type="text" value={input} onChange={e => setInput(e.target.value)}
              placeholder="Search publications…"
              className="w-full bg-white border border-gray-200 rounded-xl pl-9 pr-4 py-2.5 text-xs focus:outline-none focus:border-gray-400 transition-all shadow-sm"
            />
          </div>
        </div>
      </div>

      <div className="py-16 px-6">
        <div className="max-w-7xl mx-auto space-y-16">

          {/* FEATURED */}
          {featured.length > 0 && !category && !search && (
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-6">Featured</p>
              <div className="space-y-5">
                {featured.slice(0, 1).map(p => <PubCard key={p.id} pub={p} large />)}
                {featured.length > 1 && (
                  <div className="grid sm:grid-cols-2 gap-5">
                    {featured.slice(1).map(p => <PubCard key={p.id} pub={p} />)}
                  </div>
                )}
              </div>
            </div>
          )}

          {/* ALL */}
          <div>
            <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-6">
              {loading ? 'Loading…' : `${pubs.length} publication${pubs.length !== 1 ? 's' : ''}`}
            </p>

            {loading ? (
              <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                {[0,1,2,3,4,5].map(i => (
                  <div key={i} className="bg-white rounded-3xl overflow-hidden animate-pulse">
                    <div className="h-44 bg-gray-100" />
                    <div className="p-6 space-y-2"><div className="h-4 bg-gray-100 rounded w-3/4" /><div className="h-3 bg-gray-50 rounded w-full" /></div>
                  </div>
                ))}
              </div>
            ) : nonFeatured.length === 0 ? (
              <div className="bg-white rounded-3xl p-20 text-center border border-gray-100">
                <p className="text-4xl mb-3">📰</p>
                <h3 className="font-black text-gray-700 mb-2">No publications found</h3>
                <p className="text-gray-400 text-sm">{search || category ? 'Try adjusting your filters.' : 'Check back soon for new content.'}</p>
              </div>
            ) : (
              <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                {nonFeatured.map(p => <PubCard key={p.id} pub={p} />)}
              </div>
            )}
          </div>
        </div>
      </div>

    </div>
  )
}
