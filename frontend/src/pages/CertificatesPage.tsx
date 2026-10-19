import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'
import { fetchCertificates } from '@/api/student'
import type { Certificate, CertificatesData } from '@/api/student'

const BACKEND = BACKEND_ROOT

/* ── milestone config ───────────────────────────────────── */
const MILESTONES = [
  { at: 1,  icon: '◈', label: 'First Step',        sub: 'Completed your first course'   },
  { at: 3,  icon: '◉', label: 'Momentum',           sub: 'Earned 3 certificates'         },
  { at: 5,  icon: '▣', label: 'Learning Star',      sub: 'Earned 5 certificates'         },
  { at: 10, icon: '✦', label: 'Champion',           sub: 'Earned 10 certificates'        },
]

function nextMilestone(total: number) {
  return MILESTONES.find(m => m.at > total) ?? null
}

/* ── certificate card ───────────────────────────────────── */
function CertCard({ cert, userName }: { cert: Certificate; userName: string }) {
  const issued = new Date(cert.completion_date).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })
  const verifyUrl = `${window.location.origin}${BACKEND_ROOT}/student/certificate-verify.php?cert=${cert.certificate_number}`

  const handleShare = () => {
    if (navigator.share) {
      navigator.share({ title: 'My GIRA Certificate', text: `I completed "${cert.course_title}" at GIRA Institute!`, url: verifyUrl })
    } else {
      navigator.clipboard.writeText(verifyUrl)
        .then(() => alert('Verification link copied to clipboard!'))
    }
  }

  return (
    <div className="group bg-white rounded-3xl border border-gray-100 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">

      {/* certificate preview */}
      <div className="relative bg-gradient-to-br from-gray-950 to-gray-900 p-6">
        {/* decorative rings */}
        <div className="absolute top-0 right-0 w-40 h-40 rounded-bl-full bg-gradient-to-bl from-primary-800/20 to-transparent" />
        <div className="absolute bottom-0 left-0 w-24 h-24 rounded-tr-full bg-gradient-to-tr from-emerald-800/20 to-transparent" />

        {/* inner cert */}
        <div className="relative z-10 bg-white/5 border border-white/10 rounded-2xl p-5 text-center backdrop-blur-sm">
          {/* gold corner accents */}
          {['top-2 left-2', 'top-2 right-2', 'bottom-2 left-2', 'bottom-2 right-2'].map(pos => (
            <div key={pos} className={`absolute ${pos} w-3 h-3 border-amber-400/60 ${
              pos.includes('top') && pos.includes('left')   ? 'border-t-2 border-l-2' :
              pos.includes('top') && pos.includes('right')  ? 'border-t-2 border-r-2' :
              pos.includes('bottom') && pos.includes('left')? 'border-b-2 border-l-2' :
                                                              'border-b-2 border-r-2'
            }`} />
          ))}

          <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center mx-auto mb-3 shadow-lg shadow-amber-900/40">
            <span className="text-white font-black text-sm">G</span>
          </div>
          <p className="text-white/40 text-[9px] uppercase tracking-[0.2em] mb-1">Certificate of Completion</p>
          <p className="text-white/30 text-[9px] mb-2">This certifies that</p>
          <p className="text-white font-black text-sm leading-tight mb-1">{userName}</p>
          <p className="text-white/30 text-[9px] mb-1">has successfully completed</p>
          <p className="text-amber-400 font-bold text-xs leading-snug line-clamp-2">{cert.course_title}</p>
          <div className="mt-3 pt-3 border-t border-white/10 flex justify-between items-center">
            <p className="text-white/25 text-[9px]">{issued}</p>
            <p className="text-white/25 font-mono text-[8px]">{cert.certificate_number}</p>
          </div>
        </div>
      </div>

      {/* details */}
      <div className="p-5">
        {cert.category_name && (
          <span className="inline-block text-[10px] font-bold uppercase tracking-wider text-primary-600 bg-primary-50 px-2.5 py-1 rounded-full mb-2">
            {cert.category_name}
          </span>
        )}
        <h3 className="font-black text-gray-900 text-sm leading-snug mb-3 line-clamp-2">{cert.course_title}</h3>

        <div className="space-y-0 divide-y divide-gray-50 mb-4">
          {[
            ['Issued',     issued],
            ['Cert ID',    cert.certificate_number],
            cert.duration && ['Duration', cert.duration],
            cert.course_level && ['Level', cert.course_level],
          ].filter((x): x is [string, string] => Boolean(x)).map(([label, val]) => (
            <div key={label} className="flex justify-between py-2 text-xs">
              <span className="text-gray-400">{label}</span>
              <span className="font-semibold text-gray-700 font-mono">{val}</span>
            </div>
          ))}
        </div>

        {/* actions */}
        <div className="flex gap-2">
          <a
            href={`${BACKEND}/student/certificate-download.php?cert=${cert.certificate_number}`}
            className="flex-1 flex items-center justify-center gap-1.5 bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold py-2.5 rounded-xl transition-colors"
          >
            ↓ Download
          </a>
          <button
            onClick={handleShare}
            className="flex-1 flex items-center justify-center gap-1.5 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-bold py-2.5 rounded-xl transition-colors border border-gray-100"
          >
            ↗ Share
          </button>
          <a
            href={`${BACKEND}/student/certificate-view.php?cert=${cert.certificate_number}`}
            target="_blank"
            rel="noreferrer"
            className="w-10 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-500 text-sm rounded-xl transition-colors border border-gray-100"
            title="View full certificate"
          >
            ◎
          </a>
        </div>

        {/* verify link */}
        <div className="mt-3 pt-3 border-t border-gray-50">
          <p className="text-[10px] text-gray-300 mb-1 uppercase tracking-widest">Verify</p>
          <p className="font-mono text-[10px] text-primary-500 truncate">{verifyUrl}</p>
        </div>
      </div>
    </div>
  )
}

/* ── skeleton ───────────────────────────────────────────── */
function Skeleton() {
  return (
    <div className="bg-white rounded-3xl border border-gray-100 overflow-hidden animate-pulse">
      <div className="h-48 bg-gray-100" />
      <div className="p-5 space-y-3">
        <div className="h-4 bg-gray-100 rounded-lg w-3/4" />
        <div className="h-3 bg-gray-50 rounded-lg w-full" />
        <div className="h-8 bg-gray-100 rounded-xl mt-4" />
      </div>
    </div>
  )
}

/* ── page ───────────────────────────────────────────────── */
export default function CertificatesPage() {
  const { user } = useAuth()

  const [data,    setData]    = useState<CertificatesData | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    if (!user) return
    fetchCertificates()
      .then(setData)
      .catch(() => {})
      .finally(() => setLoading(false))
  }, [user])

  if (!user) return null

  const certs = data?.certificates ?? []
  const stats = data?.stats
  const total = stats?.total ?? 0
  const earned = MILESTONES.filter(m => m.at <= total)
  const next   = nextMilestone(total)

  return (
    <>
      {/* header */}
        <div className="px-10 pt-9 pb-0 flex items-end justify-between">
          <div>
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-1">Achievements</p>
            <h1 className="text-3xl font-black text-gray-900 tracking-tight">
              Certificates<span className="text-primary-500">.</span>
            </h1>
          </div>
          {total > 0 && (
            <button
              onClick={() => {
                const text = `I've earned ${total} professional certificate${total !== 1 ? 's' : ''} from GIRA Institute! 🏆`
                navigator.share ? navigator.share({ title: 'My Achievements', text }) : navigator.clipboard.writeText(text)
              }}
              className="flex items-center gap-2 bg-gray-900 text-white text-xs font-bold px-4 py-2.5 rounded-xl hover:bg-gray-800 transition-colors"
            >
              ↗ Share achievements
            </button>
          )}
        </div>

        {/* hero banner */}
        <div className="mx-10 mt-6 rounded-3xl bg-gray-900 overflow-hidden relative">
          <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-amber-900/40 via-primary-900/30 to-transparent" />
          <div className="absolute bottom-0 right-0 w-64 h-64 bg-gradient-to-tl from-amber-500/10 to-transparent rounded-tl-full" />
          <div className="relative z-10 px-10 py-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
            <div>
              <p className="text-white/40 text-[10px] uppercase tracking-[0.15em] mb-2">Total earned</p>
              <p className="text-white text-6xl font-black leading-none">
                {loading ? '—' : total}
              </p>
              <p className="text-white/40 text-sm mt-2">professional certificates</p>
            </div>
            <div className="flex gap-10">
              {[
                [stats?.this_year  ?? 0, 'This year'],
                [stats?.this_month ?? 0, 'This month'],
                [earned.length,          'Milestones'],
              ].map(([val, lbl]) => (
                <div key={String(lbl)} className="text-center">
                  <p className="text-white text-3xl font-black">{val}</p>
                  <p className="text-white/30 text-[10px] uppercase tracking-[0.12em] mt-1">{lbl}</p>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* milestones */}
        {(earned.length > 0 || next) && (
          <div className="mx-10 mt-7">
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-4">Milestones</p>
            <div className="flex flex-wrap gap-3">
              {earned.map(m => (
                <div key={m.at} className="flex items-center gap-3 bg-white border border-emerald-100 rounded-2xl px-4 py-3 shadow-sm">
                  <div className="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-black text-sm">
                    {m.icon}
                  </div>
                  <div>
                    <p className="text-xs font-bold text-gray-800">{m.label}</p>
                    <p className="text-[10px] text-gray-400">{m.sub}</p>
                  </div>
                  <span className="ml-1 text-emerald-500 text-xs font-black">✓</span>
                </div>
              ))}

              {next && (
                <div className="flex items-center gap-3 bg-white border border-dashed border-gray-200 rounded-2xl px-4 py-3">
                  <div className="w-8 h-8 rounded-xl bg-gray-50 text-gray-300 flex items-center justify-center font-black text-sm">
                    {next.icon}
                  </div>
                  <div>
                    <p className="text-xs font-bold text-gray-400">{next.label}</p>
                    <p className="text-[10px] text-gray-300">{next.at - total} more to unlock</p>
                  </div>
                  {/* mini progress */}
                  <div className="w-16 h-1.5 bg-gray-100 rounded-full overflow-hidden ml-1">
                    <div
                      className="h-full bg-gradient-to-r from-primary-400 to-indigo-400 rounded-full"
                      style={{ width: `${Math.min((total / next.at) * 100, 100)}%` }}
                    />
                  </div>
                </div>
              )}
            </div>
          </div>
        )}

        {/* certificates grid */}
        <div className="mx-10 mt-7 mb-14">
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-5">
            {loading ? 'Loading…' : `${total} certificate${total !== 1 ? 's' : ''}`}
          </p>

          {loading ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {[0,1,2].map(i => <Skeleton key={i} />)}
            </div>
          ) : certs.length === 0 ? (
            <div className="bg-white rounded-3xl border border-gray-100 p-16 text-center shadow-sm">
              <div className="w-16 h-16 rounded-2xl bg-gray-50 flex items-center justify-center mx-auto mb-4 text-2xl text-gray-300">
                ✦
              </div>
              <h3 className="font-bold text-gray-700 mb-2">No certificates yet</h3>
              <p className="text-gray-400 text-sm mb-6 max-w-xs mx-auto">
                Complete a course to earn your first professional certificate
              </p>
              <div className="flex gap-3 justify-center">
                <Link to="/my-courses" className="bg-gray-900 text-white text-sm font-bold px-5 py-2.5 rounded-xl hover:bg-gray-800 transition-colors">
                  Continue learning
                </Link>
                <Link to="/courses" className="bg-white border border-gray-200 text-gray-600 text-sm font-semibold px-5 py-2.5 rounded-xl hover:border-gray-400 transition-colors">
                  Browse courses
                </Link>
              </div>
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
              {certs.map(cert => (
                <CertCard key={cert.id} cert={cert} userName={user.full_name} />
              ))}
            </div>
          )}
        </div>
    </>
  )
}
