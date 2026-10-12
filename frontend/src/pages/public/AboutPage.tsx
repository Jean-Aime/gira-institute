import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchAbout } from '@/api/public'
import type { TeamMember } from '@/api/public'

const BACKEND = '/gira-institute/backend'

const VALUES = [
  { icon: '🎯', title: 'Integrity',  desc: 'Upholding the highest ethical and professional standards in every engagement.' },
  { icon: '⭐', title: 'Excellence', desc: 'Committing to quality, accuracy, and professionalism across all services.'       },
  { icon: '💡', title: 'Innovation', desc: 'Embracing new ideas, methodologies, and technologies to solve complex challenges.' },
  { icon: '🤝', title: 'Impact',     desc: 'Delivering measurable, sustainable results for clients and communities.'          },
]

const SERVICE_LINES = [
  { title: 'Academic & Professional Writing',  desc: 'Thesis, dissertation, and proposal guidance; editing, proofreading, formatting; plagiarism checks; reference management training.' },
  { title: 'Research, Data & Knowledge',       desc: 'Research methodology coaching, data collection training, digital data tools, statistical analysis, data visualization.'            },
  { title: 'Consulting & Strategic Advisory',  desc: 'Strategic and business planning, market research, trade facilitation, export planning, CSR program design.'                       },
  { title: 'E-Learning & Online Courses',      desc: 'Secondary school preparation, research methods, academic writing, grant writing, monitoring and evaluation.'                      },
]

const GALLERY = [
  'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?auto=format&fit=crop&w=500&q=80',
  'https://images.unsplash.com/photo-1553877522-43269d4ea984?auto=format&fit=crop&w=500&q=80',
  'https://images.unsplash.com/photo-1559136555-9303baea8ebd?auto=format&fit=crop&w=500&q=80',
  'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=500&q=80',
]

function MemberCard({ m }: { m: TeamMember }) {
  const img = m.image_url ? (m.image_url.startsWith('http') ? m.image_url : `${BACKEND}/${m.image_url.replace(/^\//, '')}`) : null
  const initials = m.name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase()
  return (
    <div className="bg-white rounded-3xl p-8 border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 text-center">
      <div className="w-28 h-28 rounded-full mx-auto mb-5 overflow-hidden border-4 border-gray-50 shadow-md">
        {img
          ? <img src={img} alt={m.name} className="w-full h-full object-cover" onError={e => { (e.target as HTMLImageElement).style.display = 'none' }} />
          : <div className="w-full h-full bg-gradient-to-br from-primary-600 to-indigo-700 flex items-center justify-center text-white text-2xl font-black">{initials}</div>
        }
      </div>
      <h3 className="font-black text-gray-900 text-base mb-1">{m.name}</h3>
      <p className="text-primary-600 font-semibold text-sm mb-3">{m.position}</p>
      {m.bio && <p className="text-gray-400 text-xs leading-relaxed mb-4 line-clamp-3">{m.bio}</p>}
      <div className="space-y-1 text-xs text-gray-400">
        {m.email && <p>✉ {m.email}</p>}
        {m.phone && <p>☎ {m.phone}</p>}
      </div>
      {m.linkedin_url && (
        <a href={m.linkedin_url} target="_blank" rel="noreferrer"
          className="inline-flex items-center gap-1.5 mt-4 text-primary-600 hover:text-primary-700 text-xs font-bold transition-colors"
        >
          LinkedIn →
        </a>
      )}
    </div>
  )
}

export default function AboutPage() {
  const [team, setTeam] = useState<TeamMember[]>([])

  useEffect(() => { fetchAbout().then(d => setTeam(d.team)).catch(() => {}) }, [])

  const current = team.filter(m => !m.is_future)
  const future  = team.filter(m => m.is_future)

  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden py-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-indigo-900/50 via-primary-950/30 to-transparent" />
        <div className="relative z-10 max-w-4xl mx-auto px-6 text-center">
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30 mb-4">Who we are</p>
          <h1 className="text-5xl font-black text-white mb-5">About <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-emerald-400">GIRA</span></h1>
          <p className="text-white/50 text-lg leading-relaxed max-w-2xl mx-auto">
            Global Institute of Research &amp; Advisory — Empowering Excellence Through Knowledge
          </p>
        </div>
      </section>

      {/* About content */}
      <section className="bg-white py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="grid lg:grid-cols-2 gap-12 items-start">
            <div>
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-3">Our story</p>
              <h2 className="text-2xl font-black text-gray-900 mb-5">A premier institution for research &amp; advisory</h2>
              <div className="space-y-4 text-gray-500 text-sm leading-relaxed">
                <p>
                  Global Institute of Research &amp; Advisory (GIRA) is a premier institution delivering world-class research, consulting, and capacity-building services tailored to the needs of academia, corporate sectors, government agencies, NGOs, and international organizations.
                </p>
                <p>
                  Founded by Dr. Tuyisenge Theoneste, a seasoned expert with over 17 years of experience spanning International Relations, Law, Monitoring &amp; Evaluation, Strategic Management, and Business Administration, GIRA stands as a benchmark for ethical, professional, and results-driven solutions.
                </p>
              </div>
              <div className="mt-6 bg-[#f5f4f0] rounded-2xl p-5">
                <h3 className="font-bold text-gray-900 text-sm mb-3">Our Digital Platforms</h3>
                <ul className="space-y-2 text-xs text-gray-500">
                  <li><span className="font-bold text-gray-700">Global Affairs TV</span> — Debates on global issues, trade, and international affairs</li>
                  <li><span className="font-bold text-gray-700">Scholar360 TV</span> — Research and writing tips for academic excellence</li>
                  <li><span className="font-bold text-gray-700">GIRA Sport TV</span> — Sports and entertainment insights</li>
                </ul>
              </div>
            </div>
            <div className="grid grid-cols-2 gap-3">
              {GALLERY.map((src, i) => (
                <div key={i} className="rounded-2xl overflow-hidden h-40">
                  <img src={src} alt="GIRA workspace" className="w-full h-full object-cover hover:scale-105 transition-transform duration-500" />
                </div>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* Mission & Vision */}
      <section className="bg-[#f5f4f0] py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="grid md:grid-cols-2 gap-6">
            <div className="bg-white rounded-3xl p-8 border-t-4 border-primary-500 shadow-sm">
              <div className="w-12 h-12 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center text-xl mb-5">🎯</div>
              <h2 className="text-xl font-black text-gray-900 mb-4">Our Mission</h2>
              <p className="text-gray-500 text-sm leading-relaxed">
                To deliver world-class, ethical, and results-driven research, consulting, and capacity-building services that integrate academic rigor, practical expertise, and innovative solutions — empowering academia, government, private sector, and development partners to make informed decisions and achieve sustainable, measurable impact locally and globally.
              </p>
            </div>
            <div className="bg-white rounded-3xl p-8 border-t-4 border-emerald-500 shadow-sm">
              <div className="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-5">🌍</div>
              <h2 className="text-xl font-black text-gray-900 mb-4">Our Vision</h2>
              <p className="text-gray-500 text-sm leading-relaxed">
                To be recognized as a leading center of excellence in research, strategic advisory, capacity building, and digital learning in Africa, fostering innovation and partnerships that drive sustainable development and global knowledge advancement.
              </p>
            </div>
          </div>
        </div>
      </section>

      {/* Values */}
      <section className="bg-white py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="text-center mb-10">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">What guides us</p>
            <h2 className="text-2xl font-black text-gray-900">Our Core Values</h2>
          </div>
          <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {VALUES.map(v => (
              <div key={v.title} className="bg-[#f5f4f0] rounded-2xl p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-200">
                <div className="text-3xl mb-4">{v.icon}</div>
                <h3 className="font-black text-gray-900 text-sm mb-2">{v.title}</h3>
                <p className="text-gray-400 text-xs leading-relaxed">{v.desc}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Team */}
      <section className="bg-[#f5f4f0] py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="text-center mb-10">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">The people behind GIRA</p>
            <h2 className="text-2xl font-black text-gray-900 mb-3">Meet Our Team</h2>
            <p className="text-gray-400 text-sm max-w-xl mx-auto">
              Our leadership and advisory team bring a wealth of experience across diverse sectors.
            </p>
          </div>

          {current.length > 0 ? (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
              {current.map(m => <MemberCard key={m.id} m={m} />)}
            </div>
          ) : (
            <div className="text-center py-12 text-gray-400 text-sm">Team information coming soon.</div>
          )}

          {future.length > 0 && (
            <div className="mt-10">
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-5 text-center">Coming Soon</p>
              <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                {future.map(m => (
                  <div key={m.id} className="bg-white rounded-2xl p-5 border border-dashed border-gray-200 text-center">
                    <div className="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-3 text-gray-300 text-2xl">?</div>
                    <h4 className="font-bold text-gray-500 text-sm">{m.position}</h4>
                    <p className="text-gray-300 text-xs mt-1">Coming Soon</p>
                  </div>
                ))}
              </div>
            </div>
          )}
        </div>
      </section>

      {/* Service Lines */}
      <section className="bg-white py-16">
        <div className="max-w-7xl mx-auto px-6">
          <div className="text-center mb-10">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-2">What we offer</p>
            <h2 className="text-2xl font-black text-gray-900">Our Core Service Lines</h2>
          </div>
          <div className="grid sm:grid-cols-2 gap-5">
            {SERVICE_LINES.map(s => (
              <div key={s.title} className="bg-[#f5f4f0] rounded-2xl p-6 border-l-4 border-primary-500">
                <h3 className="font-black text-gray-900 text-sm mb-2">{s.title}</h3>
                <p className="text-gray-400 text-xs leading-relaxed">{s.desc}</p>
              </div>
            ))}
          </div>
          <div className="text-center mt-10">
            <Link to="/services" className="inline-flex items-center gap-2 bg-gray-900 hover:bg-gray-800 text-white font-bold px-8 py-3.5 rounded-xl transition-colors">
              Explore All Services →
            </Link>
          </div>
        </div>
      </section>
    </>
  )
}
