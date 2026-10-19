import { API_ROOT } from './config'
import type { CoursesResponse, CourseDetailResponse } from '@/types/Course'

const BASE = API_ROOT

interface CoursesParams {
  category?: number
  search?: string
  page?: number
  level?: string
  delivery?: string
  min_price?: number
  max_price?: number
}

export async function fetchCourses(params: CoursesParams = {}): Promise<CoursesResponse> {
  const query = new URLSearchParams()
  if (params.category)  query.set('category',  String(params.category))
  if (params.search)    query.set('search',     params.search)
  if (params.page)      query.set('page',       String(params.page))
  if (params.level)     query.set('level',      params.level)
  if (params.delivery)  query.set('delivery',   params.delivery)
  if (params.min_price) query.set('min_price',  String(params.min_price))
  if (params.max_price) query.set('max_price',  String(params.max_price))

  const res = await fetch(`${BASE}/courses/index.php?${query.toString()}`, {
    credentials: 'include',
  })

  if (!res.ok) throw new Error(`Courses API error: ${res.status}`)
  return res.json()
}

export async function fetchCourseDetail(id: number): Promise<CourseDetailResponse> {
  const res = await fetch(`${BASE}/courses/detail.php?id=${id}`, {
    credentials: 'include',
  })
  if (!res.ok) throw new Error('Course not found')
  return res.json()
}

export interface EnrollResult {
  success: boolean
  order_number?: string
  course_title?: string
  already_enrolled?: boolean
  error?: string
}

export async function enrollCourse(course_id: number, payment_method: string): Promise<EnrollResult> {
  const res = await fetch(`${BASE}/courses/enroll.php`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ course_id, payment_method }),
  })
  const data = await res.json()
  if (!res.ok) throw new Error(data.error ?? 'Enrollment failed')
  return data
}
