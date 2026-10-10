import { useEffect, useState, useCallback } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { fetchAdminCourses, createCourse, toggleCourse } from '@/api/admin'
import type { AdminCourse } from '@/api/admin'

const LEVELS: Record<string, string> = { beginner: 'Beginner', intermediate: 'Intermediate', advanced: 'Advanced' }

function CreateModal({ onClose, onCreate }: { onClose: () => void; onCreate: (id: number) => void }) {
  const [form, setForm] = useState({
    title: '', description: '', price: '', duration: '',
    course_level: 'beginner', delivery_mode: 'online',
  })
  const [saving, setSaving] = useState(false)
  const [err, setErr] = useState('')

  const set = (k: string, v: string) => setForm(f => ({ ...f, [k]: v }))

  const submit = async () => {
    if (!form.title.trim()) { setErr('Title is required'); return }
    setSaving(true)
    try {
      const res = await createCourse({ ...form, price: form.price || '0' })
      onCreate(res.id)
    } catch { setErr('Failed to create course') }
    finally { setSaving(false) }
  }

  return (
    <div className="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
      <div className="bg-[#0f1117] border border-white/10 rounded-2xl w-full max-w-lg shadow-2xl">
        <div className="flex items-center justify-between px-6 py-5 border-b border-white/5">
          <p className="text-white font-black text-base">New course</p>
          <button onClick={onClose} className="text-white/30 hover:text-white/70 text-xl transition-colors">✕</button>
        </div>
        <div className="px-6 py-5 space-y-4">
          {err && <p className="text-red-400 text-xs bg-red-500/10 px-3 py-2 rounded-xl">{err}</p>}
          {[
            ['Title', 'title', 'text', 'e.g. Data Analysis Fundamentals'],
            ['Short description', 'description', 'text', 'Brief overview for course cards'],
            ['Price (RWF)', 'price', 'number', '0'],
            ['Duration', 'duration', 'text', 'e.g. 4 weeks, 20 hours'],
          ].map(([label, key, type, ph]) => (
            <div key={key}>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">{label}</label>
              <input
                type={type}
                value={form[key as keyof typeof form]}
                onChange={e => set(key, e.target.value)}
                placeholder={ph}
                className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40"
              />
            </div>
          ))}
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">Level</label>
              <select value={form.course_level} onChange={e => set('course_level', e.target.value)}
                className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 focus:outline-none focus:ring-2 focus:ring-orange-500/40">
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
              </select>
            </div>
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">Mode</label>
              <select value={form.delivery_mode} onChange={e => set('delivery_mode', e.target.value)}
                className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 focus:outline-none focus:ring-2 focus:ring-orange-500/40">
                <option value="online">Online</option>
                <option value="in-person">In-Person</option>
                <option value="hybrid">Hybrid</option>
              </select>
            </div>
          </div>
        </div>
        <div className="px-6 pb-5 flex gap-3">
          <button onClick={submit} disabled={saving}
            className="flex-1 bg-orange-500 hover:bg-orange-400 disabled:bg-orange-900 text-white font-bold py-3 rounded-xl text-sm transition-colors flex items-center justify-center gap-2">
            {saving && <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
            Create & build content
          </button>
          <button onClick={onClose} className="px-5 py-3 rounded-xl bg-white/5 hover:bg-white/10 text-white/50 text-sm font-medium transition-colors">
            Cancel
          </button>
        </div>
      </div>
    </div>
  )
}

export default function AdminCoursesPage() {
  const navigate   = useNavigate()
  const [courses,  setCourses]  = useState<AdminCourse[]>([])
  const [loading,  setLoading]  = useState(true)
  const [search,   setSearch]   = useState('')
  const [query,    setQuery]    = useState('')
  const [showNew,  setShowNew]  = useState(false)
  const [toggling, setToggling] = useState<number | null>(null)

  const load = useCallback(() => {
    setLoading(true)
    fetchAdminCourses(query).then(d => setCourses(d.courses)).catch(() => {}).finally(() => setLoading(false))
  }, [query])

  useEffect(() => { load() }, [load])

  const handleToggle = async (id: number) => {
    setToggling(id)
    try { await toggleCourse(id); load() } finally { setToggling(null) }
  }

  return (
    <div className="px-10 py-9">
      <div className="flex items-center justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">Courses<span className="text-orange-400">.</span></h1>
        </div>
        <button onClick={() => setShowNew(true)}
          className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors">
          + New course
        </button>
      </div>

      {/* search */}
      <form onSubmit={e => { e.preventDefault(); setQuery(search) }} className="flex gap-2 mb-6">
        <input value={search} onChange={e => { setSearch(e.target.value); if (!e.target.value) setQuery('') }}
          placeholder="Search courses…"
          className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-72" />
        <button type="submit" className="bg-white/10 hover:bg-white/15 text-white/60 text-xs font-bold px-4 py-2.5 rounded-xl transition-colors">
          Search
        </button>
        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${courses.length} courses`}
        </p>
      </form>

      {/* table */}
      <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
        {loading ? (
          <div className="p-6 space-y-3">{[0,1,2,3].map(i => <div key={i} className="h-12 bg-white/5 rounded-xl animate-pulse" />)}</div>
        ) : courses.length === 0 ? (
          <div className="py-20 text-center text-white/20 text-sm">No courses found</div>
        ) : (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-white/5">
                {['Course', 'Category', 'Price', 'Level', 'Enrollments', 'Status', ''].map(h => (
                  <th key={h} className="px-5 py-3.5 text-left text-[10px] font-bold uppercase tracking-[0.12em] text-white/20">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-white/5">
              {courses.map(c => (
                <tr key={c.id} className="hover:bg-white/3 transition-colors">
                  <td className="px-5 py-3.5">
                    <p className="text-white/80 font-semibold text-xs max-w-[220px] truncate">{c.title}</p>
                    <p className="text-white/25 text-[10px] mt-0.5">{c.duration}</p>
                  </td>
                  <td className="px-5 py-3.5 text-white/35 text-xs">{c.category_name ?? '—'}</td>
                  <td className="px-5 py-3.5 text-emerald-400 font-bold text-xs">
                    {Number(c.price).toLocaleString()}
                  </td>
                  <td className="px-5 py-3.5">
                    <span className="text-[10px] font-bold text-white/30 bg-white/8 px-2 py-0.5 rounded-full">
                      {LEVELS[c.course_level] ?? c.course_level}
                    </span>
                  </td>
                  <td className="px-5 py-3.5 text-white font-black text-sm">{c.enrollments}</td>
                  <td className="px-5 py-3.5">
                    <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${
                      c.is_active ? 'bg-emerald-500/20 text-emerald-400' : 'bg-white/8 text-white/25'
                    }`}>
                      {c.is_active ? 'Active' : 'Draft'}
                    </span>
                  </td>
                  <td className="px-5 py-3.5">
                    <div className="flex items-center gap-2">
                      <Link to={`/admin/courses/${c.id}`}
                        className="text-[10px] font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-3 py-1.5 rounded-lg transition-colors">
                        Edit →
                      </Link>
                      <button onClick={() => handleToggle(c.id)} disabled={toggling === c.id}
                        className="text-[10px] font-bold text-white/25 hover:text-white/60 bg-white/5 hover:bg-white/10 px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40">
                        {toggling === c.id ? '…' : c.is_active ? 'Deactivate' : 'Activate'}
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {showNew && (
        <CreateModal
          onClose={() => setShowNew(false)}
          onCreate={id => { setShowNew(false); navigate(`/admin/courses/${id}`) }}
        />
      )}
    </div>
  )
}
