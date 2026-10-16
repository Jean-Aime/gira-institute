import { useState, useEffect, useCallback } from 'react'
import { useCourses, type CourseFilters } from '@/hooks/useCourses'
import CourseCard from '@/components/CourseCard'

const PRICE_RANGES = [
  { label: 'Any price',   min: 0,      max: 0      },
  { label: 'Under 50k',   min: 0,      max: 50000  },
  { label: '50k – 100k',  min: 50000,  max: 100000 },
  { label: '100k – 200k', min: 100000, max: 200000 },
  { label: 'Over 200k',   min: 200000, max: 0      },
]

function useDebounce(value: string, ms = 350) {
  const [d, setD] = useState(value)
  useEffect(() => { const t = setTimeout(() => setD(value), ms); return () => clearTimeout(t) }, [value, ms])
  return d
}

function FilterSection({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <div className="border-b border-gray-100 pb-5 mb-5 last:border-0 last:mb-0 last:pb-0">
      <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-3">{title}</p>
      {children}
    </div>
  )
}

function FilterPill({ active, onClick, children }: { active: boolean; onClick: () => void; children: React.ReactNode }) {
  return (
    <button
      onClick={onClick}
      className={`w-full text-left px-3 py-2 rounded-xl text-xs font-medium transition-all ${
        active ? 'bg-gray-900 text-white' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-800'
      }`}
    >
      {children}
    </button>
  )
}

const EMPTY: CourseFilters = { category: 0, search: '', page: 1, level: '', delivery: '', min_price: 0, max_price: 0 }

export default function CoursesPage() {

  const [rawSearch,   setRawSearch]   = useState('')
  const [filters,     setFilters]     = useState<CourseFilters>(EMPTY)
  const [priceIdx,    setPriceIdx]    = useState(0)
  const [sidebarOpen, setSidebarOpen] = useState(false)

  const dSearch = useDebounce(rawSearch)

  useEffect(() => {
    setFilters(f => ({ ...f, search: dSearch, page: 1 }))
  }, [dSearch])

  const set = useCallback(<K extends keyof CourseFilters>(key: K, val: CourseFilters[K]) => {
    setFilters(f => ({ ...f, [key]: val, page: 1 }))
  }, [])

  const setPrice = (idx: number) => {
    setPriceIdx(idx)
    const r = PRICE_RANGES[idx]
    setFilters(f => ({ ...f, min_price: r.min, max_price: r.max, page: 1 }))
  }

  const clearAll = () => { setRawSearch(''); setPriceIdx(0); setFilters(EMPTY) }

  const hasFilters = filters.category !== 0 || filters.level !== '' || filters.delivery !== '' || priceIdx !== 0 || filters.search !== ''

  const { courses, categories, levels, deliveries, total, pages, loading, error } = useCourses(filters)

  function Sidebar() {
    return (
      <div className="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 sticky top-20">
        <div className="flex items-center justify-between mb-5">
          <p className="text-xs font-black text-gray-900">Filters</p>
          {hasFilters && (
            <button onClick={clearAll} className="text-[10px] text-primary-500 hover:text-primary-700 font-bold transition-colors">
              Clear all
            </button>
          )}
        </div>

        <FilterSection title="Category">
          <FilterPill active={filters.category === 0} onClick={() => set('category', 0)}>All categories</FilterPill>
          {categories.map(c => (
            <FilterPill key={c.id} active={filters.category === c.id} onClick={() => set('category', c.id)}>
              {c.name}
            </FilterPill>
          ))}
        </FilterSection>

        {levels.length > 0 && (
          <FilterSection title="Level">
            <FilterPill active={filters.level === ''} onClick={() => set('level', '')}>All levels</FilterPill>
            {levels.map(l => (
              <FilterPill key={l} active={filters.level === l} onClick={() => set('level', l)}>{l}</FilterPill>
            ))}
          </FilterSection>
        )}

        {deliveries.length > 0 && (
          <FilterSection title="Delivery">
            <FilterPill active={filters.delivery === ''} onClick={() => set('delivery', '')}>All modes</FilterPill>
            {deliveries.map(d => (
              <FilterPill key={d} active={filters.delivery === d} onClick={() => set('delivery', d)}>{d}</FilterPill>
            ))}
          </FilterSection>
        )}

        <FilterSection title="Price (RWF)">
          {PRICE_RANGES.map((r, i) => (
            <FilterPill key={i} active={priceIdx === i} onClick={() => setPrice(i)}>{r.label}</FilterPill>
          ))}
        </FilterSection>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-[#f5f4f0]">

      {/* HERO — keep an inline hero here so the page still has a visible top-of-page when rendered via PublicLayout; style it to match the public-page family */}
      <div className="relative bg-gray-950 pt-14 overflow-hidden">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_80%_60%_at_50%_-10%,_var(--tw-gradient-stops))] from-primary-900/60 via-indigo-950/40 to-transparent" />
        <div className="absolute bottom-0 left-1/2 -translate-x-1/2 w-[800px] h-px bg-gradient-to-r from-transparent via-white/10 to-transparent" />
        <div className="relative z-10 max-w-4xl mx-auto px-6 pt-16 pb-14 text-center">
          <div className="inline-flex items-center gap-2 bg-white/5 border border-white/10 rounded-full px-4 py-1.5 mb-5">
            <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" />
            <span className="text-white/60 text-xs font-medium">{total} courses available</span>
          </div>
          <h1 className="text-5xl lg:text-6xl font-black text-white tracking-tight leading-[1.05] mb-5">
            Advance your career<br />
            <span className="bg-gradient-to-r from-primary-400 to-indigo-400 bg-clip-text text-transparent">with expert knowledge</span>
          </h1>
          <p className="text-white/50 text-lg max-w-xl mx-auto mb-8">
            World-class courses designed by industry experts at GIRA Institute.
          </p>
          <div className="flex gap-2 max-w-xl mx-auto">
            <input
              value={rawSearch}
              onChange={e => setRawSearch(e.target.value)}
              placeholder="Search courses, topics, skills…"
              className="flex-1 bg-white/10 backdrop-blur-sm border border-white/10 text-white placeholder-white/30 rounded-xl px-5 py-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/50 focus:bg-white/15 transition-all"
            />
            {rawSearch && (
              <button onClick={() => setRawSearch('')} className="bg-white/10 hover:bg-white/20 text-white/60 font-bold px-4 py-3.5 rounded-xl text-sm transition-colors">✕</button>
            )}
          </div>
        </div>
      </div>

      {/* BODY */}
      <div className="max-w-7xl mx-auto px-6 py-8">

        {/* mobile filter toggle */}
        <div className="flex items-center justify-between mb-5 lg:hidden">
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400">
            {loading ? 'Loading…' : `${total} result${total !== 1 ? 's' : ''}`}
          </p>
          <button
            onClick={() => setSidebarOpen(v => !v)}
            className={`flex items-center gap-2 text-xs font-bold px-4 py-2 rounded-xl border transition-all ${
              hasFilters ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-600 border-gray-200'
            }`}
          >
            ◧ Filters{hasFilters ? ' ·' : ''}
          </button>
        </div>

        {sidebarOpen && <div className="lg:hidden mb-5"><Sidebar /></div>}

        <div className="flex gap-7 items-start">

          {/* desktop sidebar */}
          <div className="hidden lg:block w-52 shrink-0"><Sidebar /></div>

          {/* grid */}
          <div className="flex-1 min-w-0">
            <div className="flex items-center justify-between mb-5">
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 hidden lg:block">
                {loading ? 'Loading…' : `${total} result${total !== 1 ? 's' : ''}`}
              </p>
              {hasFilters && (
                <button onClick={clearAll} className="text-xs text-gray-400 hover:text-gray-700 transition-colors ml-auto">
                  ✕ Clear all filters
                </button>
              )}
            </div>

            {error && (
              <div className="bg-red-50 border border-red-100 text-red-600 rounded-2xl px-5 py-4 mb-6 text-sm">{error}</div>
            )}

            {loading ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                {Array.from({ length: 6 }).map((_, i) => (
                  <div key={i} className="bg-white rounded-2xl overflow-hidden animate-pulse border border-gray-100">
                    <div className="h-48 bg-gray-100" />
                    <div className="p-5 space-y-3">
                      <div className="h-4 bg-gray-100 rounded-lg w-3/4" />
                      <div className="h-3 bg-gray-50 rounded-lg w-full" />
                      <div className="h-3 bg-gray-50 rounded-lg w-2/3" />
                    </div>
                  </div>
                ))}
              </div>
            ) : courses.length === 0 ? (
              <div className="bg-white rounded-3xl p-20 text-center border border-gray-100">
                <p className="text-5xl mb-4">🔍</p>
                <h3 className="font-bold text-gray-700 mb-2">No courses found</h3>
                <p className="text-gray-400 text-sm mb-5">Try adjusting your filters or search term</p>
                <button onClick={clearAll} className="bg-gray-900 text-white text-sm font-bold px-5 py-2.5 rounded-xl hover:bg-gray-800 transition-colors">
                  Clear filters
                </button>
              </div>
            ) : (
              <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                {courses.map(course => <CourseCard key={course.id} course={course} />)}
              </div>
            )}

            {pages > 1 && (
              <div className="flex justify-center gap-1.5 mt-10">
                <button
                  onClick={() => setFilters(f => ({ ...f, page: Math.max(1, f.page - 1) }))}
                  disabled={filters.page === 1}
                  className="px-3 h-9 rounded-xl text-xs font-bold bg-white border border-gray-200 text-gray-500 hover:border-gray-400 disabled:opacity-30 transition-all"
                >← Prev</button>
                {Array.from({ length: pages }, (_, i) => i + 1).map(p => (
                  <button
                    key={p}
                    onClick={() => setFilters(f => ({ ...f, page: p }))}
                    className={`w-9 h-9 rounded-xl text-xs font-bold transition-all ${
                      p === filters.page ? 'bg-gray-900 text-white shadow-sm' : 'bg-white border border-gray-200 text-gray-500 hover:border-gray-400'
                    }`}
                  >{p}</button>
                ))}
                <button
                  onClick={() => setFilters(f => ({ ...f, page: Math.min(pages, f.page + 1) }))}
                  disabled={filters.page === pages}
                  className="px-3 h-9 rounded-xl text-xs font-bold bg-white border border-gray-200 text-gray-500 hover:border-gray-400 disabled:opacity-30 transition-all"
                >Next →</button>
              </div>
            )}
          </div>
        </div>
      </div>

    </div>
  )
}
