import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useCallback, useRef } from 'react'
import { useParams, useNavigate, Link } from 'react-router-dom'
import { fetchCoursePlayer, markLessonComplete, submitQuiz } from '@/api/student'
import { captureEvent } from '@/utils/analytics'
import type { CoursePlayerData, PlayerLesson, PlayerChapter, PlayerQuiz, QuizSubmitResult } from '@/api/student'

const BACKEND = BACKEND_ROOT

function videoEmbedUrl(url: string): string | null {
  if (!url) return null
  const yt = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\s]+)/)
  if (yt) return `https://www.youtube.com/embed/${yt[1]}?rel=0&modestbranding=1`
  const vi = url.match(/vimeo\.com\/(\d+)/)
  if (vi) return `https://player.vimeo.com/video/${vi[1]}`
  return url
}

function Sidebar({
  data, activeId, onSelect, sidebarOpen, setSidebarOpen,
}: {
  data: CoursePlayerData
  activeId: number | null
  onSelect: (l: PlayerLesson, ch: PlayerChapter) => void
  sidebarOpen: boolean
  setSidebarOpen: (v: boolean) => void
}) {
  const [openChapters, setOpenChapters] = useState<Set<number>>(() => {
    const s = new Set<number>()
    data.chapters.forEach(ch => {
      if (ch.lessons.some(l => l.id === activeId)) s.add(ch.id)
      if (ch.completed_count < ch.lesson_count) s.add(ch.id)
    })
    if (s.size === 0 && data.chapters[0]) s.add(data.chapters[0].id)
    return s
  })

  const toggle = (id: number) =>
    setOpenChapters(prev => { const s = new Set(prev); s.has(id) ? s.delete(id) : s.add(id); return s })

  const pct = data.course.progress_percentage

  return (
    <>
      {sidebarOpen && (
        <div className="fixed inset-0 bg-black/60 z-20 lg:hidden" onClick={() => setSidebarOpen(false)} />
      )}
      <aside className={`
        fixed lg:relative inset-y-0 left-0 z-30 lg:z-auto
        w-[280px] shrink-0 bg-gray-950 border-r border-white/5
        flex flex-col transition-transform duration-300
        ${sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'}
      `}>
        <div className="px-5 pt-5 pb-4 border-b border-white/5">
          <Link to="/my-courses" className="flex items-center gap-1.5 text-white/30 hover:text-white/60 text-[10px] font-bold uppercase tracking-widest mb-3 transition-colors">
            ← My courses
          </Link>
          <h2 className="text-white font-black text-sm leading-snug line-clamp-2 mb-3">
            {data.course.title}
          </h2>
          <div className="flex items-center justify-between text-[10px] font-bold text-white/30 mb-1.5">
            <span className="uppercase tracking-widest">Progress</span>
            <span className="text-white/60">{pct}%</span>
          </div>
          <div className="h-1 bg-white/10 rounded-full overflow-hidden">
            <div
              className="h-full rounded-full bg-gradient-to-r from-primary-500 to-emerald-400 transition-all duration-700"
              style={{ width: `${pct}%` }}
            />
          </div>
        </div>

        <nav className="flex-1 overflow-y-auto py-3">
          {data.chapters.map((ch, ci) => {
            const open    = openChapters.has(ch.id)
            const allDone = ch.completed_count === ch.lesson_count && ch.lesson_count > 0
            return (
              <div key={ch.id}>
                <button
                  onClick={() => toggle(ch.id)}
                  className="w-full flex items-center gap-2.5 px-5 py-3 text-left hover:bg-white/5 transition-colors group"
                >
                  <span className={`text-[10px] font-black w-5 h-5 rounded-md flex items-center justify-center shrink-0 ${
                    allDone ? 'bg-emerald-500/20 text-emerald-400' : 'bg-white/8 text-white/30'
                  }`}>
                    {allDone ? '✓' : ci + 1}
                  </span>
                  <span className="flex-1 text-xs font-bold text-white/60 group-hover:text-white/80 transition-colors leading-snug">
                    {ch.title}
                  </span>
                  <span className="text-[10px] text-white/20 shrink-0">{ch.completed_count}/{ch.lesson_count}</span>
                  <span className={`text-white/20 text-[10px] transition-transform duration-200 ${open ? 'rotate-90' : ''}`}>▶</span>
                </button>

                {open && (
                  <div className="pb-1">
                    {ch.lessons.map((l, li) => {
                      const active = l.id === activeId
                      return (
                        <button
                          key={l.id}
                          onClick={() => { onSelect(l, ch); setSidebarOpen(false) }}
                          className={`w-full flex items-center gap-3 pl-10 pr-4 py-2.5 text-left transition-all ${
                            active ? 'bg-primary-500/15 border-r-2 border-primary-400' : 'hover:bg-white/5'
                          }`}
                        >
                          <span className={`w-4 h-4 rounded-full border flex items-center justify-center shrink-0 text-[9px] font-black ${
                            l.is_completed
                              ? 'bg-emerald-500 border-emerald-500 text-white'
                              : active
                              ? 'border-primary-400 text-primary-400'
                              : 'border-white/15 text-white/20'
                          }`}>
                            {l.is_completed ? '✓' : li + 1}
                          </span>
                          <span className={`flex-1 text-xs leading-snug ${
                            active ? 'text-white font-semibold' : l.is_completed ? 'text-white/40' : 'text-white/55'
                          }`}>
                            {l.title}
                          </span>
                          {l.duration && (
                            <span className="text-[10px] text-white/20 shrink-0">{l.duration}m</span>
                          )}
                        </button>
                      )
                    })}
                  </div>
                )}
              </div>
            )
          })}
        </nav>
      </aside>
    </>
  )
}

function QuizPanel({ quiz }: { quiz: PlayerQuiz }) {
  const [phase, setPhase]     = useState<'intro' | 'taking' | 'done'>('intro')
  const [answers, setAnswers] = useState<Record<number, number>>({})
  const [result, setResult]   = useState<QuizSubmitResult | null>(null)
  const [error, setError]     = useState('')
  const [submitting, setSubmitting] = useState(false)
  const [startedAt, setStartedAt]   = useState(0)

  const exhausted = quiz.attempts_left === 0

  const start = () => {
    setAnswers({}); setResult(null); setError('')
    setStartedAt(Date.now())
    setPhase('taking')
  }

  const submit = async () => {
    const unanswered = quiz.questions.filter(q => !answers[q.id])
    if (unanswered.length > 0) {
      setError(`Please answer all questions (${unanswered.length} remaining).`)
      return
    }
    setSubmitting(true); setError('')
    try {
      const res = await submitQuiz(quiz.id, answers, Math.round((Date.now() - startedAt) / 1000))
      setResult(res)
      setPhase('done')
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Failed to submit')
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="mt-8 bg-white/5 border border-white/8 rounded-2xl overflow-hidden max-w-3xl">
      <div className="px-6 py-4 border-b border-white/8 flex items-center gap-3">
        <span className="w-8 h-8 rounded-lg bg-teal-500/15 text-teal-400 flex items-center justify-center text-sm font-black">?</span>
        <div className="flex-1">
          <p className="text-white/80 font-bold text-sm">{quiz.title}</p>
          {quiz.description && <p className="text-white/30 text-[11px] mt-0.5">{quiz.description}</p>}
        </div>
        {quiz.passed && <span className="text-[10px] font-bold text-emerald-400 bg-emerald-500/15 px-2.5 py-1 rounded-full">✓ Passed</span>}
      </div>

      {phase === 'intro' && (
        <div className="px-6 py-6">
          <div className="flex flex-wrap gap-x-8 gap-y-2 text-xs mb-6">
            <span className="text-white/40">Questions <b className="text-white/70 ml-1">{quiz.questions.length}</b></span>
            <span className="text-white/40">Passing score <b className="text-white/70 ml-1">{quiz.passing_score}%</b></span>
            <span className="text-white/40">Attempts <b className="text-white/70 ml-1">{quiz.max_attempts > 0 ? `${quiz.attempt_count}/${quiz.max_attempts}` : `${quiz.attempt_count} (unlimited)`}</b></span>
          </div>
          {exhausted ? (
            <p className="text-red-400/80 text-xs font-bold">No attempts remaining for this quiz.</p>
          ) : (
            <button onClick={start}
              className="bg-teal-500 hover:bg-teal-400 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors">
              {quiz.attempt_count > 0 ? 'Retake quiz →' : 'Start quiz →'}
            </button>
          )}
        </div>
      )}

      {phase === 'taking' && (
        <div className="px-6 py-6 space-y-6">
          {quiz.questions.map((q, qi) => (
            <div key={q.id}>
              <p className="text-white/80 text-sm font-bold mb-3">
                <span className="text-teal-400/70 mr-2">{qi + 1}.</span>{q.question_text}
              </p>
              <div className="space-y-2">
                {q.answers.map(a => {
                  const picked = answers[q.id] === a.id
                  return (
                    <button key={a.id} onClick={() => setAnswers(p => ({ ...p, [q.id]: a.id }))}
                      className={`w-full flex items-center gap-3 px-4 py-2.5 rounded-xl text-left text-xs transition-all border ${
                        picked ? 'bg-teal-500/15 border-teal-500/40 text-white' : 'bg-white/4 border-white/8 text-white/55 hover:border-white/20'
                      }`}>
                      <span className={`w-3.5 h-3.5 rounded-full border-2 shrink-0 ${picked ? 'bg-teal-400 border-teal-400' : 'border-white/20'}`} />
                      {a.answer_text}
                    </button>
                  )
                })}
              </div>
            </div>
          ))}

          {error && <p className="text-red-400 text-xs font-bold">{error}</p>}

          <button onClick={submit} disabled={submitting}
            className="bg-teal-500 hover:bg-teal-400 disabled:bg-teal-900 text-white text-xs font-bold px-6 py-2.5 rounded-xl transition-colors flex items-center gap-2">
            {submitting && <span className="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
            Submit answers
          </button>
        </div>
      )}

      {phase === 'done' && result && (
        <div className="px-6 py-6">
          <div className="flex items-center gap-5 mb-6">
            <div className={`w-16 h-16 rounded-2xl flex items-center justify-center text-2xl font-black ${
              result.passed ? 'bg-emerald-500/15 text-emerald-400' : 'bg-red-500/15 text-red-400'
            }`}>
              {result.percentage}%
            </div>
            <div>
              <p className={`font-black text-lg ${result.passed ? 'text-emerald-400' : 'text-red-400'}`}>
                {result.passed ? 'Quiz passed — well done!' : 'Not passed yet'}
              </p>
              <p className="text-white/40 text-xs mt-1">
                {result.score}/{result.total} correct · passing score {result.passing_score}%
                {result.attempts_left >= 0 && ` · ${result.attempts_left} attempt${result.attempts_left === 1 ? '' : 's'} left`}
              </p>
            </div>
          </div>

          <div className="space-y-2 mb-6">
            {quiz.questions.map((q, qi) => {
              const ok = result.correct[String(q.id)]
              const given  = q.answers.find(a => a.id === answers[q.id])
              const right  = q.answers.find(a => a.id === result.correct_answers[String(q.id)])
              return (
                <div key={q.id} className={`px-4 py-3 rounded-xl border text-xs ${
                  ok ? 'bg-emerald-500/8 border-emerald-500/20' : 'bg-red-500/8 border-red-500/20'
                }`}>
                  <p className="text-white/70 font-bold mb-1">
                    <span className={ok ? 'text-emerald-400' : 'text-red-400'}>{ok ? '✓' : '✕'}</span>
                    <span className="mx-2">Q{qi + 1}</span>{q.question_text}
                  </p>
                  <p className="text-white/40">Your answer: <span className="text-white/60">{given?.answer_text ?? '—'}</span></p>
                  {!ok && right && <p className="text-white/40">Correct: <span className="text-emerald-400/80">{right.answer_text}</span></p>}
                </div>
              )
            })}
          </div>

          {!result.passed && result.attempts_left !== 0 && (
            <button onClick={start}
              className="bg-white/8 hover:bg-white/15 text-white/70 text-xs font-bold px-5 py-2.5 rounded-xl transition-all">
              Try again →
            </button>
          )}
        </div>
      )}
    </div>
  )
}

function LessonView({
  lesson, chapter, onComplete, onPrev, onNext, completing,
}: {
  lesson: PlayerLesson
  chapter: PlayerChapter
  courseId: number
  onComplete: () => void
  onPrev: (() => void) | null
  onNext: (() => void) | null
  completing: boolean
}) {
  const embedUrl = lesson.video_url ? videoEmbedUrl(lesson.video_url) : null
  const scrollRef = useRef<HTMLDivElement>(null)

  // Opening the next lesson must start at its first line, not at whatever
  // scroll offset the previous lesson was left at.
  useEffect(() => {
    scrollRef.current?.scrollTo({ top: 0 })
  }, [lesson.id])

  return (
    <div className="flex flex-col h-full">
      <div className="px-8 pt-7 pb-5 border-b border-white/5 flex items-start justify-between gap-4 shrink-0">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">{chapter.title}</p>
          <h1 className="text-2xl font-black text-white leading-tight">{lesson.title}</h1>
          {lesson.duration && <p className="text-white/30 text-xs mt-1.5">⏱ {lesson.duration} min</p>}
        </div>
        {lesson.is_completed ? (
          <div className="flex items-center gap-2 bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-xs font-bold px-4 py-2.5 rounded-xl shrink-0">
            ✓ Completed
          </div>
        ) : (
          <button
            onClick={onComplete}
            disabled={completing}
            className="flex items-center gap-2 bg-primary-500 hover:bg-primary-400 disabled:bg-primary-800 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors shrink-0"
          >
            {completing
              ? <span className="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin" />
              : '✓'
            }
            Mark complete
          </button>
        )}
      </div>

      <div ref={scrollRef} className="flex-1 overflow-y-auto px-8 py-7">
        {embedUrl && (
          <div className="mb-8 rounded-2xl overflow-hidden bg-black aspect-video shadow-2xl shadow-black/50">
            <iframe
              src={embedUrl}
              className="w-full h-full"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              allowFullScreen
            />
          </div>
        )}
        {lesson.content && (
          <div className="text-white/70 text-sm leading-relaxed whitespace-pre-wrap max-w-3xl">
            {lesson.content}
          </div>
        )}
        {!embedUrl && !lesson.content && (
          <div className="flex flex-col items-center justify-center py-20 text-white/20">
            <p className="text-4xl mb-3">📄</p>
            <p className="text-sm">No content for this lesson yet.</p>
          </div>
        )}
        {lesson.quiz && <QuizPanel quiz={lesson.quiz} />}
      </div>

      <div className="px-8 py-5 border-t border-white/5 flex items-center justify-between shrink-0">
        {onPrev ? (
          <button onClick={onPrev} className="flex items-center gap-2 text-white/40 hover:text-white/80 text-xs font-bold transition-colors">
            ← Previous
          </button>
        ) : <div />}
        {onNext ? (
          <button
            onClick={onNext}
            className="flex items-center gap-2 bg-white/8 hover:bg-white/15 text-white/70 hover:text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all"
          >
            Next lesson →
          </button>
        ) : (
          <Link
            to="/my-courses"
            className="flex items-center gap-2 bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-400 text-xs font-bold px-5 py-2.5 rounded-xl transition-all"
          >
            🎉 Finish course
          </Link>
        )}
      </div>
    </div>
  )
}

function CourseOverview({ data, onSelect }: { data: CoursePlayerData; onSelect: (l: PlayerLesson, ch: PlayerChapter) => void }) {
  const c   = data.course
  const img = c.image_url ? `${BACKEND}/${c.image_url.replace(/^\//, '')}` : null

  return (
    <div className="px-8 py-8 overflow-y-auto h-full">
      <div className="flex gap-6 mb-10">
        <div className="w-32 h-24 rounded-2xl overflow-hidden shrink-0 bg-gray-900">
          {img
            ? <img src={img} alt={c.title} className="w-full h-full object-cover" />
            : <div className="w-full h-full bg-gradient-to-br from-primary-900 to-indigo-900 flex items-center justify-center text-white/10 text-4xl font-black">{c.title[0]}</div>
          }
        </div>
        <div>
          <h1 className="text-2xl font-black text-white mb-2">{c.title}</h1>
          {c.description && <p className="text-white/40 text-sm leading-relaxed max-w-xl">{c.description}</p>}
          <div className="flex items-center gap-4 mt-3">
            <span className="text-[10px] font-bold uppercase tracking-widest text-white/25">{c.duration ?? 'Self-paced'}</span>
            <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${
              c.status === 'completed' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-primary-500/20 text-primary-400'
            }`}>
              {c.status === 'completed' ? '✓ Completed' : `${c.progress_percentage}% done`}
            </span>
          </div>
        </div>
      </div>

      <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-5">Course content</p>
      <div className="space-y-3 max-w-3xl">
        {data.chapters.map((ch, ci) => {
          const firstLesson = ch.lessons[0]
          const allDone     = ch.completed_count === ch.lesson_count && ch.lesson_count > 0
          return (
            <div key={ch.id} className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
              <div className="flex items-center gap-4 px-5 py-4">
                <span className={`w-7 h-7 rounded-lg flex items-center justify-center text-xs font-black shrink-0 ${
                  allDone ? 'bg-emerald-500/20 text-emerald-400' : 'bg-white/8 text-white/30'
                }`}>{allDone ? '✓' : ci + 1}</span>
                <div className="flex-1 min-w-0">
                  <p className="text-white/80 font-bold text-sm">{ch.title}</p>
                  <p className="text-white/25 text-[10px] mt-0.5">{ch.completed_count}/{ch.lesson_count} lessons</p>
                </div>
                {firstLesson && (
                  <button
                    onClick={() => onSelect(firstLesson, ch)}
                    className="text-[10px] font-bold text-primary-400 hover:text-primary-300 bg-primary-500/10 hover:bg-primary-500/20 px-3 py-1.5 rounded-lg transition-colors shrink-0"
                  >
                    {ch.completed_count > 0 ? 'Continue' : 'Start'} →
                  </button>
                )}
              </div>
              {ch.lesson_count > 0 && (
                <div className="h-0.5 bg-white/5">
                  <div
                    className="h-full bg-gradient-to-r from-primary-500 to-emerald-400"
                    style={{ width: `${(ch.completed_count / ch.lesson_count) * 100}%` }}
                  />
                </div>
              )}
            </div>
          )
        })}
      </div>
    </div>
  )
}

export default function CoursePlayerPage() {
  const { courseId } = useParams<{ courseId: string }>()
  const navigate     = useNavigate()

  const [data,          setData]          = useState<CoursePlayerData | null>(null)
  const [error,         setError]         = useState<string | null>(null)
  const [activeLesson,  setActiveLesson]  = useState<PlayerLesson | null>(null)
  const [activeChapter, setActiveChapter] = useState<PlayerChapter | null>(null)
  const [completing,    setCompleting]    = useState(false)
  const [sidebarOpen,   setSidebarOpen]   = useState(false)

  const id = parseInt(courseId ?? '0')

  useEffect(() => {
    if (!id) { navigate('/my-courses'); return }
    fetchCoursePlayer(id)
      .then(d => {
        setData(d)
        if (d.course.current_lesson_id) {
          for (const ch of d.chapters) {
            const l = ch.lessons.find(l => l.id === d.course.current_lesson_id)
            if (l) { setActiveLesson(l); setActiveChapter(ch); break }
          }
        }
      })
      .catch(e => setError(e.message))
  }, [id, navigate])

  const allLessons: { lesson: PlayerLesson; chapter: PlayerChapter }[] = []
  data?.chapters.forEach(ch => ch.lessons.forEach(l => allLessons.push({ lesson: l, chapter: ch })))

  const activeIdx = activeLesson ? allLessons.findIndex(x => x.lesson.id === activeLesson.id) : -1
  const prevItem  = activeIdx > 0 ? allLessons[activeIdx - 1] : null
  const nextItem  = activeIdx >= 0 && activeIdx < allLessons.length - 1 ? allLessons[activeIdx + 1] : null

  const activeLessonId  = activeLesson?.id ?? null
  const activeChapterId = activeChapter?.id ?? null

  // Feature adoption: a lesson only opens once the student is inside the
  // course, so this is the "actually learning" signal for the funnel.
  useEffect(() => {
    if (!activeLessonId) return
    captureEvent('lesson_started', {
      course_id: id,
      lesson_id: activeLessonId,
      chapter_id: activeChapterId,
    })
  }, [id, activeLessonId, activeChapterId])

  const handleSelect = useCallback((l: PlayerLesson, ch: PlayerChapter) => {
    setActiveLesson(l); setActiveChapter(ch)
  }, [])

  const handleComplete = async () => {
    if (!activeLesson || !data) return
    setCompleting(true)
    try {
      const res = await markLessonComplete(id, activeLesson.id)
      captureEvent('lesson_completed', {
        course_id: id,
        lesson_id: activeLesson.id,
        progress: res.progress,
        course_status: res.status,
      })
      if (res.status === 'completed') {
        captureEvent('course_completed', { course_id: id })
      }
      setData(prev => {
        if (!prev) return prev
        return {
          ...prev,
          course: { ...prev.course, progress_percentage: res.progress, status: res.status },
          chapters: prev.chapters.map(ch => ({
            ...ch,
            lessons: ch.lessons.map(l => l.id === activeLesson.id ? { ...l, is_completed: true } : l),
            completed_count: ch.lessons.filter(l => l.id === activeLesson.id ? true : l.is_completed).length,
          })),
        }
      })
      setActiveLesson(prev => prev ? { ...prev, is_completed: true } : prev)
    } finally {
      setCompleting(false)
    }
  }

  if (error) return (
    <div className="flex min-h-screen items-center justify-center bg-[#0f1117]">
      <div className="text-center">
        <p className="text-white/40 text-sm mb-4">{error}</p>
        <Link to="/my-courses" className="text-primary-400 text-sm font-bold hover:text-primary-300">← Back to my courses</Link>
      </div>
    </div>
  )

  if (!data) return (
    <div className="flex min-h-screen items-center justify-center bg-[#0f1117]">
      <div className="w-8 h-8 rounded-full border-2 border-primary-500 border-t-transparent animate-spin" />
    </div>
  )

  return (
    <div className="flex h-screen bg-[#0f1117] overflow-hidden">
      <Sidebar
        data={data}
        activeId={activeLesson?.id ?? null}
        onSelect={handleSelect}
        sidebarOpen={sidebarOpen}
        setSidebarOpen={setSidebarOpen}
      />

      <div className="flex-1 flex flex-col min-w-0 h-full">
        {/* top bar */}
        <div className="flex items-center gap-3 px-6 py-3.5 border-b border-white/5 shrink-0">
          <button
            onClick={() => setSidebarOpen(true)}
            className="lg:hidden text-white/40 hover:text-white/70 text-lg transition-colors"
          >
            ☰
          </button>
          <p className="flex-1 text-white/40 text-xs font-medium truncate">
            {activeLesson ? activeChapter?.title : data.course.title}
          </p>
          <div className="flex items-center gap-2 shrink-0">
            <div className="w-24 h-1 bg-white/10 rounded-full overflow-hidden">
              <div
                className="h-full bg-gradient-to-r from-primary-500 to-emerald-400 rounded-full transition-all duration-700"
                style={{ width: `${data.course.progress_percentage}%` }}
              />
            </div>
            <span className="text-white/30 text-[10px] font-bold">{data.course.progress_percentage}%</span>
          </div>
        </div>

        <div className="flex-1 overflow-hidden">
          {activeLesson && activeChapter ? (
            <LessonView
              lesson={activeLesson}
              chapter={activeChapter}
              courseId={id}
              onComplete={handleComplete}
              onPrev={prevItem ? () => handleSelect(prevItem.lesson, prevItem.chapter) : null}
              onNext={nextItem ? () => handleSelect(nextItem.lesson, nextItem.chapter) : null}
              completing={completing}
            />
          ) : allLessons.length === 0 ? (
            <div className="h-full flex items-center justify-center px-8">
              <div className="text-center max-w-md">
                <p className="text-4xl mb-4">📖</p>
                <h2 className="text-white font-black text-lg mb-2">Lessons are being prepared</h2>
                <p className="text-white/40 text-sm mb-6">
                  Your enrolment is active and {data.course.title} is yours. The chapters for this
                  course have not been published yet — they appear here as soon as the instructor
                  adds them.
                </p>
                <Link
                  to="/my-courses"
                  className="text-primary-400 text-sm font-bold hover:text-primary-300"
                >
                  ← Back to my courses
                </Link>
              </div>
            </div>
          ) : (
            <CourseOverview data={data} onSelect={handleSelect} />
          )}
        </div>
      </div>
    </div>
  )
}
