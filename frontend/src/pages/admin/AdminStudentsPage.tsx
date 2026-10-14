import { useEffect, useState, useCallback } from 'react'
import {
  fetchAdminStudents, fetchStudentEnrollments, toggleStudentApproval,
  type AdminStudent, type StudentEnrollment,
} from '@/api/admin'

function useDebounce(value: string, ms = 350) {
  const [d, setD] = useState(value)
  useEffect(() => { const t = setTimeout(() => setD(value), ms); return () => clearTimeout(t) }, [value, ms])
  return d
}

function StatusBadge({ approved }: { approved: number }) {
  return (
    <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full ${
      approved ? 'bg-emerald-500/20 text-emerald-400' : 'bg-orange-500/20 text-orange-400'
    }`}>
      {approved ? 'Approved' : 'Pending'}
    </span>
  )
}

function EnrollmentDrawer({ userId, onClose }: { userId: number; onClose: () => void }) {
  const [rows, setRows] = useState<StudentEnrollment[] | null>(null)

  useEffect(() => {
    fetchStudentEnrollments(userId).then(d => setRows(d.enrollments)).catch(() => setRows([]))
  }, [userId])

  return (
    <tr>
      <td colSpan={7} className="bg-white/3 px-6 py-4 border-b border-white/5">
        <div className="flex items-center justify-between mb-3">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30">Enrollments</p>
          <button onClick={onClose} className="text-white/30 hover:text-white/60 text-xs">✕ close</button>
        </div>
        {rows === null ? (
          <div className="space-y-2">{[0,1,2].map(i => <div key={i} className="h-8 bg-white/5 rounded-lg animate-pulse" />)}</div>
        ) : rows.length === 0 ? (
          <p className="text-white/20 text-xs">No enrollments yet.</p>
        ) : (
          <table className="w-full text-xs">
            <thead>
              <tr className="text-white/20 text-[10px] uppercase tracking-widest">
                <th className="text-left pb-2 font-bold">Course</th>
                <th className="text-left pb-2 font-bold">Status</th>
                <th className="text-left pb-2 font-bold">Progress</th>
                <th className="text-left pb-2 font-bold">Certificate</th>
                <th className="text-left pb-2 font-bold">Enrolled</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-white/5">
              {rows.map(e => (
                <tr key={e.id}>
                  <td className="py-2 text-white/70 font-medium max-w-[220px] truncate pr-4">{e.course_title}</td>
                  <td className="py-2">
                    <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold ${
                      e.status === 'active' ? 'bg-emerald-500/20 text-emerald-400'
                      : e.status === 'completed' ? 'bg-primary-500/20 text-primary-400'
                      : 'bg-white/10 text-white/30'
                    }`}>{e.status}</span>
                  </td>
                  <td className="py-2">
                    <div className="flex items-center gap-2">
                      <div className="w-20 h-1.5 bg-white/10 rounded-full overflow-hidden">
                        <div className="h-full bg-primary-500 rounded-full" style={{ width: `${e.progress_percentage}%` }} />
                      </div>
                      <span className="text-white/40">{e.progress_percentage}%</span>
                    </div>
                  </td>
                  <td className="py-2">
                    {e.certificate_issued
                      ? <span className="text-amber-400 font-bold">✓ Issued</span>
                      : <span className="text-white/20">—</span>}
                  </td>
                  <td className="py-2 text-white/30">{new Date(e.enrollment_date).toLocaleDateString()}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </td>
    </tr>
  )
}

export default function AdminStudentsPage() {
  const [students, setStudents] = useState<AdminStudent[]>([])
  const [total, setTotal]       = useState(0)
  const [pages, setPages]       = useState(1)
  const [page, setPage]         = useState(1)
  const [search, setSearch]     = useState('')
  const [status, setStatus]     = useState('')
  const [loading, setLoading]   = useState(true)
  const [expanded, setExpanded] = useState<number | null>(null)
  const [toggling, setToggling] = useState<number | null>(null)

  const dSearch = useDebounce(search)

  const load = useCallback(() => {
    setLoading(true)
    fetchAdminStudents({ search: dSearch, status, page })
      .then(d => { setStudents(d.students); setTotal(d.total); setPages(d.pages) })
      .finally(() => setLoading(false))
  }, [dSearch, status, page])

  useEffect(() => { setPage(1) }, [dSearch, status])
  useEffect(() => { load() }, [load])

  async function handleToggle(id: number) {
    setToggling(id)
    try {
      const res = await toggleStudentApproval(id)
      setStudents(prev => prev.map(s => s.id === id ? { ...s, is_approved: res.is_approved } : s))
    } finally {
      setToggling(null)
    }
  }

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="flex items-center justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">
            Students<span className="text-orange-400">.</span>
          </h1>
        </div>
        <span className="text-white/30 text-sm font-bold">{total} total</span>
      </div>

      {/* filters */}
      <div className="flex gap-3 mb-6">
        <input
          value={search}
          onChange={e => setSearch(e.target.value)}
          placeholder="Search name or email…"
          className="flex-1 bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-white/20 focus:outline-none focus:border-orange-500/50"
        />
        <div className="flex bg-white/5 border border-white/10 rounded-xl p-1 gap-1">
          {[['', 'All'], ['1', 'Approved'], ['0', 'Pending']].map(([val, lbl]) => (
            <button
              key={val}
              onClick={() => setStatus(val)}
              className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${
                status === val ? 'bg-white/15 text-white' : 'text-white/30 hover:text-white/60'
              }`}
            >
              {lbl}
            </button>
          ))}
        </div>
      </div>

      {/* table */}
      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-white/5">
              {['Student', 'Email', 'Enrollments', 'Spent (RWF)', 'Status', 'Joined', ''].map(h => (
                <th key={h} className="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-white/5">
            {loading ? (
              [0,1,2,3,4].map(i => (
                <tr key={i}>
                  {[0,1,2,3,4,5,6].map(j => (
                    <td key={j} className="px-6 py-4"><div className="h-4 bg-white/5 rounded animate-pulse" /></td>
                  ))}
                </tr>
              ))
            ) : students.length === 0 ? (
              <tr><td colSpan={7} className="px-6 py-16 text-center text-white/20 text-sm">No students found</td></tr>
            ) : (
              students.flatMap(s => {
                const rows = [
                  <tr
                    key={s.id}
                    className="hover:bg-white/3 transition-colors cursor-pointer"
                    onClick={() => setExpanded(expanded === s.id ? null : s.id)}
                  >
                    <td className="px-6 py-3.5">
                      <div className="flex items-center gap-3">
                        <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-primary-600 to-indigo-600 flex items-center justify-center text-white font-black text-xs shrink-0">
                          {(s.full_name?.[0] ?? '?').toUpperCase()}
                        </div>
                        <span className="text-white/80 font-semibold text-xs">{s.full_name}</span>
                      </div>
                    </td>
                    <td className="px-6 py-3.5 text-white/40 text-xs">{s.email}</td>
                    <td className="px-6 py-3.5 text-white font-black">{s.enrollment_count}</td>
                    <td className="px-6 py-3.5 text-emerald-400 font-bold text-xs">
                      {Number(s.total_spent).toLocaleString()}
                    </td>
                    <td className="px-6 py-3.5"><StatusBadge approved={s.is_approved} /></td>
                    <td className="px-6 py-3.5 text-white/30 text-xs">
                      {new Date(s.created_at).toLocaleDateString()}
                    </td>
                    <td className="px-6 py-3.5" onClick={e => e.stopPropagation()}>
                      <button
                        onClick={() => handleToggle(s.id)}
                        disabled={toggling === s.id}
                        className={`text-[10px] font-bold px-3 py-1.5 rounded-lg transition-colors ${
                          s.is_approved
                            ? 'bg-white/5 hover:bg-red-500/20 text-white/40 hover:text-red-400'
                            : 'bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-400'
                        } disabled:opacity-40`}
                      >
                        {toggling === s.id ? '…' : s.is_approved ? 'Suspend' : 'Approve'}
                      </button>
                    </td>
                  </tr>
                ]
                if (expanded === s.id) {
                  rows.push(<EnrollmentDrawer key={`d-${s.id}`} userId={s.id} onClose={() => setExpanded(null)} />)
                }
                return rows
              })
            )}
          </tbody>
        </table>

        {/* pagination */}
        {pages > 1 && (
          <div className="flex items-center justify-between px-6 py-4 border-t border-white/5">
            <span className="text-white/30 text-xs">Page {page} of {pages}</span>
            <div className="flex gap-2">
              <button
                onClick={() => setPage(p => Math.max(1, p - 1))}
                disabled={page === 1}
                className="text-xs px-3 py-1.5 bg-white/5 hover:bg-white/10 text-white/50 rounded-lg disabled:opacity-30 transition-colors"
              >← Prev</button>
              <button
                onClick={() => setPage(p => Math.min(pages, p + 1))}
                disabled={page === pages}
                className="text-xs px-3 py-1.5 bg-white/5 hover:bg-white/10 text-white/50 rounded-lg disabled:opacity-30 transition-colors"
              >Next →</button>
            </div>
          </div>
        )}
      </div>
    </div>
  )
}
