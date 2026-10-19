import { API_ROOT } from './config'
const BASE = `${API_ROOT}/public`

export interface HomeCategory {
  id: number; name: string; description: string | null; course_count: number
}
export interface HomeService {
  id: number; name: string; description: string | null; service_count: number
}
export interface HomeCourse {
  id: number; title: string; description: string | null; price: number
  image_url: string | null; duration: string | null; course_level: string | null
  category_name: string | null; student_count: number
}
export interface HomeBanner {
  id: number; title: string; subtitle: string | null; image_path: string | null; link_url: string | null
}
export interface HeroVideo {
  id: number; title: string; description: string | null; youtube_url: string
}
export interface OutcomeStat {
  pct: string; label: string
}
export interface HomeData {
  courses: HomeCourse[]; categories: HomeCategory[]; services: HomeService[]
  banners: HomeBanner[]; stats: { students: number; courses: number; certificates: number }
  hero_videos?: HeroVideo[]; outcome_stats?: OutcomeStat[]
}
export async function fetchHome(): Promise<HomeData> {
  const res = await fetch(`${BASE}/home.php`)
  if (!res.ok) throw new Error('Failed')
  return res.json()
}

export interface TeamMember {
  id: number; name: string; position: string; bio: string | null
  image_url: string | null; linkedin_url: string | null; email: string | null
  phone: string | null; is_future: boolean
}
export interface AboutData { team: TeamMember[] }
export async function fetchAbout(): Promise<AboutData> {
  const res = await fetch(`${BASE}/about.php`)
  if (!res.ok) throw new Error('Failed')
  return res.json()
}

export async function submitContact(data: { name: string; email: string; subject: string; message: string }): Promise<{ success: boolean; id: number }> {
  const res = await fetch(`${BASE}/contact.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json()
  if (!res.ok) throw new Error(json.error ?? 'Failed to send message')
  return json
}

export interface ServiceCategory {
  id: number; name: string; description: string | null; service_count: number
}
export interface ServicesData { categories: ServiceCategory[] }
export async function fetchServices(search = ''): Promise<ServicesData> {
  const q = search ? `?search=${encodeURIComponent(search)}` : ''
  const res = await fetch(`${BASE}/services.php${q}`)
  if (!res.ok) throw new Error('Failed')
  return res.json()
}

export interface Publication {
  id: number; title: string; excerpt: string; category: string
  author: string; featured_image: string | null; is_featured?: boolean; created_at: string
}
export interface PublicationsData { publications: Publication[]; featured: Publication[] }
export async function fetchPublications(category = '', search = ''): Promise<PublicationsData> {
  const q = new URLSearchParams()
  if (category) q.set('category', category)
  if (search)   q.set('search', search)
  const res = await fetch(`${BASE}/publications.php?${q}`)
  if (!res.ok) throw new Error('Failed')
  const json = await res.json()
  return { publications: Array.isArray(json?.publications) ? json.publications : [], featured: Array.isArray(json?.featured) ? json.featured : [] }
}

export interface PublicationDetail extends Publication {
  content: string
  attachment_path: string | null
  views_count: number
}
export interface PublicationDetailData {
  publication: PublicationDetail
  images: string[]
  related: { id: number; title: string; featured_image: string | null; category: string; created_at: string }[]
}
export async function fetchPublicationDetail(id: number): Promise<PublicationDetailData> {
  const res = await fetch(`${BASE}/publication-detail.php?id=${id}`)
  if (!res.ok) throw new Error('Publication not found')
  return res.json()
}

export interface SearchCourse {
  id: number; title: string; description: string | null; price: number
  image_url: string | null; course_level: string | null; category_name: string | null; student_count: number
}
export interface SearchService {
  id: number; name: string; description: string | null; base_price: number; category_name: string | null
}
export interface SearchData { courses: SearchCourse[]; services: SearchService[]; query: string }
export async function fetchSearch(q: string): Promise<SearchData> {
  const res = await fetch(`${BASE}/search.php?q=${encodeURIComponent(q)}`)
  if (!res.ok) throw new Error('Search failed')
  return res.json()
}

export interface ServiceItem {
  id: number; name: string; subservice_name: string | null; description: string
  base_price: number; price_range_min: number | null; price_range_max: number | null
  pricing_unit: string | null; duration: string | null; delivery_method: string | null
  features: string[]
}
export interface ServiceCategoryData {
  category: ServiceCategory & { display_order?: number }
  services: ServiceItem[]
}
export async function fetchServiceCategory(id: number, search = '', price = ''): Promise<ServiceCategoryData> {
  const q = new URLSearchParams({ id: String(id) })
  if (search) q.set('search', search)
  if (price)  q.set('price', price)
  const res = await fetch(`${BASE}/service-category.php?${q}`)
  if (!res.ok) throw new Error('Not found')
  return res.json()
}

export interface ServiceDetail extends ServiceItem {
  detailed_description: string | null; requirements: string | null
  pricing_notes: string | null; category_name: string
}
export interface ServiceDetailData { service: ServiceDetail }
export async function fetchServiceDetail(id: number): Promise<ServiceDetailData> {
  const res = await fetch(`${BASE}/service-detail.php?id=${id}`)
  if (!res.ok) throw new Error('Not found')
  return res.json()
}

/* ── Support requests (student / technical) ────────────── */
export async function submitSupport(data: {
  type: 'student' | 'technical'; name: string; email: string
  subject?: string; message: string
}): Promise<{ success: boolean; id: number }> {
  const res = await fetch(`${BASE}/support.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json()
  if (!res.ok) throw new Error(json.error ?? 'Failed to submit support request')
  return json
}

/* ── Service request form ─────────────────────────────── */
export interface ServiceListItem {
  id: number; name: string; subservice_name: string | null
  base_price: number; category_name: string | null
}
export async function fetchServiceList(): Promise<ServiceListItem[]> {
  const res = await fetch(`${BASE}/services.php?list=1`)
  if (!res.ok) throw new Error('Failed to load services')
  const json = await res.json()
  return json.services
}

export interface ServiceRequestForm {
  service_id: number; title: string; description: string
  requirements?: string; urgency?: 'low' | 'medium' | 'high'
  budget_range?: string; deadline?: string
}
export interface ServiceRequestResult {
  success: boolean
  message: string
  /** Created service request id — links to `/service-pay/:id`. */
  service_request_id?: number
  order_id?: number
  redirect?: string
}

export async function submitServiceRequest(data: ServiceRequestForm): Promise<ServiceRequestResult> {
  // submit-request.php is a session-authenticated form endpoint — send as FormData
  const fd = new FormData()
  Object.entries(data).forEach(([k, v]) => { if (v !== undefined && v !== '') fd.append(k, String(v)) })
  const res = await fetch(`${API_ROOT}/submit-request.php`, {
    method: 'POST',
    credentials: 'include',
    body: fd,
  })
  const json = await res.json()
  if (!json.success) throw new Error(json.message ?? 'Failed to submit request')
  return json
}
