const BASE = '/gira-institute/backend/api/public'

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
export interface HomeData {
  courses: HomeCourse[]; categories: HomeCategory[]; services: HomeService[]
  banners: HomeBanner[]; stats: { students: number; courses: number; certificates: number }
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
  return res.json()
}
