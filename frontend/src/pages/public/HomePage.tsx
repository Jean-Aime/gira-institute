import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchHome } from '@/api/public'
import type { HomeData, HomeCourse, HomeCategory, HeroVideo } from '@/api/public'

const BACKEND = BACKEND_ROOT

/* ── Reusable public-page section primitives — shared across the site ───────── */
function Eyebrow({ children }: { children: React.ReactNode }) {
  return (
    <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gold-400 mb-3">
      {children}
    </p>
  )
}

function H2({ children }: { children: React.ReactNode }) {
  return (
    <h2 className="text-3xl md:text-4xl font-black text-ink-900 leading-tight">
      {children}
    </h2>
  )
}

const ACCENTS = [
  'bg-primary-500','bg-gold-400','bg-emerald-500','bg-indigo-500',
  'bg-teal-500','bg-rose-500','bg-violet-500','bg-cyan-500',
]

function CategoryCard({ cat, accent }: { cat: HomeCategory; accent: string }) {
  return (
    <Link to={`/courses?category=${cat.id}`}
      className="group relative bg-white rounded-3xl p-6 border border-gray-100 hover:border-gold-400 hover:shadow-xl transition-all duration-300 overflow-hidden"
    >
      <div className={`absolute -top-6 -right-6 w-20 h-20 rounded-full opacity-20 group-hover:opacity-30 transition-opacity ${accent}`} />
      <div className="w-11 h-11 rounded-2xl bg-ink-900 group-hover:bg-gold-400 text-white flex items-center justify-center font-black text-sm mb-4 transition-colors">
        {cat.name.slice(0, 2).toUpperCase()}
      </div>
      <h3 className="font-black text-ink-900 text-sm mb-1 line-clamp-1">{cat.name}</h3>
      <p className="text-stone-400 text-[10px] font-medium">{cat.course_count} courses</p>
    </Link>
  )
}

/* ── Course card (reused on homepage) ───────────────────────────────────────── */
function CourseCard({ course }: { course: HomeCourse }) {
  const img = course.image_url ? `${BACKEND}/${course.image_url.replace(/^\//, '')}` : null
  return (
    <Link to={`/courses/${course.id}`} className="group flex flex-col bg-white rounded-3xl overflow-hidden border border-gray-100 hover:border-gold-400 hover:shadow-2xl hover:-translate-y-1.5 transition-all duration-300">
      <div className="relative h-48 overflow-hidden bg-stone-50 shrink-0">
        {img
          ? <img src={img} alt={course.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" />
          : <div className="w-full h-full bg-gradient-to-br from-ink-900 via-ink-800 to-ink-900 flex items-center justify-center text-white/10 text-7xl font-black select-none">{course.title[0]}</div>
        }
        <div className="absolute inset-0 bg-gradient-to-t from-ink-900/40 to-transparent" />
        {course.category_name && (
          <span className="absolute bottom-3 left-3 bg-white/95 backdrop-blur-sm text-ink-800 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider">
            {course.category_name}
          </span>
        )}
      </div>
      <div className="p-5 flex flex-col flex-1">
        <h3 className="font-black text-ink-900 text-sm leading-snug mb-2 line-clamp-2 flex-1">{course.title}</h3>
        <div className="flex items-center justify-between mt-3 pt-3 border-t border-stone-100">
          <span className="text-stone-400 text-[10px] font-medium">{course.student_count} students</span>
          <span className="font-black text-ink-900 text-sm">RWF {course.price.toLocaleString()}</span>
        </div>
      </div>
    </Link>
  )
}

/* ── YouTube hero video slider ─────────────────────────────────────────────── */
function extractYoutubeId(url: string): string {
  const m = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^\"&?\/\s]{11})/)
  return m ? m[1] : ''
}

function HeroVideoSlide({ video, isActive }: { video: { title: string; youtube_url: string; description: string | null }; isActive: boolean }) {
  const id = extractYoutubeId(video.youtube_url)
  return (
    <div className={`video-slide ${isActive ? 'block' : 'hidden'}`}>
      {id ? (
        <iframe
          src={`https://www.youtube.com/embed/${id}`}
          title={video.title}
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowFullScreen
          className="w-full aspect-video rounded-2xl border-0"
        />
      ) : (
        <div className="w-full aspect-video rounded-2xl bg-stone-900 flex items-center justify-center text-white/30 text-sm font-medium">
          Video unavailable
        </div>
      )}
      <div className="absolute bottom-0 left-0 right-0 p-4 bg-gradient-to-t from-black/70 to-transparent rounded-b-2xl">
        <h4 className="text-white font-bold text-sm">{video.title}</h4>
        {video.description && (
          <p className="text-white/60 text-xs mt-1 line-clamp-2">{video.description}</p>
        )}
      </div>
    </div>
  )
}

function HeroVideoSlider({ videos }: { videos: { id: number; title: string; youtube_url: string; description: string | null }[] }) {
  const [current, setCurrent] = useState(0)

  useEffect(() => {
    if (videos.length > 1) {
      const t = setInterval(() => setCurrent(c => (c + 1) % videos.length), 10000)
      return () => clearInterval(t)
    }
  }, [videos.length])

  if (videos.length === 0) {
    return (
      <div className="video-placeholder bg-stone-900/40 rounded-2xl border border-stone-700/50 p-8 text-center">
        <h3 className="text-white font-bold text-lg mb-2">Featured Videos</h3>
        <p className="text-white/40 text-sm">No videos available at the moment.</p>
        <p className="text-white/25 text-xs mt-2">Add videos in the admin panel to display them here.</p>
      </div>
    )
  }

  return (
    <div className="video-slider-container">
      <div className="video-slider relative rounded-2xl overflow-hidden bg-stone-900 border border-stone-700/50">
        {videos.map((v, i) => (
          <HeroVideoSlide key={v.id} video={v} isActive={i === current} />
        ))}
      </div>
      {videos.length > 1 && (
        <div className="flex gap-2 mt-3 justify-center">
          {videos.map((v, i) => (
            <button
              key={v.id}
              onClick={() => setCurrent(i)}
              className={`slider-dot h-2 w-2 rounded-full transition-all ${i === current ? 'bg-gold-400 w-5' : 'bg-white/30 hover:bg-white/50'}`}
              aria-label={`Show video ${i + 1}`}
            />
          ))}
        </div>
      )}
    </div>
  )
}

/* ── Category tabs for courses ──────────────────────────────────────────────── */
type CourseTab = { id: number; name: string; course_count: number }

function CourseTabs({ categories }: { categories: CourseTab[] }) {
  const [active, setActive] = useState(0)
  const visible = categories.slice(0, 6)

  if (visible.length === 0) return null

  return (
    <div className="category-filter">
      <div className="category-tabs-container flex flex-nowrap overflow-x-auto gap-2 pb-2">
        {visible.map((cat, i) => (
          <button
            key={cat.id}
            onClick={() => setActive(i)}
            className={`category-tab-btn px-4 py-2 rounded-full text-sm font-bold whitespace-nowrap transition-all ${i === active ? 'active bg-ink-900 text-white' : 'bg-white text-ink-700 border border-stone-200 hover:border-gold-400'}`}
          >
            {cat.name}
          </button>
        ))}
      </div>
    </div>
  )
}

/* ── Homepage ───────────────────────────────────────────────────────────────── */
interface HeroStatTile { label: string; value: string | number; cls: string }

export default function HomePage() {
  const [data, setData] = useState<HomeData | null>(null)
  const [heroVideos, setHeroVideos] = useState<HeroVideo[]>([])

  useEffect(() => {
    fetchHome().then((d) => {
      setData(d)
      if (d.hero_videos?.length) setHeroVideos(d.hero_videos)
    }).catch(() => {})
  }, [])

  const courses    = data?.courses    ?? []
  const categories = data?.categories ?? []
  const services   = data?.services   ?? []
  const stats      = data?.stats
  const banners    = data?.banners
  const outcomeStats = data?.outcome_stats ?? []

  /* ── Hero stats ── */
  const heroStats: HeroStatTile[] = [
    { label: 'Students enrolled', value: stats?.students ?? '—', cls: 'from-primary-500/20 to-indigo-500/10' },
    { label: 'Active courses',    value: stats?.courses  ?? '—', cls: 'from-emerald-500/20 to-teal-500/10' },
    { label: 'Certificates issued', value: stats?.certificates ?? '—', cls: 'from-gold-500/20 to-orange-500/10' },
  ]

  return (
    <div className="bg-ivory">

      {/* ── HERO ─────────────────────────────────────────────────── */}
      <div
        className="relative min-h-screen overflow-hidden"
        style={{
          backgroundColor: '#0e1525',
          backgroundImage:
            'radial-gradient(ellipse 80% 60% at 50% 20%, rgba(212,200,170,0.10), rgba(14,21,37,0) 75%), '
            + 'radial-gradient(ellipse 55% 45% at 80% 90%, rgba(179,154,85,0.10), transparent 65%)',
        }}
      >
        <div className="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-white/10 to-transparent" />

        <div className="relative z-10 max-w-7xl mx-auto px-6 pt-32 pb-0 flex-1 flex flex-col justify-center">
          <div className="grid lg:grid-cols-[1fr_420px] gap-16 items-center">
            <div>
              <div className="inline-flex items-center gap-2.5 bg-white/6 border border-white/10 rounded-full px-4 py-2 mb-8">
                <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shrink-0" />
                <span className="text-white/50 text-[11px] font-semibold tracking-[0.12em] uppercase">
                  Global Institute of Research &amp; Advisory
                </span>
              </div>

              <h1 className="text-[clamp(3rem,8vw,6rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
                Skills that<br />                  <span
                    className="text-transparent bg-clip-text"
                    style={{ color: 'transparent', backgroundImage: 'linear-gradient(to right, #d9c79a, #c9b072, #d9c79a)', WebkitBackgroundClip: 'text', backgroundClip: 'text' }}
                  >
                  drive you
                </span><br />
                forward.
              </h1>

              <p className="text-white/45 text-lg leading-relaxed mb-10 max-w-lg">
                Technology and the world of work change fast — with GIRA, you're faster.
                Expert-led courses, research, and advisory services.
              </p>

              <div className="flex flex-wrap gap-3">
                <Link
                  to="/courses"
                  className="inline-flex items-center gap-2 bg-white text-ink-900 font-black px-8 py-4 rounded-2xl hover:bg-stone-100 transition-colors shadow-xl shadow-black/20 text-sm"
                >
                  Explore Courses <span>→</span>
                </Link>
                <Link
                  to="/services"
                  className="inline-flex items-center gap-2 bg-white/8 hover:bg-white/14 border border-white/12 text-white font-bold px-8 py-4 rounded-2xl transition-all text-sm"
                >
                  Our Services <span>→</span>
                </Link>
              </div>
            </div>

            {/* proof + trust, restrained */}
            <div className="space-y-4">
              {heroStats.map(({ label, value, cls }) => (
                <div key={label}
                  className={`bg-gradient-to-r ${cls} border border-white/8 rounded-2xl px-6 py-5 flex items-center justify-between`}>
                  <span className="text-white/40 text-sm font-medium">{label}</span>
                  <span className="text-white text-3xl font-black tabular-nums">{String(value)}</span>
                </div>
              ))}
              {stats && (
                <div className="bg-white/5 border border-white/8 rounded-2xl p-5 grid grid-cols-3 gap-4 mt-1">
                  {[
                    ['87%','Career benefits'],
                    ['85%','Confidence boost'],
                    ['73%','Career impact'],
                  ].map(([v,l]) => (
                    <div key={l} className="text-center">
                      <p className="text-gold-400 text-xl font-black">{String(v)}</p>
                      <p className="text-white/25 text-[10px] mt-1 leading-tight">{String(l)}</p>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </div>
        </div>

        <div className="absolute bottom-0 left-0 right-0 h-32 bg-gradient-to-t from-ivory to-transparent" />
      </div>

      {/* ── HERO VIDEO SLIDER ─────────────────────────────────────── */}
      {/* Mirrors backend hero_videos section; drives the YouTube embed carousel */}
      <div className="px-6 py-8 bg-ink border-y border-white/5">
        <div className="max-w-7xl mx-auto">
          <HeroVideoSlider videos={heroVideos} />
        </div>
      </div>

      {/* ── TRUST / EVIDENCE STRIP (banners) ──────────────────────── */}
      <div className="bg-white border-y border-stone-100 overflow-hidden">
        <div className="px-6 py-6">
          <div className="max-w-7xl mx-auto">
            <p className="text-[10px] font-black uppercase tracking-[0.2em] text-stone-300 mb-4">
              Trusted by organizations and learners across Africa and beyond
            </p>
            <div className="overflow-hidden border-b border-stone-200">
              <div className="flex gap-10 animate-[scroll_28s_linear_infinite] whitespace-nowrap">
                {(banners && banners.length > 0
                  ? banners.map((b) => {
                      const img = b.image_path ? (b.image_path.startsWith('http') ? b.image_path : `${BACKEND}/${b.image_path.replace(/^\//, '')}`) : null
                      const inner = img
                        ? <img src={img} alt={b.title} className="h-11 w-auto object-contain" />
                        : <span className="text-stone-300 font-black text-sm tracking-widest uppercase">{b.title}</span>
                      return (
                        <div key={b.id}>
                          {b.link_url
                            ? <a href={b.link_url} target="_blank" rel="noreferrer" className="shrink-0 hover:opacity-60 transition-opacity" title={b.title}>{inner}</a>
                            : <div title={b.title}>{inner}</div>
                          }
                        </div>
                      )
                    })
                  : ['RESEARCH','ACADEMIC','POLICY','ADVISORY','TRAINING'].map((lbl) => (
                    <div key={lbl} className="text-stone-200 font-black text-[10px] tracking-[0.2em] uppercase border-l border-stone-200 pl-10 pr-4 py-2">{lbl}</div>
                  )))
                }
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* ── CATEGORIES ─────────────────────────────────────────────── */}
      {categories.length > 0 && (
        <div className="py-24 px-6 bg-white">
          <div className="max-w-7xl mx-auto">
            <div className="flex items-end justify-between mb-12">
              <div>
                <Eyebrow>Browse by topic</Eyebrow>
                <H2>Course Categories</H2>
              </div>
              <Link to="/courses" className="text-[11px] font-black text-stone-300 hover:text-ink-900 uppercase tracking-[0.15em] transition-colors">
                View all
                <span>→</span>
              </Link>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
              {categories.slice(0, 8).map((cat, i) => (
                <CategoryCard key={cat.id} cat={cat} accent={ACCENTS[i % ACCENTS.length]} />
              ))}
            </div>
          </div>
        </div>
      )}

      {/* ── FEATURED COURSES (with category tabs) ─────────────────── */}
      <div className="py-24 px-6 bg-ivory">
        <div className="max-w-7xl mx-auto">
          <div className="flex items-end justify-between mb-12">
            <div>
              <Eyebrow>Popular right now</Eyebrow>
              <H2>Featured Courses</H2>
            </div>
            <Link to="/courses" className="text-[11px] font-black text-stone-300 hover:text-ink-900 uppercase tracking-[0.15em] transition-colors">
              All courses
              {' '}
              <span>→</span>
            </Link>
          </div>

          {/* Category tabs — mirrors backend category-filter */}
          <CourseTabs categories={categories.map(c => ({ id: c.id, name: c.name, course_count: c.course_count }))} />

          {courses.length === 0 ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
              {[0,1,2,3].map(i => (
                <div key={i} className="bg-stone-50 rounded-3xl overflow-hidden animate-pulse">
                  <div className="h-48 bg-stone-100" />
                  <div className="p-5 space-y-2">
                    <div className="h-4 bg-stone-100 rounded w-3/4" />
                    <div className="h-3 bg-stone-100 rounded w-full" />
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
              {courses.slice(0, 8).map(c => <CourseCard key={c.id} course={c} />)}
            </div>
          )}

          {/* Call to action — mirrors backend cta-section */}
          <div className="cta-section mt-12 bg-ink rounded-2xl p-8 text-center">
            <h3 className="cta-title text-2xl md:text-3xl font-black text-white mb-3">Ready to start learning?</h3>
            <p className="cta-description text-white/50 text-sm max-w-md mx-auto mb-6">Join thousands of learners advancing their careers with GIRA</p>
            <Link to="/courses"
              className="cta-button inline-flex items-center gap-2 bg-gold-400 hover:bg-gold-500 text-ink-900 font-black px-8 py-3.5 rounded-2xl transition-colors text-sm shadow-lg shadow-gold-400/20">
              Explore All Courses <span>→</span>
            </Link>
          </div>
        </div>
      </div>

      {/* ── RESEARCH / ADVISORY ─────────────────────────────────────── */}
      <div className="py-24 px-6 bg-white">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-[1fr_1fr] gap-12 items-center">
            <div>
              <Eyebrow>GIRA Research</Eyebrow>
              <H2>Research and advisory that travels beyond the classroom.</H2>
              <p className="text-stone-400 text-sm leading-relaxed mb-6">
                GIRA connects learners, researchers, and organizations through publications,
                focus areas, and expert advisory services built on real-world practice.
              </p>
              <div className="space-y-3 mb-6">
                {[
                  'Explore our publications and evidence library',
                  'Work with advisors across research, policy, and strategy',
                  'Build skills through courses shaped by practitioners',
                ].map(item => (
                  <div key={item} className="flex items-start gap-3 text-sm text-stone-500">
                    <span className="w-5 h-5 rounded-full bg-gold-400/15 text-gold-600 flex items-center justify-center text-[10px] font-black shrink-0 mt-0.5">→</span>
                    {item}
                  </div>
                ))}
              </div>
              <Link to="/publications"
                className="inline-flex items-center gap-2 bg-ink-900 hover:bg-ink-800 text-white font-black px-7 py-3.5 rounded-2xl transition-colors text-sm"
              >
                See our publications
                <span>→</span>
              </Link>
            </div>
            <div className="relative overflow-hidden rounded-[2.5rem] h-80 shadow-2xl shadow-ink-900/15">
              <img
                src="https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=800&q=80"
                alt="GIRA research and advisory"
                className="w-full h-full object-cover"
              />
            </div>
          </div>
        </div>
      </div>

      {/* ── FOR EDUCATORS CTA (instructor section) ─────────────────── */}
      <div className="py-24 px-6 bg-ink">
        <div className="relative max-w-7xl mx-auto">
          <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(179,154,85,0.18),_transparent_60%)]" />
          <div className="relative z-10 grid lg:grid-cols-[1fr_420px] gap-0 items-stretch">
            <div className="p-12 lg:p-16 flex flex-col justify-center">
              <Eyebrow>For educators</Eyebrow>
              <h2 className="text-3xl md:text-4xl font-black text-white leading-tight mb-5">
                Become an instructor.
              </h2>
              <p className="text-white/45 leading-relaxed mb-8 max-w-md">
                Instructors from around the world teach thousands of learners on GIRA.
                We provide the tools and skills to teach what you love.
              </p>
              <Link to="/contact"
                className="inline-flex items-center gap-2 bg-white text-ink-900 font-black px-7 py-3.5 rounded-2xl hover:bg-stone-100 transition-colors w-fit text-sm"
              >
                Start teaching today <span>→</span>
              </Link>
            </div>
            <div className="hidden lg:block overflow-hidden rounded-[2.5rem] h-80">
              <img
                src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=800&q=80"
                alt="Become an instructor at GIRA"
                className="w-full h-full object-cover opacity-60"
              />
            </div>
          </div>
        </div>
      </div>

      {/* ── PROFESSIONAL SERVICES ─────────────────────────────────── */}
      {services.length > 0 && (
        <div className="py-24 px-6 bg-ivory">
          <div className="max-w-7xl mx-auto">
            <div className="grid lg:grid-cols-[320px_1fr] gap-16 items-start">
              <div className="lg:sticky lg:top-24">
                <Eyebrow>Expert solutions</Eyebrow>
                <h2 className="text-3xl md:text-4xl font-black text-ink-900 leading-tight mb-5">Professional Services</h2>
                <p className="text-stone-400 text-sm leading-relaxed mb-7">
                  Comprehensive solutions for academic, research, and professional development needs.
                </p>
                <Link to="/services"
                  className="inline-flex items-center gap-2 bg-ink-900 hover:bg-ink-800 text-white font-black px-6 py-3 rounded-2xl transition-colors text-sm"
                >
                  View All Services <span>→</span>
                </Link>
              </div>
              <div className="grid sm:grid-cols-2 gap-4">
                {services.map((svc) => (
                  <Link key={svc.id} to="/services"
                    className="group relative bg-white hover:bg-ink-900 rounded-3xl p-7 transition-all duration-300 border border-gray-100 hover:border-gold-400"
                  >
                    <div className="w-12 h-12 rounded-2xl bg-stone-100 group-hover:bg-white/10 text-ink-900 group-hover:text-white flex items-center justify-center font-black text-sm mb-5 transition-colors">
                      {svc.name.slice(0, 2).toUpperCase()}
                    </div>
                    <h3 className="font-black text-ink-900 group-hover:text-white text-sm mb-2 transition-colors">{svc.name}</h3>
                    <p className="text-stone-400 group-hover:text-white/40 text-xs leading-relaxed mb-4 line-clamp-2 transition-colors">
                      {svc.description ?? 'Professional services in this category'}
                    </p>
                    <p className="text-[10px] font-black text-gold-500 group-hover:text-gold-400 uppercase tracking-widest transition-colors">
                      {svc.service_count} services
                    </p>
                  </Link>
                ))}
              </div>
            </div>
          </div>
        </div>
      )}

      {/* ── GIRA BUSINESS ───────────────────────────────────────────── */}
      <div className="py-24 px-6 bg-white">
        <div className="max-w-7xl mx-auto">
          <div className="business-grid grid lg:grid-cols-[1fr_1fr] gap-12 items-center">
            <div>
              <span className="inline-block bg-ink-900 text-gold-400 text-[10px] font-black uppercase tracking-[0.2em] px-4 py-2 rounded-full mb-6">
                GIRA Business
              </span>
              <h2 className="text-3xl md:text-4xl font-black text-ink-900 leading-tight mb-5">
                Upskill your team<br />with GIRA Business
              </h2>
              <ul className="space-y-3 mb-8">
                {[
                  'Unlimited access to top GIRA courses, anytime, anywhere',
                  'International course collection in multiple languages',
                  'Top certifications in research, tech and business',
                ].map(item => (
                  <li key={item} className="flex items-start gap-3 text-sm text-stone-500">
                    <span className="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-black shrink-0 mt-0.5">✓</span>
                    {item}
                  </li>
                ))}
              </ul>
              <div className="flex flex-wrap gap-3">
                <Link to="/contact"
                  className="inline-flex items-center gap-2 bg-ink-900 hover:bg-ink-800 text-white font-black px-7 py-3.5 rounded-2xl transition-colors text-sm shadow-xl shadow-ink-900/20">
                  Get GIRA Business <span>→</span>
                </Link>
                <Link to="/about"
                  className="inline-flex items-center gap-2 bg-white border border-stone-200 hover:border-gold-400 text-ink-700 font-bold px-7 py-3.5 rounded-2xl transition-colors text-sm">
                  Learn more <span>→</span>
                </Link>
              </div>
            </div>
            <div className="relative">
              <div className="rounded-[2rem] overflow-hidden h-80 shadow-2xl shadow-ink-900/15">
                <img
                  src="https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=800&q=80"
                  alt="GIRA Business"
                  className="w-full h-full object-cover"
                />
              </div>
              {/* floating badge */}
              <div className="absolute -bottom-4 -left-4 bg-white rounded-2xl shadow-xl p-4 border border-stone-100">
                <p className="text-2xl font-black text-ink-900">{stats?.students ?? '—'}</p>
                <p className="text-[10px] text-stone-400 font-medium">learners worldwide</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* ── TRANSFORM YOUR LIFE ─────────────────────────────────────── */}
      <div className="py-24 px-6 bg-ivory">
        <div className="max-w-7xl mx-auto">
          <h2 className="text-3xl md:text-4xl font-black text-ink-900 leading-tight text-center mb-12">
            Transform your life through education
          </h2>
          <div className="transform-grid grid grid-cols-1 sm:grid-cols-3 gap-6">
            {outcomeStats.map(({ pct, label }) => {
              const icons: Record<string, string> = {
                '87%': '📈', '85%': '💪', '73%': '🎯',
              }
              const accents: Record<string, string> = {
                '87%': 'bg-primary-500', '85%': 'bg-emerald-500', '73%': 'bg-gold-400',
              }
              const icon = icons[pct] ?? '📈'
              const accent = accents[pct] ?? 'bg-gold-400'
              return (
                <div key={pct} className="transform-stat bg-white rounded-2xl p-6 border border-stone-100 hover:border-gold-400 transition-colors shadow-sm hover:shadow-md">
                  <div className={`transform-icon w-12 h-12 rounded-xl ${accent} text-white flex items-center justify-center text-xl mb-4`}>
                    {icon}
                  </div>
                  <div className="transform-percentage text-4xl font-black text-ink-900 mb-2">{String(pct)}</div>
                  <p className="transform-description text-stone-400 text-sm leading-snug">{String(label)}</p>
                </div>
              )
            })}
          </div>
        </div>
      </div>

    </div>
  )
}
