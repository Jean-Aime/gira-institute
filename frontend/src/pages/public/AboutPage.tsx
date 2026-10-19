import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchAbout } from '@/api/public'
import type { TeamMember } from '@/api/public'

const BACKEND = BACKEND_ROOT

const VALUES = [
  { icon: '◈', title: 'Integrity',  desc: 'Upholding the highest ethical and professional standards in every engagement.' },
  { icon: '◉', title: 'Excellence', desc: 'Committing to quality, accuracy, and professionalism across all services.'       },
  { icon: '◎', title: 'Innovation', desc: 'Embracing new ideas, methodologies, and technologies to solve complex challenges.' },
  { icon: '✦', title: 'Impact',     desc: 'Delivering measurable, sustainable results for clients and communities.'          },
]

const SERVICE_LINES = [
  { title: 'Academic & Professional Writing',  desc: 'Thesis, dissertation, and proposal guidance; editing, proofreading, formatting; plagiarism checks; reference management training.' },
  { title: 'Research, Data & Knowledge',       desc: 'Research methodology coaching, data collection training, digital data tools, statistical analysis, data visualization.'            },
  { title: 'Consulting & Strategic Advisory',  desc: 'Strategic and business planning, market research, trade facilitation, export planning, CSR program design.'                       },
  { title: 'E-Learning & Online Courses',      desc: 'Secondary school preparation, research methods, academic writing, grant writing, monitoring and evaluation.'                      },
]

function MemberCard({ m, index }: { m: TeamMember; index: number }) {
  const img = m.image_url ? (m.image_url.startsWith('http') ? m.image_url : `${BACKEND}/${m.image_url.replace(/^\//, '')}`) : null
  const initials = m.name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase()
  const accents = ['from-primary-600 to-indigo-700','from-emerald-600 to-teal-700','from-amber-500 to-orange-600','from-violet-600 to-purple-700']
  return (
    <div className="group bg-white rounded-3xl overflow-hidden border border-gray-100 hover:shadow-2xl hover:-translate-y-1 transition-all duration-300">
      <div className="relative h-56 overflow-hidden">
        {img
          ? <img src={img} alt={m.name} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" />
          : <div className={`w-full h-full bg-gradient-to-br ${accents[index % accents.length]} flex items-center justify-center text-white text-5xl font-black`}>{initials}</div>
        }
        <div className="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent" />
        <div className="absolute bottom-4 left-5 right-5">
          <h3 className="font-black text-white text-base leading-tight">{m.name}</h3>
          <p className="text-white/60 text-xs mt-0.5">{m.position}</p>
        </div>
      </div>
      <div className="p-5">
        {m.bio && <p className="text-gray-400 text-xs leading-relaxed mb-4 line-clamp-3">{m.bio}</p>}
        <div className="flex items-center gap-3">
          {m.email && (
            <a href={`mailto:${m.email}`} className="text-[10px] font-bold text-gray-400 hover:text-primary-600 transition-colors">✉ Email</a>
          )}
          {m.linkedin_url && (
            <a href={m.linkedin_url} target="_blank" rel="noreferrer" className="text-[10px] font-bold text-gray-400 hover:text-primary-600 transition-colors">in LinkedIn</a>
          )}
        </div>
      </div>
    </div>
  )
}

export default function AboutPage() {
  const [team, setTeam] = useState<TeamMember[]>([])

  useEffect(() => { fetchAbout().then(d => setTeam(d.team)).catch(() => {}) }, [])

  const current = team.filter(m => !m.is_future)
  const future  = team.filter(m => m.is_future)

  return (
    <div className="bg-[#f5f4f0]">

      {/* ── HERO ─────────────────────────────────────────────── */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_bottom_left,_rgba(99,102,241,0.2),_transparent_60%)]" />
        <div className="absolute top-0 right-0 w-[600px] h-[600px] bg-gradient-to-bl from-emerald-900/20 to-transparent rounded-bl-full" />
        <div className="relative z-10 max-w-7xl mx-auto px-6">
          <div className="grid lg:grid-cols-[1fr_380px] gap-16 items-end">
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">Who we are</p>
              <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
                About<br />
                <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-emerald-400">GIRA</span>
              </h1>
              <p className="text-white/45 text-lg leading-relaxed max-w-xl">
                Global Institute of Research &amp; Advisory — Empowering Excellence Through Knowledge, Research, and Innovation.
              </p>
            </div>
            <div className="space-y-3 pb-2">
              {[['17+','Years of expertise'],['500+','Projects delivered'],['98%','Client satisfaction']].map(([v,l]) => (
                <div key={l} className="flex items-center justify-between bg-white/5 border border-white/8 rounded-2xl px-5 py-4">
                  <span className="text-white/35 text-sm">{l}</span>
                  <span className="text-white text-2xl font-black">{v}</span>
                </div>
              ))}
            </div>
          </div>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* ── STORY ────────────────────────────────────────────── */}
      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-2 gap-16 items-start">
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-4">Our story</p>
              <h2 className="text-4xl font-black text-gray-900 leading-tight mb-7">
                A premier institution for research &amp; advisory
              </h2>
              <div className="space-y-4 text-gray-500 text-sm leading-relaxed">
                <p>
                  Global Institute of Research &amp; Advisory (GIRA) is a premier institution delivering world-class research, consulting, and capacity-building services tailored to the needs of academia, corporate sectors, government agencies, NGOs, and international organizations.
                </p>
                <p>
                  Founded by Dr. Tuyisenge Theoneste, a seasoned expert with over 17 years of experience spanning International Relations, Law, Monitoring &amp; Evaluation, Strategic Management, and Business Administration, GIRA stands as a benchmark for ethical, professional, and results-driven solutions.
                </p>
              </div>
              <div className="mt-8 bg-white rounded-3xl p-6 border border-gray-100 shadow-sm">
                <p className="text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-4">Our Digital Platforms</p>
                <ul className="space-y-3">
                  {[
                    ['Global Affairs TV', 'Debates on global issues, trade, and international affairs'],
                    ['Scholar360 TV',     'Research and writing tips for academic excellence'],
                    ['GIRA Sport TV',     'Sports and entertainment insights'],
                  ].map(([name, desc]) => (
                    <li key={name} className="flex items-start gap-3">
                      <span className="w-1.5 h-1.5 rounded-full bg-primary-500 mt-2 shrink-0" />
                      <div>
                        <span className="font-black text-gray-900 text-sm">{name}</span>
                        <span className="text-gray-400 text-xs"> — {desc}</span>
                      </div>
                    </li>
                  ))}
                </ul>
              </div>
            </div>
            <div className="grid grid-cols-2 gap-3">
              {[
                'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?auto=format&fit=crop&w=500&q=80',
                'https://images.unsplash.com/photo-1553877522-43269d4ea984?auto=format&fit=crop&w=500&q=80',
                'https://images.unsplash.com/photo-1559136555-9303baea8ebd?auto=format&fit=crop&w=500&q=80',
                'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=500&q=80',
              ].map((src, i) => (
                <div key={i} className={`rounded-3xl overflow-hidden ${i === 0 ? 'h-52' : i === 3 ? 'h-52' : 'h-40'}`}>
                  <img src={src} alt="GIRA workspace" className="w-full h-full object-cover hover:scale-105 transition-transform duration-700" />
                </div>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* ── MISSION & VISION ─────────────────────────────────── */}
      <section className="py-24 px-6 bg-white">
        <div className="max-w-7xl mx-auto">
          <div className="grid md:grid-cols-2 gap-6">
            <div className="relative bg-gray-950 rounded-[2rem] p-10 overflow-hidden">
              <div className="absolute top-0 right-0 w-48 h-48 bg-gradient-to-bl from-primary-500/20 to-transparent rounded-bl-full" />
              <div className="relative z-10">
                <div className="w-12 h-12 rounded-2xl bg-primary-500/20 text-primary-400 flex items-center justify-center text-xl mb-6">◈</div>
                <h2 className="text-2xl font-black text-white mb-4">Our Mission</h2>
                <p className="text-white/45 text-sm leading-relaxed">
                  To deliver world-class, ethical, and results-driven research, consulting, and capacity-building services that integrate academic rigor, practical expertise, and innovative solutions — empowering academia, government, private sector, and development partners to make informed decisions and achieve sustainable, measurable impact locally and globally.
                </p>
              </div>
            </div>
            <div className="relative bg-gray-950 rounded-[2rem] p-10 overflow-hidden">
              <div className="absolute top-0 right-0 w-48 h-48 bg-gradient-to-bl from-emerald-500/20 to-transparent rounded-bl-full" />
              <div className="relative z-10">
                <div className="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl mb-6">◉</div>
                <h2 className="text-2xl font-black text-white mb-4">Our Vision</h2>
                <p className="text-white/45 text-sm leading-relaxed">
                  To be recognized as a leading center of excellence in research, strategic advisory, capacity building, and digital learning in Africa, fostering innovation and partnerships that drive sustainable development and global knowledge advancement.
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ── VALUES ───────────────────────────────────────────── */}
      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="grid lg:grid-cols-[280px_1fr] gap-16 items-start">
            <div className="lg:sticky lg:top-24">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-3">What guides us</p>
              <h2 className="text-4xl font-black text-gray-900 leading-tight">Our Core<br />Values</h2>
            </div>
            <div className="grid sm:grid-cols-2 gap-4">
              {VALUES.map((v, i) => (
                <div key={v.title} className="bg-white rounded-3xl p-7 border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                  <div className={`text-2xl mb-5 font-black ${['text-primary-500','text-emerald-500','text-amber-500','text-indigo-500'][i]}`}>{v.icon}</div>
                  <h3 className="font-black text-gray-900 text-base mb-2">{v.title}</h3>
                  <p className="text-gray-400 text-sm leading-relaxed">{v.desc}</p>
                </div>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* ── TEAM ─────────────────────────────────────────────── */}
      <section className="py-24 px-6 bg-white">
        <div className="max-w-7xl mx-auto">
          <div className="flex items-end justify-between mb-12">
            <div>
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-2">The people behind GIRA</p>
              <h2 className="text-4xl font-black text-gray-900 leading-tight">Meet Our<br />Team</h2>
            </div>
          </div>

          {current.length > 0 ? (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
              {current.map((m, i) => <MemberCard key={m.id} m={m} index={i} />)}
            </div>
          ) : (
            <div className="text-center py-16 text-gray-400 text-sm">Team information coming soon.</div>
          )}

          {future.length > 0 && (
            <div className="mt-10">
              <p className="text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-5">Coming Soon</p>
              <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                {future.map(m => (
                  <div key={m.id} className="bg-[#f5f4f0] rounded-3xl p-6 border border-dashed border-gray-200 text-center">
                    <div className="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-3 text-gray-300 text-2xl font-black">?</div>
                    <h4 className="font-bold text-gray-500 text-sm">{m.position}</h4>
                    <p className="text-gray-300 text-xs mt-1">Coming Soon</p>
                  </div>
                ))}
              </div>
            </div>
          )}
        </div>
      </section>

      {/* ── SERVICE LINES ────────────────────────────────────── */}
      <section className="py-24 px-6">
        <div className="max-w-7xl mx-auto">
          <div className="text-center mb-14">
            <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-3">What we offer</p>
            <h2 className="text-4xl font-black text-gray-900">Our Core Service Lines</h2>
          </div>
          <div className="grid sm:grid-cols-2 gap-5">
            {SERVICE_LINES.map((s, i) => (
              <div key={s.title} className="bg-white rounded-3xl p-8 border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div className={`w-10 h-10 rounded-2xl flex items-center justify-center font-black text-sm mb-5 ${
                  ['bg-primary-50 text-primary-600','bg-emerald-50 text-emerald-600','bg-amber-50 text-amber-600','bg-indigo-50 text-indigo-600'][i]
                }`}>{i + 1}</div>
                <h3 className="font-black text-gray-900 text-base mb-3">{s.title}</h3>
                <p className="text-gray-400 text-sm leading-relaxed">{s.desc}</p>
              </div>
            ))}
          </div>
          <div className="text-center mt-12">
            <Link to="/services" className="inline-flex items-center gap-2 bg-gray-900 hover:bg-gray-800 text-white font-black px-10 py-4 rounded-2xl transition-colors text-sm shadow-xl shadow-gray-900/20">
              Explore All Services →
            </Link>
          </div>
        </div>
      </section>

    </div>
  )
}
