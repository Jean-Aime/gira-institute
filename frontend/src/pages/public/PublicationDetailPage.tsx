import { useEffect, useState } from 'react'
import { useParams, Link, useNavigate } from 'react-router-dom'
import { fetchPublicationDetail } from '@/api/public'
import type { PublicationDetailData } from '@/api/public'

const BACKEND = '/gira-institute/backend'

const CAT_COLORS: Record<string, string> = {
  news:     'bg-blue-50 text-blue-600',
  events:   'bg-purple-50 text-purple-600',
  research: 'bg-emerald-50 text-emerald-600',
  blog:     'bg-amber-50 text-amber-600',
}

function imgSrc(path: string | null) {
  if (!path) return null
  return path.startsWith('http') ? path : `${BACKEND}/${path.replace(/^\//, '')}`
}

export default function PublicationDetailPage() {
  const { id }     = useParams<{ id: string }>()
  const navigate   = useNavigate()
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
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden py-20">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-indigo-900/50 to-transparent" />
        <div className="relative z-10 max-w-3xl mx-auto px-6 text-center">
          <span className={`inline-block text-[10px] font-bold px-3 py-1 rounded-full capitalize mb-5 ${catColor}`}>
            {pub.category}
          </span>
          <h1 className="text-3xl lg:text-4xl font-black text-white leading-tight mb-4">{pub.title}</h1>
          <p className="text-white/40 text-sm">By {pub.author} &nbsp;·&nbsp; {date}</p>
        </div>
      </section>

      {/* Content */}
      <section className="bg-[#f5f4f0] py-12">
        <div className="max-w-3xl mx-auto px-6">

          {/* Back */}
          <Link to="/publications" className="inline-flex items-center gap-2 text-primary-600 hover:text-primary-700 text-sm font-bold mb-7 transition-colors">
            ← Back to Publications
          </Link>

          <div className="bg-white rounded-3xl overflow-hidden shadow-sm border border-gray-100">

            {/* Meta bar */}
            <div className="flex items-center justify-between gap-4 px-8 py-5 border-b border-gray-50 flex-wrap">
              <div className="flex items-center gap-3">
                <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full capitalize ${catColor}`}>{pub.category}</span>
                <span className="text-gray-300 text-xs">{date}</span>
              </div>
              <span className="text-gray-300 text-xs">👁 {pub.views_count.toLocaleString()} views</span>
            </div>

            {/* Featured image */}
            {heroImg && (
              <div className="px-8 pt-7">
                <img src={heroImg} alt={pub.title} className="w-full rounded-2xl object-cover max-h-80" />
              </div>
            )}

            {/* Excerpt */}
            {pub.excerpt && (
              <div className="mx-8 mt-7 bg-[#f5f4f0] border-l-4 border-primary-500 rounded-r-xl px-5 py-4">
                <p className="text-gray-600 text-sm leading-relaxed italic">{pub.excerpt}</p>
              </div>
            )}

            {/* Body */}
            <div className="px-8 py-7">
              <div className="prose prose-sm max-w-none text-gray-600 leading-relaxed whitespace-pre-wrap">
                {pub.content}
              </div>
            </div>

            {/* Additional images */}
            {images.length > 0 && (
              <div className="px-8 pb-7">
                <h3 className="font-black text-gray-900 text-sm mb-4">Additional Images</h3>
                <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                  {images.map((src, i) => {
                    const full = imgSrc(src)
                    return full ? (
                      <button key={i} onClick={() => setLightbox(full)}
                        className="rounded-xl overflow-hidden h-32 hover:opacity-90 transition-opacity">
                        <img src={full} alt={`Image ${i + 1}`} className="w-full h-full object-cover hover:scale-105 transition-transform duration-300" />
                      </button>
                    ) : null
                  })}
                </div>
              </div>
            )}

            {/* Attachment */}
            {pub.attachment_path && (
              <div className="mx-8 mb-8 bg-[#f5f4f0] border-l-4 border-primary-500 rounded-r-xl px-5 py-4">
                <h4 className="font-bold text-gray-900 text-sm mb-1">📎 Document Attachment</h4>
                <p className="text-gray-400 text-xs mb-3">Download the attached document for additional information.</p>
                <a
                  href={imgSrc(pub.attachment_path) ?? '#'}
                  target="_blank" rel="noreferrer"
                  className="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-400 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors"
                >
                  ↓ Download Document
                </a>
              </div>
            )}
          </div>

          {/* Related */}
          {related.length > 0 && (
            <div className="mt-10">
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-5">Related Publications</p>
              <div className="grid sm:grid-cols-3 gap-4">
                {related.map(r => {
                  const rImg = imgSrc(r.featured_image)
                  const rDate = new Date(r.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
                  return (
                    <Link key={r.id} to={`/publications/${r.id}`}
                      className="group bg-white rounded-2xl overflow-hidden border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">
                      <div className="h-28 bg-gray-100 overflow-hidden">
                        {rImg
                          ? <img src={rImg} alt={r.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
                          : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-primary-900 flex items-center justify-center text-white/10 text-3xl">📰</div>
                        }
                      </div>
                      <div className="p-4">
                        <p className="font-bold text-gray-900 text-xs leading-snug line-clamp-2 mb-1">{r.title}</p>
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

      {/* Lightbox */}
      {lightbox && (
        <div
          className="fixed inset-0 bg-black/90 z-50 flex items-center justify-center p-4 cursor-pointer"
          onClick={() => setLightbox(null)}
        >
          <button
            onClick={() => setLightbox(null)}
            className="absolute top-5 right-5 w-10 h-10 bg-white/10 hover:bg-white/20 text-white rounded-full flex items-center justify-center text-xl transition-colors"
          >
            ×
          </button>
          <img
            src={lightbox} alt="Full size"
            className="max-w-full max-h-full rounded-2xl object-contain"
            onClick={e => e.stopPropagation()}
          />
        </div>
      )}
    </>
  )
}
