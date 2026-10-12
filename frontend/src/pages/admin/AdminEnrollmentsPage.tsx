import { useEffect, useState } from 'react'

const BASE = '/gira-institute/backend/api/admin/enrollments.php'

type Enrollment = {
  id: number; status: string; enrollment_date: string; certificate_issued: number
  full_name: string; email: string; course_title: string; price: string
}
type Stats = { total:number; active:number; completed:number; certs:number }

const STATUS_COLORS: Record<string,string> = {
  active:    'bg-emerald-500/20 text-emerald-400',
  completed: 'bg-blue-500/20 text-blue-400',
  suspended: 'bg-red-500/20 text-red-400',
}

export default function AdminEnrollmentsPage() {
  const [rows, setRows]       = useState<Enrollment[]>([])
  const [stats, setStats]     = useState<Stats>({ total:0, active:0, completed:0, certs:0 })
  const [search, setSearch]   = useState('')
  const [status, setStatus]   = useState('')
  const [msg, setMsg]         = useState('')

  const load = async (q='', s='') => {
    const p = new URLSearchParams()
    if (q) p.set('search', q)
    if (s) p.set('status', s)
    const r = await fetch(`${BASE}?${p}`, { credentials:'include' })
    const d = await r.json()
    setRows(d.enrollments ?? [])
    setStats(d.stats ?? { total:0, active:0, completed:0, certs:0 })
  }

  useEffect(() => { load() }, [])

  const updateStatus = async (id: number, newStatus: string) => {
    await fetch(BASE, { method:'POST', credentials:'include',
      headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id, status: newStatus }) })
    setMsg('Updated'); load(search, status)
  }

  return (
    <div className="p-6 text-white">
      <div className="mb-6">
        <h1 className="text-xl font-bold">Enrollments</h1>
        <p className="text-white/40 text-sm">All student course enrollments</p>
      </div>

      {msg && <div className="mb-4 px-4 py-2 bg-emerald-500/20 text-emerald-400 rounded-lg text-sm">{msg}</div>}

      {/* Stats */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        {([['Total', stats.total, ''], ['Active', stats.active, 'active'], ['Completed', stats.completed, 'completed'], ['Certificates', stats.certs, '']] as [string,number,string][]).map(([label, val, key]) => (
          <button key={label} onClick={() => { const v = status===key&&key?'':key; setStatus(v); load(search,v) }}
            className={`p-4 rounded-xl border text-left transition-colors ${status===key&&key ? 'border-orange-500/50 bg-orange-500/10' : 'border-white/10 bg-white/5 hover:bg-white/10'}`}>
            <p className="text-white/50 text-xs mb-1">{label}</p>
            <p className="text-2xl font-bold">{val ?? 0}</p>
          </button>
        ))}
      </div>

      <div className="flex gap-3 mb-4">
        <input value={search} onChange={e => { setSearch(e.target.value); load(e.target.value, status) }}
          placeholder="Search student, email, course…"
          className="flex-1 bg-white/5 border border-white/10 rounded-lg px-4 py-2 text-sm text-white placeholder-white/30 focus:outline-none focus:border-orange-500/50"
        />
        <select value={status} onChange={e => { setStatus(e.target.value); load(search, e.target.value) }}
          className="bg-gray-800 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50">
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="completed">Completed</option>
          <option value="suspended">Suspended</option>
        </select>
      </div>

      <div className="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-white/10 text-white/40 text-xs uppercase tracking-wider">
              <th className="text-left px-4 py-3">Student</th>
              <th className="text-left px-4 py-3 hidden md:table-cell">Course</th>
              <th className="text-left px-4 py-3 hidden lg:table-cell">Price</th>
              <th className="text-left px-4 py-3">Status</th>
              <th className="text-left px-4 py-3 hidden lg:table-cell">Enrolled</th>
              <th className="text-right px-4 py-3">Actions</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-white/5">
            {rows.map(e => (
              <tr key={e.id} className="hover:bg-white/5 transition-colors">
                <td className="px-4 py-3">
                  <p className="font-medium text-sm">{e.full_name}</p>
                  <p className="text-white/40 text-xs">{e.email}</p>
                </td>
                <td className="px-4 py-3 text-white/70 hidden md:table-cell">
                  <p className="line-clamp-1">{e.course_title ?? '—'}</p>
                </td>
                <td className="px-4 py-3 text-emerald-400 font-medium hidden lg:table-cell">
                  {e.price ? `RWF ${Number(e.price).toLocaleString()}` : '—'}
                </td>
                <td className="px-4 py-3">
                  <div className="flex items-center gap-1.5">
                    <span className={`text-[10px] px-2 py-0.5 rounded-full font-medium ${STATUS_COLORS[e.status] ?? 'bg-white/10 text-white/50'}`}>
                      {e.status}
                    </span>
                    {!!e.certificate_issued && <span className="text-[10px] px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-400 font-medium">🏅 Cert</span>}
                  </div>
                </td>
                <td className="px-4 py-3 text-white/40 text-xs hidden lg:table-cell">
                  {new Date(e.enrollment_date).toLocaleDateString()}
                </td>
                <td className="px-4 py-3 text-right">
                  <select defaultValue="" onChange={ev => { if (ev.target.value) updateStatus(e.id, ev.target.value); ev.target.value='' }}
                    className="bg-gray-800 border border-white/10 rounded-lg px-2 py-1 text-xs focus:outline-none focus:border-orange-500/50">
                    <option value="" disabled>Change…</option>
                    {['active','completed','suspended'].filter(s => s !== e.status).map(s => (
                      <option key={s} value={s}>{s.charAt(0).toUpperCase()+s.slice(1)}</option>
                    ))}
                  </select>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {rows.length === 0 && (
          <div className="text-center py-16 text-white/30">
            <div className="text-4xl mb-3">📋</div>
            <p>No enrollments found</p>
          </div>
        )}
      </div>
    </div>
  )
}
