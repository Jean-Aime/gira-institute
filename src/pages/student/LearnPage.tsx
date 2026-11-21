import { useEffect, useMemo, useRef, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import {
  Award,
  CheckCircle2,
  ChevronRight,
  ClipboardList,
  Clock,
  Download,
  ExternalLink,
  FileText,
  Lock,
  PlayCircle,
  RefreshCw,
  RotateCcw,
  Trophy,
} from 'lucide-react';
import { ApiError, api } from '../../lib/api';
import { formatDate } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import type { CourseProgress, CurriculumChapter, LearningQuiz, LearningResource, QuizProgress } from '../../types';
import { Alert, Badge, Button, Card, Modal, useToast } from '../../components/ui';
import { EmptyBlock, ErrorBlock, LoadingBlock, PageHeader, ProgressBar } from '../../components/common';

interface LearnData {
  course: {
    id: number;
    title: string;
    description: string;
    image_url: string | null;
    duration: string | null;
    level: string;
    delivery_mode: string;
    learning_objectives: string[];
  };
  enrollment: { id: number; status: string; progress: number; completed_at: string | null; certificate_issued: boolean };
  progress: CourseProgress;
  curriculum: CurriculumChapter[];
  final_assessments: QuizProgress[];
  quizzes: LearningQuiz[];
  resources: LearningResource[];
  attempts: Record<string, { attempts: number; passed: boolean; best_percentage: number; pending_review: number }>;
  completed_lesson_ids: number[];
}

type Selection = { type: 'lesson' | 'chapter' | 'quiz'; id: number };

interface QuizSession {
  session_id: number;
  attempt_number: number;
  started_at: string;
  expires_at: string | null;
  remaining_seconds: number | null;
  time_limit: number;
}

interface AttemptResult {
  attempt_id: number;
  attempt: number;
  pending_review: boolean;
  show_results: boolean;
  score: number | null;
  max_score: number | null;
  percentage: number | null;
  passed: boolean | null;
  passing_score: number;
  results: { question_id: number; awarded: number; points: number; correct: boolean; requires_review?: boolean }[];
  progress: CourseProgress;
}

interface QuizAttemptFeedback {
  id: number;
  attempt: number;
  score: number;
  max_score: number;
  percentage: number;
  passed: boolean;
  status: string;
  feedback: string | null;
  reviewed_at: string | null;
  submitted_at: string;
  results: { question_id: number; awarded: number; points: number; feedback: string | null }[];
}

function embedUrl(url: string | null | undefined): string | null {
  if (!url) return null;
  const youtube = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([\w-]{6,})/);
  if (youtube) return `https://www.youtube.com/embed/${youtube[1]}`;
  const vimeo = url.match(/vimeo\.com\/(\d+)/);
  if (vimeo) return `https://player.vimeo.com/video/${vimeo[1]}`;
  return url;
}

function quizzesOf(chapter: CurriculumChapter): QuizProgress[] {
  return (chapter.quizzes ?? []) as unknown as QuizProgress[];
}

function requirementNote(quiz: QuizProgress | LearningQuiz): string {
  switch (quiz.requirement) {
    case 'gate':
      return 'Required before the next chapter';
    case 'chapter':
      return 'Required for this chapter';
    case 'course':
      return 'Required for course completion';
    default:
      return 'Optional';
  }
}

function requirementTone(quiz: QuizProgress | LearningQuiz): 'success' | 'warning' | 'neutral' | 'info' {
  if (quiz.requirement === 'optional') return 'neutral';
  if ('passed' in quiz && quiz.passed) return 'success';
  return 'warning';
}

export function LearnPage() {
  // The address carries the course name; the numeric id is still accepted.
  const { courseId: courseRef } = useParams();
  const numericCourseId = Number(courseRef);
  const isNumeric = Number.isInteger(numericCourseId) && numericCourseId > 0;
  const resolved = useApi<{ id: number }>(!isNumeric && courseRef ? `/courses/${courseRef}` : null);
  const courseId = isNumeric ? numericCourseId : resolved.data?.id ?? 0;
  const { data, loading, error, reload } = useApi<LearnData>(courseId > 0 ? `/me/courses/${courseId}` : null);
  const [selection, setSelection] = useState<Selection | null>(null);
  const [quizOpen, setQuizOpen] = useState<LearningQuiz | null>(null);
  const [quizSession, setQuizSession] = useState<QuizSession | null>(null);
  const [feedbackOpen, setFeedbackOpen] = useState<{ id: number; title: string } | null>(null);
  const [feedbackLoading, setFeedbackLoading] = useState(false);
  const [feedbackAttempts, setFeedbackAttempts] = useState<QuizAttemptFeedback[] | null>(null);
  const [busyLesson, setBusyLesson] = useState<number | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const { push } = useToast();

  useEffect(() => {
    if (!data || selection) return;
    const resume = data.progress.resume;
    if (resume.type === 'quiz' && resume.quiz_id) {
      setSelection({ type: 'quiz', id: resume.quiz_id });
      return;
    }
    if (resume.lesson_id) {
      setSelection({ type: 'lesson', id: resume.lesson_id });
      return;
    }
    const firstLesson = data.curriculum.find((chapter) => !chapter.locked)?.lessons[0];
    if (firstLesson) setSelection({ type: 'lesson', id: firstLesson.id });
  }, [data, selection]);

  useEffect(() => {
    if (selection?.type !== 'lesson' || !data) return;
    // Reading a lesson records the resume point server-side.
    api.get(`/me/lessons/${selection.id}`).catch(() => undefined);
  }, [selection, data]);

  const completedIds = useMemo(() => new Set(data?.completed_lesson_ids ?? []), [data]);
  const quizMap = useMemo(() => new Map((data?.quizzes ?? []).map((quiz) => [quiz.id, quiz])), [data]);

  if (loading || resolved.loading) return <LoadingBlock label="Opening the learning environment…" />;
  if (error || !data) return <ErrorBlock message={error ?? 'This course is not available.'} onRetry={reload} />;

  const progress = data.progress;
  const chapter = selection
    ? data.curriculum.find(
        (item) =>
          item.id === selection.id ||
          item.lessons.some((lesson) => lesson.id === selection.id) ||
          (selection.type === 'quiz' && item.quizzes?.some((quiz) => quiz.id === selection.id)),
      )
    : undefined;
  const lesson = chapter?.lessons.find((item) => item.id === selection?.id);
  const activeQuiz = selection?.type === 'quiz' ? quizMap.get(selection.id) : undefined;
  const locked = Boolean(chapter?.locked);
  const isComplete = lesson ? completedIds.has(lesson.id) : Boolean(chapter?.completed);

  const toggleLesson = async (lessonId: number, completed: boolean) => {
    setBusyLesson(lessonId);
    setNotice(null);
    try {
      await api.post(`/me/lessons/${lessonId}/complete`, { completed });
      await reload();
      push(completed ? 'Lesson marked complete.' : 'Lesson reopened.');
    } catch (err) {
      setNotice(err instanceof ApiError ? err.message : 'Progress could not be saved.');
    } finally {
      setBusyLesson(null);
    }
  };

  const openQuiz = async (quizId: number) => {
    setSelection({ type: 'quiz', id: quizId });
    try {
      // The server records when the attempt started; a timed quiz cannot be
      // submitted without this session. Load the assessment fresh so its
      // ordering matches the attempt that was just opened.
      const session = await api.post<QuizSession>(`/me/quizzes/${quizId}/start`, {});
      const quiz = await api.get<LearningQuiz>(`/me/quizzes/${quizId}`);
      setQuizSession(session);
      setQuizOpen(quiz);
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'The assessment could not be started.', 'error');
    }
  };

  const openFeedback = async (quiz: { id: number; title: string }) => {
    setFeedbackOpen(quiz);
    setFeedbackLoading(true);
    setFeedbackAttempts(null);
    try {
      const rows = await api.get<QuizAttemptFeedback[]>(`/me/quizzes/${quiz.id}/attempts`);
      setFeedbackAttempts(rows);
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Feedback could not be loaded.', 'error');
      setFeedbackOpen(null);
    } finally {
      setFeedbackLoading(false);
    }
  };

  const resumeSelection = (): void => {
    const resume = progress.resume;
    if (resume.type === 'quiz' && resume.quiz_id) {
      setSelection({ type: 'quiz', id: resume.quiz_id });
      openQuiz(resume.quiz_id);
      return;
    }
    if (resume.lesson_id) setSelection({ type: 'lesson', id: resume.lesson_id });
  };

  const flatLessons = data.curriculum.filter((item) => !item.locked).flatMap((item) => item.lessons);
  const flatIndex = lesson ? flatLessons.findIndex((item) => item.id === lesson.id) : -1;
  const feedbackQuestions = feedbackOpen ? quizMap.get(feedbackOpen.id)?.questions ?? [] : [];

  return (
    <div className="space-y-4">
      <PageHeader
        eyebrow="Learning environment"
        title={data.course.title}
        description={`${progress.percentage}% complete · ${progress.completed_chapters}/${progress.total_chapters} chapters · ${progress.completed_required_lessons}/${progress.required_lessons} required lessons`}
        actions={
          <>
            <Link to="/my-courses"><Button variant="secondary">My courses</Button></Link>
            {progress.certificate ? (
              <Link to="/certificates"><Button variant="gold"><Award className="h-4 w-4" /> Certificate</Button></Link>
            ) : null}
          </>
        }
      />

      {notice ? <Alert tone="warning" onDismiss={() => setNotice(null)}>{notice}</Alert> : null}
      {progress.status === 'completed' ? (
        <Alert tone="success" title="Course completed">
          You have met every required learning activity{progress.completed_at ? ` on ${formatDate(progress.completed_at)}` : ''}.
          {progress.certificate ? ' Your certificate is available in the certificates area.' : ''}
        </Alert>
      ) : null}

      <Card className="p-4">
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div className="min-w-0 flex-1">
            <div className="flex items-center justify-between text-sm">
              <span className="font-medium text-navy-800">Course progress</span>
              <span className="font-semibold text-royal-700">{progress.percentage}%</span>
            </div>
            <ProgressBar value={progress.percentage} className="mt-2" />
            <dl className="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs text-navy-500 sm:grid-cols-4">
              <div>
                <dt>Required lessons</dt>
                <dd className="font-medium text-navy-800">{progress.completed_required_lessons} / {progress.required_lessons}</dd>
              </div>
              <div>
                <dt>Required assessments</dt>
                <dd className="font-medium text-navy-800">{progress.passed_required_quizzes} / {progress.required_quizzes}</dd>
              </div>
              <div>
                <dt>Chapters completed</dt>
                <dd className="font-medium text-navy-800">{progress.completed_chapters} / {progress.total_chapters}</dd>
              </div>
              <div>
                <dt>Remaining activities</dt>
                <dd className="font-medium text-navy-800">{progress.remaining_activities}</dd>
              </div>
            </dl>
          </div>
          {progress.remaining_activities > 0 ? (
            <Button onClick={resumeSelection}>
              <PlayCircle className="h-4 w-4" /> Continue learning
            </Button>
          ) : null}
        </div>
      </Card>

      <div className="grid gap-4 lg:grid-cols-[310px_1fr]">
        <Card className="h-fit overflow-hidden lg:sticky lg:top-20">
          <div className="border-b border-navy-100 px-4 py-3">
            <p className="text-xs font-semibold uppercase tracking-wide text-navy-500">Curriculum</p>
          </div>
          <div className="max-h-[36rem] overflow-y-auto">
            {data.curriculum.length === 0 ? (
              <p className="px-4 py-6 text-sm text-navy-400">The institute is preparing this curriculum.</p>
            ) : null}
            {data.curriculum.map((item) => {
              const state = progress.chapters[String(item.id)];
              const active = chapter?.id === item.id;
              return (
                <div key={item.id} className="border-b border-navy-50">
                  <button
                    type="button"
                    onClick={() => setSelection({ type: 'chapter', id: item.id })}
                    className={`flex w-full items-start gap-2 px-4 py-2.5 text-left text-sm hover:bg-navy-50 ${active ? 'bg-royal-50/70' : ''}`}
                  >
                    {item.locked ? (
                      <Lock className="mt-0.5 h-4 w-4 shrink-0 text-navy-300" />
                    ) : (
                      <CheckCircle2 className={`mt-0.5 h-4 w-4 shrink-0 ${state?.completed ? 'text-emerald-600' : 'text-navy-300'}`} />
                    )}
                    <span className="min-w-0">
                      <span className="block font-medium text-navy-800">
                        {item.number ? `${item.number}. ` : ''}{item.title}
                      </span>
                      {state && state.required_lessons > 0 ? (
                        <span className="text-[11px] text-navy-400">{state.completed_lessons}/{state.required_lessons} required lessons</span>
                      ) : null}
                    </span>
                  </button>
                  {item.lessons.map((item2) => (
                    <button
                      key={item2.id}
                      type="button"
                      onClick={() => setSelection({ type: 'lesson', id: item2.id })}
                      className={`flex w-full items-center gap-2 py-2 pl-10 pr-4 text-left text-[13px] hover:bg-navy-50 ${
                        selection?.type === 'lesson' && selection.id === item2.id ? 'bg-royal-50/70 font-medium text-royal-800' : 'text-navy-600'
                      }`}
                    >
                      {completedIds.has(item2.id) ? (
                        <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />
                      ) : (
                        <PlayCircle className="h-3.5 w-3.5 text-navy-300" />
                      )}
                      <span className="truncate">{item2.title}</span>
                      {item2.is_required === false ? <span className="ml-auto text-[10px] uppercase text-navy-300">optional</span> : null}
                    </button>
                  ))}
                  {quizzesOf(item).map((quiz) => (
                    <button
                      key={quiz.id}
                      type="button"
                      onClick={() => openQuiz(quiz.id)}
                      className={`flex w-full items-center gap-2 py-2 pl-10 pr-4 text-left text-[13px] hover:bg-navy-50 ${
                        selection?.type === 'quiz' && selection.id === quiz.id ? 'bg-royal-50/70 font-medium text-royal-800' : 'text-navy-600'
                      }`}
                    >
                      {quiz.passed ? <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> : <ClipboardList className="h-3.5 w-3.5 text-navy-300" />}
                      <span className="truncate">{quiz.title}</span>
                      {quiz.requirement !== 'optional' && !quiz.passed ? <span className="ml-auto h-1.5 w-1.5 rounded-full bg-amber-500" aria-label="required" /> : null}
                    </button>
                  ))}
                </div>
              );
            })}

            {data.final_assessments.length > 0 ? (
              <div className="border-t border-navy-100 bg-navy-50/40">
                <p className="px-4 pt-3 text-[11px] font-semibold uppercase tracking-wide text-navy-500">Final assessment</p>
                {data.final_assessments.map((quiz) => (
                  <button
                    key={quiz.id}
                    type="button"
                    onClick={() => openQuiz(quiz.id)}
                    className="flex w-full items-center gap-2 px-4 py-2.5 text-left text-[13px] hover:bg-white"
                  >
                    {quiz.passed ? <Trophy className="h-4 w-4 text-gold-500" /> : <ClipboardList className="h-4 w-4 text-navy-400" />}
                    <span className="min-w-0">
                      <span className="block truncate text-navy-700">{quiz.title}</span>
                      <span className="text-[11px] text-navy-400">{requirementNote(quiz)}{quiz.attempts > 0 ? ` · best ${Math.round(quiz.best_percentage)}%` : ''}</span>
                    </span>
                  </button>
                ))}
              </div>
            ) : null}
          </div>
        </Card>

        <div className="space-y-4">
          {!selection ? (
            <EmptyBlock title="Choose a lesson to begin" description="Your progress is saved as you work through the curriculum." />
          ) : null}

          {activeQuiz ? (
            <Card className="p-5">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="text-xs font-semibold uppercase tracking-wide text-royal-600">Assessment</p>
                  <h2 className="mt-0.5 font-serif text-xl font-semibold text-navy-950">{activeQuiz.title}</h2>
                  <p className="mt-1 text-xs text-navy-500">
                    {requirementNote(activeQuiz)} · pass {activeQuiz.passing_score}% · {activeQuiz.max_attempts} attempts
                  </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  {attemptsFor(progress, activeQuiz.id) > 0 ? (
                    <Button variant="secondary" onClick={() => void openFeedback(activeQuiz)}>
                      <FileText className="h-4 w-4" /> View feedback
                    </Button>
                  ) : null}
                  <Button onClick={() => void openQuiz(activeQuiz.id)}>
                    <ClipboardList className="h-4 w-4" /> {attemptsFor(progress, activeQuiz.id) > 0 ? 'Retake assessment' : 'Start assessment'}
                  </Button>
                </div>
              </div>
              {activeQuiz.description ? <p className="mt-3 whitespace-pre-line text-[15px] leading-7 text-navy-700">{activeQuiz.description}</p> : null}
              {activeQuiz.instructions ? <p className="mt-2 rounded-lg bg-navy-50 p-3 text-sm text-navy-600">{activeQuiz.instructions}</p> : null}
              <AttemptSummary progress={progress} quizId={activeQuiz.id} />
            </Card>
          ) : null}

          {chapter && !activeQuiz ? (
            <Card className="p-5">
              {locked ? (
                <Alert tone="warning" title="Chapter locked">
                  Pass the required assessment in the previous chapter to unlock this content.
                </Alert>
              ) : null}
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="text-xs font-semibold uppercase tracking-wide text-royal-600">{lesson ? 'Lesson' : 'Chapter'}</p>
                  <h2 className="mt-0.5 font-serif text-xl font-semibold text-navy-950">{lesson?.title ?? chapter.title}</h2>
                  {lesson?.duration ? (
                    <p className="mt-1 text-xs text-navy-400"><Clock className="mr-1 inline h-3 w-3" />{lesson.duration} minutes</p>
                  ) : null}
                </div>
                {lesson && !locked ? (
                  <Button
                    size="sm"
                    variant={isComplete ? 'secondary' : 'primary'}
                    loading={busyLesson === lesson.id}
                    onClick={() => void toggleLesson(lesson.id, !isComplete)}
                  >
                    {isComplete ? <RotateCcw className="h-4 w-4" /> : <CheckCircle2 className="h-4 w-4" />}
                    {isComplete ? 'Mark incomplete' : 'Mark as completed'}
                  </Button>
                ) : null}
              </div>

              {!lesson && chapter.objectives && chapter.objectives.length > 0 ? (
                <div className="mt-3 rounded-lg bg-navy-50 p-3">
                  <p className="text-xs font-semibold uppercase tracking-wide text-navy-500">Learning objectives</p>
                  <ul className="mt-1 list-disc pl-5 text-sm text-navy-700">
                    {chapter.objectives.map((objective, index) => <li key={index}>{objective}</li>)}
                  </ul>
                </div>
              ) : null}

              {lesson?.video_url ? (
                <div className="mt-4 aspect-video overflow-hidden rounded-lg bg-navy-950">
                  <iframe src={embedUrl(lesson.video_url) ?? ''} title={lesson.title} className="h-full w-full" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowFullScreen />
                </div>
              ) : null}

              <div className="mt-4 max-w-none whitespace-pre-line text-[15px] leading-7 text-navy-700">
                {lesson?.content || chapter.content || 'This section does not have additional notes. Use the curriculum to move through the course.'}
              </div>

              {!lesson && chapter.summary ? <p className="mt-3 rounded-lg bg-navy-50 p-3 text-sm text-navy-600">{chapter.summary}</p> : null}

              {chapter.resources && chapter.resources.length > 0 ? (
                <div className="mt-5 border-t border-navy-100 pt-4">
                  <p className="text-sm font-semibold text-navy-800">Materials</p>
                  <div className="mt-2 space-y-2">
                    {chapter.resources.map((resource) => <ResourceRow key={resource.id} resource={resource} />)}
                  </div>
                </div>
              ) : null}

              {quizzesOf(chapter).length > 0 ? (
                <div className="mt-5 border-t border-navy-100 pt-4">
                  <p className="text-sm font-semibold text-navy-800">Chapter assessments</p>
                  <div className="mt-2 space-y-2">
                    {quizzesOf(chapter).map((quiz) => (
                      <div key={quiz.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-navy-100 px-3 py-2">
                        <div className="min-w-0">
                          <p className="text-sm font-medium text-navy-800">{quiz.title}</p>
                          <p className="text-xs text-navy-400">
                            {requirementNote(quiz)} · {quiz.question_count} questions
                            {quiz.attempts > 0 ? ` · ${quiz.attempts} attempt${quiz.attempts === 1 ? '' : 's'}, best ${Math.round(quiz.best_percentage)}%` : ''}
                            {quiz.pending_review > 0 ? ' · awaiting marking' : ''}
                          </p>
                        </div>
                        <div className="flex items-center gap-2">
                          <Badge tone={requirementTone(quiz)}>{quiz.passed ? 'passed' : quiz.requirement === 'optional' ? 'optional' : 'required'}</Badge>
                          <Button size="sm" variant="secondary" onClick={() => openQuiz(quiz.id)}>
                            {quiz.attempts > 0 ? 'Retake' : 'Start'}
                          </Button>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              ) : null}

              {data.resources.length > 0 && !lesson ? (
                <div className="mt-5 border-t border-navy-100 pt-4">
                  <p className="text-sm font-semibold text-navy-800">Course materials</p>
                  <div className="mt-2 space-y-2">
                    {data.resources.map((resource) => <ResourceRow key={resource.id} resource={resource} />)}
                  </div>
                </div>
              ) : null}

              <div className="mt-5 flex items-center justify-between border-t border-navy-100 pt-3">
                <Button variant="ghost" size="sm" disabled={flatIndex <= 0} onClick={() => setSelection({ type: 'lesson', id: flatLessons[flatIndex - 1].id })}>
                  ← Previous lesson
                </Button>
                <Button variant="ghost" size="sm" disabled={flatIndex < 0 || flatIndex >= flatLessons.length - 1} onClick={() => setSelection({ type: 'lesson', id: flatLessons[flatIndex + 1].id })}>
                  Next lesson <ChevronRight className="h-3.5 w-3.5" />
                </Button>
              </div>
            </Card>
          ) : null}

          {data.final_assessments.length > 0 && !activeQuiz ? (
            <Card className="p-5">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <p className="text-xs font-semibold uppercase tracking-wide text-gold-600">Final assessment</p>
                  <p className="text-sm text-navy-500">Complete every required activity, including this assessment where required, to finish the course.</p>
                </div>
                <Button variant="gold" onClick={() => openQuiz(data.final_assessments[0].id)}>Open final assessment</Button>
              </div>
            </Card>
          ) : null}
        </div>
      </div>

      <Modal
        open={quizOpen !== null}
        onClose={() => setQuizOpen(null)}
        title={quizOpen?.title ?? 'Assessment'}
        description={
          quizOpen
            ? `Pass mark ${quizOpen.passing_score}% · ${quizOpen.max_attempts} attempts · ${requirementNote(quizOpen)}${quizOpen.time_limit > 0 ? ` · ${quizOpen.time_limit} minute limit` : ''}`
            : undefined
        }
        size="lg"
      >
        {quizOpen ? (
          <QuizRunner
            key={`${quizOpen.id}-${quizSession?.session_id ?? 'none'}`}
            quiz={quizOpen}
            session={quizSession}
            onRestart={() => {
              const quizId = quizOpen.id;
              setQuizOpen(null);
              setQuizSession(null);
              void openQuiz(quizId);
            }}
            onFinished={() => {
              setQuizOpen(null);
              setQuizSession(null);
              void reload();
            }}
          />
        ) : null}
      </Modal>

      <Modal
        open={feedbackOpen !== null}
        onClose={() => setFeedbackOpen(null)}
        title={`${feedbackOpen?.title ?? 'Assessment'} feedback`}
        description="Marks and comments from your reviewer."
        size="lg"
      >
        {feedbackLoading ? <LoadingBlock label="Loading feedback…" /> : null}
        {feedbackAttempts && feedbackAttempts.length === 0 ? (
          <p className="py-4 text-sm text-navy-400">No attempts recorded yet.</p>
        ) : null}
        <div className="space-y-3">
          {feedbackAttempts?.map((attempt) => (
            <div key={attempt.id} className="rounded-lg border border-navy-100 p-3">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-sm font-medium text-navy-800">Attempt {attempt.attempt}</p>
                <Badge tone={attempt.status === 'pending_review' ? 'warning' : attempt.passed ? 'success' : 'danger'}>
                  {attempt.status === 'pending_review' ? 'awaiting marking' : attempt.passed ? 'passed' : 'not passed'}
                </Badge>
              </div>
              <p className="mt-1 text-xs text-navy-500">
                {attempt.percentage}% ({attempt.score}/{attempt.max_score}) · {formatDate(attempt.submitted_at, true)}
              </p>
              {attempt.feedback ? (
                <p className="mt-2 rounded-lg bg-navy-50 p-3 text-sm text-navy-600">{attempt.feedback}</p>
              ) : null}
              {attempt.results.filter((result) => result.feedback).length > 0 ? (
                <div className="mt-3 space-y-2">
                  {attempt.results
                    .filter((result) => result.feedback)
                    .map((result) => {
                      const question = feedbackQuestions.find((item) => item.id === result.question_id);
                      return (
                        <div key={result.question_id} className="rounded-lg border border-navy-100 px-3 py-2">
                          <p className="text-sm font-medium text-navy-800">
                            {question?.question ?? `Question ${result.question_id}`}
                          </p>
                          <p className="mt-0.5 text-xs text-navy-500">
                            {result.awarded}/{result.points} marks · {result.feedback}
                          </p>
                        </div>
                      );
                    })}
                </div>
              ) : null}
            </div>
          ))}
        </div>
      </Modal>
    </div>
  );
}

function attemptsFor(progress: CourseProgress, quizId: number): number {
  for (const chapter of Object.values(progress.chapters)) {
    const quiz = chapter.quizzes.find((item) => item.id === quizId);
    if (quiz) return quiz.attempts;
  }
  return progress.final_quizzes.find((item) => item.id === quizId)?.attempts ?? 0;
}

function AttemptSummary({ progress, quizId }: { progress: CourseProgress; quizId: number }) {
  const quiz =
    Object.values(progress.chapters).flatMap((chapter) => chapter.quizzes).find((item) => item.id === quizId) ??
    progress.final_quizzes.find((item) => item.id === quizId);
  if (!quiz || quiz.attempts === 0) return null;
  return (
    <div className="mt-4 flex flex-wrap items-center gap-2 border-t border-navy-100 pt-3 text-sm text-navy-600">
      <Badge tone={quiz.passed ? 'success' : quiz.pending_review > 0 ? 'warning' : 'danger'}>
        {quiz.passed ? 'passed' : quiz.pending_review > 0 ? 'awaiting marking' : 'not passed'}
      </Badge>
      <span>{quiz.attempts} attempt{quiz.attempts === 1 ? '' : 's'} · best {Math.round(quiz.best_percentage)}%</span>
      {quiz.last_attempt_at ? <span className="text-xs text-navy-400">last {formatDate(quiz.last_attempt_at, true)}</span> : null}
    </div>
  );
}

function ResourceRow({ resource }: { resource: LearningResource }) {
  return (
    <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-navy-100 px-3 py-2">
      <div className="flex min-w-0 items-center gap-2">
        <FileText className="h-4 w-4 shrink-0 text-royal-600" />
        <div className="min-w-0">
          <p className="truncate text-sm font-medium text-navy-800">{resource.title}</p>
          {resource.description ? <p className="truncate text-xs text-navy-400">{resource.description}</p> : null}
        </div>
      </div>
      {resource.file_id ? (
        <a href={`/api/files/${resource.file_id}`} className="inline-flex items-center gap-1 text-sm font-medium text-royal-700 hover:underline">
          <Download className="h-3.5 w-3.5" /> Download
        </a>
      ) : resource.external_url ? (
        <a href={resource.external_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-sm font-medium text-royal-700 hover:underline">
          <ExternalLink className="h-3.5 w-3.5" /> Open
        </a>
      ) : null}
    </div>
  );
}

function QuizRunner({
  quiz,
  session,
  onFinished,
  onRestart,
}: {
  quiz: LearningQuiz;
  session: QuizSession | null;
  onFinished: () => void;
  onRestart: () => void;
}) {
  const [answers, setAnswers] = useState<Record<number, number | string>>({});
  const [result, setResult] = useState<AttemptResult | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const submittingRef = useRef(false);
  const autoRef = useRef(false);
  const finishedRef = useRef(false);

  const deadline = session?.expires_at ? new Date(session.expires_at.replace(' ', 'T')).getTime() : null;
  const [remaining, setRemaining] = useState<number | null>(deadline !== null ? Math.max(0, Math.round((deadline - Date.now()) / 1000)) : null);
  useEffect(() => {
    if (deadline === null) return;
    const timer = window.setInterval(() => setRemaining(Math.max(0, Math.round((deadline - Date.now()) / 1000))), 1000);
    return () => window.clearInterval(timer);
  }, [deadline]);
  const expired = remaining !== null && remaining <= 0;
  const clock = remaining !== null ? `${Math.floor(remaining / 60)}:${String(remaining % 60).padStart(2, '0')}` : null;

  const answered = quiz.questions.every((question) =>
    question.type === 'short_answer'
      ? String(answers[question.id] ?? '').trim() !== ''
      : answers[question.id] !== undefined,
  );

  const submit = async (automatic = false) => {
    if (submittingRef.current || finishedRef.current) return;
    if (!automatic && !answered) return;
    submittingRef.current = true;
    setBusy(true);
    setError(null);
    try {
      const payload: Record<number, unknown> = {};
      quiz.questions.forEach((question) => {
        payload[question.id] = question.type === 'short_answer' ? String(answers[question.id] ?? '') : Number(answers[question.id]);
      });
      const response = await api.post<AttemptResult>(`/me/quizzes/${quiz.id}/attempts`, { answers: payload });
      finishedRef.current = true;
      setResult(response);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'The assessment could not be submitted.');
    } finally {
      submittingRef.current = false;
      setBusy(false);
    }
  };

  // Submit a couple of seconds before the absolute deadline so the request
  // reaches the server before the session expires.
  useEffect(() => {
    if (result || busy || remaining === null || remaining > 2 || autoRef.current) return;
    autoRef.current = true;
    void submit(true);
  }, [remaining, result, busy]);

  if (result) {
    const pending = result.pending_review;
    return (
      <div className="py-4 text-center">
        <Award className={`mx-auto h-12 w-12 ${result.passed ? 'text-gold-500' : 'text-navy-300'}`} />
        <h3 className="mt-3 font-serif text-2xl font-semibold">
          {pending ? 'Submitted for review' : result.passed ? 'Assessment passed' : result.show_results ? 'Assessment not passed' : 'Attempt submitted'}
        </h3>
        {result.show_results && result.percentage !== null ? (
          <p className="mt-1 text-sm text-navy-500">Score: {result.score}/{result.max_score} ({result.percentage}%) · attempt {result.attempt}</p>
        ) : (
          <p className="mt-1 text-sm text-navy-500">Attempt {result.attempt} recorded.</p>
        )}
        {pending ? (
          <p className="mx-auto mt-2 max-w-md text-sm text-navy-500">
            A short answer needs manual marking. Your progress updates once your instructor reviews it.
          </p>
        ) : result.passed ? (
          <p className="mt-2 text-sm text-navy-500">Your progress has been updated.</p>
        ) : (
          <p className="mt-2 text-sm text-navy-500">You need {quiz.passing_score}% to pass. Review the chapter and try again.</p>
        )}
        <Button className="mt-4" variant="secondary" onClick={onFinished}>
          <RefreshCw className="h-3.5 w-3.5" /> Back to the course
        </Button>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {error ? <Alert tone="danger">{error}</Alert> : null}
      {clock !== null ? (
        <p className={`flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium ${expired ? 'bg-red-50 text-red-700' : 'bg-royal-50 text-royal-700'}`}>
          <Clock className="h-4 w-4" /> {expired ? 'Time expired — submit a new attempt' : `Time remaining ${clock}`}
        </p>
      ) : null}
      {remaining !== null && !expired && remaining <= 30 ? (
        <Alert tone={remaining <= 10 ? 'danger' : 'warning'}>
          {remaining} seconds remaining. Your answers will be submitted automatically when time runs out.
        </Alert>
      ) : null}
      {expired && !result && !busy ? (
        <div className="space-y-2">
          <Alert tone="danger">The time limit for this attempt has expired.</Alert>
          <Button variant="secondary" onClick={onRestart}>
            <RotateCcw className="h-3.5 w-3.5" /> Start a fresh attempt
          </Button>
        </div>
      ) : null}
      {quiz.instructions ? <p className="rounded-lg bg-navy-50 p-3 text-sm text-navy-600">{quiz.instructions}</p> : null}
      {quiz.questions.map((question, index) => (
        <div key={question.id} className="rounded-lg border border-navy-100 p-3">
          <div className="flex items-start justify-between gap-2">
            <p className="text-sm font-medium text-navy-800">{index + 1}. {question.question}</p>
            <span className="shrink-0 text-xs text-navy-400">{question.points} {question.points === 1 ? 'mark' : 'marks'}</span>
          </div>
          {question.type === 'short_answer' ? (
            <textarea
              className="mt-2 w-full rounded-lg border border-navy-200 px-3 py-2 text-sm focus:border-royal-500 focus:outline-none"
              rows={2}
              placeholder="Type your answer"
              value={String(answers[question.id] ?? '')}
              onChange={(event) => setAnswers({ ...answers, [question.id]: event.target.value })}
            />
          ) : (
            <div className="mt-2 space-y-1.5">
              {question.options.map((option) => (
                <label key={option.id} className="flex cursor-pointer items-center gap-2 text-sm text-navy-600">
                  <input
                    type="radio"
                    name={`q-${question.id}`}
                    checked={answers[question.id] === option.id}
                    onChange={() => setAnswers({ ...answers, [question.id]: option.id })}
                  />
                  {option.text}
                </label>
              ))}
            </div>
          )}
        </div>
      ))}
      <div className="flex items-center justify-between border-t border-navy-100 pt-3">
        <p className="text-xs text-navy-400">{Object.keys(answers).length} of {quiz.questions.length} answered</p>
        <Button onClick={() => void submit()} loading={busy} disabled={!answered || expired}>Submit assessment</Button>
      </div>
    </div>
  );
}
