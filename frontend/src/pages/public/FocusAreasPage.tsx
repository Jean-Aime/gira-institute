import { Link } from 'react-router-dom'

const AREAS = [
  {
    color: 'border-primary-500', bg: 'bg-primary-500', textColor: 'text-primary-600',
    icon: '🏛',
    title: 'Government & Public Sector',
    focus: 'Policy development, regulatory compliance, trade negotiations, public finance, and international relations.',
    value: 'Evidence-based research, policy advisory, and strategic guidance to strengthen governance and service delivery.',
  },
  {
    color: 'border-emerald-500', bg: 'bg-emerald-500', textColor: 'text-emerald-600',
    icon: '🌐',
    title: 'International Trade & Investment',
    focus: 'Cross-border trade, investment law, market entry strategies, tariffs, and economic policy.',
    value: 'Supporting companies, investors, and governments to navigate complex trade and investment regulations with confidence.',
  },
  {
    color: 'border-amber-500', bg: 'bg-amber-500', textColor: 'text-amber-600',
    icon: '🏢',
    title: 'Corporate & Private Sector',
    focus: 'Corporate law, financial law, strategic management, organizational transformation, risk assessment.',
    value: 'Helping businesses achieve compliance, operational efficiency, and sustainable growth in local and international markets.',
  },
  {
    color: 'border-rose-500', bg: 'bg-rose-500', textColor: 'text-rose-600',
    icon: '🤝',
    title: 'Non-Governmental Organizations & Development Partners',
    focus: 'Project design, grant & proposal writing, monitoring & evaluation, impact assessment.',
    value: 'Enabling NGOs to maximize project effectiveness, ensure donor compliance, and achieve measurable social impact.',
  },
  {
    color: 'border-violet-500', bg: 'bg-violet-500', textColor: 'text-violet-600',
    icon: '🎓',
    title: 'Education & Research Institutions',
    focus: 'Advanced research methodologies, data analysis, academic writing, publications, training in specialized fields.',
    value: 'Enhancing research quality, publishing success, and capacity-building for academics, students, and institutions.',
  },
  {
    color: 'border-teal-500', bg: 'bg-teal-500', textColor: 'text-teal-600',
    icon: '❤️',
    title: 'Healthcare & Public Health Programs',
    focus: 'Health policy, program evaluation, impact assessments, data-driven decision-making.',
    value: 'Supporting evidence-based interventions, program monitoring, and public health improvements.',
  },
  {
    color: 'border-red-500', bg: 'bg-red-500', textColor: 'text-red-600',
    icon: '🕊',
    title: 'Diplomacy & International Relations',
    focus: 'International negotiations, cross-cultural communication, diplomatic strategy, global partnerships.',
    value: 'Equipping governments, organizations, and businesses with skills to operate effectively in the international arena.',
  },
  {
    color: 'border-sky-500', bg: 'bg-sky-500', textColor: 'text-sky-600',
    icon: '💻',
    title: 'Digital & Technology Innovation',
    focus: 'Digital transformation, analytics, automation, e-business strategy, online presence.',
    value: 'Helping organizations leverage technology for operational efficiency, market growth, and competitive advantage.',
  },
]

export default function FocusAreasPage() {
  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(99,102,241,0.2),_rgba(16,185,129,0.1),_transparent)]" />
        <div className="relative z-10 max-w-4xl mx-auto px-6 text-center">
          <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">Expertise</p>
          <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
            Focus <span className="text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-emerald-400">Areas</span>
          </h1>
          <p className="text-white/45 text-lg leading-relaxed max-w-2xl mx-auto">
            Research, advisory, consultancy, and training services across diverse sectors where international law, trade, strategy, finance, and diplomacy intersect with real-world challenges.
          </p>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* Intro */}
      <section className="bg-white py-12">
        <div className="max-w-4xl mx-auto px-6 text-center">
          <p className="text-gray-500 text-base leading-relaxed">
            At Global Institute of Research &amp; Advisory (GIRA), we provide research, advisory, consultancy, and training services to clients across diverse sectors where international law, trade, strategy, finance, and diplomacy intersect with real-world challenges. Our services are designed to deliver high-impact insights, strategic guidance, and practical solutions for organizations and governments operating in complex environments.
          </p>
        </div>
      </section>

      {/* Focus Areas Grid */}
      <section className="bg-[#f5f4f0] py-16 pb-24">
        <div className="max-w-7xl mx-auto px-6">
          <div className="grid md:grid-cols-2 gap-5">
            {AREAS.map(area => (
              <div key={area.title} className={`bg-white rounded-3xl p-8 border-l-4 ${area.color} shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300`}>
                <div className="flex items-start gap-4 mb-5">
                  <div className={`w-12 h-12 rounded-2xl ${area.bg} flex items-center justify-center text-white text-xl shrink-0`}>
                    {area.icon}
                  </div>
                  <h3 className={`font-black text-base leading-snug pt-1 ${area.textColor}`}>{area.title}</h3>
                </div>
                <div className="space-y-3 text-sm text-gray-500 leading-relaxed">
                  <p><span className="font-black text-gray-700">Focus: </span>{area.focus}</p>
                  <p><span className="font-black text-gray-700">Value: </span>{area.value}</p>
                </div>
              </div>
            ))}
          </div>

          {/* CTA */}
          <div className="mt-10 relative bg-gray-950 rounded-[2.5rem] p-12 text-center overflow-hidden">
            <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,_rgba(99,102,241,0.2),_transparent_70%)]" />
            <div className="relative z-10">
              <h2 className="text-3xl font-black text-white mb-3">Ready to Get Started?</h2>
              <p className="text-white/40 text-sm mb-8 max-w-xl mx-auto">
                Contact us today to discuss how GIRA can support your organization's goals with our specialized expertise.
              </p>
              <div className="flex gap-3 justify-center flex-wrap">
                <Link to="/contact"  className="bg-white text-gray-900 font-black px-8 py-4 rounded-2xl hover:bg-gray-100 transition-colors text-sm shadow-xl shadow-black/20">Contact Us</Link>
                <Link to="/services" className="bg-white/8 hover:bg-white/14 border border-white/12 text-white font-bold px-8 py-4 rounded-2xl transition-all text-sm">View Services</Link>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  )
}
