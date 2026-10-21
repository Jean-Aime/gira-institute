import { API_ROOT, BACKEND_ROOT } from './config'
const BASE = `${API_ROOT}/student`

export interface DashboardStats {
  total: number
  completed: number
  in_progress: number
  avg_progress: number
  streak: number
}

export interface Enrollment {
  course_id: number
  title: string
  image_url: string | null
  duration: string | null
  status: string
  progress_percentage: number
  enrollment_date: string
}

export interface DashboardData {
  stats: DashboardStats
  enrollments: Enrollment[]
}

export async function fetchDashboard(): Promise<DashboardData> {
  const res = await fetch(`${BASE}/dashboard.php`, { credentials: 'include' })
  if (!res.ok) throw new Error('Failed to load dashboard')
  return res.json()
}

export interface MyCoursesEnrollment {
  course_id: number
  title: string
  image_url: string | null
  duration: string | null
  course_level: string | null
  category_name: string | null
  status: string
  progress_percentage: number
  enrollment_date: string
  last_accessed: string | null
  total_chapters: number
  total_lessons: number
}

export interface MyCoursesData {
  enrollments: MyCoursesEnrollment[]
  counts: { total: number; active: number; completed: number }
}

export async function fetchMyCourses(filter = 'all', search = ''): Promise<MyCoursesData> {
  const q = new URLSearchParams({ filter })
  if (search) q.set('search', search)
  const res = await fetch(`${BASE}/my-courses.php?${q}`, { credentials: 'include' })
  if (!res.ok) throw new Error('Failed to load courses')
  return res.json()
}

/* ── Profile ─────────────────────────────────────────────── */
export interface ProfileUser {
  id: number
  full_name: string
  email: string
  phone: string | null
  address: string | null
  bio: string | null
  created_at: string
}

export interface ProfileStats {
  total_courses: number
  completed_courses: number
  active_courses: number
  avg_progress: number
  total_spent: number
  certificates: number
}

export interface ActivityItem {
  type: 'course' | 'order'
  item: string
  at: string
}

export interface ProfileData {
  user: ProfileUser
  stats: ProfileStats
  activity: ActivityItem[]
}

export async function fetchProfile(): Promise<ProfileData> {
  const res = await fetch(`${BASE}/profile.php`, { credentials: 'include' })
  if (!res.ok) throw new Error('Failed to load profile')
  return res.json()
}

export async function updateProfile(data: Partial<ProfileUser>): Promise<{ success: boolean; full_name?: string }> {
  const res = await fetch(`${BASE}/profile.php`, {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'update_profile', ...data }),
  })
  const json = await res.json()
  if (!res.ok) throw new Error(json.error ?? 'Update failed')
  return json
}

export async function changePassword(current_password: string, new_password: string, confirm_password: string): Promise<void> {
  const res = await fetch(`${BASE}/profile.php`, {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'change_password', current_password, new_password, confirm_password }),
  })
  const json = await res.json()
  if (!res.ok) throw new Error(json.error ?? 'Password change failed')
}

/* ── Certificates ───────────────────────────────────────── */
export interface Certificate {
  id: number
  course_id: number
  certificate_number: string
  course_title: string
  image_url: string | null
  duration: string | null
  course_level: string | null
  category_name: string | null
  completion_date: string
  total_lessons: number
}

export interface CertificatesData {
  certificates: Certificate[]
  stats: { total: number; this_year: number; this_month: number }
}

export async function fetchCertificates(): Promise<CertificatesData> {
  const res = await fetch(`${BASE}/certificates.php`, { credentials: 'include' })
  if (!res.ok) throw new Error('Failed to load certificates')
  return res.json()
}

/* ── Course Player ──────────────────────────────────────── */
export interface PlayerQuizAnswer { id: number; question_id: number; answer_text: string }
export interface PlayerQuizQuestion {
  id: number; question_text: string; question_type: string; points: number
  answers: PlayerQuizAnswer[]
}
export interface PlayerQuiz {
  id: number; title: string; description: string | null
  max_attempts: number; passing_score: number; time_limit: number
  questions: PlayerQuizQuestion[]
  attempt_count: number; passed: boolean; attempts_left: number
}

export interface PlayerLesson {
  id: number
  title: string
  content: string | null
  video_url: string | null
  duration: number | null
  is_completed: boolean
  quiz: PlayerQuiz | null
}

export interface PlayerChapter {
  id: number
  title: string
  description: string | null
  display_order: number
  lessons: PlayerLesson[]
  lesson_count: number
  completed_count: number
}

export interface PlayerCourse {
  title: string
  description: string | null
  image_url: string | null
  duration: string | null
  progress_percentage: number
  status: string
  current_lesson_id: number | null
}

export interface CoursePlayerData {
  course: PlayerCourse
  course_id: number
  chapters: PlayerChapter[]
}

export async function fetchCoursePlayer(courseId: number): Promise<CoursePlayerData> {
  const res = await fetch(`${BASE}/course-player.php?course_id=${courseId}`, { credentials: 'include' })
  if (!res.ok) throw new Error('Not enrolled or course not found')
  return res.json()
}

export async function markLessonComplete(
  courseId: number, lessonId: number
): Promise<{ progress: number; status: string }> {
  const res = await fetch(`${BASE}/course-player.php`, {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ course_id: courseId, lesson_id: lessonId }),
  })
  if (!res.ok) throw new Error('Failed to mark complete')
  return res.json()
}

/* ── Quizzes ───────────────────────────────────────────── */
export interface QuizSubmitResult {
  score: number; total: number; percentage: number; passed: boolean
  passing_score: number; attempt: number; attempts_left: number
  correct: Record<string, boolean>
  correct_answers: Record<string, number>
}

export async function submitQuiz(
  quizId: number,
  answers: Record<number, number>,
  timeTaken = 0,
): Promise<QuizSubmitResult> {
  const res = await fetch(`${BASE}/quiz.php`, {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ quiz_id: quizId, answers, time_taken: timeTaken }),
  })
  const json = await res.json()
  if (!res.ok) throw new Error(json.error ?? 'Failed to submit quiz')
  return json
}

/* ── Orders ────────────────────────────────────────────── */
export interface ProductOrderItem {
  product_id: number
  name: string | null
  image_url: string | null
  quantity: number
  unit_price: string
  total_price: string
}

export interface StudentOrder {
  kind: 'course' | 'product'
  id: number
  order_number: string
  amount: string
  payment_status: string
  payment_method: string | null
  created_at: string
  order_date: string
  /** Course title, or null for store purchases. */
  title: string | null
  course_id: number | null
  image_url: string | null
  enrollment_status: string | null
  progress_percentage: number
  /** Product orders only: fulfilment stage. */
  fulfilment_status: string | null
  shipping_address: string | null
  items?: ProductOrderItem[]
}

export interface StudentOrdersData {
  orders: StudentOrder[]
  total: number
  page: number
  pages: number
  summary: {
    total: number
    paid: number
    pending: number
    total_spent: string
    course_total: string
    product_total: string
  }
}

export async function fetchStudentOrders(status = '', page = 1): Promise<StudentOrdersData> {
  const q = new URLSearchParams({ page: String(page) })
  if (status) q.set('status', status)
  const res = await fetch(`${BASE}/orders.php?${q}`, { credentials: 'include' })
  if (!res.ok) throw new Error('Failed to load orders')
  return res.json()
}

/* ── Notifications ─────────────────────────────────────── */
export interface Notification {
  id: number
  type: 'order_approved' | 'enrollment_active' | 'course_completed' | 'welcome' | string
  title: string
  body: string
  link: string
  is_read: boolean
  created_at: string
}

export interface NotificationsData {
  notifications: Notification[]
  unread: number
}

export async function fetchNotifications(): Promise<NotificationsData> {
  const res = await fetch(`${BASE}/notifications.php`, { credentials: 'include' })
  if (!res.ok) throw new Error('Failed')
  return res.json()
}

export async function markNotificationsRead(ids: number[] | 'all'): Promise<void> {
  await fetch(`${BASE}/notifications.php`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ ids }),
  })
}

/* ── My Services ────────────────────────────────────────── */
export interface ServiceRequest {
  id: number
  title: string
  description: string | null
  requirements: string | null
  urgency: string
  status: 'pending' | 'assigned' | 'in_progress' | 'completed' | 'cancelled'
  created_at: string
  updated_at: string | null
  deadline: string | null
  payment_status: string
  base_price: number
  service_name: string | null
  category_name: string | null
  admin_notes: string | null
}

export interface MyServicesStats {
  total: number
  pending: number
  assigned: number
  in_progress: number
  completed: number
  cancelled: number
}

export interface MyServicesData {
  requests: ServiceRequest[]
  stats: MyServicesStats
}

export async function fetchMyServices(status = ''): Promise<MyServicesData> {
  const q = status ? `?status=${encodeURIComponent(status)}` : ''
  const res = await fetch(`${BASE}/my-services.php${q}`, { credentials: 'include' })
  if (!res.ok) throw new Error('Failed to load services')
  return res.json()
}

export async function cancelServiceRequest(id: number): Promise<void> {
  const res = await fetch(`${BASE}/my-services.php`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id }),
  })
  if (!res.ok) throw new Error('Failed to cancel request')
}

/* ── Service payment ────────────────────────────────────── */
export interface ServicePaymentInfo {
  id: number
  title: string
  status: string
  payment_status: string
  base_price: number
  service_name: string | null
  category_name: string | null
  created_at: string
}

export async function fetchServicePayment(id: number): Promise<ServicePaymentInfo> {
  const res = await fetch(`${BASE}/service-pay.php?id=${id}`, { credentials: 'include' })
  const json = await res.json()
  if (!res.ok) throw new Error(json.error ?? 'Failed to load service request')
  return json.request
}

export async function payServiceRequest(
  id: number,
  payment_method: 'mobile_money' | 'bank_transfer',
): Promise<{ success: boolean; reference: string; amount: number }> {
  const res = await fetch(`${BASE}/service-pay.php`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, payment_method }),
  })
  const json = await res.json()
  if (!res.ok) throw new Error(json.error ?? 'Payment failed')
  return json
}

/* ── Order cancel (legacy JSON endpoint) ────────────────── */
export async function cancelOrder(orderId: number): Promise<void> {
  const res = await fetch(`${BACKEND_ROOT}/student/cancel-order.php`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ order_id: orderId }),
  })
  const json = await res.json()
  if (!json.success) throw new Error(json.message ?? 'Failed to cancel order')
}
