import { useEffect, useMemo, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import {
  ArrowRight,
  Award,
  BookOpen,
  CalendarClock,
  CheckCircle2,
  Clock,
  Download,
  ExternalLink,
  FileText,
  GraduationCap,
  PlayCircle,
  Video,
} from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { ApiError, api } from '../../lib/api';
import { formatDate, relativeTime, titleCase } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import type { Certificate, CurriculumChapter, DashboardStats, Enrollment, Quiz, Resource, ZoomClass } from '../../types';
import { AssetImage, EmptyBlock, ErrorBlock, LoadingBlock, PageHeader, ProgressBar, StatCard, StatusBadge } from '../../components/common';
import { MiniCourseRow } from '../../components/cards';
import { Alert, Badge, Button, Card, Modal, useToast } from '../../components/ui';

interface StudentDashboard {
  stats: DashboardStats;
  continue_learning: { course_id: number; title: string; image_url: string | null; progress_percentage: number; status: string }[];
  recent_orders: { id: number; order_type: string; amount: number; currency: string; payment_status: string; order_status: string; created_at: string }[];
  service_requests: { id: number; title: string; status: string; payment_status: string; service_name: string | null; created_at: string }[];
  upcoming_classes: { id: number; title: string; scheduled_datetime: string; duration_minutes: number | null; course_title: string }[];
  activity: { title: string; message: string; created_at: string }[];
}

export function StudentDashboardPage() {
  const { user } = useAuth();
  const { data, loading, error, reload } = useApi<StudentDashboard>('/me/dashboard');

  if (loading) return <LoadingBlock label="Loading your dashboard…" />;
  if (error || !data) return <ErrorBlock message={error ?? 'Dashboard unavailable.'} onRetry={reload} />;

  const stats = data.stats;

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow="Student portal"
        title={`Welcome back, ${user?.first_name ?? user?.full_name?.split(' ')[0] ?? 'learner'}`}
        description="Your learning, advisory engagements and institute records in one place."
        actions={
          <>
            <Link to="/courses"><Button variant="secondary">Browse courses</Button></Link>
            <Link to="/my-courses"><Button>Continue learning</Button></Link>
          </>
        }
      />

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Enrolled courses" value={stats.enrolled_courses ?? 0} hint={`${stats.active_courses ?? 0} active`} icon={<BookOpen className="h-4 w-4" />} />
        <StatCard label="Completed" value={stats.completed_courses ?? 0} hint={`${stats.certificates ?? 0} certificates`} icon={<GraduationCap className="h-4 w-4" />} tone="gold" />
        <StatCard label="Pending services" value={stats.pending_service_requests ?? 0} hint="Advisory requests" icon={<FileText className="h-4 w-4" />} tone="cyan" />
        <StatCard label="Unread resources" value={stats.unread_resources ?? 0} hint={`${stats.unread_notifications ?? 0} notifications`} icon={<Download className="h-4 w-4" />} tone="navy" />
      </div>

      <div className="grid gap-5 lg:grid-cols-[1.4fr_0.6fr]">
        <Card className="p-5">
          <div className="flex items-center justify-between">
            <h2 className="font-serif text-lg font-semibold">Continue learning</h2>
            <Link to="/my-courses" className="text-sm font-medium text-royal-700 hover:underline">All courses</Link>
          </div>
          <div className="mt-3 space-y-2">
            {data.continue_learning.length === 0 ? (
              <EmptyBlock title="No active courses yet" description="Enrol in a professional programme to begin." action={<Link to="/courses"><Button size="sm">Explore courses</Button></Link>} />
            ) : (
              data.continue_learning.map((course) => (
                <MiniCourseRow key={course.course_id} title={course.title} progress={Math.round(course.progress_percentage)} image={course.image_url} to={`/learn/${course.course_id}`} />
              ))
            )}
          </div>
        </Card>

        <Card className="p-5">
          <div className="flex items-center justify-between">
            <h2 className="font-serif text-lg font-semibold">Upcoming classes</h2>
            <Link to="/zoom-classes" className="text-sm font-medium text-royal-700 hover:underline">View all</Link>
          </div>
          <div className="mt-3 space-y-3">
            {data.upcoming_classes.length === 0 ? (
              <p className="py-6 text-center text-sm text-navy-400">No scheduled live classes.</p>
            ) : (
              data.upcoming_classes.map((item) => (
                <div key={item.id} className="rounded-lg border border-navy-100 p-3">
                  <p className="text-sm font-medium text-navy-800">{item.title}</p>
                  <p className="mt-0.5 text-xs text-navy-500">{item.course_title}</p>
                  <p className="mt-1 text-xs font-medium text-royal-700">{formatDate(item.scheduled_datetime, true)}</p>
                </div>
              ))
            )}
          </div>
        </Card>
      </div>

      <div className="grid gap-5 lg:grid-cols-2">
        <Card className="p-5">
          <div className="flex items-center justify-between">
            <h2 className="font-serif text-lg font-semibold">Recent orders</h2>
            <Link to="/orders" className="text-sm font-medium text-royal-700 hover:underline">Orders</Link>
          </div>
          {data.recent_orders.length === 0 ? (
            <p className="py-6 text-center text-sm text-navy-400">No orders yet.</p>
          ) : (
            <ul className="mt-2 divide-y divide-navy-50">
              {data.recent_orders.map((order) => (
                <li key={order.id} className="flex items-center justify-between gap-3 py-2.5 text-sm">
                  <div>
                    <p className="font-medium capitalize text-navy-800">{order.order_type} order</p>
                    <p className="text-xs text-navy-400">{formatDate(order.created_at)}</p>
                  </div>
                  <div className="text-right">
                    <p className="font-medium text-navy-800">{Number(order.amount).toLocaleString()} {order.currency}</p>
                    <StatusBadge value={order.payment_status} />
                  </div>
                </li>
              ))}
            </ul>
          )}
        </Card>

        <Card className="p-5">
          <div className="flex items-center justify-between">
            <h2 className="font-serif text-lg font-semibold">Advisory requests</h2>
            <Link to="/my-services" className="text-sm font-medium text-royal-700 hover:underline">My services</Link>
          </div>
          {data.service_requests.length === 0 ? (
            <p className="py-6 text-center text-sm text-navy-400">No advisory requests yet.</p>
          ) : (
            <ul className="mt-2 divide-y divide-navy-50">
              {data.service_requests.map((request) => (
                <li key={request.id} className="flex items-center justify-between gap-3 py-2.5 text-sm">
                  <div className="min-w-0">
                    <p className="truncate font-medium text-navy-800">{request.title}</p>
                    <p className="text-xs text-navy-400">{request.service_name ?? 'Advisory'}</p>
                  </div>
                  <StatusBadge value={request.status} />
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>

      <Card className="p-5">
        <h2 className="font-serif text-lg font-semibold">Recent activity</h2>
        {data.activity.length === 0 ? (
          <p className="py-6 text-center text-sm text-navy-400">No notifications yet.</p>
        ) : (
          <ul className="mt-3 space-y-3">
            {data.activity.map((item, index) => (
              <li key={index} className="flex gap-3">
                <span className="mt-1 h-2 w-2 shrink-0 rounded-full bg-royal-500" />
                <div>
                  <p className="text-sm font-medium text-navy-800">{item.title}</p>
                  <p className="text-xs text-navy-500">{item.message}</p>
                  <p className="mt-0.5 text-[10px] uppercase tracking-wide text-navy-400">{relativeTime(item.created_at)}</p>
                </div>
              </li>
            ))}
          </ul>
        )}
      </Card>
    </div>
  );
}

export function MyCoursesPage() {
  const { data, loading, error, reload } = useApi<Enrollment[]>('/me/courses');

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={reload} />;

  return (
    <div className="space-y-5">
      <PageHeader title="My courses" description="Your enrolments, progress and completion status." actions={<Link to="/courses"><Button variant="secondary">Find another course</Button></Link>} />
      {(data ?? []).length === 0 ? (
        <EmptyBlock title="You are not enrolled in a course yet" description="Browse the catalogue and enrol to begin learning." action={<Link to="/courses"><Button>Browse courses</Button></Link>} />
      ) : (
        <div className="grid gap-4 md:grid-cols-2">
          {data?.map((course) => (
            <Card key={course.enrollment_id} className="overflow-hidden">
              <div className="flex gap-4 p-4">
                <AssetImage src={course.image_url} alt={course.title} className="h-24 w-32 shrink-0 rounded-lg" />
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <StatusBadge value={course.status} />
                    {!course.access_granted ? <Badge tone="warning">Payment pending</Badge> : null}
                  </div>
                  <h3 className="mt-1.5 truncate font-serif text-lg font-semibold text-navy-950">{course.title}</h3>
                  <p className="mt-0.5 text-xs text-navy-500">{course.chapter_count} chapters · {titleCase(course.level)}</p>
                  <div className="mt-2 flex items-center gap-2">
                    <ProgressBar value={course.progress} className="flex-1" />
                    <span className="text-xs font-medium text-navy-600">{course.progress}%</span>
                  </div>
                </div>
              </div>
              <div className="flex items-center justify-between border-t border-navy-50 bg-navy-50/40 px-4 py-2.5">
                <span className="text-xs text-navy-500">{course.completed_at ? `Completed ${formatDate(course.completed_at)}` : `Enrolled ${formatDate(course.enrolled_at)}`}</span>
                {course.access_granted ? (
                  <Link to={`/learn/${course.course_id}`} className="inline-flex items-center gap-1 text-sm font-medium text-royal-700 hover:underline">
                    {course.progress > 0 ? 'Continue' : 'Start'} <ArrowRight className="h-3.5 w-3.5" />
                  </Link>
                ) : (
                  <Link to={`/checkout/${course.course_id}`} className="text-sm font-medium text-gold-700 hover:underline">Complete payment</Link>
                )}
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}

interface LearnData {
  course: { id: number; title: string; description: string; image_url: string | null };
  enrollment: { progress: number; status: string; certificate_issued: boolean };
  curriculum: CurriculumChapter[];
  quizzes: Quiz[];
  completed_lesson_ids: number[];
}

function embedUrl(url: string | null | undefined): string | null {
  if (!url) return null;
  const youtube = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([\w-]{6,})/);
  if (youtube) return `https://www.youtube.com/embed/${youtube[1]}`;
  const vimeo = url.match(/vimeo\.com\/(\d+)/);
  if (vimeo) return `https://player.vimeo.com/video/${vimeo[1]}`;
  return url;
}

export function LearnPage() {
  const { courseId } = useParams();
  const { data, loading, error, reload } = useApi<LearnData>(`/me/courses/${courseId}`);
  const [selection, setSelection] = useState<{ type: 'chapter' | 'lesson'; id: number } | null>(null);
  const [quizOpen, setQuizOpen] = useState<Quiz | null>(null);
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState<string | null>(null);
  const { push } = useToast();

  useEffect(() => {
    if (!data || selection) return;
    const firstLesson = data.curriculum[0]?.lessons[0];
    if (firstLesson) setSelection({ type: 'lesson', id: firstLesson.id });
    else if (data.curriculum[0]) setSelection({ type: 'chapter', id: data.curriculum[0].id });
  }, [data, selection]);

  const completedIds = useMemo(() => new Set(data?.completed_lesson_ids ?? []), [data]);

  if (loading) return <LoadingBlock label="Opening the learning environment…" />;
  if (error || !data) return <ErrorBlock message={error ?? 'This course is not available.'} onRetry={reload} />;
  if (!selection) return <EmptyBlock title="This course has no published content yet" description="The institute is preparing the curriculum. Check back shortly." />;

  const chapter = data.curriculum.find((item) => item.lessons.some((lesson) => lesson.id === selection.id) || item.id === selection.id);
  const lesson = chapter?.lessons.find((item) => item.id === selection.id);
  const selectedQuizIds = chapter?.quizzes?.map((quiz) => quiz.id) ?? [];
  const quizzes = data.quizzes.filter((quiz) => selectedQuizIds.includes(quiz.id));
  const isComplete = lesson ? completedIds.has(lesson.id) : Boolean(chapter?.completed);

  const markComplete = async () => {
    if (!selection) return;
    setBusy(true);
    try {
      await api.post(`/me/sections/${selection.type}/${selection.id}/complete`, { completed: !isComplete });
      setNotice(null);
      reload();
      push(!isComplete ? 'Marked as complete.' : 'Completion removed.');
    } catch (err) {
      setNotice(err instanceof ApiError ? err.message : 'Progress could not be saved.');
    } finally {
      setBusy(false);
    }
  };

  const flatLessons = data.curriculum.flatMap((item) => item.lessons);
  const currentIndex = lesson ? flatLessons.findIndex((item) => item.id === lesson.id) : -1;
  const goTo = (offset: number) => {
    const next = flatLessons[currentIndex + offset];
    if (next) setSelection({ type: 'lesson', id: next.id });
  };

  return (
    <div className="space-y-4">
      <PageHeader
        eyebrow="Learning environment"
        title={data.course.title}
        description={`${data.enrollment.progress}% complete · ${data.enrollment.status}`}
        actions={
          <Link to="/my-courses"><Button variant="secondary">Back to my courses</Button></Link>
        }
      />
      {notice ? <Alert tone="warning" onDismiss={() => setNotice(null)}>{notice}</Alert> : null}

      <div className="grid gap-4 lg:grid-cols-[300px_1fr]">
        <Card className="h-fit overflow-hidden lg:sticky lg:top-20">
          <div className="border-b border-navy-100 px-4 py-3">
            <p className="text-xs font-semibold uppercase tracking-wide text-navy-500">Curriculum</p>
            <ProgressBar value={data.enrollment.progress} className="mt-2" />
          </div>
          <div className="max-h-[32rem] overflow-y-auto">
            {data.curriculum.map((item) => (
              <div key={item.id} className="border-b border-navy-50">
                <button
                  type="button"
                  onClick={() => setSelection({ type: 'chapter', id: item.id })}
                  className={`flex w-full items-start gap-2 px-4 py-2.5 text-left text-sm hover:bg-navy-50 ${selection.type === 'chapter' && selection.id === item.id ? 'bg-royal-50/70' : ''}`}
                >
                  <CheckCircle2 className={`mt-0.5 h-4 w-4 shrink-0 ${item.completed ? 'text-emerald-600' : 'text-navy-300'}`} />
                  <span className="font-medium text-navy-800">{item.number ? `${item.number}. ` : ''}{item.title}</span>
                </button>
                {item.lessons.map((lessonItem) => (
                  <button
                    key={lessonItem.id}
                    type="button"
                    onClick={() => setSelection({ type: 'lesson', id: lessonItem.id })}
                    className={`flex w-full items-center gap-2 py-2 pl-10 pr-4 text-left text-[13px] hover:bg-navy-50 ${selection.type === 'lesson' && selection.id === lessonItem.id ? 'bg-royal-50/70 font-medium text-royal-800' : 'text-navy-600'}`}
                  >
                    {completedIds.has(lessonItem.id) ? <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> : <PlayCircle className="h-3.5 w-3.5 text-navy-300" />}
                    <span className="truncate">{lessonItem.title}</span>
                  </button>
                ))}
              </div>
            ))}
          </div>
        </Card>

        <div className="space-y-4">
          <Card className="p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-royal-600">{lesson ? 'Lesson' : 'Chapter'}</p>
                <h2 className="mt-0.5 font-serif text-xl font-semibold text-navy-950">{lesson?.title ?? chapter?.title}</h2>
                {lesson?.duration ? <p className="mt-1 text-xs text-navy-400"><Clock className="mr-1 inline h-3 w-3" />{lesson.duration} minutes</p> : null}
              </div>
              <Button size="sm" variant={isComplete ? 'secondary' : 'primary'} onClick={markComplete} loading={busy}>
                <CheckCircle2 className="h-4 w-4" /> {isComplete ? 'Completed' : 'Mark complete'}
              </Button>
            </div>

            {lesson?.video_url ? (
              <div className="mt-4 aspect-video overflow-hidden rounded-lg bg-navy-950">
                <iframe src={embedUrl(lesson.video_url) ?? ''} title={lesson.title} className="h-full w-full" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowFullScreen />
              </div>
            ) : null}

            <div className="prose-sm mt-4 max-w-none whitespace-pre-line text-[15px] leading-7 text-navy-700">
              {lesson?.content || chapter?.content || 'This section does not have additional notes. Use the curriculum to move through the course.'}
            </div>

            {!lesson && chapter?.summary ? <p className="mt-3 rounded-lg bg-navy-50 p-3 text-sm text-navy-600">{chapter.summary}</p> : null}

            {quizzes.length > 0 ? (
              <div className="mt-5 border-t border-navy-100 pt-4">
                <p className="text-sm font-semibold text-navy-800">Assessments</p>
                <div className="mt-2 flex flex-wrap gap-2">
                  {quizzes.map((quiz) => (
                    <Button key={quiz.id} size="sm" variant="secondary" onClick={() => setQuizOpen(quiz)}>
                      <FileText className="h-3.5 w-3.5" /> {quiz.title}
                    </Button>
                  ))}
                </div>
              </div>
            ) : null}

            <div className="mt-5 flex items-center justify-between border-t border-navy-100 pt-3">
              <Button variant="ghost" size="sm" disabled={currentIndex <= 0} onClick={() => goTo(-1)}>← Previous lesson</Button>
              <Button variant="ghost" size="sm" disabled={currentIndex < 0 || currentIndex >= flatLessons.length - 1} onClick={() => goTo(1)}>Next lesson →</Button>
            </div>
          </Card>
        </div>
      </div>

      <Modal open={quizOpen !== null} onClose={() => setQuizOpen(null)} title={quizOpen?.title ?? 'Assessment'} description={quizOpen ? `Pass mark ${quizOpen.passing_score}% · ${quizOpen.max_attempts} attempts` : undefined} size="lg">
        {quizOpen ? <QuizRunner quiz={quizOpen} onFinished={reload} /> : null}
      </Modal>
    </div>
  );
}

function QuizRunner({ quiz, onFinished }: { quiz: Quiz; onFinished: () => void }) {
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const [result, setResult] = useState<{ score: number; max_score: number; percentage: number; passed: boolean; attempt: number } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async () => {
    setBusy(true);
    setError(null);
    try {
      const response = await api.post<any>(`/me/quizzes/${quiz.id}/attempts`, { answers });
      setResult(response);
      onFinished();
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'The assessment could not be submitted.');
    } finally {
      setBusy(false);
    }
  };

  if (result) {
    return (
      <div className="py-6 text-center">
        <Award className={`mx-auto h-12 w-12 ${result.passed ? 'text-gold-500' : 'text-navy-300'}`} />
        <h3 className="mt-3 font-serif text-2xl font-semibold">{result.passed ? 'Assessment passed' : 'Assessment not passed'}</h3>
        <p className="mt-1 text-sm text-navy-500">Score: {result.score}/{result.max_score} ({result.percentage}%) · Attempt {result.attempt}</p>
        <p className="mt-2 text-sm text-navy-500">{result.passed ? 'Your progress has been updated.' : `You need ${quiz.passing_score}% to pass. Review the lesson and try again.`}</p>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {error ? <Alert tone="danger">{error}</Alert> : null}
      {quiz.questions.map((question, index) => (
        <div key={question.id} className="rounded-lg border border-navy-100 p-3">
          <p className="text-sm font-medium text-navy-800">{index + 1}. {question.question}</p>
          <div className="mt-2 space-y-1.5">
            {question.options.map((option) => (
              <label key={option.id} className="flex cursor-pointer items-center gap-2 text-sm text-navy-600">
                <input type="radio" name={`q-${question.id}`} checked={answers[question.id] === option.id} onChange={() => setAnswers({ ...answers, [question.id]: option.id })} />
                {option.text}
              </label>
            ))}
          </div>
        </div>
      ))}
      <div className="flex items-center justify-between border-t border-navy-100 pt-3">
        <p className="text-xs text-navy-400">{Object.keys(answers).length} of {quiz.questions.length} answered</p>
        <Button onClick={submit} loading={busy} disabled={Object.keys(answers).length !== quiz.questions.length}>Submit assessment</Button>
      </div>
    </div>
  );
}

export function ResourcesPage() {
  const { data, loading, error, reload } = useApi<Resource[]>('/me/resources');
  const [notice, setNotice] = useState<string | null>(null);

  const markRead = async (resource: Resource) => {
    if (resource.is_read) return;
    try {
      await api.post(`/me/resources/${resource.id}/read`);
      reload();
    } catch {
      setNotice('Read status could not be updated.');
    }
  };

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={reload} />;

  return (
    <div className="space-y-5">
      <PageHeader title="Learning resources" description="Documents, videos and links shared with you by institute staff." />
      {notice ? <Alert tone="warning">{notice}</Alert> : null}
      {(data ?? []).length === 0 ? (
        <EmptyBlock title="No resources yet" description="Resources shared by your instructors will appear here." />
      ) : (
        <div className="grid gap-4 md:grid-cols-2">
          {data?.map((resource) => (
            <Card key={resource.id} className="p-4">
              <div className="flex items-start justify-between gap-3">
                <div className="flex items-start gap-3">
                  <span className="rounded-lg bg-royal-50 p-2 text-royal-700">
                    {resource.type === 'video' ? <Video className="h-4 w-4" /> : resource.type === 'link' ? <ExternalLink className="h-4 w-4" /> : <FileText className="h-4 w-4" />}
                  </span>
                  <div>
                    <p className="font-medium text-navy-900">{resource.title}</p>
                    <p className="text-xs text-navy-400">{formatDate(resource.created_at)} · {titleCase(resource.type)}</p>
                    {resource.description ? <p className="mt-1 text-sm text-navy-500">{resource.description}</p> : null}
                  </div>
                </div>
                {!resource.is_read ? <Badge tone="warning">New</Badge> : null}
              </div>
              <div className="mt-3 flex items-center gap-3 border-t border-navy-50 pt-3 text-sm">
                {resource.file_id ? (
                  <a href={`/api/files/${resource.file_id}`} onClick={() => void markRead(resource)} className="inline-flex items-center gap-1 font-medium text-royal-700 hover:underline">
                    <Download className="h-3.5 w-3.5" /> Download {resource.file_name ?? 'file'}
                  </a>
                ) : null}
                {resource.video_url ? (
                  <a href={resource.video_url} target="_blank" rel="noreferrer" onClick={() => void markRead(resource)} className="inline-flex items-center gap-1 font-medium text-royal-700 hover:underline">
                    <PlayCircle className="h-3.5 w-3.5" /> Watch video
                  </a>
                ) : null}
                {resource.external_link ? (
                  <a href={resource.external_link} target="_blank" rel="noreferrer" onClick={() => void markRead(resource)} className="inline-flex items-center gap-1 font-medium text-royal-700 hover:underline">
                    <ExternalLink className="h-3.5 w-3.5" /> Open link
                  </a>
                ) : null}
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}

export function ZoomClassesPage() {
  const { data, loading, error, reload } = useApi<ZoomClass[]>('/me/zoom');
  const { push } = useToast();

  const rsvp = async (id: number, status: 'accepted' | 'declined') => {
    try {
      await api.post(`/me/zoom/${id}/rsvp`, { status });
      push(`Invitation ${status}.`);
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'RSVP could not be saved.', 'error');
    }
  };

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={reload} />;

  return (
    <div className="space-y-5">
      <PageHeader title="Live classes" description="Scheduled sessions for the courses you are enrolled in." />
      {(data ?? []).length === 0 ? (
        <EmptyBlock title="No live classes scheduled" description="Sessions appear here when the institute schedules them for your courses." />
      ) : (
        <div className="space-y-3">
          {data?.map((item) => (
            <Card key={item.id} className="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between">
              <div className="flex items-start gap-3">
                <span className="rounded-lg bg-cyan-50 p-2 text-cyan-700"><CalendarClock className="h-5 w-5" /></span>
                <div>
                  <p className="font-medium text-navy-900">{item.title}</p>
                  <p className="text-xs text-navy-500">{item.course_title} · {formatDate(item.scheduled_datetime, true)} · {item.duration_minutes ?? 60} minutes</p>
                  {item.description ? <p className="mt-1 text-sm text-navy-500">{item.description}</p> : null}
                  <p className="mt-1 text-xs">RSVP: <StatusBadge value={item.rsvp_status} /></p>
                </div>
              </div>
              <div className="flex shrink-0 flex-wrap gap-2">
                {item.is_upcoming ? (
                  <>
                    {item.rsvp_status !== 'accepted' ? <Button size="sm" onClick={() => rsvp(item.id, 'accepted')}>Accept</Button> : null}
                    {item.rsvp_status !== 'declined' ? <Button size="sm" variant="secondary" onClick={() => rsvp(item.id, 'declined')}>Decline</Button> : null}
                  </>
                ) : null}
                <a href={item.zoom_link} target="_blank" rel="noreferrer"><Button size="sm" variant="gold">Join meeting</Button></a>
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}

export function CertificatesPage() {
  const { data, loading, error, reload } = useApi<Certificate[]>('/me/certificates');

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={reload} />;

  return (
    <div className="space-y-5">
      <PageHeader title="Certificates" description="Awarded on successful completion of a programme." />
      {(data ?? []).length === 0 ? (
        <EmptyBlock title="No certificates yet" description="Complete a course to receive a verifiable certificate." action={<Link to="/my-courses"><Button size="sm">Continue learning</Button></Link>} />
      ) : (
        <div className="grid gap-4 md:grid-cols-2">
          {data?.map((certificate) => (
            <Card key={certificate.id} className="p-5">
              <div className="flex items-start gap-3">
                <Award className="h-8 w-8 text-gold-500" />
                <div>
                  <p className="font-serif text-lg font-semibold text-navy-950">{certificate.course_title}</p>
                  <p className="text-xs text-navy-500">Certificate {certificate.certificate_number}</p>
                  <p className="text-xs text-navy-400">Issued {formatDate(certificate.issue_date)}</p>
                </div>
              </div>
              <div className="mt-4 flex gap-2">
                <Link to={`/verify/${certificate.certificate_number}`}><Button size="sm" variant="secondary">Verify</Button></Link>
                {certificate.certificate_url ? (
                  <a href={certificate.certificate_url} target="_blank" rel="noreferrer"><Button size="sm">Open certificate</Button></a>
                ) : null}
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}

export function CertificateVerifyPage() {
  const { number } = useParams();
  const { data, loading, error } = useApi<any>(`/certificates/verify/${number}`);

  return (
    <div className="mx-auto max-w-2xl px-6 py-16">
      <Card className="p-8 text-center">
        <img src="/logo-512.png" alt="GIRA Institute" className="mx-auto h-14 w-14" />
        <p className="mt-4 text-xs font-semibold uppercase tracking-[0.16em] text-navy-400">Certificate verification</p>
        {loading ? <LoadingBlock label="Checking the register…" /> : error ? (
          <>
            <h1 className="mt-2 font-serif text-2xl font-semibold text-red-700">Not verified</h1>
            <p className="mt-2 text-sm text-navy-500">{error}</p>
          </>
        ) : (
          <>
            <h1 className="mt-2 font-serif text-2xl font-semibold text-emerald-700">Certificate verified</h1>
            <p className="mt-1 text-sm text-navy-500">This certificate is recorded in the GIRA Institute register.</p>
            <dl className="mt-6 space-y-2 text-left text-sm">
              {Object.entries(data ?? {}).map(([key, value]) => (
                typeof value === 'string' || typeof value === 'number' ? (
                  <div key={key} className="flex justify-between gap-4 border-b border-navy-50 py-1.5">
                    <dt className="capitalize text-navy-400">{key.replace(/_/g, ' ')}</dt>
                    <dd className="text-right font-medium text-navy-800">{String(value)}</dd>
                  </div>
                ) : null
              ))}
            </dl>
          </>
        )}
        <Link to="/" className="mt-6 inline-block"><Button variant="secondary">Return to the institute</Button></Link>
      </Card>
    </div>
  );
}


