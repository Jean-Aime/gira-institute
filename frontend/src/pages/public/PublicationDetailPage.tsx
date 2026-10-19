import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'
import { useParams, Link, useNavigate } from 'react-router-dom'
import { fetchPublicationDetail } from '@/api/public'
import type { PublicationDetailData } from '@/api/public'

const BACKEND = BACKEND_ROOT

const CAT_COLORS: Record<string, string> = {
  news:     'bg-blue-50 text-blue-700',
  events:   'bg-violet-50 text-violet-700',
  research: 'bg-emerald-50 text-emerald-700',
  blog:     'bg-amber-50 text-amber-700',
}

function imgSrc(path: string | null) {
  if (!path) return null
  return path.startsWith('http') ? path : `${BACKEND}/${path.replace(/^\//, '')}`
}

export default function PublicationDetailPage() {
  const { id }   = useParams<{ id: string }>()
  const navigate = useNavigate()
  const [data,     setData]     = useState<PublicationDetailData | null>(null)
  const [loading,  setLoading]  = useState(true)
  const [lightbox, setLightbox] = useState<string | null>(null)

  useEffect(() => {
    if (!id) { navigate('/publications'); return }
    fetchPublicationDetail(Number(id))
      .then(setData)
      .catch(() => navigate('/publications'))
      .finally(() => setLoading(false))
  }, [id, navigate])

  if (loading) return (
    <div className="min-h-screen bg-[#f5f4f0] flex items-center justify-center">
      <div className="w-8 h-8 rounded-full border-2 border-primary-500 border-t-transparent animate-spin" />
    </div>
  )

  if (!data) return null
  const { publication: pub, images, related } = data
  const catColor = CAT_COLORS[pub.category] ?? 'bg-gray-100 text-gray-600'
  const date     = new Date(pub.created_at).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })
  const heroImg  = imgSrc(pub.featured_image)

  return (
    <div className="bg-[#f5f4f0]">

      {/* HERO */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        {heroImg && (
          <>
            <img src={heroImg} alt={pub.title} className="absolute inset-0 w-full h-full object-cover opacity-20" />
            <div className="absolute inset-0 bg-gradient-to-t from-gray-950 via-gray-950/80 to-gray-950/60" />
          </>
        )}
        <div className="relative z-10 max-w-3xl mx-auto px-6 text-center">
          <span className={`inline-block text-[10px] font-black px-3 py-1.5 rounded-full capitalize mb-6 ${catColor}`}>
            {pub.category}
          </span>
          <h1 className="text-3xl lg:text-5xl font-black text-white leading-tight mb-5">{pub.title}</h1>
          <div className="flex items-center justify-center gap-3 text-white/30 text-sm flex-wrap">
            <span>By {pub.author}</span>
            <span>·</span>
            <span>{date}</span>
            <span>·</span>
            <span>👁 {pub.views_count.toLocaleString()} views</span>
          </div>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* CONTENT */}
      <section className="py-12 px-6">
        <div className="max-w-3xl mx-auto">

          <Link to="/publications" className="inline-flex items-center gap-2 text-primary-600 hover:text-primary-700 text-xs font-black uppercase tracking-widest mb-8 transition-colors">
            ← Publications
          </Link>

          <div className="bg-white rounded-[2rem] overflow-hidden shadow-sm border border-gray-100">

            {heroImg && (
              <div className="h-72 overflow-hidden">
                <img src={heroImg} alt={pub.title} className="w-full h-full object-cover" />
              </div>
            )}

            {pub.excerpt && (
              <div className="mx-8 mt-8 bg-[#f5f4f0] border-l-4 border-primary-500 rounded-r-2xl px-6 py-5">
                <p className="text-gray-600 text-sm leading-relaxed italic">{pub.excerpt}</p>
              </div>
            )}

            <div className="px-8 py-8">
              <div className="text-gray-600 leading-relaxed whitespace-pre-wrap text-sm">
                {pub.content}
              </div>
            </div>

            {images.length > 0 && (
              <div className="px-8 pb-8">
                <p className="text-[10px] font-black uppercase tracking-[0.15em] text-gray-400 mb-4">Additional Images</p>
                <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                  {images.map((src, i) => {
                    const full = imgSrc(src)
                    return full ? (
                      <button key={i} onClick={() => setLightbox(full)}
                        className="rounded-2xl overflow-hidden h-32 hover:opacity-90 transition-opacity">
                        <img src={full} alt={`Image ${i + 1}`} className="w-full h-full object-cover hover:scale-105 transition-transform duration-500" />
                      </button>
                    ) : null
                  })}
                </div>
              </div>
            )}

            {pub.attachment_path && (
              <div className="mx-8 mb-8 bg-primary-50 border border-primary-100 rounded-2xl p-6">
                <p className="font-black text-gray-900 text-sm mb-1">📎 Document Attachment</p>
                <p className="text-gray-400 text-xs mb-4">Download the attached document for additional information.</p>
                <a href={imgSrc(pub.attachment_path) ?? '#'} target="_blank" rel="noreferrer"
                  className="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-400 text-white text-xs font-black px-5 py-2.5 rounded-xl transition-colors">
                  ↓ Download Document
                </a>
              </div>
            )}
          </div>

          {related.length > 0 && (
            <div className="mt-12">
              <p className="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 mb-6">Related Publications</p>
              <div className="grid sm:grid-cols-3 gap-4">
                {related.map(r => {
                  const rImg  = imgSrc(r.featured_image)
                  const rDate = new Date(r.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
                  return (
                    <Link key={r.id} to={`/publications/${r.id}`}
                      className="group bg-white rounded-3xl overflow-hidden border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                      <div className="h-32 bg-gray-100 overflow-hidden">
                        {rImg
                          ? <img src={rImg} alt={r.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                          : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-3xl">📰</div>
                        }
                      </div>
                      <div className="p-4">
                        <p className="font-black text-gray-900 text-xs leading-snug line-clamp-2 mb-1">{r.title}</p>
                        <p className="text-gray-300 text-[10px]">{rDate}</p>
                      </div>
                    </Link>
                  )
                })}
              </div>
            </div>
          )}
        </div>
      </section>

      {lightbox && (
        <div className="fixed inset-0 bg-black/90 z-50 flex items-center justify-center p-4 cursor-pointer" onClick={() => setLightbox(null)}>
          <button onClick={() => setLightbox(null)} className="absolute top-5 right-5 w-10 h-10 bg-white/10 hover:bg-white/20 text-white rounded-full flex items-center justify-center text-xl transition-colors">×</button>
          <img src={lightbox} alt="Full size" className="max-w-full max-h-full rounded-2xl object-contain" onClick={e => e.stopPropagation()} />
        </div>
      )}

    </div>
  )
}
