import type * as React from 'react';
import { useMemo, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowDown, ArrowLeft, ArrowUp, BookOpen, Pencil, Plus, Trash2 } from 'lucide-react';
import { ApiError, api } from '../../lib/api';
import { useApi } from '../../lib/hooks';
import { EmptyBlock, ErrorBlock, LoadingBlock, PageHeader } from '../../components/common';
import { Alert, Button, Card, Field, Input, Modal, Textarea, useToast } from '../../components/ui';

interface Chapter {
  id: number;
  chapter_number: number;
  title: string;
  description: string | null;
  content: string | null;
  is_active: number;
  display_order: number;
  lesson_count: number;
  lessons: Lesson[];
  subheaders: { id: number; title: string }[];
}

interface Lesson {
  id: number;
  title: string;
  content: string | null;
  video_url: string | null;
  duration: number | null;
  quizzes: QuizRow[];
}

interface QuizRow {
  id: number;
  title: string;
  passing_score: number;
  max_attempts: number;
  questions: { id: number; question_text: string; points: number; options: { id: number; answer_text: string; is_correct: number }[] }[];
}

interface BuilderData {
  course: { id: number; title: string; price: number; is_active: number };
  chapters: Chapter[];
  summary: { chapters: number; lessons: number; quizzes: number };
}

interface QuestionDraft {
  question_text: string;
  points: number;
  options: { answer_text: string; is_correct: boolean }[];
}

const blankQuestion = (): QuestionDraft => ({
  question_text: '',
  points: 1,
  options: [
    { answer_text: '', is_correct: true },
    { answer_text: '', is_correct: false },
  ],
});

export function AdminCourseBuilderPage() {
  const { id } = useParams();
  const courseId = Number(id);
  const { data, loading, error, reload } = useApi<BuilderData>(Number.isFinite(courseId) ? `/admin/courses/${courseId}/builder` : null);
  const { push } = useToast();

  const [chapterModal, setChapterModal] = useState(false);
  const [chapterDraft, setChapterDraft] = useState({ id: 0, title: '', description: '', content: '' });
  const [lessonModal, setLessonModal] = useState(false);
  const [lessonDraft, setLessonDraft] = useState({ id: 0, chapterId: 0, title: '', content: '', video_url: '', duration: '' });
  const [quizModal, setQuizModal] = useState(false);
  const [quizDraft, setQuizDraft] = useState<{
    id: number;
    lessonId: number;
    title: string;
    description: string;
    passing_score: number;
    max_attempts: number;
    time_limit: number;
    questions: QuestionDraft[];
  }>({ id: 0, lessonId: 0, title: '', description: '', passing_score: 70, max_attempts: 3, time_limit: 0, questions: [blankQuestion()] });
  const [busy, setBusy] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);

  const chapters = data?.chapters ?? [];
  const summary = data?.summary;

  const saveChapter = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setFormError(null);
    try {
      if (chapterDraft.id) {
        await api.patch(`/admin/chapters/${chapterDraft.id}`, chapterDraft);
      } else {
        await api.post(`/admin/courses/${courseId}/chapters`, chapterDraft);
      }
      setChapterModal(false);
      reload();
      push('Chapter saved.');
    } catch (err) {
      setFormError(err instanceof ApiError ? err.message : 'Chapter could not be saved.');
    } finally {
      setBusy(false);
    }
  };

  const saveLesson = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setFormError(null);
    try {
      if (lessonDraft.id) {
        await api.patch(`/admin/lessons/${lessonDraft.id}`, lessonDraft);
      } else {
        await api.post(`/admin/chapters/${lessonDraft.chapterId}/lessons`, lessonDraft);
      }
      setLessonModal(false);
      reload();
      push('Lesson saved.');
    } catch (err) {
      setFormError(err instanceof ApiError ? err.message : 'Lesson could not be saved.');
    } finally {
      setBusy(false);
    }
  };

  const saveQuiz = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setFormError(null);
    try {
      const payload = {
        title: quizDraft.title,
        description: quizDraft.description,
        passing_score: quizDraft.passing_score,
        max_attempts: quizDraft.max_attempts,
        time_limit: quizDraft.time_limit,
        questions: quizDraft.questions,
      };
      if (quizDraft.id) {
        await api.put(`/admin/quizzes/${quizDraft.id}`, payload);
      } else {
        await api.post(`/admin/lessons/${quizDraft.lessonId}/quizzes`, payload);
      }
      setQuizModal(false);
      reload();
      push('Quiz saved.');
    } catch (err) {
      setFormError(err instanceof ApiError ? err.message : 'Quiz could not be saved.');
    } finally {
      setBusy(false);
    }
  };

  const remove = async (kind: 'chapters' | 'lessons' | 'quizzes', target: number) => {
    if (!window.confirm(`Delete this ${kind.slice(0, -1)}?`)) return;
    try {
      const result = await api.del<{ archived?: boolean; message?: string }>(`/admin/${kind}/${target}`);
      push(result?.message ?? 'Deleted.', result?.archived ? 'info' : 'success');
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Delete failed.', 'error');
    }
  };

  const moveChapter = async (chapter: Chapter, direction: -1 | 1) => {
    const index = chapters.findIndex((item) => item.id === chapter.id);
    const neighbour = chapters[index + direction];
    if (!neighbour) return;
    try {
      await Promise.all([
        api.patch(`/admin/chapters/${chapter.id}`, { display_order: neighbour.display_order }),
        api.patch(`/admin/chapters/${neighbour.id}`, { display_order: chapter.display_order }),
      ]);
      reload();
    } catch {
      push('Chapter order could not be updated.', 'error');
    }
  };

  const openQuiz = (lessonId: number, quiz?: QuizRow) => {
    setFormError(null);
    if (quiz) {
      setQuizDraft({
        id: quiz.id,
        lessonId,
        title: quiz.title,
        description: '',
        passing_score: quiz.passing_score,
        max_attempts: quiz.max_attempts,
        time_limit: 0,
        questions: quiz.questions.map((question) => ({
          question_text: question.question_text,
          points: question.points,
          options: question.options.map((option) => ({ answer_text: option.answer_text, is_correct: Number(option.is_correct) === 1 })),
        })),
      });
    } else {
      setQuizDraft({
        id: 0,
        lessonId,
        title: '',
        description: '',
        passing_score: 70,
        max_attempts: 3,
        time_limit: 0,
        questions: [blankQuestion()],
      });
    }
    setQuizModal(true);
  };

  const updateQuestion = (index: number, patch: Partial<QuestionDraft>) => {
    setQuizDraft((current) => ({
      ...current,
      questions: current.questions.map((question, i) => (i === index ? { ...question, ...patch } : question)),
    }));
  };

  const setCorrect = (questionIndex: number, optionIndex: number) => {
    setQuizDraft((current) => ({
      ...current,
      questions: current.questions.map((question, i) =>
        i === questionIndex
          ? { ...question, options: question.options.map((option, o) => ({ ...option, is_correct: o === optionIndex })) }
          : question,
      ),
    }));
  };

  const totals = useMemo(() => summary ?? { chapters: 0, lessons: 0, quizzes: 0 }, [summary]);

  if (loading) return <LoadingBlock label="Loading course builder…" />;
  if (error) return <ErrorBlock message={error} onRetry={reload} />;
  if (!data) return <EmptyBlock title="Course not found" />;

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Course builder"
        title={data.course.title}
        description={`${totals.chapters} chapters · ${totals.lessons} lessons · ${totals.quizzes} quizzes`}
        actions={
          <>
            <Link to="/admin/courses">
              <Button variant="secondary">
                <ArrowLeft className="h-4 w-4" /> All courses
              </Button>
            </Link>
            <Link to={`/courses/${data.course.id}`} target="_blank">
              <Button variant="secondary">View public page</Button>
            </Link>
            <Button
              onClick={() => {
                setChapterDraft({ id: 0, title: '', description: '', content: '' });
                setFormError(null);
                setChapterModal(true);
              }}
            >
              <Plus className="h-4 w-4" /> Add chapter
            </Button>
          </>
        }
      />

      {chapters.length === 0 ? (
        <EmptyBlock
          title="This course has no chapters yet"
          description="Create the first chapter, then add lessons and quizzes. Students see the outline immediately on the public course page."
          action={
            <Button
              onClick={() => {
                setChapterDraft({ id: 0, title: '', description: '', content: '' });
                setChapterModal(true);
              }}
            >
              Create first chapter
            </Button>
          }
        />
      ) : (
        <div className="space-y-3">
          {chapters.map((chapter, index) => (
            <Card key={chapter.id} className="overflow-hidden">
              <div className="flex flex-wrap items-start justify-between gap-3 border-b border-navy-100 bg-navy-50/40 px-4 py-3">
                <div className="min-w-0">
                  <p className="text-xs font-semibold uppercase tracking-wide text-royal-600">
                    Chapter {chapter.chapter_number} {chapter.is_active ? '' : '· unpublished'}
                  </p>
                  <h3 className="mt-0.5 font-serif text-lg font-semibold text-navy-950">{chapter.title}</h3>
                  {chapter.description ? <p className="mt-1 text-sm text-navy-500">{chapter.description}</p> : null}
                </div>
                <div className="flex flex-wrap items-center gap-1">
                  <button type="button" onClick={() => moveChapter(chapter, -1)} disabled={index === 0} className="rounded p-1.5 text-navy-500 hover:bg-white disabled:opacity-30" aria-label="Move chapter up">
                    <ArrowUp className="h-4 w-4" />
                  </button>
                  <button type="button" onClick={() => moveChapter(chapter, 1)} disabled={index === chapters.length - 1} className="rounded p-1.5 text-navy-500 hover:bg-white disabled:opacity-30" aria-label="Move chapter down">
                    <ArrowDown className="h-4 w-4" />
                  </button>
                  <Button
                    size="sm"
                    variant="secondary"
                    onClick={() => {
                      setChapterDraft({ id: chapter.id, title: chapter.title, description: chapter.description ?? '', content: chapter.content ?? '' });
                      setFormError(null);
                      setChapterModal(true);
                    }}
                  >
                    <Pencil className="h-3.5 w-3.5" /> Edit
                  </Button>
                  <Button
                    size="sm"
                    variant="secondary"
                    onClick={() => {
                      setLessonDraft({ id: 0, chapterId: chapter.id, title: '', content: '', video_url: '', duration: '' });
                      setFormError(null);
                      setLessonModal(true);
                    }}
                  >
                    <Plus className="h-3.5 w-3.5" /> Lesson
                  </Button>
                  <button type="button" onClick={() => remove('chapters', chapter.id)} className="rounded p-1.5 text-navy-400 hover:bg-red-50 hover:text-red-600" aria-label="Delete chapter">
                    <Trash2 className="h-4 w-4" />
                  </button>
                </div>
              </div>

              <div className="divide-y divide-navy-50">
                {chapter.lessons.length === 0 ? (
                  <p className="px-4 py-4 text-sm text-navy-400">No lessons in this chapter yet.</p>
                ) : (
                  chapter.lessons.map((lesson) => (
                    <div key={lesson.id} className="px-4 py-3">
                      <div className="flex flex-wrap items-start justify-between gap-2">
                        <div className="min-w-0">
                          <p className="text-sm font-medium text-navy-800">{lesson.title}</p>
                          <p className="mt-0.5 text-xs text-navy-400">
                            {lesson.duration ? `${lesson.duration} min` : 'No duration set'}
                            {lesson.video_url ? ' · video' : ''}
                            {lesson.content ? ' · text content' : ''}
                          </p>
                        </div>
                        <div className="flex items-center gap-1">
                          <Button size="sm" variant="ghost" onClick={() => openQuiz(lesson.id)}>
                            <BookOpen className="h-3.5 w-3.5" /> Quiz
                          </Button>
                          <button
                            type="button"
                            onClick={() => {
                              setLessonDraft({
                                id: lesson.id,
                                chapterId: chapter.id,
                                title: lesson.title,
                                content: lesson.content ?? '',
                                video_url: lesson.video_url ?? '',
                                duration: lesson.duration ? String(lesson.duration) : '',
                              });
                              setFormError(null);
                              setLessonModal(true);
                            }}
                            className="rounded p-1.5 text-navy-500 hover:bg-navy-50"
                            aria-label="Edit lesson"
                          >
                            <Pencil className="h-4 w-4" />
                          </button>
                          <button type="button" onClick={() => remove('lessons', lesson.id)} className="rounded p-1.5 text-navy-400 hover:bg-red-50 hover:text-red-600" aria-label="Delete lesson">
                            <Trash2 className="h-4 w-4" />
                          </button>
                        </div>
                      </div>
                      {lesson.quizzes.length > 0 ? (
                        <div className="mt-2 flex flex-wrap gap-2">
                          {lesson.quizzes.map((quiz) => (
                            <span key={quiz.id} className="inline-flex items-center gap-2 rounded-full border border-navy-200 bg-navy-50 px-2.5 py-1 text-xs text-navy-600">
                              {quiz.title} · {quiz.questions.length} questions
                              <button type="button" onClick={() => openQuiz(lesson.id, quiz)} className="text-royal-700 hover:underline">
                                edit
                              </button>
                              <button type="button" onClick={() => remove('quizzes', quiz.id)} className="text-red-500 hover:underline">
                                delete
                              </button>
                            </span>
                          ))}
                        </div>
                      ) : null}
                    </div>
                  ))
                )}
              </div>
            </Card>
          ))}
        </div>
      )}

      <Modal open={chapterModal} onClose={() => setChapterModal(false)} title={chapterDraft.id ? 'Edit chapter' : 'Add chapter'} size="lg">
        <form onSubmit={saveChapter} className="space-y-4">
          {formError ? <Alert tone="danger">{formError}</Alert> : null}
          <Field label="Chapter title" required>
            <Input value={chapterDraft.title} onChange={(event) => setChapterDraft({ ...chapterDraft, title: event.target.value })} required />
          </Field>
          <Field label="Summary">
            <Textarea value={chapterDraft.description} onChange={(event) => setChapterDraft({ ...chapterDraft, description: event.target.value })} rows={2} />
          </Field>
          <Field label="Chapter notes" hint="Shown to enrolled students in the learning environment.">
            <Textarea value={chapterDraft.content} onChange={(event) => setChapterDraft({ ...chapterDraft, content: event.target.value })} rows={4} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setChapterModal(false)}>
              Cancel
            </Button>
            <Button type="submit" loading={busy}>
              Save chapter
            </Button>
          </div>
        </form>
      </Modal>

      <Modal open={lessonModal} onClose={() => setLessonModal(false)} title={lessonDraft.id ? 'Edit lesson' : 'Add lesson'} size="lg">
        <form onSubmit={saveLesson} className="space-y-4">
          {formError ? <Alert tone="danger">{formError}</Alert> : null}
          <Field label="Lesson title" required>
            <Input value={lessonDraft.title} onChange={(event) => setLessonDraft({ ...lessonDraft, title: event.target.value })} required />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Video URL" hint="YouTube, Vimeo or hosted MP4.">
              <Input value={lessonDraft.video_url} onChange={(event) => setLessonDraft({ ...lessonDraft, video_url: event.target.value })} />
            </Field>
            <Field label="Duration (minutes)">
              <Input type="number" min={0} value={lessonDraft.duration} onChange={(event) => setLessonDraft({ ...lessonDraft, duration: event.target.value })} />
            </Field>
          </div>
          <Field label="Lesson content">
            <Textarea value={lessonDraft.content} onChange={(event) => setLessonDraft({ ...lessonDraft, content: event.target.value })} rows={6} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setLessonModal(false)}>
              Cancel
            </Button>
            <Button type="submit" loading={busy}>
              Save lesson
            </Button>
          </div>
        </form>
      </Modal>

      <Modal open={quizModal} onClose={() => setQuizModal(false)} title={quizDraft.id ? 'Edit quiz' : 'Create quiz'} size="xl">
        <form onSubmit={saveQuiz} className="space-y-4">
          {formError ? <Alert tone="danger">{formError}</Alert> : null}
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Quiz title" required className="sm:col-span-2">
              <Input value={quizDraft.title} onChange={(event) => setQuizDraft({ ...quizDraft, title: event.target.value })} required />
            </Field>
            <Field label="Passing score (%)">
              <Input type="number" min={1} max={100} value={quizDraft.passing_score} onChange={(event) => setQuizDraft({ ...quizDraft, passing_score: Number(event.target.value) })} />
            </Field>
            <Field label="Maximum attempts">
              <Input type="number" min={1} value={quizDraft.max_attempts} onChange={(event) => setQuizDraft({ ...quizDraft, max_attempts: Number(event.target.value) })} />
            </Field>
          </div>

          <div className="space-y-3">
            {quizDraft.questions.map((question, questionIndex) => (
              <Card key={questionIndex} className="p-3">
                <div className="flex items-start justify-between gap-2">
                  <p className="text-xs font-semibold uppercase tracking-wide text-navy-500">Question {questionIndex + 1}</p>
                  {quizDraft.questions.length > 1 ? (
                    <button
                      type="button"
                      onClick={() => setQuizDraft((current) => ({ ...current, questions: current.questions.filter((_, i) => i !== questionIndex) }))}
                      className="text-xs text-red-600 hover:underline"
                    >
                      Remove
                    </button>
                  ) : null}
                </div>
                <Input
                  className="mt-2"
                  placeholder="Question text"
                  value={question.question_text}
                  onChange={(event) => updateQuestion(questionIndex, { question_text: event.target.value })}
                  required
                />
                <div className="mt-2 space-y-2">
                  {question.options.map((option, optionIndex) => (
                    <div key={optionIndex} className="flex items-center gap-2">
                      <input
                        type="radio"
                        name={`correct-${questionIndex}`}
                        checked={option.is_correct}
                        onChange={() => setCorrect(questionIndex, optionIndex)}
                        aria-label={`Option ${optionIndex + 1} is correct`}
                      />
                      <Input
                        placeholder={`Option ${optionIndex + 1}`}
                        value={option.answer_text}
                        onChange={(event) =>
                          updateQuestion(questionIndex, {
                            options: question.options.map((item, i) => (i === optionIndex ? { ...item, answer_text: event.target.value } : item)),
                          })
                        }
                        required
                      />
                      {question.options.length > 2 ? (
                        <button
                          type="button"
                          onClick={() =>
                            updateQuestion(questionIndex, { options: question.options.filter((_, i) => i !== optionIndex) })
                          }
                          className="text-xs text-red-600"
                          aria-label="Remove option"
                        >
                          ×
                        </button>
                      ) : null}
                    </div>
                  ))}
                  <button
                    type="button"
                    onClick={() => updateQuestion(questionIndex, { options: [...question.options, { answer_text: '', is_correct: false }] })}
                    className="text-xs font-medium text-royal-700 hover:underline"
                  >
                    + Add option
                  </button>
                </div>
              </Card>
            ))}
            <Button
              type="button"
              variant="secondary"
              size="sm"
              onClick={() => setQuizDraft((current) => ({ ...current, questions: [...current.questions, blankQuestion()] }))}
            >
              <Plus className="h-3.5 w-3.5" /> Add question
            </Button>
          </div>

          <div className="flex justify-end gap-2 border-t border-navy-100 pt-3">
            <Button type="button" variant="secondary" onClick={() => setQuizModal(false)}>
              Cancel
            </Button>
            <Button type="submit" loading={busy}>
              Save quiz
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
