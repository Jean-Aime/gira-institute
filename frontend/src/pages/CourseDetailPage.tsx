import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { useParams, useNavigate, Link } from 'react-router-dom'
import { fetchCourseDetail } from '@/api/courses'
import { useAuth } from '@/contexts/AuthContext'
import { captureEvent } from '@/utils/analytics'
import type { Course, Chapter } from '@/types/Course'

const BACKEND = BACKEND_ROOT

/* ── tiny helpers ─────────────────────────────────────────── */
function Badge({ children, variant = 'blue' }: { children: React.ReactNode; variant?: 'blue' | 'gold' | 'green' | 'gray' }) {
  const cls = {
    blue:  'bg-primary-50  text-primary-700 border-primary-200',
    gold:  'bg-amber-50    text-amber-700   border-amber-200',
    green: 'bg-emerald-50  text-emerald-700 border-emerald-200',
    gray:  'bg-gray-50     text-gray-600    border-gray-200',
  }[variant]
  return (
    <span className={`inline-flex items-center gap-1 text-xs font-semibold px-3 py-1 rounded-full border ${cls}`}>
      {children}
    </span>
  )
}

function Stat({ icon, value, label }: { icon: string; value: string | number; label: string }) {
  return (
    <div className="flex flex-col items-center gap-1 px-6 py-4 border-r border-white/10 last:border-0">
      <span className="text-2xl">{icon}</span>
      <span className="text-white font-bold text-lg leading-none">{value}</span>
      <span className="text-white/60 text-xs uppercase tracking-widest">{label}</span>
    </div>
  )
}

function ChapterRow({ ch, index }: { ch: Chapter; index: number }) {
  const [open, setOpen] = useState(index === 0)
  return (
    <div className="border border-gray-100 rounded-2xl overflow-hidden transition-all">
      <button
        onClick={() => setOpen(o => !o)}
        className="w-full flex items-center gap-4 px-6 py-4 bg-white hover:bg-gray-50 transition-colors text-left"
      >
        <span className="w-8 h-8 rounded-full bg-gradient-to-br from-primary-600 to-emerald-500 text-white text-xs font-bold flex items-center justify-center shrink-0">
          {ch.chapter_number}
        </span>
        <span className="flex-1 font-semibold text-gray-800 text-sm">{ch.title}</span>
        <span className="text-xs text-gray-400 mr-4">{ch.lesson_count} lessons</span>
        <span className={`text-gray-400 transition-transform duration-300 ${open ? 'rotate-180' : ''}`}>▾</span>
      </button>
      {open && ch.description && (
        <div className="px-6 py-4 bg-gray-50 border-t border-gray-100 text-sm text-gray-600 leading-relaxed">
          {ch.description}
        </div>
      )}
    </div>
  )
}

/* ── skeleton ─────────────────────────────────────────────── */
function Skeleton() {
  return (
    <div className="min-h-screen bg-[#f5f4f0] animate-pulse">
      <div className="h-[520px] bg-gray-200" />
      <div className="max-w-7xl mx-auto px-6 py-16 grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-12">
        <div className="space-y-4">
          <div className="h-6 bg-gray-200 rounded w-1/4" />
          <div className="h-10 bg-gray-200 rounded w-3/4" />
          <div className="h-4 bg-gray-200 rounded w-full" />
          <div className="h-4 bg-gray-200 rounded w-5/6" />
        </div>
        <div className="h-96 bg-gray-200 rounded-3xl" />
      </div>
    </div>
  )
}

/* ── main page ────────────────────────────────────────────── */
export default function CourseDetailPage() {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const { user } = useAuth()

  const [course,     setCourse]     = useState<Course | null>(null)
  const [chapters,   setChapters]   = useState<Chapter[]>([])
  const [enrollStatus, setEnrollStatus] = useState<'pending' | 'active' | 'completed' | null>(null)
  const [loading,    setLoading]    = useState(true)
  const [error,      setError]      = useState('')
  const [imgLoaded,  setImgLoaded]  = useState(false)

  useEffect(() => {
    if (!id) return
    fetchCourseDetail(Number(id))
      .then(d => {
        setCourse(d.course)
        setChapters(d.chapters)
        setEnrollStatus(d.enrollment_status)
        // Top of the learning funnel: which course was opened, and whether
        // the visitor already owns it.
        captureEvent('course_viewed', {
          course_id: d.course.id,
          course_title: d.course.title,
          level: d.course.course_level,
          price: d.course.price,
          enrolled: d.is_enrolled,
        })
      })
      .catch(() => setError('Course not found.'))
      .finally(() => setLoading(false))
  }, [id])

  if (loading) return <Skeleton />
  if (error || !course) return (
    <div className="min-h-screen flex flex-col items-center justify-center gap-4 bg-[#f5f4f0]">
      <p className="text-gray-500 text-lg">{error || 'Course not found.'}</p>
      <button onClick={() => navigate('/courses')} className="text-primary-600 font-semibold hover:underline">← Back to courses</button>
    </div>
  )

  const imageUrl = course.image_url ? `${BACKEND}/${course.image_url.replace(/^\//, '')}` : null
  const totalLessons = chapters.reduce((s, c) => s + c.lesson_count, 0)
  const levelMap: Record<string, string> = { beginner: '🌱 Beginner', intermediate: '🔥 Intermediate', advanced: '🚀 Advanced' }

  return (
    <div className="min-h-screen bg-[#f5f4f0] font-sans">

      {/* ── NAV ───────────────────────────────────────────── */}
      <nav className="fixed top-0 inset-x-0 z-50 bg-gray-950/95 backdrop-blur-md border-b border-white/5">
        <div className="max-w-7xl mx-auto px-6 h-14 flex items-center justify-between gap-4">
          <div className="flex items-center gap-3 shrink-0">
            <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-xs shadow-lg shadow-primary-900/50">G</div>
            <span className="text-white font-bold tracking-wide text-sm">GIRA</span>
          </div>
          <div className="flex items-center gap-4 shrink-0">
            <Link to="/courses" className="text-white/50 hover:text-white text-sm font-medium transition-colors">← All courses</Link>
            {user ? (
              <Link to="/dashboard" className="text-white/50 hover:text-white text-sm font-medium transition-colors hidden sm:block">Dashboard</Link>
            ) : (
              <Link to="/login" className="bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-4 py-1.5 rounded-lg transition-colors">Sign in</Link>
            )}
          </div>
        </div>
      </nav>

      {/* ── HERO ──────────────────────────────────────────── */}
      <div className="relative h-[560px] overflow-hidden pt-14">
        {/* background layer */}
        {imageUrl ? (
          <>
            <img
              src={imageUrl}
              alt=""
              onLoad={() => setImgLoaded(true)}
              className={`absolute inset-0 w-full h-full object-cover scale-105 transition-transform duration-[8000ms] ${imgLoaded ? 'scale-100' : ''}`}
            />
            <div className="absolute inset-0 bg-gradient-to-r from-gray-950/90 via-gray-900/70 to-gray-900/30" />
            <div className="absolute inset-0 bg-gradient-to-t from-gray-950/80 via-transparent to-transparent" />
          </>
        ) : (
          <div className="absolute inset-0 bg-gradient-to-br from-primary-900 via-indigo-900 to-gray-900" />
        )}

        {/* nav breadcrumb */}
        <div className="relative z-10 max-w-7xl mx-auto px-6 pt-6">
          <nav className="flex items-center gap-2 text-sm text-white/50">
            <Link to="/courses" className="hover:text-white transition-colors">Courses</Link>
            <span>/</span>
            {course.category_name && <span className="hover:text-white transition-colors cursor-default">{course.category_name}</span>}
            {course.category_name && <span>/</span>}
            <span className="text-white/80 line-clamp-1 max-w-xs">{course.title}</span>
          </nav>
        </div>

        {/* hero content */}
        <div className="relative z-10 max-w-7xl mx-auto px-6 h-full flex flex-col justify-end pb-16">
          <div className="max-w-2xl">
            <div className="flex flex-wrap gap-2 mb-5">
              {course.category_name && <Badge variant="gold">✦ {course.category_name}</Badge>}
              {course.course_level  && <Badge variant="blue">{levelMap[course.course_level] ?? course.course_level}</Badge>}
              {course.delivery_mode && <Badge variant="green">📡 {course.delivery_mode}</Badge>}
            </div>

            <h1 className="text-4xl lg:text-5xl font-black text-white leading-[1.1] tracking-tight mb-5">
              {course.title}
            </h1>

            <p className="text-white/70 text-lg leading-relaxed line-clamp-2 mb-8">
              {course.description}
            </p>

            {/* stat strip */}
            <div className="inline-flex bg-white/10 backdrop-blur-md border border-white/10 rounded-2xl overflow-hidden">
              <Stat icon="👥" value={course.student_count.toLocaleString()} label="Students" />
              <Stat icon="📚" value={chapters.length} label="Chapters" />
              <Stat icon="📝" value={totalLessons} label="Lessons" />
              {course.duration && <Stat icon="⏱️" value={course.duration} label="Duration" />}
            </div>
          </div>
        </div>
      </div>

      {/* ── BODY ──────────────────────────────────────────── */}
      <div className="max-w-7xl mx-auto px-6 py-16 grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-14 items-start">

        {/* LEFT COLUMN */}
        <div className="space-y-14">

          {/* About */}
          {course.detailed_description && (
            <section>
              <SectionLabel>About this course</SectionLabel>
              <p className="text-gray-600 leading-[1.9] text-[1.05rem] whitespace-pre-line">
                {course.detailed_description}
              </p>
            </section>
          )}

          {/* What you'll learn */}
          {course.learning_objectives && course.learning_objectives.length > 0 && (
            <section>
              <SectionLabel>What you'll learn</SectionLabel>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {course.learning_objectives.map((obj, i) => (
                  <div key={i} className="flex items-start gap-3 bg-white border border-gray-100 rounded-2xl px-5 py-4 shadow-sm">
                    <span className="mt-0.5 w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                    <span className="text-gray-700 text-sm leading-relaxed">{obj}</span>
                  </div>
                ))}
              </div>
            </section>
          )}

          {/* Prerequisites */}
          {course.prerequisites && (
            <section>
              <SectionLabel>Prerequisites</SectionLabel>
              <div className="bg-amber-50 border border-amber-100 rounded-2xl px-6 py-5">
                <p className="text-amber-800 text-sm leading-relaxed whitespace-pre-line">{course.prerequisites}</p>
              </div>
            </section>
          )}

          {/* Target audience */}
          {course.target_audience && (
            <section>
              <SectionLabel>Who this is for</SectionLabel>
              <p className="text-gray-600 leading-relaxed text-sm whitespace-pre-line">{course.target_audience}</p>
            </section>
          )}

          {/* Curriculum */}
          {chapters.length > 0 && (
            <section>
              <div className="flex items-center justify-between mb-6">
                <SectionLabel>Curriculum</SectionLabel>
                <span className="text-sm text-gray-400">{chapters.length} chapters · {totalLessons} lessons</span>
              </div>
              <div className="space-y-3">
                {chapters.map((ch, i) => <ChapterRow key={ch.id} ch={ch} index={i} />)}
              </div>
            </section>
          )}
        </div>

        {/* RIGHT COLUMN — sticky glass card */}
        <div className="lg:sticky lg:top-8">
          <div className="relative bg-white rounded-3xl shadow-2xl shadow-gray-200/80 overflow-hidden border border-gray-100">

            {/* card image strip */}
            {imageUrl && (
              <div className="h-48 overflow-hidden">
                <img src={imageUrl} alt={course.title} className="w-full h-full object-cover" />
                <div className="absolute inset-0 h-48 bg-gradient-to-b from-transparent to-white/20" />
              </div>
            )}

            <div className="p-8">
              {/* price */}
              <div className="flex items-end gap-2 mb-6">
                <span className="text-4xl font-extrabold text-gray-900 tracking-tight">
                  RWF {course.price.toLocaleString()}
                </span>
              </div>

              {/* CTA */}
              {(enrollStatus === 'active' || enrollStatus === 'completed') ? (
                <Link
                  to={`/learn/${course.id}`}
                  className="block w-full text-center bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-4 rounded-2xl transition-all shadow-lg shadow-emerald-200 hover:shadow-emerald-300 hover:-translate-y-0.5 text-base"
                >
                  ▶️ Continue Learning
                </Link>
              ) : enrollStatus === 'pending' ? (
                <div className="space-y-3">
                  <div className="w-full text-center bg-orange-50 border-2 border-orange-200 text-orange-700 font-bold py-4 rounded-2xl text-sm">
                    ⏳ Awaiting payment confirmation
                  </div>
                  <Link
                    to="/orders"
                    className="block w-full text-center bg-white border border-gray-200 hover:border-gray-400 text-gray-600 font-semibold py-3 rounded-2xl text-sm transition-all"
                  >
                    View order status →
                  </Link>
                </div>
              ) : user ? (
                <Link
                  to={`/checkout/${course.id}`}
                  className="block w-full text-center bg-gradient-to-r from-primary-600 to-indigo-600 hover:from-primary-700 hover:to-indigo-700 text-white font-bold py-4 rounded-2xl transition-all shadow-lg shadow-primary-200 hover:shadow-primary-300 hover:-translate-y-0.5 text-base"
                >
                  Enroll Now
                </Link>
              ) : (
                <Link
                  to="/login"
                  className="block w-full text-center bg-gradient-to-r from-primary-600 to-indigo-600 hover:from-primary-700 hover:to-indigo-700 text-white font-bold py-4 rounded-2xl transition-all shadow-lg shadow-primary-200 hover:shadow-primary-300 hover:-translate-y-0.5 text-base"
                >
                  Login to Enroll
                </Link>
              )}

              <p className="text-center text-xs text-gray-400 mt-3">30-day money-back guarantee</p>

              {/* details list */}
              <div className="mt-8 space-y-0 divide-y divide-gray-50">
                {([
                  course.duration      ? ['⏱️', 'Duration',  course.duration]  : null,
                  course.course_level  ? ['📊', 'Level',     levelMap[course.course_level] ?? course.course_level] : null,
                  course.delivery_mode ? ['📡', 'Delivery',  course.delivery_mode] : null,
                  course.max_students  ? ['👥', 'Max seats', course.max_students] : null,
                  chapters.length      ? ['📚', 'Chapters',  chapters.length]  : null,
                  totalLessons         ? ['📝', 'Lessons',   totalLessons]     : null,
              ] as ([string,string,string|number]|null)[]).filter((x): x is [string,string,string|number] => x !== null).map(([icon, label, value]) => (
                  <div key={String(label)} className="flex items-center justify-between py-3">
                    <span className="text-gray-500 text-sm flex items-center gap-2">
                      <span>{icon as string}</span>{label as string}
                    </span>
                    <span className="text-gray-800 font-semibold text-sm">{String(value)}</span>
                  </div>
                ))}
              </div>

              {/* share */}
              <div className="mt-8 pt-6 border-t border-gray-100 flex items-center justify-between">
                <span className="text-xs text-gray-400 uppercase tracking-widest">Share</span>
                <div className="flex gap-3">
                  {[
                    ['𝕏', `https://twitter.com/intent/tweet?text=${encodeURIComponent(course.title)}&url=${encodeURIComponent(window.location.href)}`],
                    ['in', `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(window.location.href)}`],
                  ].map(([label, href]) => (
                    <a key={label} href={href} target="_blank" rel="noreferrer"
                      className="w-8 h-8 rounded-full border border-gray-200 flex items-center justify-center text-xs text-gray-500 hover:border-primary-400 hover:text-primary-600 transition-colors">
                      {label}
                    </a>
                  ))}
                </div>
              </div>
            </div>
          </div>

          {/* back link */}
          <Link to="/courses" className="flex items-center gap-2 mt-6 text-sm text-gray-400 hover:text-primary-600 transition-colors">
            ← Back to all courses
          </Link>
        </div>
      </div>
    </div>
  )
}

function SectionLabel({ children }: { children: React.ReactNode }) {
  return (
    <div className="flex items-center gap-3 mb-6">
      <h2 className="text-xl font-bold text-gray-900">{children}</h2>
      <div className="flex-1 h-px bg-gradient-to-r from-gray-200 to-transparent" />
    </div>
  )
}
