import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchHome } from '@/api/public'
import type { HomeData, HomeCourse } from '@/api/public'

const BACKEND = '/gira-institute/backend'

function CourseCard({ course }: { course: HomeCourse }) {
  const img = course.image_url ? `${BACKEND}/${course.image_url.replace(/^\//, '')}` : null
  return (
    <Link to={`/courses/${course.id}`} className="group flex flex-col bg-white rounded-3xl overflow-hidden border border-gray-100 hover:shadow-2xl hover:-translate-y-1.5 transition-all duration-300">
      <div className="relative h-48 overflow-hidden bg-gray-100 shrink-0">
        {img
          ? <img src={img} alt={course.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" />
          : <div className="w-full h-full bg-gradient-to-br from-gray-900 via-primary-950 to-indigo-900 flex items-center justify-center text-white/10 text-7xl font-black select-none">{course.title[0]}</div>
        }
        <div className="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent" />
        {course.category_name && (
          <span className="absolute bottom-3 left-3 bg-white/95 backdrop-blur-sm text-gray-800 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider">
            {course.category_name}
          </span>
        )}
      </div>
      <div className="p-5 flex flex-col flex-1">
        <h3 className="font-black text-gray-900 text-sm leading-snug mb-2 line-clamp-2 flex-1">{course.title}</h3>
        <div className="flex items-center justify-between mt-3 pt-3 border-t border-gray-50">
          <span className="text-gray-300 text-[10px] font-medium">{course.student_count} students</span>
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
    <div className="bg-[#f5f4f0]">

      {/* ── HERO ─────────────────────────────────────────────── */}
      <section className="relative min-h-screen bg-gray-950 flex flex-col overflow-hidden">
        {/* background texture */}
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_80%_80%_at_-10%_50%,_rgba(99,102,241,0.15),_transparent)]" />
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_60%_60%_at_110%_20%,_rgba(16,185,129,0.10),_transparent)]" />
        <div className="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-white/10 to-transparent" />

        {/* floating label */}
        <div className="relative z-10 max-w-7xl mx-auto px-6 pt-32 pb-0 flex-1 flex flex-col justify-center">
          <div className="grid lg:grid-cols-[1fr_420px] gap-16 items-center">
            <div>
              <div className="inline-flex items-center gap-2.5 bg-white/6 border border-white/10 rounded-full px-4 py-2 mb-8">
                <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shrink-0" />
                <span className="text-white/50 text-[11px] font-semibold tracking-[0.12em] uppercase">Global Institute of Research &amp; Advisory</span>
              </div>

              <h1 className="text-[clamp(3rem,8vw,6rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
                Skills that<br />
                <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 via-indigo-400 to-emerald-400">
                  drive you
                </span><br />
                forward.
              </h1>

              <p className="text-white/45 text-lg leading-relaxed mb-10 max-w-lg">
                Technology and the world of work change fast — with GIRA, you're faster. Expert-led courses, research, and advisory services.
              </p>

              <div className="flex flex-wrap gap-3">
                <Link to="/courses" className="bg-white text-gray-900 font-black px-8 py-4 rounded-2xl hover:bg-gray-100 transition-colors shadow-xl shadow-black/20 text-sm">
                  Explore Courses →
                </Link>
                <Link to="/services" className="bg-white/8 hover:bg-white/14 border border-white/12 text-white font-bold px-8 py-4 rounded-2xl transition-all text-sm">
                  Our Services
                </Link>
              </div>
            </div>

            {/* stats panel */}
            <div className="space-y-3">
              {[
                { val: stats?.students ?? '—',     lbl: 'Students enrolled',    color: 'from-primary-500/20 to-indigo-500/10'  },
                { val: stats?.courses  ?? '—',     lbl: 'Active courses',       color: 'from-emerald-500/20 to-teal-500/10'    },
                { val: stats?.certificates ?? '—', lbl: 'Certificates issued',  color: 'from-amber-500/20 to-orange-500/10'    },
              ].map(({ val, lbl, color }) => (
                <div key={lbl} className={`bg-gradient-to-r ${color} border border-white/8 rounded-2xl px-6 py-5 flex items-center justify-between`}>
                  <span className="text-white/40 text-sm font-medium">{lbl}</span>
                  <span className="text-white text-3xl font-black">{val}</span>
                </div>
              ))}
              <div className="bg-white/5 border border-white/8 rounded-2xl p-5 grid grid-cols-3 gap-4 mt-1">
                {[['87%','Career benefits'],['85%','Confidence boost'],['73%','Career impact']].map(([v,l]) => (
                  <div key={l} className="text-center">
                    <p className="text-emerald-400 text-xl font-black">{v}</p>
                    <p className="text-white/25 text-[10px] mt-1 leading-tight">{l}</p>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>

        {/* bottom fade */}
        <div className="absolute bottom-0 left-0 right-0 h-32 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* ── BANNERS ──────────────────────────────────────────── */}
      {data?.banners && data.banners.length > 0 && (
        <section className="bg-white border-y border-gray-100 py-5 overflow-hidden">
          <div className="flex gap-6 animate-[scroll_30s_linear_infinite] w-max px-6">
            {[...data.banners, ...data.banners, ...data.banners].map((b, i) => {
              const img = b.image_path ? (b.image_path.startsWith('http') ? b.image_path : `${BACKEND}/${b.image_path.replace(/^\//, '')}`) : null
              const inner = img
                ? <img src={img} alt={b.title} className="h-16 w-auto object-contain rounded-xl" />
                : <div className="h-16 px-6 bg-gray-50 rounded-xl flex flex-col items-center justify-center border border-gray-100"><p className="font-bold text-gray-700 text-sm">{b.title}</p></div>
              return b.link_url
                ? <a key={i} href={b.link_url} target="_blank" rel="noreferrer" className="shrink-0 hover:opacity-70 transition-opacity">{inner}</a>
                : <div key={i} className="shrink-0">{inner}</div>
            })}
          </div>
        </section>
      )}

      {/* ── CATEGORIES ───────────────────────────────────────── */}
      {categories.length > 0 && (
        <section className="py-24 px-6">
          <div className="max-w-7xl mx-auto">
            <div className="flex items-end justify-between mb-12">
              <div>
                <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">Browse by topic</p>
                <h2 className="text-4xl font-black text-gray-900 leading-tight">Course<br />Categories</h2>
              </div>
              <Link to="/courses" className="text-[11px] font-black text-gray-400 hover:text-gray-900 uppercase tracking-[0.15em] transition-colors">View all →</Link>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
              {categories.slice(0, 8).map((cat, i) => (
                <Link key={cat.id} to={`/courses?category=${cat.id}`}
                  className="group relative bg-white rounded-3xl p-6 border border-gray-100 hover:border-gray-900 hover:shadow-xl transition-all duration-300 overflow-hidden"
                >
                  <div className={`absolute -top-6 -right-6 w-20 h-20 rounded-full opacity-5 group-hover:opacity-10 transition-opacity ${
                    ['bg-primary-500','bg-emerald-500','bg-amber-500','bg-indigo-500','bg-teal-500','bg-rose-500','bg-violet-500','bg-cyan-500'][i % 8]
                  }`} />
                  <div className="w-10 h-10 rounded-2xl bg-gray-900 group-hover:bg-primary-500 text-white flex items-center justify-center font-black text-xs mb-4 transition-colors">
                    {cat.name.slice(0, 2).toUpperCase()}
                  </div>
                  <h3 className="font-black text-gray-900 text-sm mb-1 line-clamp-1">{cat.name}</h3>
                  <p className="text-gray-300 text-[10px] font-medium">{cat.course_count} courses</p>
                </Link>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ── FEATURED COURSES ─────────────────────────────────── */}
      <section className="py-24 px-6 bg-white">
        <div className="max-w-7xl mx-auto">
          <div className="flex items-end justify-between mb-12">
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">What's popular</p>
              <h2 className="text-4xl font-black text-gray-900 leading-tight">Featured<br />Courses</h2>
            </div>
            <Link to="/courses" className="text-[11px] font-black text-gray-400 hover:text-gray-900 uppercase tracking-[0.15em] transition-colors">All courses →</Link>
          </div>

          {courses.length === 0 ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
              {[0,1,2,3].map(i => (
                <div key={i} className="bg-gray-50 rounded-3xl overflow-hidden animate-pulse">
                  <div className="h-48 bg-gray-100" />
                  <div className="p-5 space-y-2"><div className="h-4 bg-gray-100 rounded w-3/4" /><div className="h-3 bg-gray-100 rounded w-full" /></div>
                </div>
              ))}
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
              {courses.slice(0, 8).map(c => <CourseCard key={c.id} course={c} />)}
            </div>
          )}

          <div className="text-center mt-12">
            <Link to="/courses" className="inline-flex items-center gap-3 bg-gray-900 hover:bg-gray-800 text-white font-black px-10 py-4 rounded-2xl transition-colors text-sm shadow-xl shadow-gray-900/20">
              Explore All Courses →
            </Link>
          </div>
        </div>
      </section>

      {/* ── INSTRUCTOR CTA ───────────────────────────────────── */}
      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="relative bg-gray-950 rounded-[2.5rem] overflow-hidden">
            <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(99,102,241,0.3),_transparent_60%)]" />
            <div className="absolute bottom-0 left-0 w-80 h-80 bg-gradient-to-tr from-emerald-500/10 to-transparent rounded-tr-full" />
            <div className="relative z-10 grid lg:grid-cols-[1fr_400px] gap-0 items-stretch">
              <div className="p-12 lg:p-16 flex flex-col justify-center">
                <p className="text-white/25 text-[10px] font-black uppercase tracking-[0.2em] mb-4">For educators</p>
                <h2 className="text-4xl lg:text-5xl font-black text-white leading-tight mb-5">
                  Become an<br />instructor
                </h2>
                <p className="text-white/45 leading-relaxed mb-8 max-w-md">
                  Instructors from around the world teach thousands of learners on GIRA. We provide the tools and skills to teach what you love.
                </p>
                <Link to="/contact" className="inline-flex items-center gap-2 bg-white text-gray-900 font-black px-7 py-3.5 rounded-2xl hover:bg-gray-100 transition-colors w-fit text-sm">
                  Start teaching today →
                </Link>
              </div>
              <div className="hidden lg:block overflow-hidden">
                <img
                  src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=800&q=80"
                  alt="Instructor"
                  className="w-full h-full object-cover opacity-60"
                />
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ── SERVICES ─────────────────────────────────────────── */}
      {services.length > 0 && (
        <section className="py-24 px-6 bg-white">
          <div className="max-w-7xl mx-auto">
            <div className="grid lg:grid-cols-[300px_1fr] gap-16 items-start">
              <div className="lg:sticky lg:top-24">
                <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-3">Expert solutions</p>
                <h2 className="text-4xl font-black text-gray-900 leading-tight mb-5">Professional<br />Services</h2>
                <p className="text-gray-400 text-sm leading-relaxed mb-7">Comprehensive solutions for academic, research, and professional development needs.</p>
                <Link to="/services" className="inline-flex items-center gap-2 bg-gray-900 hover:bg-gray-800 text-white font-black px-6 py-3 rounded-2xl transition-colors text-sm">
                  View All Services →
                </Link>
              </div>
              <div className="grid sm:grid-cols-2 gap-4">
                {services.map((svc, i) => (
                  <Link key={svc.id} to="/services"
                    className="group relative bg-[#f5f4f0] hover:bg-gray-900 rounded-3xl p-7 transition-all duration-300 overflow-hidden border border-transparent hover:border-white/5"
                  >
                    <div className={`absolute top-0 right-0 w-32 h-32 rounded-bl-full opacity-0 group-hover:opacity-10 transition-opacity ${
                      ['bg-primary-400','bg-emerald-400','bg-amber-400','bg-indigo-400','bg-teal-400','bg-rose-400'][i % 6]
                    }`} />
                    <div className="w-11 h-11 rounded-2xl bg-gray-900 group-hover:bg-white/10 text-white flex items-center justify-center font-black text-xs mb-5 transition-colors">
                      {svc.name.slice(0, 2).toUpperCase()}
                    </div>
                    <h3 className="font-black text-gray-900 group-hover:text-white text-sm mb-2 transition-colors">{svc.name}</h3>
                    <p className="text-gray-400 group-hover:text-white/40 text-xs leading-relaxed mb-4 line-clamp-2 transition-colors">
                      {svc.description ?? 'Professional services in this category'}
                    </p>
                    <p className="text-[10px] font-black text-primary-500 group-hover:text-primary-400 uppercase tracking-wider transition-colors">
                      {svc.service_count} services →
                    </p>
                  </Link>
                ))}
              </div>
            </div>
          </div>
        </section>
      )}

      {/* ── GIRA BUSINESS ────────────────────────────────────── */}
      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-2 gap-12 items-center">
            <div>
              <span className="inline-block bg-gray-900 text-white text-[10px] font-black uppercase tracking-[0.2em] px-4 py-2 rounded-full mb-6">GIRA Business</span>
              <h2 className="text-4xl font-black text-gray-900 leading-tight mb-5">
                Upskill your team<br />with GIRA Business
              </h2>
              <ul className="space-y-3 mb-8">
                {[
                  'Unlimited access to top GIRA courses, anytime, anywhere',
                  'International course collection in multiple languages',
                  'Top certifications in research, tech and business',
                ].map(item => (
                  <li key={item} className="flex items-start gap-3 text-sm text-gray-600">
                    <span className="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-black shrink-0 mt-0.5">✓</span>
                    {item}
                  </li>
                ))}
              </ul>
              <div className="flex gap-3">
                <Link to="/contact" className="bg-gray-900 hover:bg-gray-800 text-white font-black px-7 py-3.5 rounded-2xl transition-colors text-sm">Get GIRA Business</Link>
                <Link to="/about"   className="bg-white border border-gray-200 hover:border-gray-400 text-gray-700 font-bold px-7 py-3.5 rounded-2xl transition-colors text-sm">Learn more</Link>
              </div>
            </div>
            <div className="relative">
              <div className="rounded-[2rem] overflow-hidden h-80 shadow-2xl shadow-gray-900/15">
                <img
                  src="https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=800&q=80"
                  alt="GIRA Business"
                  className="w-full h-full object-cover"
                />
              </div>
              {/* floating badge */}
              <div className="absolute -bottom-4 -left-4 bg-white rounded-2xl shadow-xl p-4 border border-gray-100">
                <p className="text-2xl font-black text-gray-900">{stats?.students ?? '—'}</p>
                <p className="text-[10px] text-gray-400 font-medium">learners worldwide</p>
              </div>
            </div>
          </div>
        </div>
      </section>

    </div>
  )
}
