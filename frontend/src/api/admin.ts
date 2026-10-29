import { API_ROOT } from './config'
const BASE = `${API_ROOT}/admin`
const opts = { credentials: 'include' as const }

export interface AdminStats {
  courses: number
  students: number
  active_enrollments: number
  pending_orders: number
  revenue: number
}

export interface RecentEnrollment {
  full_name: string
  course_title: string
  enrollment_date: string
  status: string
}

export interface TopCourse {
  title: string
  price: string
  enrollments: number
  revenue: number
}

export interface AdminDashboardData {
  stats: AdminStats
  recent: RecentEnrollment[]
  top: TopCourse[]
  role: string
}

export interface AdminOrder {
  id: number
  amount: string
  payment_status: string
  payment_method: string | null
  order_date: string
  full_name: string
  email: string
  course_title: string
}

export interface AdminOrderSummary {
  total: string
  paid: string
  pending: string
  unpaid: string
  revenue: string
}

export interface AdminOrdersData {
  orders: AdminOrder[]
  total: number
  page: number
  pages: number
  summary?: AdminOrderSummary
}

export async function fetchAdminDashboard(): Promise<AdminDashboardData> {
  const r = await fetch(`${BASE}/dashboard.php`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}

export async function fetchAdminOrders(params: {
  search?: string; status?: string; page?: number
}): Promise<AdminOrdersData> {
  const q = new URLSearchParams()
  if (params.search) q.set('search', params.search)
  if (params.status) q.set('status', params.status)
  if (params.page)   q.set('page', String(params.page))
  const r = await fetch(`${BASE}/orders.php?${q}`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}

export async function updateOrderStatus(order_id: number, status: string): Promise<void> {
  const r = await fetch(`${BASE}/orders.php`, {
    ...opts,
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ order_id, status }),
  })
  if (!r.ok) throw new Error('Failed to update order')
}

/* ── Product orders (store fulfilment) ─────────────────── */
export interface ProductOrderItem {
  product_id: number
  name: string | null
  image_url: string | null
  quantity: number
  unit_price: string
  total_price: string
}

export type ProductOrderStatus =
  | 'pending' | 'paid' | 'processing' | 'shipped' | 'delivered' | 'cancelled'

export type ProductPaymentStatus = 'pending' | 'paid' | 'failed' | 'refunded'

export interface AdminProductOrder {
  id: number
  user_id: number
  order_number: string
  total_amount: string
  status: ProductOrderStatus
  payment_status: ProductPaymentStatus
  payment_method: string | null
  shipping_address: string | null
  notes: string | null
  created_at: string
  updated_at: string | null
  full_name: string | null
  email: string | null
  phone: string | null
  items: ProductOrderItem[]
}

export interface AdminProductOrderSummary {
  total: string
  pending: string
  processing: string
  shipped: string
  delivered: string
  cancelled: string
  paid: string
  revenue: string
}

export interface AdminProductOrdersData {
  orders: AdminProductOrder[]
  total: number
  page: number
  pages: number
  summary?: AdminProductOrderSummary
}

export async function fetchAdminProductOrders(params: {
  search?: string; status?: string; payment_status?: string; page?: number
}): Promise<AdminProductOrdersData> {
  const q = new URLSearchParams()
  if (params.search)         q.set('search', params.search)
  if (params.status)         q.set('status', params.status)
  if (params.payment_status) q.set('payment_status', params.payment_status)
  if (params.page)           q.set('page', String(params.page))
  const r = await fetch(`${BASE}/product-orders.php?${q}`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}

export async function updateAdminProductOrder(
  order_id: number,
  patch: {
    status?: ProductOrderStatus
    payment_status?: ProductPaymentStatus
    shipping_address?: string
    notes?: string
  },
): Promise<{ ok: boolean; order: AdminProductOrder }> {
  const r = await fetch(`${BASE}/product-orders.php`, {
    ...opts,
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ order_id, ...patch }),
  })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed to update product order')
  return json
}

/* ── Course Builder ──────────────────────────────────────── */
export interface AdminCourse {
  id: number
  title: string
  price: string
  duration: string
  course_level: string
  delivery_mode: string
  is_active: number
  created_at: string
  category_name: string | null
  enrollments: number
}

export interface AdminLesson {
  id: number
  chapter_id: number
  title: string
  content: string | null
  video_url: string | null
  duration: number | null
}

export interface AdminChapter {
  id: number
  course_id: number
  title: string
  description: string | null
  display_order: number
  lessons: AdminLesson[]
}

export interface AdminCourseDetail {
  id: number
  title: string
  description: string | null
  detailed_description: string | null
  category_id: number | null
  price: string
  duration: string
  course_level: string
  delivery_mode: string
  prerequisites: string | null
  target_audience: string | null
  learning_objectives: string | null
  is_active: number
  image_url: string | null
}

export interface CourseContentData {
  course: AdminCourseDetail
  chapters: AdminChapter[]
  categories: { id: number; name: string }[]
}

/* ── PDF import ──────────────────────────────────────────── */

/** A chapter as detected in the PDF, before the admin approves it. */
export interface ImportedLesson {
  title: string
  content: string
}

export interface ImportedChapter {
  title: string
  description?: string
  lessons: ImportedLesson[]
}

export interface PdfImportStats {
  pages: number
  lines: number
  words: number
  heading_family?: string
  chapter_count?: number
  lesson_count?: number
}

export interface PdfImportPreview {
  success: true
  chapters: ImportedChapter[]
  warnings: string[]
  stats: PdfImportStats
}

export interface PdfImportCommit {
  success: true
  chapters_created: number
  lessons_created: number
}

export async function fetchAdminCourses(search = ''): Promise<{ courses: AdminCourse[] }> {
  const q = search ? `?search=${encodeURIComponent(search)}` : ''
  const r = await fetch(`${BASE}/courses.php${q}`, opts)
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

export async function createCourse(data: Partial<AdminCourseDetail>): Promise<{ id: number }> {
  const r = await fetch(`${BASE}/courses.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  if (!r.ok) throw new Error('Failed to create course')
  return r.json()
}

export async function updateCourse(
  data: Partial<AdminCourseDetail> & { id: number },
  imageFile?: File | null,
): Promise<{ image_url?: string | null }> {
  let body: BodyInit
  let headers: HeadersInit | undefined
  if (imageFile) {
    const fd = new FormData()
    Object.entries(data).forEach(([k, v]) => v != null && fd.append(k, String(v)))
    fd.append('course_image', imageFile)
    body = fd
  } else {
    body = JSON.stringify(data)
    headers = { 'Content-Type': 'application/json' }
  }
  const r = await fetch(`${BASE}/courses.php`, { ...opts, method: 'PUT', headers, body })
  if (!r.ok) throw new Error('Failed to update course')
  return r.json()
}

export async function toggleCourse(id: number): Promise<void> {
  const r = await fetch(`${BASE}/courses.php?id=${id}`, { ...opts, method: 'DELETE' })
  if (!r.ok) throw new Error('Failed')
}

export async function fetchCourseContent(courseId: number): Promise<CourseContentData> {
  const r = await fetch(`${BASE}/course-content.php?course_id=${courseId}`, opts)
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

export async function createChapter(course_id: number, title: string): Promise<{ id: number }> {
  const r = await fetch(`${BASE}/course-content.php?type=chapter`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ course_id, title }),
  })
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

export async function updateChapter(data: { id: number; title: string; description?: string; display_order?: number }): Promise<void> {
  const r = await fetch(`${BASE}/course-content.php?type=chapter`, {
    ...opts, method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  if (!r.ok) throw new Error('Failed')
}

export async function deleteChapter(id: number): Promise<void> {
  const r = await fetch(`${BASE}/course-content.php?type=chapter&id=${id}`, { ...opts, method: 'DELETE' })
  if (!r.ok) throw new Error('Failed')
}

export async function createLesson(chapter_id: number, title: string): Promise<{ id: number }> {
  const r = await fetch(`${BASE}/course-content.php?type=lesson`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ chapter_id, title }),
  })
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

export async function updateLesson(data: Partial<AdminLesson> & { id: number }): Promise<void> {
  const r = await fetch(`${BASE}/course-content.php?type=lesson`, {
    ...opts, method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  if (!r.ok) throw new Error('Failed')
}

export async function deleteLesson(id: number): Promise<void> {
  const r = await fetch(`${BASE}/course-content.php?type=lesson&id=${id}`, { ...opts, method: 'DELETE' })
  if (!r.ok) throw new Error('Failed')
}

/* ── Students ────────────────────────────────────────────── */
export interface AdminStudent {
  id: number
  full_name: string
  email: string
  phone: string | null
  is_approved: number
  created_at: string
  enrollment_count: number
  order_count: number
  total_spent: string
}

export interface StudentEnrollment {
  id: number
  course_title: string
  status: string
  progress_percentage: number
  enrollment_date: string
  certificate_issued: number
}

export interface AdminStudentsData {
  students: AdminStudent[]
  total: number
  page: number
  pages: number
}

export async function fetchAdminStudents(params: {
  search?: string; status?: string; page?: number
}): Promise<AdminStudentsData> {
  const q = new URLSearchParams()
  if (params.search) q.set('search', params.search)
  if (params.status !== undefined) q.set('status', params.status)
  if (params.page)   q.set('page', String(params.page))
  const r = await fetch(`${BASE}/students.php?${q}`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}

export async function fetchStudentEnrollments(userId: number): Promise<{ enrollments: StudentEnrollment[] }> {
  const r = await fetch(`${BASE}/students.php?id=${userId}`, opts)
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

export async function toggleStudentApproval(user_id: number): Promise<{ is_approved: number }> {
  const r = await fetch(`${BASE}/students.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ user_id }),
  })
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

/* ── Categories ────────────────────────────────────────── */
export interface AdminCategory {
  id: number
  name: string
  description: string | null
  display_order: number
  is_active: number
  course_count: number
}

export async function fetchAdminCategories(): Promise<{ categories: AdminCategory[] }> {
  const r = await fetch(`${BASE}/categories.php`, opts)
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

export async function createCategory(data: { name: string; description?: string; display_order?: number }): Promise<{ id: number }> {
  const r = await fetch(`${BASE}/categories.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

export async function updateCategory(data: { id: number; name: string; description?: string; display_order?: number }): Promise<void> {
  const r = await fetch(`${BASE}/categories.php`, {
    ...opts, method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  if (!r.ok) throw new Error('Failed')
}

export async function toggleCategory(id: number): Promise<{ is_active: number }> {
  const r = await fetch(`${BASE}/categories.php?id=${id}`, { ...opts, method: 'DELETE' })
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

/* ── Analytics ───────────────────────────────────────── */
export interface AnalyticsStats {
  total_students: number
  total_courses: number
  total_enrollments: number
  completions: number
  total_revenue: number
  pending_orders: number
}

export interface RevenueSeries {
  day: string
  revenue: number
  orders: number
}

export interface UserSeries {
  day: string
  new_users: number
}

export interface AnalyticsCourse {
  title: string
  price: string
  enrollments: number
  completions: number
  revenue: string
}

export interface AnalyticsData {
  stats: AnalyticsStats
  revenue_series: RevenueSeries[]
  user_series: UserSeries[]
  courses: AnalyticsCourse[]
}

export async function fetchAnalytics(): Promise<AnalyticsData> {
  const r = await fetch(`${BASE}/analytics.php`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}

/* ── Settings ────────────────────────────────────────── */
export interface AdminProfile {
  id: number
  full_name: string
  email: string
  created_at: string
}

export interface SettingsData {
  profile: AdminProfile
  stats: {
    total_students: number
    total_courses: number
    total_enrollments: number
    total_revenue: number
  }
  server: {
    php_version: string
    server_time: string
  }
}

export async function fetchAdminSettings(): Promise<SettingsData> {
  const r = await fetch(`${BASE}/settings.php`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}

export async function updateAdminProfile(data: { full_name: string; email: string }): Promise<{ full_name: string; email: string }> {
  const r = await fetch(`${BASE}/settings.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'profile', ...data }),
  })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed')
  return json
}

export async function changeAdminPassword(current_password: string, new_password: string): Promise<void> {
  const r = await fetch(`${BASE}/settings.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'password', current_password, new_password }),
  })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed')
}

/* ── Products ────────────────────────────────────────────── */
export interface AdminProduct {
  id: number
  name: string
  description: string | null
  price: number
  image_url: string | null
  category: string | null
  stock_quantity: number
  is_active: number
  created_at: string
}

export interface AdminProductSummary {
  total: string
  active: string
  inactive: string
  total_stock: string
  inventory_value: string
}

export interface AdminProductsData {
  products: AdminProduct[]
  total: number
  pages: number
  page: number
  categories: string[]
  summary: AdminProductSummary
}

export async function fetchAdminProducts(params: {
  search?: string; category?: string; status?: string; page?: number
}): Promise<AdminProductsData> {
  const q = new URLSearchParams()
  if (params.search)   q.set('search',   params.search)
  if (params.category) q.set('category', params.category)
  if (params.status !== undefined) q.set('status', params.status)
  if (params.page)     q.set('page',     String(params.page))
  const r = await fetch(`${BASE}/products.php?${q}`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}

export async function createAdminProduct(data: FormData): Promise<{ id: number }> {
  const r = await fetch(`${BASE}/products.php`, { ...opts, method: 'POST', body: data })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed to create product')
  return json
}

export async function updateAdminProduct(
  id: number,
  data: Partial<Omit<AdminProduct, 'id' | 'created_at'>>,
): Promise<void> {
  const r = await fetch(`${BASE}/products.php?id=${id}`, {
    ...opts, method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, ...data }),
  })
  if (!r.ok) throw new Error('Failed to update product')
}

export async function toggleAdminProduct(id: number): Promise<{ is_active: number }> {
  const r = await fetch(`${BASE}/products.php?id=${id}`, { ...opts, method: 'DELETE' })
  if (!r.ok) throw new Error('Failed')
  return r.json()
}

/* ── Lesson quizzes ─────────────────────────────────── */
export interface QuizAnswer {
  id?: number
  question_id?: number
  answer_text: string
  is_correct: number | boolean
  display_order?: number
}
export interface QuizQuestion {
  id?: number
  quiz_id?: number
  question_text: string
  question_type: string
  points: number
  display_order?: number
  answers: QuizAnswer[]
}
export interface LessonQuiz {
  id: number
  lesson_id: number
  title: string
  description: string | null
  max_attempts: number
  time_limit: number
  passing_score: number
  is_active: number
  questions: QuizQuestion[]
}

export async function fetchLessonQuizzes(lessonId: number): Promise<LessonQuiz[]> {
  const r = await fetch(`${BASE}/quizzes.php?lesson_id=${lessonId}`, opts)
  if (!r.ok) throw new Error('Failed to load quizzes')
  const json = await r.json()
  return json.quizzes
}

export async function saveQuiz(data: Partial<LessonQuiz> & { lesson_id: number; title: string }): Promise<{ ok: boolean; id: number }> {
  const r = await fetch(`${BASE}/quizzes.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'save_quiz', ...data }),
  })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed to save quiz')
  return json
}

export async function saveQuizQuestions(quizId: number, questions: QuizQuestion[]): Promise<void> {
  const r = await fetch(`${BASE}/quizzes.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'save_questions', quiz_id: quizId, questions }),
  })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed to save questions')
}

export async function deleteQuiz(id: number): Promise<void> {
  const r = await fetch(`${BASE}/quizzes.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'delete_quiz', id }),
  })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed to delete quiz')
}

/* ── Services ───────────────────────────────────────── */
export interface AdminServiceCategory {
  id: number
  name: string
}

export interface AdminService {
  id: number
  category_id: number | null
  category_name: string | null
  name: string
  subservice_name: string | null
  description: string
  detailed_description: string | null
  base_price: number
  price_range_min: number | null
  price_range_max: number | null
  pricing_unit: string | null
  pricing_notes: string | null
  duration: string | null
  delivery_method: string | null
  requirements: string | null
  features: string[]
  is_active: number
  request_count: number
  created_at: string
}

/** Everything the editor submits. Numeric fields are numbers, `features` is one entry per line. */
export interface AdminServiceDraft {
  id?: number
  category_id: number
  name: string
  subservice_name: string
  description: string
  detailed_description: string
  base_price: number
  price_range_min: number | null
  price_range_max: number | null
  pricing_unit: string
  pricing_notes: string
  duration: string
  delivery_method: string
  requirements: string
  features: string[]
}

export const SERVICE_PRICING_UNITS = ['project', 'hour', 'session', 'document', 'course', 'month', 'day'] as const
export const SERVICE_DELIVERY_MODES = ['online', 'in-person', 'hybrid'] as const

export async function fetchAdminServices(search = ''): Promise<{ services: AdminService[]; categories: AdminServiceCategory[]; total: number }> {
  const q = search ? `?search=${encodeURIComponent(search)}` : ''
  const r = await fetch(`${BASE}/services.php${q}`, opts)
  if (!r.ok) throw new Error('Failed to load services')
  return r.json()
}

export async function fetchAdminService(id: number): Promise<{ service: AdminService; categories: AdminServiceCategory[] }> {
  const r = await fetch(`${BASE}/services.php?id=${id}`, opts)
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed to load service')
  return json
}

export async function saveAdminService(data: AdminServiceDraft): Promise<{ ok: boolean; id: number; created: boolean }> {
  const r = await fetch(`${BASE}/services.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed to save service')
  return json
}

export async function toggleAdminService(id: number): Promise<{ ok: boolean; is_active: number }> {
  const r = await fetch(`${BASE}/services.php?id=${id}`, { ...opts, method: 'DELETE' })
  const json = await r.json()
  if (!r.ok) throw new Error(json.error ?? 'Failed to update service')
  return json
}

/** Send extracted document lines to the detector and get a reviewable structure. */
export async function previewPdfImport(
  courseId: number,
  pages: { lines: { text: string; gap: boolean; level?: number }[] }[],
  splitLong: boolean,
): Promise<PdfImportPreview> {
  const r = await fetch(`${BASE}/import-pdf.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ mode: 'preview', course_id: courseId, pages, split_long: splitLong }),
  })
  const json = await r.json().catch(() => null)
  if (!json?.success) throw new Error(json?.error ?? 'The PDF could not be read.')
  return json
}

export interface DocxExtractResult {
  success: true
  pages: { lines: { text: string; gap: boolean; level?: number }[] }[]
  stats: { pages: number; lines: number; paragraphs: number; headings: number; chars: number }
}

/**
 * Read a Word .docx on the server and get lines back. The browser has no
 * unzip built in, and the server never stores the uploaded file.
 */
export async function extractDocx(file: File): Promise<DocxExtractResult> {
  const form = new FormData()
  form.append('file', file)
  const r = await fetch(`${BASE}/extract-docx.php`, { ...opts, method: 'POST', body: form })
  const json = await r.json().catch(() => null)
  if (!r.ok || !json?.success) throw new Error(json?.error ?? 'The Word document could not be read.')
  return json
}

/** Write the chapters the admin approved into the course. */
export async function commitPdfImport(
  courseId: number,
  chapters: ImportedChapter[],
  replace: boolean,
): Promise<PdfImportCommit> {
  const r = await fetch(`${BASE}/import-pdf.php`, {
    ...opts, method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ mode: 'commit', course_id: courseId, chapters, replace }),
  })
  const json = await r.json().catch(() => null)
  if (!r.ok || !json?.success) throw new Error(json?.error ?? 'The import could not be saved.')
  return json
}
