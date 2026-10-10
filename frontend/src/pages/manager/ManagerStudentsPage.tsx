import { useEffect, useState, useCallback, useRef } from 'react'
import { fetchManagerStudents } from '@/api/manager'
import type { ManagerStudentsData } from '@/api/manager'

export default function ManagerStudentsPage() {
  const [data,    setData]    = useState<ManagerStudentsData | null>(null)
  const [loading, setLoading] = useState(true)
  const [search,  setSearch]  = useState('')
  const [status,  setStatus]  = useState('')
  const [page,    setPage]    = useState(1)
  const debounce = useRef<ReturnType<typeof setTimeout> | null>(null)

  const load = useCallback((q: string, st: string, pg: number) => {
    setLoading(true)
    fetchManagerStudents({ search: q, status: st, page: pg })
      .then(setData)
      .catch(() => {})
      .finally(() => setLoading(false))
  }, [])

  useEffect(() => { load(search, status, page) }, [status, page]) // eslint-disable-line

  const handleSearch = (val: string) => {
    setSearch(val)
    if (debounce.current) clearTimeout(debounce.current)
    debounce.current = setTimeout(() => { setPage(1); load(val, status, 1) }, 350)
  }

  const students = data?.students ?? []

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Manager Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">
          Students<span className="text-teal-400">.</span>
        </h1>
      </div>

      {/* filters */}
      <div className="flex flex-wrap gap-3 mb-6">
        <input
          value={search}
          onChange={e => handleSearch(e.target.value)}
          placeholder="Search by name or email…"
          className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-teal-500/40 w-64"
        />

        <div className="flex bg-white/5 border border-white/10 rounded-xl p-1 gap-1">
          {[['', 'All'], ['approved', 'Approved'], ['pending', 'Pending']].map(([val, lbl]) => (
            <button
              key={val}
              onClick={() => { setStatus(val); setPage(1) }}
              className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${
                status === val ? 'bg-white/15 text-white' : 'text-white/30 hover:text-white/60'
              }`}
            >
              {lbl}
            </button>
          ))}
        </div>

        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${data?.total ?? 0} students`}
        </p>
      </div>

      {/* table */}
      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        {loading ? (
          <div className="p-6 space-y-3">
            {[0,1,2,3,4,5].map(i => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}
          </div>
        ) : students.length === 0 ? (
          <div className="py-20 text-center text-white/20 text-sm">No students found</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-white/5">
                  {['Student', 'Email', 'Phone', 'Enrollments', 'Orders', 'Joined', 'Status'].map(h => (
                    <th key={h} className="px-5 py-3.5 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-white/5">
                {students.map(s => (
                  <tr key={s.id} className="hover:bg-white/3 transition-colors">
                    <td className="px-5 py-3.5">
                      <div className="flex items-center gap-3">
                        <div className="w-8 h-8 rounded-full bg-teal-500/20 flex items-center justify-center text-teal-400 text-xs font-black shrink-0">
                          {s.full_name.charAt(0).toUpperCase()}
                        </div>
                        <span className="text-white/80 font-semibold text-xs">{s.full_name}</span>
                      </div>
                    </td>
                    <td className="px-5 py-3.5 text-white/40 text-xs">{s.email}</td>
                    <td className="px-5 py-3.5 text-white/30 text-xs">{s.phone ?? '—'}</td>
                    <td className="px-5 py-3.5">
                      <span className="text-teal-400 font-black text-sm">{s.enrollment_count}</span>
                    </td>
                    <td className="px-5 py-3.5 text-white/40 text-xs">{s.order_count}</td>
                    <td className="px-5 py-3.5 text-white/25 text-xs">
                      {new Date(s.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                    </td>
                    <td className="px-5 py-3.5">
                      <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${
                        s.is_approved
                          ? 'bg-emerald-500/20 text-emerald-400'
                          : 'bg-orange-500/20 text-orange-400'
                      }`}>
                        {s.is_approved ? 'Approved' : 'Pending'}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* pagination */}
      {data && data.pages > 1 && (
        <div className="flex items-center justify-center gap-2 mt-6">
          <button
            onClick={() => setPage(p => Math.max(1, p - 1))}
            disabled={page === 1}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all"
          >
            ← Prev
          </button>
          <span className="text-white/25 text-xs font-bold px-3">{page} / {data.pages}</span>
          <button
            onClick={() => setPage(p => Math.min(data.pages, p + 1))}
            disabled={page === data.pages}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all"
          >
            Next →
          </button>
        </div>
      )}
    </div>
  )
}
