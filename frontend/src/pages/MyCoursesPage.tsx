import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useCallback } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'
import { fetchMyCourses } from '@/api/student'
import type { MyCoursesEnrollment, MyCoursesData } from '@/api/student'

const BACKEND = BACKEND_ROOT

const FILTERS = [
  { key: 'all',       label: 'All courses' },
  { key: 'active',    label: 'In progress' },
  { key: 'completed', label: 'Completed'   },
]

function EnrollmentCard({ e }: { e: MyCoursesEnrollment }) {
  const img  = e.image_url ? `${BACKEND}/${e.image_url.replace(/^\//, '')}` : null
  const done = e.status === 'completed'
  const pct  = e.progress_percentage

  return (
    <div className="group bg-white rounded-2xl overflow-hidden border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col">
      {/* image */}
      <div className="relative h-44 overflow-hidden shrink-0">
        {img
          ? <img src={img} alt={e.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
          : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-7xl font-black select-none">{e.title[0]}</div>
        }
        <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-black/10 to-transparent" />

        {/* category pill */}
        {e.category_name && (
          <span className="absolute top-3 left-3 text-[10px] font-bold uppercase tracking-wider bg-white/90 backdrop-blur-sm text-gray-700 px-2.5 py-1 rounded-full">
            {e.category_name}
          </span>
        )}

        {/* status pill */}
        <span className={`absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-full ${
          done ? 'bg-emerald-500 text-white' : 'bg-white/90 backdrop-blur-sm text-gray-800'
        }`}>
          {done ? '✓ Completed' : `${pct}%`}
        </span>

        {/* bottom meta */}
        <div className="absolute bottom-3 left-3 right-3 flex items-center gap-3 text-white/70 text-[10px] font-medium">
          {e.duration      && <span>⏱ {e.duration}</span>}
          {e.total_lessons > 0 && <span>· {e.total_lessons} lessons</span>}
          {e.course_level  && <span>· {e.course_level}</span>}
        </div>
      </div>

      {/* content */}
      <div className="p-5 flex flex-col flex-1">
        <h3 className="font-bold text-gray-900 text-sm leading-snug mb-4 line-clamp-2 flex-1">{e.title}</h3>

        {/* progress bar */}
        <div className="mb-4">
          <div className="flex justify-between text-[10px] font-semibold text-gray-400 mb-1.5">
            <span className="uppercase tracking-wider">Progress</span>
            <span className="text-gray-700">{pct}%</span>
          </div>
          <div className="h-[3px] bg-gray-100 rounded-full overflow-hidden">
            <div
              className={`h-full rounded-full transition-all duration-700 ${done ? 'bg-emerald-400' : 'bg-gradient-to-r from-primary-500 to-indigo-400'}`}
              style={{ width: `${pct}%` }}
            />
          </div>
        </div>

        {/* enrolled date */}
        <p className="text-[10px] text-gray-300 mb-4">
          Enrolled {new Date(e.enrollment_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
        </p>

        {/* CTA */}
        <Link
          to={`/learn/${e.course_id}`}
          className={`block text-center text-xs font-bold py-3 rounded-xl transition-colors ${
            done
              ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
              : 'bg-gray-900 text-white hover:bg-gray-800'
          }`}
        >
          {done ? 'Review course' : pct > 0 ? 'Continue learning' : 'Start learning'}
        </Link>
      </div>
    </div>
  )
}

function SkeletonCard() {
  return (
    <div className="bg-white rounded-2xl overflow-hidden border border-gray-100 animate-pulse">
      <div className="h-44 bg-gray-100" />
      <div className="p-5 space-y-3">
        <div className="h-4 bg-gray-100 rounded-lg w-3/4" />
        <div className="h-3 bg-gray-50 rounded-lg w-full" />
        <div className="h-8 bg-gray-100 rounded-xl mt-4" />
      </div>
    </div>
  )
}

export default function MyCoursesPage() {
  const { user } = useAuth()

  const [filter,  setFilter]  = useState('all')
  const [search,  setSearch]  = useState('')
  const [query,   setQuery]   = useState('')
  const [data,    setData]    = useState<MyCoursesData | null>(null)
  const [loading, setLoading] = useState(true)

  const load = useCallback(() => {
    if (!user) return
    setLoading(true)
    fetchMyCourses(filter, query)
      .then(setData)
      .catch(() => {})
      .finally(() => setLoading(false))
  }, [user, filter, query])

  useEffect(() => { load() }, [load])

  const counts = data?.counts
  const enrollments: MyCoursesEnrollment[] = data?.enrollments ?? []

  return (
    <>
      {/* header */}
        <div className="px-10 pt-9 pb-0 flex items-end justify-between">
          <div>
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">Student portal</p>
            <h1 className="text-3xl font-black text-gray-900 tracking-tight">
              My courses<span className="text-primary-500">.</span>
            </h1>
          </div>
          <Link
            to="/courses"
            className="flex items-center gap-2 bg-gray-900 text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-gray-800 transition-colors"
          >
            <span className="text-primary-400">+</span> Browse more
          </Link>
        </div>

        {/* filter + search bar */}
        <div className="mx-10 mt-7 flex flex-col sm:flex-row items-start sm:items-center gap-4">
          {/* tabs */}
          <div className="flex bg-white border border-gray-100 rounded-xl p-1 shadow-sm gap-1">
            {FILTERS.map(f => {
              const count = f.key === 'all' ? counts?.total : f.key === 'active' ? counts?.active : counts?.completed
              return (
                <button
                  key={f.key}
                  onClick={() => { setFilter(f.key) }}
                  className={`flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all ${
                    filter === f.key
                      ? 'bg-gray-900 text-white shadow-sm'
                      : 'text-gray-400 hover:text-gray-700'
                  }`}
                >
                  {f.label}
                  {count !== undefined && (
                    <span className={`text-[10px] px-1.5 py-0.5 rounded-full font-black ${
                      filter === f.key ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'
                    }`}>
                      {count}
                    </span>
                  )}
                </button>
              )
            })}
          </div>

          {/* search */}
          <form
            onSubmit={e => { e.preventDefault(); setQuery(search) }}
            className="flex gap-2 flex-1 max-w-xs"
          >
            <input
              value={search}
              onChange={e => { setSearch(e.target.value); if (!e.target.value) setQuery('') }}
              placeholder="Search your courses…"
              className="flex-1 bg-white border border-gray-100 rounded-xl px-4 py-2.5 text-sm text-gray-700 placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-200 shadow-sm"
            />
          </form>
        </div>

        {/* results count */}
        <p className="mx-10 mt-4 text-[10px] font-bold uppercase tracking-[0.15em] text-gray-300">
          {loading ? 'Loading…' : `${enrollments.length} course${enrollments.length !== 1 ? 's' : ''}`}
        </p>

        {/* grid */}
        <div className="mx-10 mt-4 mb-14">
          {loading ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
              {[0,1,2,3].map(i => <SkeletonCard key={i} />)}
            </div>
          ) : enrollments.length === 0 ? (
            <div className="bg-white rounded-3xl p-16 text-center border border-gray-100 mt-4">
              <p className="text-5xl mb-4">🎓</p>
              <h3 className="font-bold text-gray-700 mb-2">
                {filter === 'all' ? 'No courses yet' : `No ${filter === 'active' ? 'in-progress' : 'completed'} courses`}
              </h3>
              <p className="text-gray-400 text-sm mb-6">
                {filter === 'all' ? 'Enroll in a course to get started' : 'Try switching the filter above'}
              </p>
              {filter === 'all' && (
                <Link to="/courses" className="inline-block bg-gray-900 text-white px-6 py-3 rounded-xl text-sm font-semibold hover:bg-gray-800">
                  Browse Courses
                </Link>
              )}
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
              {enrollments.map(e => <EnrollmentCard key={e.course_id} e={e} />)}
            </div>
          )}
        </div>
    </>
  )
}
