import { useEffect, useMemo, useState, type FormEvent } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import {
  ArrowDown,
  ArrowLeft,
  ArrowUp,
  BarChart3,
  BookOpen,
  CheckCircle2,
  ClipboardList,
  Combine,
  Download,
  FileText,
  GraduationCap,
  Pencil,
  Plus,
  RefreshCw,
  Scissors,
  Trash2,
  Upload,
  Users,
} from 'lucide-react';
import { ApiError, api, uploadFile } from '../../lib/api';
import { formatDate } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import { EmptyBlock, ErrorBlock, LoadingBlock, PageHeader, ProgressBar, StatCard } from '../../components/common';
import { Alert, Badge, Button, Card, Field, Input, Modal, Select, Textarea, useToast } from '../../components/ui';
import type { CourseProgress, QuizRequirement } from '../../types';

const REQUIREMENTS: { value: QuizRequirement; label: string }[] = [
  { value: 'optional', label: 'Optional — does not affect progress' },
  { value: 'chapter', label: 'Required to complete the chapter' },
  { value: 'gate', label: 'Required before the next chapter unlocks' },
  { value: 'course', label: 'Required to complete the course' },
];

const STATUSES = [
  { value: 'draft', label: 'Draft' },
  { value: 'in_progress', label: 'In progress' },
  { value: 'review', label: 'Ready for review' },
  { value: 'published', label: 'Published' },
  { value: 'unpublished', label: 'Unpublished' },
  { value: 'archived', label: 'Archived' },
];

interface QuizOptionRow {
  id: number;
  answer_text: string;
  is_correct: number;
  display_order: number;
}

interface QuizQuestionRow {
  id: number;
  question_text: string;
  question_type: string;
  points: number;
  options: QuizOptionRow[];
  accepted_answers: string[];
}

interface BuilderQuiz {
  id: number;
  title: string;
  description: string | null;
  instructions: string | null;
  passing_score: number;
  max_attempts: number;
  time_limit: number;
  requirement: QuizRequirement;
  kind: 'chapter' | 'final';
  is_published: boolean;
  randomize_questions: boolean;
  randomize_answers: boolean;
  show_results: boolean;
  display_order: number;
  chapter_id: number | null;
  course_lesson_id: number | null;
  questions: QuizQuestionRow[];
}

interface BuilderLesson {
  id: number;
  chapter_id: number;
  title: string;
  content: string | null;
  video_url: string | null;
  duration: number | null;
  display_order: number;
  is_required: number;
  is_published: number;
  quizzes: BuilderQuiz[];
}

interface BuilderResource {
  id: number;
  title: string;
  description: string | null;
  resource_type: 'document' | 'video' | 'link';
  file_id: number | null;
  file_name: string | null;
  external_url: string | null;
}

interface BuilderChapter {
  id: number;
  chapter_number: number;
  title: string;
  description: string | null;
  content: string | null;
  learning_objectives: string | null;
  lesson_count: number;
  is_active: number;
  is_published: number;
  display_order: number;
  lessons: BuilderLesson[];
  quizzes: BuilderQuiz[];
  resources: BuilderResource[];
  subheaders: { id: number; title: string; content: string | null }[];
}

interface BuilderData {
  course: {
    id: number;
    title: string;
    slug?: string | null;
    publish_status: string;
    content_version: number;
    published_at: string | null;
    created_at: string;
    updated_at: string;
    price: number;
    is_active: number;
    delivery_mode: string;
  };
  chapters: BuilderChapter[];
  summary: {
    chapters: number;
    lessons: number;
    required_lessons: number;
    quizzes: number;
    enrollments: number;
    pending_reviews: number;
    documents: number;
    published: boolean;
  };
  final_quizzes: BuilderQuiz[];
  resources: BuilderResource[];
}

interface CourseDocument {
  id: number;
  original_name: string;
  format: string;
  file_size: number;
  status: string;
  import_mode: string;
  detected_chapters: number;
  error_message: string | null;
  created_at: string;
  imported_chapter_ids: number[];
}

interface StructureLesson {
  title: string;
  content: string;
  objectives?: string[];
}

interface StructureChapter {
  title: string;
  description?: string;
  content: string;
  objectives?: string[];
  lessons: StructureLesson[];
}

interface StagedImport {
  document: CourseDocument;
  structure: { course_title: string | null; format: string; chapters: StructureChapter[]; warnings: string[] };
  warnings: string[];
  importable: boolean;
}

interface StudentProgressRow {
  student_id: number;
  name: string;
  email: string;
  enrollment_status: string;
  access_granted: boolean;
  progress: number;
  completed_at: string | null;
  last_activity_at: string | null;
  at_risk: boolean;
  chapters: { chapter_id: number; title: string; completed: boolean; locked: boolean }[];
  required_quizzes: number;
  passed_required_quizzes: number;
}

interface StudentList {
  summary: { enrolled: number; active: number; completed: number; at_risk: number; average_progress: number };
  students: StudentProgressRow[];
}

interface StudentDetail {
  student: { id: number; name: string; email: string; enrollment_status: string; last_activity_at: string | null };
  progress: CourseProgress;
  attempts: {
    id: number;
    quiz_title: string;
    attempt_number: number;
    score: number;
    max_score: number;
    percentage: number;
    passed: boolean;
    status: string;
    submitted_at: string;
  }[];
}

interface PendingReviewQuestion {
  question_id: number;
  question_text: string;
  type: string;
  points: number;
  answer: string | null;
  selected_answer: string | null;
  correct_answer: string | null;
  accepted_answers: string[];
}

interface PendingAttempt {
  id: number;
  quiz_id: number;
  quiz_title: string;
  student_id: number;
  student_name: string;
  student_email: string;
  attempt_number: number;
  submitted_at: string;
  questions: PendingReviewQuestion[];
}

interface QuestionDraft {
  question_text: string;
  question_type: 'multiple_choice' | 'true_false' | 'short_answer';
  points: number;
  options: { answer_text: string; is_correct: boolean }[];
  accepted: string;
}

const blankQuestion = (): QuestionDraft => ({
  question_text: '',
  question_type: 'multiple_choice',
  points: 1,
  options: [
    { answer_text: '', is_correct: true },
    { answer_text: '', is_correct: false },
  ],
  accepted: '',
});

interface QuizDraft {
  id: number;
  chapterId: number | null;
  kind: 'chapter' | 'final';
  title: string;
  description: string;
  instructions: string;
  passing_score: number;
  max_attempts: number;
  time_limit: number;
  requirement: QuizRequirement;
  is_published: boolean;
  randomize_questions: boolean;
  randomize_answers: boolean;
  show_results: boolean;
  questions: QuestionDraft[];
}

const blankQuiz = (chapterId: number | null, kind: 'chapter' | 'final'): QuizDraft => ({
  id: 0,
  chapterId,
  kind,
  title: '',
  description: '',
  instructions: '',
  passing_score: 70,
  max_attempts: 3,
  time_limit: 0,
  requirement: kind === 'final' ? 'course' : 'optional',
  is_published: true,
  randomize_questions: false,
  randomize_answers: false,
  show_results: true,
  questions: [blankQuestion()],
});

function sizeLabel(bytes: number): string {
  if (!bytes) return '—';
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function objectiveText(value: unknown): string {
  if (Array.isArray(value)) return value.join('\n');
  return typeof value === 'string' ? value : '';
}

/** Split extracted text in two, preferring a paragraph then a line boundary. */
function splitContent(content: string): [string, string] {
  const paragraphs = content.split(/\n{2,}/).map((part) => part.trim()).filter(Boolean);
  if (paragraphs.length >= 2) {
    const middle = Math.ceil(paragraphs.length / 2);
    return [paragraphs.slice(0, middle).join('\n\n'), paragraphs.slice(middle).join('\n\n')];
  }
  const lines = content.split('\n').map((line) => line.trim()).filter(Boolean);
  if (lines.length >= 2) {
    const middle = Math.ceil(lines.length / 2);
    return [lines.slice(0, middle).join('\n'), lines.slice(middle).join('\n')];
  }
  if (content.trim() === '') return ['', ''];
  const cut = content.lastIndexOf('. ', Math.floor(content.length / 2));
  const index = cut > 0 ? cut + 1 : Math.floor(content.length / 2);
  return [content.slice(0, index).trim(), content.slice(index).trim()];
}

function requiredLabel(quiz: BuilderQuiz): string {
  const match = REQUIREMENTS.find((item) => item.value === quiz.requirement);
  return quiz.requirement === 'optional' ? 'Optional' : (match?.label.split(' — ')[0] ?? 'Required');
}

export function AdminCourseBuilderPage() {
  // The address carries the course name; the numeric id is still accepted.
  const { id } = useParams();
  const location = useLocation();
  const base = location.pathname.startsWith('/manager') ? '/manager' : '/admin';
  const courseRef = id ?? '';
  const builder = useApi<BuilderData>(courseRef ? `/admin/courses/${courseRef}/builder` : null);
  const courseId = builder.data?.course.id ?? (Number(courseRef) > 0 ? Number(courseRef) : 0);
  const [tab, setTab] = useState<'curriculum' | 'import' | 'documents' | 'students'>('curriculum');
  const { push } = useToast();

  const [chapterModal, setChapterModal] = useState(false);
  const [chapterDraft, setChapterDraft] = useState({ id: 0, title: '', description: '', content: '', objectives: '' });
  const [lessonModal, setLessonModal] = useState(false);
  const [lessonDraft, setLessonDraft] = useState({ id: 0, chapterId: 0, title: '', content: '', video_url: '', duration: '', is_required: true });
  const [quizModal, setQuizModal] = useState(false);
  const [quizDraft, setQuizDraft] = useState<QuizDraft>(blankQuiz(null, 'chapter'));
  const [resourceModal, setResourceModal] = useState(false);
  const [resourceDraft, setResourceDraft] = useState<{ chapterId: number | null; title: string; description: string; type: 'document' | 'video' | 'link'; url: string }>({
    chapterId: null,
    title: '',
    description: '',
    type: 'link',
    url: '',
  });
  const [resourceFile, setResourceFile] = useState<File | null>(null);
  const [statusDraft, setStatusDraft] = useState('');
  const [busy, setBusy] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);

  const [importMode, setImportMode] = useState<'whole' | 'chapter'>('whole');
  const [importFile, setImportFile] = useState<File | null>(null);
  const [staged, setStaged] = useState<StagedImport | null>(null);
  const [importError, setImportError] = useState<string | null>(null);
  const [importBusy, setImportBusy] = useState(false);

  const documents = useApi<CourseDocument[]>(tab === 'documents' && courseId > 0 ? `/admin/courses/${courseId}/documents` : null);
  const students = useApi<StudentList>(tab === 'students' && courseId > 0 ? `/admin/courses/${courseId}/students` : null);
  const pendingReviews = useApi<{ attempts: PendingAttempt[] }>(tab === 'students' && courseId > 0 ? `/admin/courses/${courseId}/quiz-attempts` : null);
  const [detail, setDetail] = useState<StudentDetail | null>(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [reviewAttempt, setReviewAttempt] = useState<PendingAttempt | null>(null);
  const [reviewScores, setReviewScores] = useState<Record<number, number>>({});
  const [reviewFeedback, setReviewFeedback] = useState('');
  const [questionFeedback, setQuestionFeedback] = useState<Record<number, string>>({});

  const chapters = builder.data?.chapters ?? [];
  const summary = builder.data?.summary;
  const course = builder.data?.course;

  useEffect(() => {
    if (course) setStatusDraft(course.publish_status ?? (course.is_active ? 'published' : 'draft'));
  }, [course]);

  const refresh = () => {
    builder.reload();
    if (tab === 'documents') documents.reload();
    if (tab === 'students') {
      students.reload();
      pendingReviews.reload();
    }
  };

  const run = async (task: () => Promise<void>, success?: string) => {
    setBusy(true);
    setFormError(null);
    try {
      await task();
      refresh();
      if (success) push(success);
    } catch (err) {
      setFormError(err instanceof ApiError ? err.message : 'The action could not be completed.');
    } finally {
      setBusy(false);
    }
  };

  const saveChapter = async (event: FormEvent) => {
    event.preventDefault();
    await run(async () => {
      const payload = {
        title: chapterDraft.title,
        description: chapterDraft.description,
        content: chapterDraft.content,
        learning_objectives: chapterDraft.objectives.split('\n').map((line) => line.trim()).filter(Boolean),
      };
      if (chapterDraft.id) await api.patch(`/admin/chapters/${chapterDraft.id}`, payload);
      else await api.post(`/admin/courses/${courseId}/chapters`, payload);
      setChapterModal(false);
    }, 'Chapter saved.');
  };

  const saveLesson = async (event: FormEvent) => {
    event.preventDefault();
    await run(async () => {
      const payload = {
        title: lessonDraft.title,
        content: lessonDraft.content,
        video_url: lessonDraft.video_url,
        duration: lessonDraft.duration ? Number(lessonDraft.duration) : 0,
        is_required: lessonDraft.is_required,
      };
      if (lessonDraft.id) await api.patch(`/admin/lessons/${lessonDraft.id}`, payload);
      else await api.post(`/admin/chapters/${lessonDraft.chapterId}/lessons`, payload);
      setLessonModal(false);
    }, 'Lesson saved.');
  };

  const saveQuiz = async (event: FormEvent) => {
    event.preventDefault();
    await run(async () => {
      const questions = quizDraft.questions.map((question) => {
        if (question.question_type === 'short_answer') {
          return {
            question_text: question.question_text,
            question_type: 'short_answer',
            points: question.points,
            accepted_answers: question.accepted.split(',').map((value) => value.trim()).filter(Boolean),
          };
        }
        return {
          question_text: question.question_text,
          question_type: question.question_type,
          points: question.points,
          options: question.options,
        };
      });
      const payload = {
        title: quizDraft.title,
        description: quizDraft.description,
        instructions: quizDraft.instructions,
        passing_score: quizDraft.passing_score,
        max_attempts: quizDraft.max_attempts,
        time_limit: quizDraft.time_limit,
        requirement: quizDraft.requirement,
        kind: quizDraft.kind,
        is_published: quizDraft.is_published,
        randomize_questions: quizDraft.randomize_questions,
        randomize_answers: quizDraft.randomize_answers,
        show_results: quizDraft.show_results,
        questions,
      };
      if (quizDraft.id) await api.put(`/admin/quizzes/${quizDraft.id}`, payload);
      else if (quizDraft.kind === 'final') await api.post(`/admin/courses/${courseId}/quizzes`, payload);
      else await api.post(`/admin/chapters/${quizDraft.chapterId}/quizzes`, payload);
      setQuizModal(false);
    }, 'Assessment saved.');
  };

  const saveResource = async (event: FormEvent) => {
    event.preventDefault();
    await run(async () => {
      let fileId: number | null = null;
      if (resourceDraft.type === 'document') {
        if (!resourceFile) throw new ApiError('Choose a file to upload with this resource.');
        const uploaded = await uploadFile(resourceFile, 'resource');
        fileId = uploaded.id;
      }
      await api.post(`/admin/courses/${courseId}/resources`, {
        title: resourceDraft.title,
        description: resourceDraft.description,
        resource_type: resourceDraft.type,
        chapter_id: resourceDraft.chapterId,
        external_url: resourceDraft.type === 'document' ? '' : resourceDraft.url,
        file_id: fileId,
      });
      setResourceModal(false);
      setResourceFile(null);
    }, 'Resource attached.');
  };

  const remove = async (kind: 'chapters' | 'lessons' | 'quizzes', target: number) => {
    const label = kind === 'chapters' ? 'chapter' : kind === 'lessons' ? 'lesson' : 'assessment';
    if (!window.confirm(`Remove this ${label}? Content with student progress is archived rather than deleted.`)) return;
    try {
      const result = await api.del<{ archived?: boolean; message?: string }>(`/admin/${kind}/${target}`);
      push(result?.message ?? 'Removed.', result?.archived ? 'info' : 'success');
      refresh();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'The item could not be removed.', 'error');
    }
  };

  const moveChapter = async (chapter: BuilderChapter, direction: -1 | 1) => {
    const index = chapters.findIndex((item) => item.id === chapter.id);
    const target = index + direction;
    if (target < 0 || target >= chapters.length) return;
    const order = chapters.map((item) => item.id);
    [order[index], order[target]] = [order[target], order[index]];
    await run(async () => {
      await api.post(`/admin/courses/${courseId}/reorder-chapters`, { chapters: order });
    }, 'Chapter order updated.');
  };

  const moveLesson = async (chapter: BuilderChapter, lesson: BuilderLesson, direction: -1 | 1) => {
    const index = chapter.lessons.findIndex((item) => item.id === lesson.id);
    const target = index + direction;
    if (target < 0 || target >= chapter.lessons.length) return;
    const order = chapter.lessons.map((item) => item.id);
    [order[index], order[target]] = [order[target], order[index]];
    await run(async () => {
      await api.post(`/admin/chapters/${chapter.id}/reorder`, { lessons: order });
    }, 'Lesson order updated.');
  };

  const publish = async () => {
    await run(async () => {
      await api.patch(`/admin/courses/${courseId}/publish`, { status: statusDraft });
    }, 'Publication status updated.');
  };

  const uploadDocument = async (event: FormEvent) => {
    event.preventDefault();
    if (!importFile) {
      setImportError('Choose a PDF or DOCX document first.');
      return;
    }
    setImportBusy(true);
    setImportError(null);
    try {
      const form = new FormData();
      form.append('file', importFile);
      form.append('import_mode', importMode);
      const payload = await api.post<StagedImport>(`/admin/courses/${courseId}/documents`, form);
      setStaged(payload);
      setImportFile(null);
      push(`${payload.structure.chapters.length} chapters detected. Review them before importing.`);
      refresh();
    } catch (err) {
      setImportError(err instanceof ApiError ? err.message : 'The document could not be processed.');
    } finally {
      setImportBusy(false);
    }
  };

  const openDocument = async (documentId: number) => {
    setImportError(null);
    setImportBusy(true);
    try {
      const payload = await api.get<StagedImport>(`/admin/documents/${documentId}`);
      setStaged(payload);
      setTab('import');
    } catch (err) {
      setImportError(err instanceof ApiError ? err.message : 'This document could not be opened.');
    } finally {
      setImportBusy(false);
    }
  };

  const updateStagedChapter = (index: number, patch: Partial<StructureChapter>) => {
    setStaged((current) => {
      if (!current) return current;
      const next = [...current.structure.chapters];
      next[index] = { ...next[index], ...patch };
      return { ...current, structure: { ...current.structure, chapters: next } };
    });
  };

  const updateStagedLesson = (chapterIndex: number, lessonIndex: number, patch: Partial<StructureLesson>) => {
    setStaged((current) => {
      if (!current) return current;
      const chaptersNext = [...current.structure.chapters];
      const lessons = [...chaptersNext[chapterIndex].lessons];
      lessons[lessonIndex] = { ...lessons[lessonIndex], ...patch };
      chaptersNext[chapterIndex] = { ...chaptersNext[chapterIndex], lessons };
      return { ...current, structure: { ...current.structure, chapters: chaptersNext } };
    });
  };

  const addStagedLesson = (chapterIndex: number) => {
    setStaged((current) => {
      if (!current) return current;
      const chaptersNext = [...current.structure.chapters];
      chaptersNext[chapterIndex] = {
        ...chaptersNext[chapterIndex],
        lessons: [...chaptersNext[chapterIndex].lessons, { title: 'New section', content: '' }],
      };
      return { ...current, structure: { ...current.structure, chapters: chaptersNext } };
    });
  };

  const removeStagedLesson = (chapterIndex: number, lessonIndex: number) => {
    setStaged((current) => {
      if (!current) return current;
      const chaptersNext = [...current.structure.chapters];
      chaptersNext[chapterIndex] = {
        ...chaptersNext[chapterIndex],
        lessons: chaptersNext[chapterIndex].lessons.filter((_, index) => index !== lessonIndex),
      };
      return { ...current, structure: { ...current.structure, chapters: chaptersNext } };
    });
  };

  const splitStagedLesson = (chapterIndex: number, lessonIndex: number) => {
    setStaged((current) => {
      if (!current) return current;
      const chapter = current.structure.chapters[chapterIndex];
      const lesson = chapter.lessons[lessonIndex];
      const [head, tail] = splitContent(lesson.content ?? '');
      const lessons = [...chapter.lessons];
      lessons[lessonIndex] = { ...lesson, content: head };
      lessons.splice(lessonIndex + 1, 0, { title: `${lesson.title || 'Section'} (continued)`, content: tail });
      const chaptersNext = [...current.structure.chapters];
      chaptersNext[chapterIndex] = { ...chapter, lessons };
      return { ...current, structure: { ...current.structure, chapters: chaptersNext } };
    });
  };

  const mergeStagedLesson = (chapterIndex: number, lessonIndex: number) => {
    setStaged((current) => {
      if (!current) return current;
      const chapter = current.structure.chapters[chapterIndex];
      const first = chapter.lessons[lessonIndex];
      const second = chapter.lessons[lessonIndex + 1];
      if (!second) return current;
      // Keep the second section's heading in the text so nothing is lost when
      // the two sections become one.
      const heading = second.title.trim();
      const keepHeading = heading !== '' && !heading.endsWith('(continued)');
      const merged = [first.content, keepHeading ? `${heading}\n${second.content}` : second.content]
        .map((part) => (part ?? '').trim())
        .filter(Boolean)
        .join('\n\n');
      const lessons = [...chapter.lessons];
      lessons[lessonIndex] = { ...first, content: merged };
      lessons.splice(lessonIndex + 1, 1);
      const chaptersNext = [...current.structure.chapters];
      chaptersNext[chapterIndex] = { ...chapter, lessons };
      return { ...current, structure: { ...current.structure, chapters: chaptersNext } };
    });
  };

  const moveStagedChapter = (index: number, direction: -1 | 1) => {
    setStaged((current) => {
      if (!current) return current;
      const target = index + direction;
      if (target < 0 || target >= current.structure.chapters.length) return current;
      const next = [...current.structure.chapters];
      [next[index], next[target]] = [next[target], next[index]];
      return { ...current, structure: { ...current.structure, chapters: next } };
    });
  };

  const saveStaged = async (commit: boolean) => {
    if (!staged) return;
    setImportBusy(true);
    setImportError(null);
    try {
      const body = { structure: staged.structure, replace_existing: false };
      if (commit) {
        const result = await api.post<{ chapters_created: number; lessons_created: number }>(`/admin/documents/${staged.document.id}/import`, body);
        push(`${result.chapters_created} chapters and ${result.lessons_created} lessons added to the course.`);
        setStaged(null);
        setTab('curriculum');
      } else {
        await api.patch(`/admin/documents/${staged.document.id}`, body);
        push('Reviewed structure saved. Nothing is visible to students until you import it.');
      }
      refresh();
    } catch (err) {
      setImportError(err instanceof ApiError ? err.message : 'The import could not be completed.');
    } finally {
      setImportBusy(false);
    }
  };

  const replaceDocument = async (documentId: number, file: File | null) => {
    if (!file) return;
    setImportBusy(true);
    setImportError(null);
    try {
      const form = new FormData();
      form.append('file', file);
      const payload = await api.post<StagedImport>(`/admin/documents/${documentId}/file`, form);
      setStaged(payload);
      setTab('import');
      push('Document replaced and re-extracted. Review the structure.');
      refresh();
    } catch (err) {
      setImportError(err instanceof ApiError ? err.message : 'The document could not be replaced.');
    } finally {
      setImportBusy(false);
    }
  };

  const removeResource = async (resourceId: number) => {
    if (!window.confirm('Remove this resource from the course?')) return;
    try {
      await api.del(`/admin/course-resources/${resourceId}`);
      refresh();
      push('Resource removed.');
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'The resource could not be removed.', 'error');
    }
  };

  const openStudentDetail = async (studentId: number) => {
    setDetailLoading(true);
    setDetail(null);
    try {
      const payload = await api.get<StudentDetail>(`/admin/courses/${courseId}/students/${studentId}`);
      setDetail(payload);
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Student progress could not be loaded.', 'error');
    } finally {
      setDetailLoading(false);
    }
  };

  const openReview = (attempt: PendingAttempt) => {
    const scores: Record<number, number> = {};
    attempt.questions.forEach((question) => {
      if (question.type === 'short_answer') scores[question.question_id] = 0;
    });
    setReviewScores(scores);
    setReviewFeedback('');
    setQuestionFeedback({});
    setReviewAttempt(attempt);
  };

  const submitReview = async (event: FormEvent) => {
    event.preventDefault();
    if (!reviewAttempt) return;
    await run(async () => {
      const scores: Record<number, number> = {};
      const perQuestion: Record<number, string> = {};
      reviewAttempt.questions.forEach((question) => {
        if (question.type === 'short_answer') {
          scores[question.question_id] = Number(reviewScores[question.question_id] ?? 0);
        }
        const text = (questionFeedback[question.question_id] ?? '').trim();
        if (text !== '') perQuestion[question.question_id] = text;
      });
      await api.post(`/admin/quiz-attempts/${reviewAttempt.id}/review`, {
        scores,
        feedback: reviewFeedback,
        question_feedback: perQuestion,
      });
      setReviewAttempt(null);
      pendingReviews.reload();
    }, 'Marks saved and progress recalculated.');
  };

  const openQuiz = (chapterId: number | null, kind: 'chapter' | 'final', quiz?: BuilderQuiz) => {
    setFormError(null);
    if (quiz) {
      setQuizDraft({
        id: quiz.id,
        chapterId: quiz.chapter_id,
        kind: quiz.kind,
        title: quiz.title,
        description: quiz.description ?? '',
        instructions: quiz.instructions ?? '',
        passing_score: quiz.passing_score,
        max_attempts: quiz.max_attempts,
        time_limit: quiz.time_limit,
        requirement: quiz.requirement,
        is_published: quiz.is_published,
        randomize_questions: quiz.randomize_questions,
        randomize_answers: quiz.randomize_answers,
        show_results: quiz.show_results,
        questions: quiz.questions.map((question) => ({
          question_text: question.question_text,
          question_type: (question.question_type as QuestionDraft['question_type']) ?? 'multiple_choice',
          points: question.points,
          options: question.options.length
            ? question.options.map((option) => ({ answer_text: option.answer_text, is_correct: Number(option.is_correct) === 1 }))
            : [
                { answer_text: '', is_correct: true },
                { answer_text: '', is_correct: false },
              ],
          accepted: (question.accepted_answers ?? []).join(', '),
        })),
      });
    } else {
      setQuizDraft(blankQuiz(chapterId, kind));
    }
    setQuizModal(true);
  };

  const updateQuestion = (index: number, patch: Partial<QuestionDraft>) => {
    setQuizDraft((current) => ({
      ...current,
      questions: current.questions.map((question, i) => (i === index ? { ...question, ...patch } : question)),
    }));
  };

  const changeQuestionType = (index: number, type: QuestionDraft['question_type']) => {
    const patch: Partial<QuestionDraft> = { question_type: type };
    if (type === 'true_false') {
      patch.options = [
        { answer_text: 'True', is_correct: true },
        { answer_text: 'False', is_correct: false },
      ];
    }
    updateQuestion(index, patch);
  };

  const totals = useMemo(() => summary ?? {
    chapters: 0,
    lessons: 0,
    required_lessons: 0,
    quizzes: 0,
    enrollments: 0,
    pending_reviews: 0,
    documents: 0,
    published: false,
  }, [summary]);

  if (builder.loading) return <LoadingBlock label="Loading course builder…" />;
  if (builder.error) return <ErrorBlock message={builder.error} onRetry={builder.reload} />;
  if (!builder.data || !course) return <EmptyBlock title="Course not found" />;

  return (
    <div className="space-y-5">
      <PageHeader
        eyebrow="Course builder"
        title={course.title}
        description={`${totals.chapters} chapters · ${totals.lessons} lessons · ${totals.quizzes} assessments · ${totals.enrollments} enrolled`}
        actions={
          <>
            <Link to={`${base}/courses`}>
              <Button variant="secondary">
                <ArrowLeft className="h-4 w-4" /> All courses
              </Button>
            </Link>
            <Link to={`/courses/${course.slug ?? course.id}`} target="_blank">
              <Button variant="secondary">
                <BookOpen className="h-4 w-4" /> Public page
              </Button>
            </Link>
            <Button variant="secondary" onClick={() => setResourceModal(true)}>
              <FileText className="h-4 w-4" /> Add resource
            </Button>
            <Button
              onClick={() => {
                setChapterDraft({ id: 0, title: '', description: '', content: '', objectives: '' });
                setFormError(null);
                setChapterModal(true);
              }}
            >
              <Plus className="h-4 w-4" /> Add chapter
            </Button>
          </>
        }
      />

      <Card className="flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:justify-between">
        <div className="flex flex-wrap items-center gap-2">
          <Badge tone={course.publish_status === 'published' ? 'success' : course.publish_status === 'archived' ? 'danger' : 'warning'}>
            {(course.publish_status ?? 'draft').replace(/_/g, ' ')}
          </Badge>
          <span className="text-xs text-navy-500">
            Created {formatDate(course.created_at)} · updated {formatDate(course.updated_at)} · content version {course.content_version}
          </span>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          <Field label="Publication status" className="w-48">
            <Select value={statusDraft} onChange={(event) => setStatusDraft(event.target.value)}>
              {STATUSES.map((status) => (
                <option key={status.value} value={status.value}>
                  {status.label}
                </option>
              ))}
            </Select>
          </Field>
          <Button onClick={publish} loading={busy}>Save status</Button>
        </div>
      </Card>

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Chapters" value={totals.chapters} hint={`${totals.required_lessons} required lessons`} icon={<BookOpen className="h-4 w-4" />} />
        <StatCard label="Assessments" value={totals.quizzes} hint={`${totals.pending_reviews} awaiting marking`} icon={<ClipboardList className="h-4 w-4" />} tone="cyan" />
        <StatCard label="Students" value={totals.enrollments} hint="Enrolled in this course" icon={<Users className="h-4 w-4" />} tone="navy" />
        <StatCard label="Documents" value={totals.documents} hint="Source material on file" icon={<FileText className="h-4 w-4" />} tone="gold" />
      </div>

      <div className="flex flex-wrap gap-1 border-b border-navy-100 pb-2">
        {([
          ['curriculum', 'Curriculum'],
          ['import', 'Import document'],
          ['documents', 'Documents'],
          ['students', 'Students & analytics'],
        ] as const).map(([value, label]) => (
          <button
            key={value}
            type="button"
            onClick={() => setTab(value)}
            className={`rounded-lg px-3 py-2 text-sm font-medium ${tab === value ? 'bg-royal-50 text-royal-800' : 'text-navy-600 hover:bg-navy-50'}`}
          >
            {label}
          </button>
        ))}
        <Button size="sm" variant="ghost" className="ml-auto" onClick={refresh}>
          <RefreshCw className="h-3.5 w-3.5" /> Refresh
        </Button>
      </div>

      {tab === 'curriculum' ? (
        <div className="space-y-4">
          {chapters.length === 0 ? (
            <EmptyBlock
              title="This course has no chapters yet"
              description="Import a complete document, upload chapter by chapter, or create the first chapter manually."
              action={<Button onClick={() => setChapterModal(true)}>Create first chapter</Button>}
            />
          ) : (
            chapters.map((chapter, index) => (
              <Card key={chapter.id} className="overflow-hidden">
                <div className="flex flex-wrap items-start justify-between gap-3 border-b border-navy-100 bg-navy-50/40 px-4 py-3">
                  <div className="min-w-0">
                    <p className="text-xs font-semibold uppercase tracking-wide text-royal-600">
                      Chapter {chapter.chapter_number} {chapter.is_active ? '' : '· archived'}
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
                        setChapterDraft({
                          id: chapter.id,
                          title: chapter.title,
                          description: chapter.description ?? '',
                          content: chapter.content ?? '',
                          objectives: objectiveText(chapter.learning_objectives),
                        });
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
                        setLessonDraft({ id: 0, chapterId: chapter.id, title: '', content: '', video_url: '', duration: '', is_required: true });
                        setFormError(null);
                        setLessonModal(true);
                      }}
                    >
                      <Plus className="h-3.5 w-3.5" /> Lesson
                    </Button>
                    <Button size="sm" variant="secondary" onClick={() => openQuiz(chapter.id, 'chapter')}>
                      <ClipboardList className="h-3.5 w-3.5" /> Quiz
                    </Button>
                    <button type="button" onClick={() => remove('chapters', chapter.id)} className="rounded p-1.5 text-navy-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove chapter">
                      <Trash2 className="h-4 w-4" />
                    </button>
                  </div>
                </div>

                <div className="divide-y divide-navy-50">
                  {chapter.lessons.length === 0 ? (
                    <p className="px-4 py-4 text-sm text-navy-400">No lessons in this chapter yet.</p>
                  ) : (
                    chapter.lessons.map((lesson, lessonIndex) => (
                      <div key={lesson.id} className="px-4 py-3">
                        <div className="flex flex-wrap items-start justify-between gap-2">
                          <div className="min-w-0">
                            <p className="text-sm font-medium text-navy-800">
                              {lesson.title}
                              {!lesson.is_required ? <span className="ml-2 text-[10px] uppercase tracking-wide text-navy-400">optional</span> : null}
                              {!lesson.is_published ? <span className="ml-2 text-[10px] uppercase tracking-wide text-amber-600">draft</span> : null}
                            </p>
                            <p className="mt-0.5 text-xs text-navy-400">
                              {lesson.duration ? `${lesson.duration} min` : 'No duration set'}
                              {lesson.video_url ? ' · video' : ''}
                              {lesson.content ? ' · text content' : ''}
                            </p>
                          </div>
                          <div className="flex items-center gap-1">
                            <button type="button" onClick={() => moveLesson(chapter, lesson, -1)} disabled={lessonIndex === 0} className="rounded p-1 text-navy-400 hover:bg-navy-50 disabled:opacity-30" aria-label="Move lesson up">
                              <ArrowUp className="h-3.5 w-3.5" />
                            </button>
                            <button type="button" onClick={() => moveLesson(chapter, lesson, 1)} disabled={lessonIndex === chapter.lessons.length - 1} className="rounded p-1 text-navy-400 hover:bg-navy-50 disabled:opacity-30" aria-label="Move lesson down">
                              <ArrowDown className="h-3.5 w-3.5" />
                            </button>
                            <Button size="sm" variant="ghost" onClick={() => openQuiz(chapter.id, 'chapter')}>
                              <ClipboardList className="h-3.5 w-3.5" /> Quiz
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
                                  is_required: lesson.is_required === 1,
                                });
                                setFormError(null);
                                setLessonModal(true);
                              }}
                              className="rounded p-1.5 text-navy-500 hover:bg-navy-50"
                              aria-label="Edit lesson"
                            >
                              <Pencil className="h-4 w-4" />
                            </button>
                            <button type="button" onClick={() => remove('lessons', lesson.id)} className="rounded p-1.5 text-navy-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove lesson">
                              <Trash2 className="h-4 w-4" />
                            </button>
                          </div>
                        </div>
                        {lesson.quizzes.length > 0 ? (
                          <div className="mt-2 flex flex-wrap gap-2">
                            {lesson.quizzes.map((quiz) => (
                              <QuizChip key={quiz.id} quiz={quiz} onEdit={() => openQuiz(chapter.id, 'chapter', quiz)} onRemove={() => remove('quizzes', quiz.id)} />
                            ))}
                          </div>
                        ) : null}
                      </div>
                    ))
                  )}
                </div>

                {chapter.quizzes.length > 0 ? (
                  <div className="border-t border-navy-100 bg-royal-50/30 px-4 py-3">
                    <p className="text-xs font-semibold uppercase tracking-wide text-royal-700">Chapter assessments</p>
                    <div className="mt-2 flex flex-wrap gap-2">
                      {chapter.quizzes.map((quiz) => (
                        <QuizChip key={quiz.id} quiz={quiz} onEdit={() => openQuiz(chapter.id, 'chapter', quiz)} onRemove={() => remove('quizzes', quiz.id)} />
                      ))}
                    </div>
                  </div>
                ) : null}

                {chapter.resources.length > 0 ? (
                  <div className="border-t border-navy-100 px-4 py-3">
                    <p className="text-xs font-semibold uppercase tracking-wide text-navy-500">Materials</p>
                    <div className="mt-2 flex flex-wrap gap-2">
                      {chapter.resources.map((resource) => (
                        <span key={resource.id} className="inline-flex items-center gap-2 rounded-full border border-navy-200 bg-white px-2.5 py-1 text-xs text-navy-600">
                          <FileText className="h-3 w-3" /> {resource.title}
                          <button type="button" onClick={() => removeResource(resource.id)} className="text-red-500 hover:underline">remove</button>
                        </span>
                      ))}
                    </div>
                  </div>
                ) : null}
              </Card>
            ))
          )}

          <Card className="p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <p className="font-serif text-lg font-semibold text-navy-950">Final assessment</p>
                <p className="text-sm text-navy-500">Course-level assessment after the last chapter. Required only when you choose it.</p>
              </div>
              <Button size="sm" variant="secondary" onClick={() => openQuiz(null, 'final')}>
                <Plus className="h-3.5 w-3.5" /> Add final assessment
              </Button>
            </div>
            <div className="mt-3 flex flex-wrap gap-2">
              {(builder.data.final_quizzes ?? []).length === 0 ? (
                <p className="text-sm text-navy-400">No final assessment yet.</p>
              ) : (
                builder.data.final_quizzes.map((quiz) => (
                  <QuizChip key={quiz.id} quiz={quiz} onEdit={() => openQuiz(null, 'final', quiz)} onRemove={() => remove('quizzes', quiz.id)} />
                ))
              )}
            </div>
            {builder.data.resources.length > 0 ? (
              <div className="mt-4 border-t border-navy-100 pt-3">
                <p className="text-xs font-semibold uppercase tracking-wide text-navy-500">Course-wide materials</p>
                <div className="mt-2 flex flex-wrap gap-2">
                  {builder.data.resources.map((resource) => (
                    <span key={resource.id} className="inline-flex items-center gap-2 rounded-full border border-navy-200 bg-white px-2.5 py-1 text-xs text-navy-600">
                      <FileText className="h-3 w-3" /> {resource.title}
                      <button type="button" onClick={() => removeResource(resource.id)} className="text-red-500 hover:underline">remove</button>
                    </span>
                  ))}
                </div>
              </div>
            ) : null}
          </Card>
        </div>
      ) : null}

      {tab === 'import' ? (
        <div className="space-y-4">
          <Card className="p-5">
            <h2 className="font-serif text-lg font-semibold text-navy-950">Upload a PDF or DOCX</h2>
            <p className="mt-1 text-sm text-navy-500">
              Extraction only proposes a structure. Nothing reaches students until you review the chapters and import them.
            </p>
            {importError ? <Alert tone="danger" className="mt-3">{importError}</Alert> : null}
            <form onSubmit={uploadDocument} className="mt-4 space-y-4">
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Document" required hint="PDF or DOCX, up to the configured upload limit.">
                  <input
                    type="file"
                    accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                    onChange={(event) => setImportFile(event.target.files?.[0] ?? null)}
                    className="block w-full text-sm text-navy-700 file:mr-3 file:rounded-lg file:border-0 file:bg-royal-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-royal-700"
                  />
                </Field>
                <Field label="How should this document be used?">
                  <Select value={importMode} onChange={(event) => setImportMode(event.target.value as 'whole' | 'chapter')}>
                    <option value="whole">Complete course — replace nothing, add every detected chapter</option>
                    <option value="chapter">Add chapter(s) — append to the existing course</option>
                  </Select>
                </Field>
              </div>
              <div className="flex justify-end">
                <Button type="submit" loading={importBusy}>
                  <Upload className="h-4 w-4" /> Extract structure
                </Button>
              </div>
            </form>
          </Card>

          {staged ? (
            <Card className="p-5">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <h2 className="font-serif text-lg font-semibold text-navy-950">Review detected structure</h2>
                  <p className="text-sm text-navy-500">
                    {staged.document.original_name} · {staged.structure.chapters.length} chapters · detected title{' '}
                    <span className="font-medium text-navy-700">{staged.structure.course_title ?? 'not identified'}</span>
                  </p>
                </div>
                <Badge tone={staged.importable ? 'success' : 'warning'}>{staged.importable ? 'ready to import' : 'needs attention'}</Badge>
              </div>

              {staged.warnings.length > 0 ? (
                <Alert tone="warning" className="mt-3" title="Extraction notes">
                  <ul className="list-disc pl-4">
                    {staged.warnings.map((warning, index) => (
                      <li key={index}>{warning}</li>
                    ))}
                  </ul>
                </Alert>
              ) : null}

              <div className="mt-4 space-y-3">
                {staged.structure.chapters.map((chapter, chapterIndex) => (
                  <Card key={chapterIndex} className="p-3">
                    <div className="flex flex-wrap items-start gap-1">
                      <Input
                        value={chapter.title}
                        onChange={(event) => updateStagedChapter(chapterIndex, { title: event.target.value })}
                        className="flex-1"
                        aria-label={`Chapter ${chapterIndex + 1} title`}
                      />
                      <button type="button" onClick={() => moveStagedChapter(chapterIndex, -1)} disabled={chapterIndex === 0} className="rounded p-1.5 text-navy-400 hover:bg-navy-50 disabled:opacity-30" aria-label="Move detected chapter up">
                        <ArrowUp className="h-4 w-4" />
                      </button>
                      <button type="button" onClick={() => moveStagedChapter(chapterIndex, 1)} disabled={chapterIndex === staged.structure.chapters.length - 1} className="rounded p-1.5 text-navy-400 hover:bg-navy-50 disabled:opacity-30" aria-label="Move detected chapter down">
                        <ArrowDown className="h-4 w-4" />
                      </button>
                      <button
                        type="button"
                        onClick={() =>
                          setStaged((current) =>
                            current
                              ? {
                                  ...current,
                                  structure: {
                                    ...current.structure,
                                    chapters: current.structure.chapters.filter((_, index) => index !== chapterIndex),
                                  },
                                }
                              : current,
                          )
                        }
                        className="rounded p-1.5 text-navy-400 hover:bg-red-50 hover:text-red-600"
                        aria-label="Remove detected chapter"
                      >
                        <Trash2 className="h-4 w-4" />
                      </button>
                    </div>
                    <div className="mt-2 space-y-2">
                      {chapter.lessons.length === 0 ? <p className="text-xs text-navy-400">No lesson sections detected in this chapter.</p> : null}
                      {chapter.lessons.map((lesson, lessonIndex) => (
                        <div key={lessonIndex} className="rounded-lg border border-navy-100 p-2">
                          <div className="flex items-start gap-1">
                            <Input
                              value={lesson.title}
                              onChange={(event) => updateStagedLesson(chapterIndex, lessonIndex, { title: event.target.value })}
                              placeholder="Lesson title"
                              className="flex-1"
                              aria-label={`Chapter ${chapterIndex + 1} lesson ${lessonIndex + 1} title`}
                            />
                            <button
                              type="button"
                              onClick={() => removeStagedLesson(chapterIndex, lessonIndex)}
                              className="rounded p-1.5 text-navy-400 hover:bg-red-50 hover:text-red-600"
                              aria-label={`Remove section ${lessonIndex + 1}`}
                            >
                              <Trash2 className="h-4 w-4" />
                            </button>
                          </div>
                          <Textarea
                            className="mt-2"
                            rows={3}
                            value={lesson.content}
                            onChange={(event) => updateStagedLesson(chapterIndex, lessonIndex, { content: event.target.value })}
                            aria-label={`Chapter ${chapterIndex + 1} lesson ${lessonIndex + 1} content`}
                          />
                          <div className="mt-1 flex flex-wrap items-center justify-end gap-3 text-xs">
                            <button
                              type="button"
                              onClick={() => splitStagedLesson(chapterIndex, lessonIndex)}
                              className="inline-flex items-center gap-1 font-medium text-royal-700 hover:underline"
                            >
                              <Scissors className="h-3.5 w-3.5" /> Split section
                            </button>
                            <button
                              type="button"
                              disabled={lessonIndex + 1 >= chapter.lessons.length}
                              onClick={() => mergeStagedLesson(chapterIndex, lessonIndex)}
                              className="inline-flex items-center gap-1 font-medium text-royal-700 hover:underline disabled:text-navy-300 disabled:no-underline"
                            >
                              <Combine className="h-3.5 w-3.5" /> Merge next
                            </button>
                          </div>
                        </div>
                      ))}
                      <Button type="button" size="sm" variant="ghost" onClick={() => addStagedLesson(chapterIndex)}>
                        <Plus className="h-3.5 w-3.5" /> Add section
                      </Button>
                    </div>
                  </Card>
                ))}
              </div>

              <div className="mt-4 flex flex-wrap justify-end gap-2 border-t border-navy-100 pt-3">
                <Button
                  variant="secondary"
                  onClick={() =>
                    setStaged((current) =>
                      current
                        ? {
                            ...current,
                            structure: {
                              ...current.structure,
                              chapters: [
                                ...current.structure.chapters,
                                { title: 'New chapter', content: '', lessons: [{ title: 'New lesson', content: '' }] },
                              ],
                            },
                          }
                        : current,
                    )
                  }
                >
                  <Plus className="h-4 w-4" /> Add chapter
                </Button>
                <Button variant="secondary" onClick={() => setStaged(null)}>Discard</Button>
                <Button variant="secondary" onClick={() => saveStaged(false)} loading={importBusy}>Save review</Button>
                <Button onClick={() => saveStaged(true)} loading={importBusy} disabled={!staged.importable}>
                  <CheckCircle2 className="h-4 w-4" /> Import into course
                </Button>
              </div>
            </Card>
          ) : null}
        </div>
      ) : null}

      {tab === 'documents' ? (
        <Card className="p-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 className="font-serif text-lg font-semibold text-navy-950">Source documents</h2>
              <p className="text-sm text-navy-500">Private originals stay with the course. Students cannot download them.</p>
            </div>
            <Button variant="secondary" onClick={() => setTab('import')}>
              <Upload className="h-4 w-4" /> Upload document
            </Button>
          </div>
          {documents.loading ? <LoadingBlock label="Loading documents…" /> : null}
          {documents.error ? <ErrorBlock message={documents.error} onRetry={documents.reload} /> : null}
          {documents.data && documents.data.length === 0 ? (
            <EmptyBlock title="No source documents yet" description="Upload a complete course or individual chapters to build the curriculum from your material." />
          ) : null}
          {documents.data && documents.data.length > 0 ? (
            <div className="mt-4 divide-y divide-navy-50">
              {documents.data.map((document) => (
                <div key={document.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                  <div className="min-w-0">
                    <p className="truncate text-sm font-medium text-navy-800">{document.original_name}</p>
                    <p className="mt-0.5 text-xs text-navy-400">
                      {document.format.toUpperCase()} · {sizeLabel(document.file_size)} · {document.detected_chapters} chapters ·{' '}
                      {formatDate(document.created_at)} · {document.import_mode === 'whole' ? 'complete course' : 'chapter upload'}
                    </p>
                    {document.error_message ? <p className="mt-1 text-xs text-red-600">{document.error_message}</p> : null}
                  </div>
                  <div className="flex flex-wrap items-center gap-2">
                    <Badge tone={document.status === 'confirmed' ? 'success' : document.status === 'failed' ? 'danger' : 'warning'}>
                      {document.status.replace(/_/g, ' ')}
                    </Badge>
                    {document.status !== 'confirmed' ? (
                      <Button size="sm" variant="secondary" onClick={() => openDocument(document.id)}>
                        <Pencil className="h-3.5 w-3.5" /> Review
                      </Button>
                    ) : null}
                    <a href={`/api/admin/documents/${document.id}/download`} className="rounded-lg border border-navy-200 px-2.5 py-1.5 text-xs font-medium text-navy-700 hover:border-royal-300 hover:text-royal-700">
                      <Download className="mr-1 inline h-3.5 w-3.5" /> Download
                    </a>
                    {document.status !== 'confirmed' ? (
                      <label className="cursor-pointer rounded-lg border border-navy-200 px-2.5 py-1.5 text-xs font-medium text-navy-700 hover:border-royal-300 hover:text-royal-700">
                        <RefreshCw className="mr-1 inline h-3.5 w-3.5" /> Replace
                        <input
                          type="file"
                          className="hidden"
                          accept=".pdf,.docx"
                          onChange={(event) => {
                            void replaceDocument(document.id, event.target.files?.[0] ?? null);
                            event.target.value = '';
                          }}
                        />
                      </label>
                    ) : null}
                    <button
                      type="button"
                      onClick={async () => {
                        if (!window.confirm('Remove this staged document? Imported chapters are not deleted.')) return;
                        try {
                          await api.del(`/admin/documents/${document.id}`);
                          documents.reload();
                          push('Document removed.');
                        } catch (err) {
                          push(err instanceof ApiError ? err.message : 'The document could not be removed.', 'error');
                        }
                      }}
                      className="rounded p-1.5 text-navy-400 hover:bg-red-50 hover:text-red-600"
                      aria-label="Remove document"
                    >
                      <Trash2 className="h-4 w-4" />
                    </button>
                  </div>
                </div>
              ))}
            </div>
          ) : null}
        </Card>
      ) : null}

      {tab === 'students' ? (
        <div className="space-y-4">
          {students.loading ? <LoadingBlock label="Loading student progress…" /> : null}
          {students.error ? <ErrorBlock message={students.error} onRetry={students.reload} /> : null}
          {students.data ? (
            <>
              <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Enrolled" value={students.data.summary.enrolled} hint={`${students.data.summary.active} active`} icon={<Users className="h-4 w-4" />} />
                <StatCard label="Completed" value={students.data.summary.completed} icon={<GraduationCap className="h-4 w-4" />} tone="gold" />
                <StatCard label="Average progress" value={`${students.data.summary.average_progress}%`} icon={<BarChart3 className="h-4 w-4" />} tone="cyan" />
                <StatCard label="Needs attention" value={students.data.summary.at_risk} hint="No activity for 14 days" icon={<ClipboardList className="h-4 w-4" />} tone="navy" />
              </div>
              <Card className="overflow-hidden">
                <div className="border-b border-navy-100 px-4 py-3">
                  <h2 className="font-serif text-lg font-semibold text-navy-950">Pending marking</h2>
                  <p className="text-sm text-navy-500">Short answers that could not be marked automatically.</p>
                </div>
                {pendingReviews.loading ? <LoadingBlock label="Loading submissions…" /> : null}
                {pendingReviews.error ? <ErrorBlock message={pendingReviews.error} onRetry={pendingReviews.reload} /> : null}
                {pendingReviews.data && pendingReviews.data.attempts.length === 0 ? (
                  <p className="px-4 py-6 text-sm text-navy-400">No submissions are waiting for review.</p>
                ) : null}
                {pendingReviews.data && pendingReviews.data.attempts.length > 0 ? (
                  <div className="divide-y divide-navy-50">
                    {pendingReviews.data.attempts.map((attempt) => (
                      <div key={attempt.id} className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div className="min-w-0">
                          <p className="text-sm font-medium text-navy-800">{attempt.student_name} · {attempt.quiz_title}</p>
                          <p className="text-xs text-navy-400">
                            {attempt.student_email} · attempt {attempt.attempt_number} · submitted {formatDate(attempt.submitted_at, true)}
                          </p>
                        </div>
                        <Button size="sm" onClick={() => openReview(attempt)}>Mark answers</Button>
                      </div>
                    ))}
                  </div>
                ) : null}
              </Card>
              <Card className="overflow-hidden">
                <div className="border-b border-navy-100 px-4 py-3">
                  <h2 className="font-serif text-lg font-semibold text-navy-950">Student progress</h2>
                  <p className="text-sm text-navy-500">Calculated from required lessons and passed required assessments.</p>
                </div>
                {students.data.students.length === 0 ? (
                  <p className="px-4 py-6 text-sm text-navy-400">No students enrolled yet.</p>
                ) : (
                  <div className="divide-y divide-navy-50">
                    {students.data.students.map((student) => (
                      <div key={student.student_id} className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div className="min-w-0">
                          <p className="text-sm font-medium text-navy-800">{student.name}</p>
                          <p className="text-xs text-navy-400">
                            {student.email} · {student.chapters.filter((chapter) => chapter.completed).length}/{student.chapters.length} chapters ·{' '}
                            {student.passed_required_quizzes}/{student.required_quizzes} required assessments
                          </p>
                        </div>
                        <div className="flex items-center gap-3">
                          {student.at_risk ? <Badge tone="warning">at risk</Badge> : null}
                          <div className="w-32">
                            <ProgressBar value={student.progress} />
                            <p className="mt-1 text-right text-xs text-navy-500">{student.progress}%</p>
                          </div>
                          <Button size="sm" variant="secondary" onClick={() => void openStudentDetail(student.student_id)}>View</Button>
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </Card>
            </>
          ) : null}
        </div>
      ) : null}

      <Modal open={chapterModal} onClose={() => setChapterModal(false)} title={chapterDraft.id ? 'Edit chapter' : 'Add chapter'} size="lg">
        <form onSubmit={saveChapter} className="space-y-4">
          {formError ? <Alert tone="danger">{formError}</Alert> : null}
          <Field label="Chapter title" required>
            <Input value={chapterDraft.title} onChange={(event) => setChapterDraft({ ...chapterDraft, title: event.target.value })} required />
          </Field>
          <Field label="Summary">
            <Textarea rows={2} value={chapterDraft.description} onChange={(event) => setChapterDraft({ ...chapterDraft, description: event.target.value })} />
          </Field>
          <Field label="Chapter introduction" hint="Shown above the chapter's lessons.">
            <Textarea rows={4} value={chapterDraft.content} onChange={(event) => setChapterDraft({ ...chapterDraft, content: event.target.value })} />
          </Field>
          <Field label="Learning objectives" hint="One objective per line.">
            <Textarea rows={3} value={chapterDraft.objectives} onChange={(event) => setChapterDraft({ ...chapterDraft, objectives: event.target.value })} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setChapterModal(false)}>Cancel</Button>
            <Button type="submit" loading={busy}>Save chapter</Button>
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
            <Textarea rows={8} value={lessonDraft.content} onChange={(event) => setLessonDraft({ ...lessonDraft, content: event.target.value })} />
          </Field>
          <label className="flex items-center gap-2 text-sm text-navy-700">
            <input type="checkbox" checked={lessonDraft.is_required} onChange={(event) => setLessonDraft({ ...lessonDraft, is_required: event.target.checked })} />
            Required for progress (optional lessons never block completion)
          </label>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setLessonModal(false)}>Cancel</Button>
            <Button type="submit" loading={busy}>Save lesson</Button>
          </div>
        </form>
      </Modal>

      <Modal
        open={quizModal}
        onClose={() => setQuizModal(false)}
        title={quizDraft.id ? 'Edit assessment' : quizDraft.kind === 'final' ? 'Add final assessment' : 'Add chapter assessment'}
        description="Marks are calculated by the server. Short answers that need judgement stay pending until reviewed."
        size="xl"
      >
        <form onSubmit={saveQuiz} className="space-y-4">
          {formError ? <Alert tone="danger">{formError}</Alert> : null}
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Title" required className="sm:col-span-2">
              <Input value={quizDraft.title} onChange={(event) => setQuizDraft({ ...quizDraft, title: event.target.value })} required />
            </Field>
            <Field label="Placement">
              {quizDraft.kind === 'final' ? (
                <Input value="Final assessment (course level)" readOnly />
              ) : (
                <Select value={quizDraft.chapterId ?? ''} onChange={(event) => setQuizDraft({ ...quizDraft, chapterId: Number(event.target.value) })}>
                  {chapters.map((chapter) => (
                    <option key={chapter.id} value={chapter.id}>{chapter.title}</option>
                  ))}
                </Select>
              )}
            </Field>
            <Field label="Completion requirement">
              <Select value={quizDraft.requirement} onChange={(event) => setQuizDraft({ ...quizDraft, requirement: event.target.value as QuizRequirement })}>
                {REQUIREMENTS.map((item) => (
                  <option key={item.value} value={item.value}>{item.label}</option>
                ))}
              </Select>
            </Field>
            <Field label="Passing score (%)">
              <Input type="number" min={1} max={100} value={quizDraft.passing_score} onChange={(event) => setQuizDraft({ ...quizDraft, passing_score: Number(event.target.value) })} />
            </Field>
            <Field label="Maximum attempts">
              <Input type="number" min={1} value={quizDraft.max_attempts} onChange={(event) => setQuizDraft({ ...quizDraft, max_attempts: Number(event.target.value) })} />
            </Field>
            <Field label="Time limit (minutes, 0 = none)">
              <Input type="number" min={0} value={quizDraft.time_limit} onChange={(event) => setQuizDraft({ ...quizDraft, time_limit: Number(event.target.value) })} />
            </Field>
            <Field label="Instructions">
              <Input value={quizDraft.instructions} onChange={(event) => setQuizDraft({ ...quizDraft, instructions: event.target.value })} />
            </Field>
            <Field label="Description" className="sm:col-span-2">
              <Textarea rows={2} value={quizDraft.description} onChange={(event) => setQuizDraft({ ...quizDraft, description: event.target.value })} />
            </Field>
          </div>

          <div className="flex flex-wrap gap-4 text-sm text-navy-700">
            <label className="flex items-center gap-2">
              <input type="checkbox" checked={quizDraft.is_published} onChange={(event) => setQuizDraft({ ...quizDraft, is_published: event.target.checked })} />
              Published to students
            </label>
            <label className="flex items-center gap-2">
              <input type="checkbox" checked={quizDraft.show_results} onChange={(event) => setQuizDraft({ ...quizDraft, show_results: event.target.checked })} />
              Show score immediately
            </label>
            <label className="flex items-center gap-2">
              <input type="checkbox" checked={quizDraft.randomize_questions} onChange={(event) => setQuizDraft({ ...quizDraft, randomize_questions: event.target.checked })} />
              Shuffle questions
            </label>
            <label className="flex items-center gap-2">
              <input type="checkbox" checked={quizDraft.randomize_answers} onChange={(event) => setQuizDraft({ ...quizDraft, randomize_answers: event.target.checked })} />
              Shuffle answers
            </label>
          </div>

          <div className="space-y-3">
            {quizDraft.questions.map((question, questionIndex) => (
              <Card key={questionIndex} className="p-3">
                <div className="flex items-start justify-between gap-2">
                  <p className="text-xs font-semibold uppercase tracking-wide text-navy-500">Question {questionIndex + 1}</p>
                  {quizDraft.questions.length > 1 ? (
                    <button
                      type="button"
                      onClick={() => setQuizDraft((current) => ({ ...current, questions: current.questions.filter((_, index) => index !== questionIndex) }))}
                      className="text-xs text-red-600 hover:underline"
                    >
                      Remove
                    </button>
                  ) : null}
                </div>
                <div className="mt-2 grid gap-2 sm:grid-cols-[1fr_170px_90px]">
                  <Input placeholder="Question text" value={question.question_text} onChange={(event) => updateQuestion(questionIndex, { question_text: event.target.value })} required />
                  <Select value={question.question_type} onChange={(event) => changeQuestionType(questionIndex, event.target.value as QuestionDraft['question_type'])}>
                    <option value="multiple_choice">Multiple choice</option>
                    <option value="true_false">True / false</option>
                    <option value="short_answer">Short answer</option>
                  </Select>
                  <Input type="number" min={1} value={question.points} onChange={(event) => updateQuestion(questionIndex, { points: Number(event.target.value) })} aria-label="Marks" />
                </div>

                {question.question_type === 'short_answer' ? (
                  <Input
                    className="mt-2"
                    placeholder="Accepted answers, separated by commas"
                    value={question.accepted}
                    onChange={(event) => updateQuestion(questionIndex, { accepted: event.target.value })}
                    required
                  />
                ) : (
                  <div className="mt-2 space-y-2">
                    {question.options.map((option, optionIndex) => (
                      <div key={optionIndex} className="flex items-center gap-2">
                        <input
                          type="radio"
                          name={`correct-${questionIndex}`}
                          checked={option.is_correct}
                          onChange={() =>
                            updateQuestion(questionIndex, {
                              options: question.options.map((item, index) => ({ ...item, is_correct: index === optionIndex })),
                            })
                          }
                          aria-label={`Option ${optionIndex + 1} is correct`}
                        />
                        <Input
                          placeholder={`Option ${optionIndex + 1}`}
                          value={option.answer_text}
                          onChange={(event) =>
                            updateQuestion(questionIndex, {
                              options: question.options.map((item, index) => (index === optionIndex ? { ...item, answer_text: event.target.value } : item)),
                            })
                          }
                          required
                          readOnly={question.question_type === 'true_false'}
                        />
                        {question.options.length > 2 ? (
                          <button
                            type="button"
                            onClick={() => updateQuestion(questionIndex, { options: question.options.filter((_, index) => index !== optionIndex) })}
                            className="text-xs text-red-600"
                            aria-label="Remove option"
                          >
                            ×
                          </button>
                        ) : null}
                      </div>
                    ))}
                    {question.question_type !== 'true_false' ? (
                      <button
                        type="button"
                        onClick={() => updateQuestion(questionIndex, { options: [...question.options, { answer_text: '', is_correct: false }] })}
                        className="text-xs font-medium text-royal-700 hover:underline"
                      >
                        + Add option
                      </button>
                    ) : null}
                  </div>
                )}
              </Card>
            ))}
            <Button type="button" variant="secondary" size="sm" onClick={() => setQuizDraft((current) => ({ ...current, questions: [...current.questions, blankQuestion()] }))}>
              <Plus className="h-3.5 w-3.5" /> Add question
            </Button>
          </div>

          <div className="flex justify-end gap-2 border-t border-navy-100 pt-3">
            <Button type="button" variant="secondary" onClick={() => setQuizModal(false)}>Cancel</Button>
            <Button type="submit" loading={busy}>Save assessment</Button>
          </div>
        </form>
      </Modal>

      <Modal open={resourceModal} onClose={() => setResourceModal(false)} title="Attach a learning resource" size="lg">
        <form onSubmit={saveResource} className="space-y-4">
          {formError ? <Alert tone="danger">{formError}</Alert> : null}
          <Field label="Title" required>
            <Input value={resourceDraft.title} onChange={(event) => setResourceDraft({ ...resourceDraft, title: event.target.value })} required />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Type">
              <Select value={resourceDraft.type} onChange={(event) => setResourceDraft({ ...resourceDraft, type: event.target.value as 'document' | 'video' | 'link' })}>
                <option value="document">Downloadable document</option>
                <option value="video">Video link</option>
                <option value="link">External link</option>
              </Select>
            </Field>
            <Field label="Chapter" hint="Leave empty for a course-wide resource.">
              <Select value={resourceDraft.chapterId ?? ''} onChange={(event) => setResourceDraft({ ...resourceDraft, chapterId: event.target.value ? Number(event.target.value) : null })}>
                <option value="">Whole course</option>
                {chapters.map((chapter) => (
                  <option key={chapter.id} value={chapter.id}>{chapter.title}</option>
                ))}
              </Select>
            </Field>
          </div>
          {resourceDraft.type === 'document' ? (
            <Field label="File" required>
              <input type="file" onChange={(event) => setResourceFile(event.target.files?.[0] ?? null)} className="block w-full text-sm text-navy-700" />
            </Field>
          ) : (
            <Field label="URL" required>
              <Input value={resourceDraft.url} onChange={(event) => setResourceDraft({ ...resourceDraft, url: event.target.value })} placeholder="https://" required />
            </Field>
          )}
          <Field label="Description">
            <Textarea rows={2} value={resourceDraft.description} onChange={(event) => setResourceDraft({ ...resourceDraft, description: event.target.value })} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setResourceModal(false)}>Cancel</Button>
            <Button type="submit" loading={busy}>Attach resource</Button>
          </div>
        </form>
      </Modal>

      <Modal
        open={reviewAttempt !== null}
        onClose={() => setReviewAttempt(null)}
        title="Mark submitted answers"
        description={reviewAttempt ? `${reviewAttempt.student_name} · ${reviewAttempt.quiz_title} · attempt ${reviewAttempt.attempt_number}` : undefined}
        size="lg"
      >
        {reviewAttempt ? (
          <form onSubmit={submitReview} className="space-y-4">
            {formError ? <Alert tone="danger">{formError}</Alert> : null}
            {reviewAttempt.questions.map((question) => (
              <div key={question.question_id} className="rounded-lg border border-navy-100 p-3">
                <div className="flex items-start justify-between gap-2">
                  <p className="text-sm font-medium text-navy-800">{question.question_text}</p>
                  <span className="shrink-0 text-xs text-navy-400">{question.points} {question.points === 1 ? 'mark' : 'marks'}</span>
                </div>
                <p className="mt-1 text-xs text-navy-500">
                  Student answer: <span className="font-medium text-navy-800">{question.answer || '—'}</span>
                </p>
                {question.type === 'short_answer' ? (
                  <div className="mt-2 grid gap-2 sm:grid-cols-2">
                    <div>
                      <p className="text-xs text-navy-500">Accepted answers</p>
                      <p className="text-sm text-navy-700">{question.accepted_answers.join(', ') || '—'}</p>
                    </div>
                    <Field label={`Marks awarded (max ${question.points})`}>
                      <Input
                        type="number"
                        min={0}
                        max={question.points}
                        step="0.5"
                        value={reviewScores[question.question_id] ?? 0}
                        onChange={(event) => setReviewScores({ ...reviewScores, [question.question_id]: Number(event.target.value) })}
                      />
                    </Field>
                  </div>
                ) : (
                  <p className="mt-1 text-xs text-emerald-700">
                    Marked automatically against “{question.correct_answer ?? 'the stored answer'}”.
                  </p>
                )}
                <Field label="Feedback for this question">
                  <Textarea
                    rows={2}
                    value={questionFeedback[question.question_id] ?? ''}
                    onChange={(event) =>
                      setQuestionFeedback({ ...questionFeedback, [question.question_id]: event.target.value })
                    }
                    placeholder="Optional note shown with this question's marks"
                  />
                </Field>
              </div>
            ))}
            <Field label="Feedback to the student">
              <Textarea rows={2} value={reviewFeedback} onChange={(event) => setReviewFeedback(event.target.value)} />
            </Field>
            <div className="flex justify-end gap-2">
              <Button type="button" variant="secondary" onClick={() => setReviewAttempt(null)}>Cancel</Button>
              <Button type="submit" loading={busy}>Save marks</Button>
            </div>
          </form>
        ) : null}
      </Modal>

      <Modal open={detail !== null || detailLoading} onClose={() => setDetail(null)} title="Student progress" size="lg">
        {detailLoading ? <LoadingBlock label="Loading student record…" /> : null}
        {detail ? (
          <div className="space-y-4">
            <div>
              <p className="font-medium text-navy-900">{detail.student.name}</p>
              <p className="text-xs text-navy-500">{detail.student.email} · last activity {detail.student.last_activity_at ? formatDate(detail.student.last_activity_at, true) : '—'}</p>
            </div>
            <div>
              <div className="flex items-center justify-between text-sm">
                <span className="text-navy-600">Overall progress</span>
                <span className="font-medium">{detail.progress.percentage}%</span>
              </div>
              <ProgressBar value={detail.progress.percentage} className="mt-1" />
              <p className="mt-1 text-xs text-navy-500">
                {detail.progress.completed_required_lessons}/{detail.progress.required_lessons} required lessons ·{' '}
                {detail.progress.passed_required_quizzes}/{detail.progress.required_quizzes} required assessments ·{' '}
                {detail.progress.completed_chapters}/{detail.progress.total_chapters} chapters
              </p>
            </div>
            <div className="space-y-1.5">
              {Object.values(detail.progress.chapters).map((chapter) => (
                <div key={chapter.chapter_id} className="flex items-center justify-between rounded-lg border border-navy-100 px-3 py-2 text-sm">
                  <span className="text-navy-700">{chapter.title}</span>
                  <Badge tone={chapter.completed ? 'success' : chapter.locked ? 'neutral' : 'warning'}>
                    {chapter.completed ? 'completed' : chapter.locked ? 'locked' : `${chapter.completed_lessons}/${chapter.required_lessons} lessons`}
                  </Badge>
                </div>
              ))}
            </div>
            <div>
              <p className="text-sm font-semibold text-navy-800">Assessment attempts</p>
              {detail.attempts.length === 0 ? <p className="mt-1 text-sm text-navy-400">No attempts yet.</p> : null}
              <div className="mt-2 space-y-1.5">
                {detail.attempts.map((attempt) => (
                  <div key={attempt.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-navy-100 px-3 py-2 text-sm">
                    <span className="text-navy-700">{attempt.quiz_title} · attempt {attempt.attempt_number}</span>
                    <span className="flex items-center gap-2 text-xs text-navy-500">
                      {attempt.percentage}% ({attempt.score}/{attempt.max_score})
                      <Badge tone={attempt.status === 'pending_review' ? 'warning' : attempt.passed ? 'success' : 'danger'}>
                        {attempt.status === 'pending_review' ? 'pending review' : attempt.passed ? 'passed' : 'not passed'}
                      </Badge>
                    </span>
                  </div>
                ))}
              </div>
            </div>
          </div>
        ) : null}
      </Modal>
    </div>
  );
}

function QuizChip({ quiz, onEdit, onRemove }: { quiz: BuilderQuiz; onEdit: () => void; onRemove: () => void }) {
  return (
    <span className="inline-flex flex-wrap items-center gap-2 rounded-full border border-navy-200 bg-white px-2.5 py-1 text-xs text-navy-600">
      <ClipboardList className="h-3 w-3" />
      {quiz.title} · {quiz.questions.length} questions · {requiredLabel(quiz)}
      {!quiz.is_published ? <span className="text-amber-600">draft</span> : null}
      <button type="button" onClick={onEdit} className="text-royal-700 hover:underline">edit</button>
      <button type="button" onClick={onRemove} className="text-red-500 hover:underline">delete</button>
    </span>
  );
}
