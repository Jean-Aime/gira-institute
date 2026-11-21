export type Role = 'student' | 'manager' | 'admin';

export interface User {
  id: number;
  username: string;
  email: string;
  full_name: string;
  first_name: string | null;
  last_name: string | null;
  phone: string | null;
  bio: string | null;
  role: Role;
  user_type: string;
  permissions: string[];
  is_active: boolean;
  created_at: string;
}

export interface SettingMap {
  [key: string]: string;
}

export interface Banner {
  id: number;
  title: string;
  subtitle: string | null;
  image_path: string | null;
  link_url: string | null;
}

export interface TeamMember {
  id: number;
  name: string;
  position: string;
  bio: string | null;
  image_url: string | null;
  linkedin_url: string | null;
  email: string | null;
}

export interface FocusArea {
  id: number;
  slug?: string;
  name: string;
  description: string | null;
  service_count: number;
}

export interface HeroVideo {
  id: number;
  title: string;
  youtube_url: string;
  description: string | null;
}

export interface SiteBootstrap {
  settings: SettingMap;
  banners: Banner[];
  videos: HeroVideo[];
  team: TeamMember[];
  focus_areas: FocusArea[];
  featured_courses: Course[];
  latest_publications: Publication[];
  stats: Record<string, number | string>;
  payment_methods: PaymentMethod[];
}

export interface PaymentMethod {
  name: string;
  label: string;
  description: string | null;
  networks: string | null;
  is_online: number | boolean;
}

export interface Category {
  id: number;
  slug?: string;
  url?: string;
  name: string;
  description?: string | null;
  course_count?: number;
  service_count?: number;
}

export interface Course {
  id: number;
  title: string;
  summary: string;
  description: string;
  level: string;
  delivery_mode: string;
  price: number;
  currency: string;
  image_url: string | null;
  duration: string | null;
  learning_objectives: string[];
  prerequisites: string | null;
  target_audience: string | null;
  is_featured: boolean;
  max_students: number | null;
  slug?: string | null;
  url?: string;
  category: Category;
  enrollment_count?: number;
  curriculum?: CurriculumChapter[];
  meta?: Pagination;
}

export interface CurriculumLesson {
  id: number;
  title: string;
  duration: number | null;
  content?: string;
  video_url?: string | null;
  completed?: boolean;
  is_required?: boolean;
  is_published?: boolean;
}

export interface CurriculumChapter {
  id: number;
  number: number | null;
  title: string;
  summary: string;
  content?: string;
  objectives?: string[];
  completed?: boolean;
  locked?: boolean;
  lessons: CurriculumLesson[];
  subheaders: { id: number; number: number | null; title: string; completed?: boolean; content?: string }[];
  quizzes?: QuizSummary[];
  resources?: LearningResource[];
}

export interface QuizSummary {
  id: number;
  title: string;
  passing_score: number;
  max_attempts: number;
}

export interface Quiz {
  id: number;
  title: string;
  description: string | null;
  passing_score: number;
  max_attempts: number;
  time_limit: number;
  questions: {
    id: number;
    question: string;
    type: string;
    points: number;
    options: { id: number; text: string }[];
  }[];
}

export interface Service {
  id: number;
  slug?: string;
  url?: string;
  name: string;
  title: string;
  summary: string;
  description?: string;
  requirements?: string | null;
  base_price: number | null;
  price_min: number | null;
  price_max: number | null;
  currency: string;
  duration: string | null;
  delivery_method: string | null;
  features: string[];
  pricing_unit?: string | null;
  pricing_notes?: string | null;
  category: Category;
}

export interface Product {
  id: number;
  name: string;
  description: string;
  price: number;
  currency: string;
  image_url: string | null;
  category: string;
  stock_quantity: number;
  in_stock: boolean;
}

export interface Publication {
  id: number;
  title: string;
  kind: string;
  excerpt: string;
  image_url: string | null;
  author: string | null;
  published_at: string;
  views_count: number;
  content?: string;
  related?: Publication[];
}

export interface Pagination {
  page: number;
  per_page: number;
  total: number;
  pages: number;
}

export interface Paginated<T> {
  items: T[];
  meta: Pagination;
}

export interface Enrollment {
  enrollment_id: number;
  course_id: number;
  course_slug: string | null;
  title: string;
  summary: string;
  image_url: string | null;
  duration: string | null;
  level: string;
  delivery_mode: string;
  price: number;
  status: string;
  payment_status: string;
  access_granted: boolean;
  progress: number;
  chapter_count: number;
  enrolled_at: string;
  last_accessed: string | null;
  completed_at: string | null;
}

export interface Order {
  id: number;
  type: string;
  reference: string;
  amount: number;
  currency: string;
  payment_status: string;
  order_status: string;
  payment_method: string | null;
  course_id: number | null;
  course_slug: string | null;
  course_title: string | null;
  service_id: number | null;
  service_name: string | null;
  service_slug: string | null;
  created_at: string;
  paid_at: string | null;
  invoice_url: string;
  customer_name?: string | null;
  customer_email?: string | null;
  payment_reference?: string | null;
  payment_date?: string | null;
  payment_declared_at?: string | null;
  payer_name?: string | null;
  payer_phone?: string | null;
  payment_note?: string | null;
  reject_reason?: string | null;
  payment_stage?: string;
  payment_instructions?: string;
}

export interface ProductOrder {
  id: number;
  reference: string;
  total: number;
  currency: string;
  status: string;
  payment_status: string;
  payment_method: string;
  shipping_address: string;
  created_at: string;
  invoice_url: string;
  items?: { id: number; product_id: number; quantity: number; unit_price: number; total_price: number; name: string }[];
}

export interface ServiceRequest {
  id: number;
  reference: string;
  title: string;
  description: string;
  requirements: string | null;
  urgency: string;
  budget_range: string | null;
  deadline: string | null;
  status: string;
  payment_status: string;
  service_id: number | null;
  service_name: string | null;
  service_slug: string | null;
  category_name: string | null;
  base_price: number | null;
  currency: string;
  created_at: string;
  updated_at: string;
  completed_at: string | null;
  client?: string | null;
  client_email?: string | null;
  assignee?: string | null;
  assigned_to?: number | null;
  admin_notes?: string | null;
  timeline?: { action: string; description: string; created_at: string }[];
  payments?: { id: number; amount: number; payment_method: string; payment_reference: string | null; payment_date: string; status: string }[];
  deliverables?: { id: number; title: string; description: string | null; file_type: string | null; created_at: string; file_id: number | null; original_name: string | null }[];
  documents?: { id: number; document_name: string; created_at: string; file_id: number | null }[];
}

export interface Notification {
  id: number;
  title: string;
  message: string;
  type: string;
  link: string;
  is_read: boolean;
  created_at: string;
}

export interface Resource {
  id: number;
  title: string;
  description: string | null;
  type: 'document' | 'video' | 'link';
  file_id: number | null;
  file_name: string | null;
  video_url: string | null;
  external_link: string | null;
  is_read: boolean;
  created_at: string;
  student_name?: string | null;
  student_email?: string | null;
}

export interface ZoomClass {
  id: number;
  title: string;
  description: string | null;
  zoom_link: string;
  scheduled_datetime: string;
  duration_minutes: number | null;
  course_id: number;
  course_title: string;
  rsvp_status: string;
  is_upcoming: boolean;
  invited?: number;
}

export interface Certificate {
  id: number;
  certificate_number: string;
  course_title: string;
  issue_date: string;
  completion_date: string;
  certificate_url: string;
}

export interface ChatThread {
  user_id: number;
  name: string;
  role: Role;
  last_message: string | null;
  last_message_at: string | null;
  unread: number;
}

export interface ChatMessage {
  id: number;
  sender_id: number;
  receiver_id: number;
  message: string;
  is_read: boolean;
  created_at: string;
  mine: boolean;
}

export interface DashboardStats {
  students?: number;
  students_active?: number;
  courses?: number;
  courses_active?: number;
  enrollments?: number;
  enrollments_pending?: number;
  orders?: number;
  payments_pending?: number;
  payments_awaiting_confirmation?: number;
  product_orders?: number;
  service_requests?: number;
  service_requests_open?: number;
  unread_messages?: number;
  open_tickets?: number;
  products_active?: number;
  low_stock?: number;
  revenue: number;
  revenue_30d?: number;
  enrolled_courses?: number;
  active_courses?: number;
  completed_courses?: number;
  unread_notifications?: number;
  unread_resources?: number;
  certificates?: number;
  total_invested?: number;
  pending_service_requests?: number;
}

export type QuizRequirement = 'optional' | 'chapter' | 'gate' | 'course';

export interface LearningQuizQuestion {
  id: number;
  question: string;
  type: 'multiple_choice' | 'true_false' | 'short_answer' | string;
  points: number;
  options: { id: number; text: string }[];
}

export interface LearningQuiz {
  id: number;
  title: string;
  description: string | null;
  instructions: string | null;
  passing_score: number;
  max_attempts: number;
  time_limit: number;
  requirement: QuizRequirement;
  kind: 'chapter' | 'final';
  show_results: boolean;
  questions: LearningQuizQuestion[];
}

export interface QuizProgress {
  id: number;
  title: string;
  kind: string;
  requirement: QuizRequirement;
  passing_score: number;
  max_attempts: number;
  time_limit: number;
  question_count: number;
  is_required: boolean;
  passed: boolean;
  attempts: number;
  best_percentage: number;
  pending_review: number;
  last_attempt_at: string | null;
}

export interface ChapterProgress {
  chapter_id: number;
  title: string;
  completed: boolean;
  locked: boolean;
  required_lessons: number;
  completed_lessons: number;
  quizzes: QuizProgress[];
  has_gate: boolean;
}

export interface CourseProgress {
  percentage: number;
  status: string;
  completed_at: string | null;
  certificate: string | null;
  total_lessons: number;
  required_lessons: number;
  completed_lessons: number;
  completed_required_lessons: number;
  total_chapters: number;
  completed_chapters: number;
  required_quizzes: number;
  passed_required_quizzes: number;
  remaining_activities: number;
  has_requirements: boolean;
  resume: {
    lesson_id: number | null;
    chapter_id: number | null;
    title: string | null;
    type: string | null;
    quiz_id?: number;
    completed?: boolean;
  };
  chapters: Record<string, ChapterProgress>;
  final_quizzes: QuizProgress[];
}

export interface LearningResource {
  id: number;
  chapter_id: number | null;
  lesson_id: number | null;
  title: string;
  description: string | null;
  resource_type: 'document' | 'video' | 'link';
  file_id: number | null;
  file_name: string | null;
  external_url: string | null;
  is_downloadable: number | boolean;
}
