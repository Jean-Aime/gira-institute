import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/admin`
const opts = { credentials: 'include' as const }

interface ZoomClass { id: number; course_id: number; course_title: string; title: string; description: string | null; zoom_link: string; scheduled_datetime: string; duration_minutes: number; student_count: number }
interface Course { id: number; title: string }
interface Stats { total: number; upcoming: number; live: number; completed: number }

const blankForm = () => ({ title: '', description: '' as string | null, zoom_link: '', scheduled_datetime: '', duration_minutes: 60, course_id: 0 })

export default function AdminZoomSchedulerPage() {
  const [classes, setClasses]   = useState<ZoomClass[]>([])
  const [courses, setCourses]   = useState<Course[]>([])
  const [stats, setStats]       = useState<Stats>({ total: 0, upcoming: 0, live: 0, completed: 0 })
  const [loading, setLoading]   = useState(true)
  const [modal, setModal]       = useState<(typeof blankForm extends () => infer R ? R : never) & { id?: number } | null>(null)
  const [flash, setFlash]       = useState('')
  const [saving, setSaving]     = useState(false)

  const load = () => {
    setLoading(true)
    fetch(`${BASE}/zoom.php`, opts).then(r => r.json()).then(d => {
      setClasses(d.classes); setCourses(d.courses); setStats(d.stats); setLoading(false)
    })
  }
  useEffect(load, [])

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const save = async () => {
    if (!modal) return
    setSaving(true)
    const isEdit = !!modal.id
    await fetch(`${BASE}/zoom.php`, {
      ...opts, method: isEdit ? 'PUT' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(modal),
    })
    setSaving(false); setModal(null); load(); showFlash(isEdit ? 'Class updated' : 'Class scheduled')
  }

  const del = async (id: number) => {
    if (!confirm('Delete this class?')) return
    await fetch(`${BASE}/zoom.php?id=${id}`, { ...opts, method: 'DELETE' })
    load(); showFlash('Deleted')
  }

  const classStatus = (dt: string, dur: number) => {
    const now = Date.now(), s = new Date(dt).getTime(), e = s + dur * 60000
    return now < s ? 'upcoming' : now <= e ? 'live' : 'completed'
  }

  const KPI = [
    { label: 'Total', value: stats.total, color: 'text-white' },
    { label: 'Upcoming', value: stats.upcoming, color: 'text-blue-400' },
    { label: 'Live Now', value: stats.live, color: 'text-green-400' },
    { label: 'Completed', value: stats.completed, color: 'text-white/40' },
  ]

  return (
    <div className="px-10 py-9 min-h-screen">
      {flash && <div className="fixed top-6 right-6 z-50 bg-orange-500 text-white px-5 py-3 rounded-xl text-sm font-medium shadow-xl">{flash}</div>}

      <div className="flex items-center justify-between mb-8">
        <div>
          <h1 className="text-2xl font-black text-white">Zoom Scheduler</h1>
          <p className="text-white/40 text-sm mt-0.5">Schedule and manage live video classes</p>
        </div>
        <button onClick={() => setModal(blankForm())} className="bg-orange-500 hover:bg-orange-400 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-colors">
          + Schedule Class
        </button>
      </div>

      {/* KPI row */}
      <div className="grid grid-cols-4 gap-4 mb-8">
        {KPI.map(k => (
          <div key={k.label} className="bg-white/5 border border-white/8 rounded-2xl px-6 py-5">
            <p className="text-white/40 text-xs font-medium mb-1">{k.label}</p>
            <p className={`text-3xl font-black ${k.color}`}>{k.value}</p>
          </div>
        ))}
      </div>

      {loading ? (
        <div className="space-y-3">{[...Array(4)].map((_, i) => <div key={i} className="bg-white/5 rounded-2xl h-16 animate-pulse" />)}</div>
      ) : classes.length === 0 ? (
        <div className="text-center py-24 text-white/30">
          <div className="text-5xl mb-4">📹</div>
          <p className="font-medium">No classes scheduled yet</p>
        </div>
      ) : (
        <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-white/8">
                {['Course', 'Title', 'Date & Time', 'Duration', 'Students', 'Status', ''].map(h => (
                  <th key={h} className="text-left text-white/30 text-xs font-medium px-5 py-3">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {classes.map(cl => {
                const status = classStatus(cl.scheduled_datetime, cl.duration_minutes)
                const dt = new Date(cl.scheduled_datetime)
                return (
                  <tr key={cl.id} className="border-b border-white/5 hover:bg-white/3 transition-colors">
                    <td className="px-5 py-3.5 text-white/50 text-xs">{cl.course_title}</td>
                    <td className="px-5 py-3.5">
                      <p className="text-white font-medium">{cl.title}</p>
                      {cl.description && <p className="text-white/30 text-xs mt-0.5 line-clamp-1">{cl.description}</p>}
                    </td>
                    <td className="px-5 py-3.5">
                      <p className="text-white/70 text-xs">{dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</p>
                      <p className="text-white/30 text-xs">{dt.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}</p>
                    </td>
                    <td className="px-5 py-3.5 text-white/50 text-xs">{cl.duration_minutes} min</td>
                    <td className="px-5 py-3.5 text-white/50 text-xs">{cl.student_count}</td>
                    <td className="px-5 py-3.5">
                      <span className={`text-xs font-bold px-2.5 py-1 rounded-full ${
                        status === 'live' ? 'bg-green-500/15 text-green-400' :
                        status === 'upcoming' ? 'bg-blue-500/15 text-blue-400' :
                        'bg-white/8 text-white/30'
                      }`}>
                        {status === 'live' ? '● Live' : status === 'upcoming' ? 'Upcoming' : 'Completed'}
                      </span>
                    </td>
                    <td className="px-5 py-3.5">
                      <div className="flex items-center gap-3">
                        <a href={cl.zoom_link} target="_blank" rel="noreferrer" className="text-xs text-blue-400/70 hover:text-blue-400 transition-colors">Join</a>
                        <button onClick={() => setModal({ ...cl, scheduled_datetime: cl.scheduled_datetime.slice(0, 16) })} className="text-xs text-white/40 hover:text-white transition-colors">Edit</button>
                        <button onClick={() => del(cl.id)} className="text-xs text-red-400/50 hover:text-red-400 transition-colors">Delete</button>
                      </div>
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      )}

      {modal && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-[#1a1d27] border border-white/10 rounded-2xl w-full max-w-lg p-7 max-h-[90vh] overflow-y-auto">
            <h2 className="text-white font-black text-lg mb-6">{modal.id ? 'Edit Class' : 'Schedule Class'}</h2>
            <div className="space-y-4">
              <div>
                <label className="text-white/50 text-xs font-medium mb-1.5 block">Course</label>
                <select value={modal.course_id} onChange={e => setModal({ ...modal, course_id: +e.target.value })}
                  className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50">
                  <option value={0}>Select course…</option>
                  {courses.map(c => <option key={c.id} value={c.id}>{c.title}</option>)}
                </select>
              </div>
              {[
                { label: 'Title', key: 'title', type: 'text' },
                { label: 'Zoom Link', key: 'zoom_link', type: 'url' },
              ].map(({ label, key, type }) => (
                <div key={key}>
                  <label className="text-white/50 text-xs font-medium mb-1.5 block">{label}</label>
                  <input type={type} value={(modal as any)[key] ?? ''} onChange={e => setModal({ ...modal, [key]: e.target.value })}
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50" />
                </div>
              ))}
              <div>
                <label className="text-white/50 text-xs font-medium mb-1.5 block">Description</label>
                <textarea rows={2} value={modal.description ?? ''} onChange={e => setModal({ ...modal, description: e.target.value })}
                  className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50 resize-none" />
              </div>
              <div className="flex gap-4">
                <div className="flex-1">
                  <label className="text-white/50 text-xs font-medium mb-1.5 block">Date & Time</label>
                  <input type="datetime-local" value={modal.scheduled_datetime} onChange={e => setModal({ ...modal, scheduled_datetime: e.target.value })}
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50" />
                </div>
                <div className="w-32">
                  <label className="text-white/50 text-xs font-medium mb-1.5 block">Duration (min)</label>
                  <select value={modal.duration_minutes} onChange={e => setModal({ ...modal, duration_minutes: +e.target.value })}
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-orange-500/50">
                    {[30, 45, 60, 90, 120].map(d => <option key={d} value={d}>{d}</option>)}
                  </select>
                </div>
              </div>
            </div>
            <div className="flex gap-3 mt-7">
              <button onClick={() => setModal(null)} className="flex-1 bg-white/5 hover:bg-white/10 text-white/60 text-sm font-medium py-2.5 rounded-xl transition-colors">Cancel</button>
              <button onClick={save} disabled={saving} className="flex-1 bg-orange-500 hover:bg-orange-400 disabled:opacity-50 text-white text-sm font-bold py-2.5 rounded-xl transition-colors">
                {saving ? 'Saving…' : modal.id ? 'Update' : 'Schedule'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
