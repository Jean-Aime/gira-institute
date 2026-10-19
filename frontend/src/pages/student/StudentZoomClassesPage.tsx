import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/student`

interface ZoomClass {
  id: number; title: string; description: string | null; course_title: string
  zoom_link: string; scheduled_datetime: string; duration_minutes: number
  student_status: 'pending' | 'accepted' | 'declined'
  class_status: 'upcoming' | 'live' | 'completed'
}

export default function StudentZoomClassesPage() {
  const [classes, setClasses] = useState<ZoomClass[]>([])
  const [loading, setLoading] = useState(true)
  const [flash, setFlash]     = useState('')
  const [tab, setTab]         = useState<'all' | 'upcoming' | 'completed'>('all')

  const load = () => {
    setLoading(true)
    fetch(`${BASE}/zoom-classes.php`, { credentials: 'include' })
      .then(r => r.json()).then(d => { setClasses(d.classes ?? []); setLoading(false) })
  }
  useEffect(load, [])

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const respond = async (class_id: number, action: 'accept' | 'decline') => {
    await fetch(`${BASE}/zoom-classes.php`, {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, class_id }),
    })
    load(); showFlash(action === 'accept' ? 'Class accepted' : 'Class declined')
  }

  const filtered = classes.filter(c =>
    tab === 'all' ? true : tab === 'upcoming' ? c.class_status !== 'completed' : c.class_status === 'completed'
  )

  const upcoming = classes.filter(c => c.class_status !== 'completed').length
  const pending  = classes.filter(c => c.student_status === 'pending').length

  return (
    <div className="min-h-screen bg-[#f5f4f0]">
      {flash && <div className="fixed top-6 right-6 z-50 bg-gray-900 text-white px-5 py-3 rounded-xl text-sm font-medium shadow-xl">{flash}</div>}

      {/* Hero */}
      <div className="bg-gray-950 px-8 py-12 relative overflow-hidden">
        <div className="absolute inset-0 opacity-20" style={{ background: 'radial-gradient(ellipse at 70% 50%, #6366f1 0%, transparent 60%)' }} />
        <div className="relative">
          <p className="text-primary-400 text-xs font-bold uppercase tracking-widest mb-3">Live Learning</p>
          <h1 className="text-3xl font-black text-white mb-4">My Zoom Classes</h1>
          <div className="flex gap-6">
            {[
              { label: 'Upcoming', value: upcoming, color: 'text-blue-400' },
              { label: 'Pending Response', value: pending, color: 'text-orange-400' },
              { label: 'Total', value: classes.length, color: 'text-white' },
            ].map(s => (
              <div key={s.label}>
                <p className={`text-2xl font-black ${s.color}`}>{s.value}</p>
                <p className="text-white/40 text-xs">{s.label}</p>
              </div>
            ))}
          </div>
        </div>
      </div>

      <div className="px-8 py-8">
        {/* Tabs */}
        <div className="flex gap-1 bg-white rounded-xl p-1 w-fit mb-6 shadow-sm border border-gray-100">
          {(['all', 'upcoming', 'completed'] as const).map(t => (
            <button key={t} onClick={() => setTab(t)}
              className={`px-4 py-2 rounded-lg text-xs font-bold capitalize transition-all ${tab === t ? 'bg-gray-900 text-white' : 'text-gray-400 hover:text-gray-700'}`}>
              {t}
            </button>
          ))}
        </div>

        {loading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
            {[...Array(4)].map((_, i) => <div key={i} className="bg-white rounded-2xl h-44 animate-pulse" />)}
          </div>
        ) : filtered.length === 0 ? (
          <div className="text-center py-24 text-gray-400">
            <div className="text-5xl mb-4">📹</div>
            <p className="font-medium">No classes here yet</p>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
            {filtered.map(cl => {
              const dt = new Date(cl.scheduled_datetime)
              return (
                <div key={cl.id} className="bg-white rounded-2xl p-6 border border-gray-100 hover:border-gray-200 hover:shadow-lg transition-all">
                  <div className="flex items-start justify-between gap-3 mb-3">
                    <div>
                      <p className="text-xs text-primary-500 font-bold mb-1">{cl.course_title}</p>
                      <h3 className="font-black text-gray-900">{cl.title}</h3>
                    </div>
                    <span className={`shrink-0 text-xs font-bold px-2.5 py-1 rounded-full ${
                      cl.class_status === 'live' ? 'bg-green-100 text-green-700' :
                      cl.class_status === 'upcoming' ? 'bg-blue-100 text-blue-700' :
                      'bg-gray-100 text-gray-500'
                    }`}>
                      {cl.class_status === 'live' ? '● Live' : cl.class_status === 'upcoming' ? 'Upcoming' : 'Completed'}
                    </span>
                  </div>

                  {cl.description && <p className="text-gray-500 text-xs mb-3 line-clamp-2">{cl.description}</p>}

                  <div className="flex items-center gap-4 text-xs text-gray-400 mb-4">
                    <span>📅 {dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</span>
                    <span>🕐 {dt.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}</span>
                    <span>⏱ {cl.duration_minutes} min</span>
                  </div>

                  <div className="flex items-center gap-2 pt-3 border-t border-gray-100">
                    {cl.student_status === 'pending' && cl.class_status !== 'completed' && (
                      <>
                        <button onClick={() => respond(cl.id, 'accept')} className="bg-gray-900 hover:bg-gray-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition-colors">Accept</button>
                        <button onClick={() => respond(cl.id, 'decline')} className="border border-gray-200 text-gray-500 text-xs font-bold px-4 py-2 rounded-xl hover:bg-gray-50 transition-colors">Decline</button>
                      </>
                    )}
                    {cl.student_status === 'accepted' && cl.class_status !== 'completed' && (
                      <>
                        <a href={cl.zoom_link} target="_blank" rel="noreferrer"
                          className="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-4 py-2 rounded-xl transition-colors">
                          Join Class
                        </a>
                        <button onClick={() => respond(cl.id, 'decline')} className="text-xs text-gray-400 hover:text-gray-600 transition-colors">Cancel</button>
                      </>
                    )}
                    {cl.student_status === 'declined' && (
                      <span className="text-xs text-gray-400 italic">You declined this class</span>
                    )}
                    {cl.class_status === 'completed' && (
                      <span className="text-xs text-gray-400">Class ended</span>
                    )}
                  </div>
                </div>
              )
            })}
          </div>
        )}
      </div>
    </div>
  )
}
