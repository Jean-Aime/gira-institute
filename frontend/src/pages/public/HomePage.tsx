import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchHome } from '@/api/public'
import type { HomeData, HomeCourse } from '@/api/public'

const BACKEND = '/gira-institute/backend'

const STATS_STATIC = [
  { value: '87%', label: 'Report career benefits' },
  { value: '85%', label: 'Increased confidence'   },
  { value: '73%', label: 'Positive career impact' },
]

function CourseCard({ course }: { course: HomeCourse }) {
  const img = course.image_url ? `${BACKEND}/${course.image_url.replace(/^\//, '')}` : null
  return (
    <Link
      to={`/courses/${course.id}`}
      className="group bg-white rounded-2xl overflow-hidden border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300"
    >
      <div className="relative h-44 overflow-hidden bg-gray-100">
        {img
          ? <img src={img} alt={course.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
          : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-6xl font-black select-none">{course.title[0]}</div>
        }
        {course.category_name && (
          <span className="absolute top-3 left-3 bg-white/90 backdrop-blur-sm text-gray-800 text-[10px] font-bold px-2.5 py-1 rounded-full">
            {course.category_name}
          </span>
        )}
      </div>
      <div className="p-5">
        <h3 className="font-bold text-gray-900 text-sm leading-snug mb-2 line-clamp-2">{course.title}</h3>
        <p className="text-gray-400 text-xs mb-3 line-clamp-2">{course.description}</p>
        <div className="flex items-center justify-between">
          <span className="text-gray-400 text-[10px]">{course.student_count} students</span>
          <span className="font-black text-gray-900 text-sm">RWF {course.price.toLocaleString()}</span>
        </div>
      </div>
    </Link>
  )
}

export default function HomePage() {
  const [data, setData] = useState<HomeData | null>(null)

  useEffect(() => { fetchHome().then(setData).catch(() => {}) }, [])

  const courses    = data?.courses    ?? []
  const categories = data?.categories ?? []
  const services   = data?.services   ?? []
  const stats      = data?.stats

  return (
    <>
      {/* ── Hero ── */}
      <section className="relative bg-gray-950 overflow-hidden">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-primary-900/60 via-indigo-950/40 to-transparent" />
        <div className="absolute bottom-0 left-0 w-96 h-96 bg-gradient-to-tr from-emerald-900/20 to-transparent rounded-tr-full" />
        <div className="relative z-10 max-w-7xl mx-auto px-6 py-24 lg:py-32">
          <div className="grid lg:grid-cols-2 gap-16 items-center">
            <div>
              <div className="inline-flex items-center gap-2 bg-white/8 border border-white/10 rounded-full px-4 py-1.5 mb-6">
                <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" />
                <span className="text-white/60 text-xs font-semibold tracking-wider uppercase">Global Institute of Research &amp; Advisory</span>
              </div>
              <h1 className="text-4xl lg:text-6xl font-black text-white leading-[1.05] tracking-tight mb-6">
                Skills that drive you<br />
                <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-emerald-400">forward.</span>
              </h1>
              <p className="text-white/50 text-lg leading-relaxed mb-8 max-w-lg">
                Technology and the world of work change fast — with us, you're faster. Get the skills to achieve goals and stay competitive.
              </p>
              <div className="flex flex-wrap gap-3">
                <Link to="/courses" className="bg-primary-500 hover:bg-primary-400 text-white font-bold px-7 py-3.5 rounded-xl transition-colors shadow-lg shadow-primary-900/40">
                  Explore Courses
                </Link>
                <Link to="/about" className="bg-white/8 hover:bg-white/15 border border-white/10 text-white font-bold px-7 py-3.5 rounded-xl transition-all">
                  Learn More
                </Link>
              </div>
            </div>

            {/* Stats panel */}
            <div className="grid grid-cols-3 gap-4">
              {[
                [stats?.students ?? '—',     'Students enrolled'],
                [stats?.courses  ?? '—',     'Active courses'   ],
                [stats?.certificates ?? '—', 'Certificates issued'],
              ].map(([val, lbl]) => (
                <div key={String(lbl)} className="bg-white/5 border border-white/8 rounded-2xl p-5 text-center">
                  <p className="text-white text-3xl font-black mb-1">{val}</p>
                  <p className="text-white/30 text-[10px] uppercase tracking-wider">{lbl}</p>
                </div>
              ))}
              <div className="col-span-3 bg-white/5 border border-white/8 rounded-2xl p-5">
                <p className="text-white/30 text-[10px] uppercase tracking-wider mb-3">Transform your life</p>
                <div className="grid grid-cols-3 gap-4">
                  {STATS_STATIC.map(s => (
                    <div key={s.label} className="text-center">
                      <p className="text-emerald-400 text-2xl font-black">{s.value}</p>
                      <p className="text-white/30 text-[10px] mt-1">{s.label}</p>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ── Banners ── */}
      {data?.banners && data.banners.length > 0 && (
        <section className="bg-white py-6 overflow-hidden">
          <div className="relative">
            <div className="flex gap-4 animate-[scroll_30s_linear_infinite] w-max px-6">
              {[...data.banners, ...data.banners, ...data.banners].map((b, i) => {
                const img = b.image_path ? (b.image_path.startsWith('http') ? b.image_path : `${BACKEND}/${b.image_path.replace(/^\//, '')}`) : null
                const inner = img
                  ? <img src={img} alt={b.title} className="h-20 w-auto object-contain rounded-xl" />
                  : <div className="h-20 px-6 bg-gray-50 rounded-xl flex flex-col items-center justify-center border border-gray-100"><p className="font-bold text-gray-700 text-sm">{b.title}</p>{b.subtitle && <p className="text-gray-400 text-xs">{b.subtitle}</p>}</div>
                return b.link_url
                  ? <a key={i} href={b.link_url} target="_blank" rel="noreferrer" className="shrink-0 hover:opacity-80 transition-opacity">{inner}</a>
                  : <div key={i} className="shrink-0">{inner}</div>
              })}
            </div>
          </div>
        </section>
      )}

      {/* ── Categories ── */}
      {categories.length > 0 && (
        <section className="bg-[#f5f4f0] py-16">
          <div className="max-w-7xl mx-auto px-6">
            <div className="flex items-end justify-between mb-8">
              <div>
                <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">Browse by topic</p>
                <h2 className="text-2xl font-black text-gray-900">Course Categories</h2>
              </div>
              <Link to="/courses" className="text-[10px] font-bold text-primary-600 hover:text-primary-700 uppercase tracking-[0.15em]">View all →</Link>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
              {categories.slice(0, 8).map(cat => (
                <Link
                  key={cat.id}
                  to={`/courses?category=${cat.id}`}
                  className="group bg-white rounded-2xl p-5 border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200"
                >
                  <div className="w-10 h-10 rounded-xl bg-gray-900 text-white flex items-center justify-center font-black text-sm mb-3 group-hover:bg-primary-500 transition-colors">
                    {cat.name.slice(0, 2).toUpperCase()}
                  </div>
                  <h3 className="font-bold text-gray-900 text-sm mb-1 line-clamp-1">{cat.name}</h3>
                  <p className="text-gray-400 text-[10px]">{cat.course_count} courses</p>
                </Link>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ── Featured Courses ── */}
      <section className="bg-white py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="flex items-end justify-between mb-8">
            <div>
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">What's popular</p>
              <h2 className="text-2xl font-black text-gray-900">Featured Courses</h2>
            </div>
            <Link to="/courses" className="text-[10px] font-bold text-primary-600 hover:text-primary-700 uppercase tracking-[0.15em]">All courses →</Link>
          </div>

          {courses.length === 0 ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
              {[0,1,2,3].map(i => (
                <div key={i} className="bg-gray-50 rounded-2xl overflow-hidden animate-pulse">
                  <div className="h-44 bg-gray-100" />
                  <div className="p-5 space-y-2">
                    <div className="h-4 bg-gray-100 rounded w-3/4" />
                    <div className="h-3 bg-gray-100 rounded w-full" />
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
              {courses.slice(0, 8).map(c => <CourseCard key={c.id} course={c} />)}
            </div>
          )}

          <div className="text-center mt-10">
            <Link to="/courses" className="inline-flex items-center gap-2 bg-gray-900 hover:bg-gray-800 text-white font-bold px-8 py-3.5 rounded-xl transition-colors">
              Explore All Courses →
            </Link>
          </div>
        </div>
      </section>

      {/* ── Become an instructor ── */}
      <section className="bg-[#f5f4f0] py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="bg-gray-900 rounded-3xl overflow-hidden relative">
            <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-primary-800/40 to-transparent" />
            <div className="relative z-10 grid lg:grid-cols-2 gap-0 items-center">
              <div className="p-10 lg:p-14">
                <p className="text-white/30 text-[10px] uppercase tracking-[0.2em] mb-3">For educators</p>
                <h2 className="text-3xl font-black text-white mb-4">Become an instructor</h2>
                <p className="text-white/50 leading-relaxed mb-7">
                  Instructors from around the world teach thousands of learners on GIRA. We provide the tools and skills to teach what you love.
                </p>
                <Link to="/contact" className="inline-flex items-center gap-2 bg-white text-gray-900 font-bold px-6 py-3 rounded-xl hover:bg-gray-100 transition-colors">
                  Start teaching today →
                </Link>
              </div>
              <div className="hidden lg:block h-72 overflow-hidden">
                <img
                  src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=800&q=80"
                  alt="Instructor"
                  className="w-full h-full object-cover"
                />
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ── Professional Services ── */}
      {services.length > 0 && (
        <section className="bg-white py-16">
          <div className="max-w-7xl mx-auto px-6">
            <div className="text-center mb-10">
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">Expert solutions</p>
              <h2 className="text-2xl font-black text-gray-900 mb-3">Professional Services</h2>
              <p className="text-gray-400 text-sm max-w-xl mx-auto">Comprehensive solutions for academic, research, and professional development needs</p>
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {services.map(svc => (
                <Link
                  key={svc.id}
                  to="/services"
                  className="group bg-[#f5f4f0] rounded-2xl p-6 hover:bg-gray-900 transition-all duration-300 border border-transparent hover:border-white/5"
                >
                  <div className="w-12 h-12 rounded-xl bg-gray-900 group-hover:bg-white/10 text-white flex items-center justify-center font-black text-sm mb-4 transition-colors">
                    {svc.name.slice(0, 2).toUpperCase()}
                  </div>
                  <h3 className="font-bold text-gray-900 group-hover:text-white text-sm mb-2 transition-colors">{svc.name}</h3>
                  <p className="text-gray-400 group-hover:text-white/40 text-xs leading-relaxed mb-3 line-clamp-2 transition-colors">
                    {svc.description ?? 'Professional services in this category'}
                  </p>
                  <p className="text-[10px] font-bold text-primary-500 group-hover:text-primary-400 uppercase tracking-wider transition-colors">
                    {svc.service_count} services →
                  </p>
                </Link>
              ))}
            </div>
            <div className="text-center mt-10">
              <Link to="/services" className="inline-flex items-center gap-2 bg-gray-900 hover:bg-gray-800 text-white font-bold px-8 py-3.5 rounded-xl transition-colors">
                View All Services →
              </Link>
            </div>
          </div>
        </section>
      )}

      {/* ── GIRA Business ── */}
      <section className="bg-[#f5f4f0] py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="grid lg:grid-cols-2 gap-12 items-center">
            <div>
              <span className="inline-block bg-gray-900 text-white text-[10px] font-bold uppercase tracking-[0.2em] px-3 py-1.5 rounded-full mb-4">GIRA Business</span>
              <h2 className="text-3xl font-black text-gray-900 mb-4">Upskill your team with GIRA Business</h2>
              <ul className="space-y-3 mb-7">
                {[
                  'Unlimited access to top GIRA courses, anytime, anywhere',
                  'International course collection in multiple languages',
                  'Top certifications in research, tech and business',
                ].map(item => (
                  <li key={item} className="flex items-start gap-3 text-sm text-gray-600">
                    <span className="text-emerald-500 font-bold mt-0.5 shrink-0">✓</span>
                    {item}
                  </li>
                ))}
              </ul>
              <div className="flex gap-3">
                <Link to="/contact" className="bg-gray-900 hover:bg-gray-800 text-white font-bold px-6 py-3 rounded-xl transition-colors">Get GIRA Business</Link>
                <Link to="/about"   className="bg-white border border-gray-200 hover:border-gray-400 text-gray-700 font-bold px-6 py-3 rounded-xl transition-colors">Learn more</Link>
              </div>
            </div>
            <div className="rounded-3xl overflow-hidden h-72">
              <img
                src="https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=800&q=80"
                alt="GIRA Business"
                className="w-full h-full object-cover"
              />
            </div>
          </div>
        </div>
      </section>
    </>
  )
}
