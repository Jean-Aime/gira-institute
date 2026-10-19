import { API_ROOT } from './config'
const BASE = `${API_ROOT}/manager`
const opts = { credentials: 'include' as const }

export interface ManagerOrder {
  id: number
  order_number: string
  amount: string
  payment_status: string
  payment_method: string | null
  order_date: string
  full_name: string
  email: string
  course_title: string
}

export interface ManagerOrderSummary {
  total: string
  paid: string
  pending: string
  unpaid: string
  revenue: string
}

export interface ManagerOrdersData {
  orders: ManagerOrder[]
  total: number
  page: number
  pages: number
  summary: ManagerOrderSummary
}

export async function fetchManagerOrders(params: {
  search?: string; status?: string; page?: number
}): Promise<ManagerOrdersData> {
  const q = new URLSearchParams()
  if (params.search) q.set('search', params.search)
  if (params.status) q.set('status', params.status)
  if (params.page)   q.set('page', String(params.page))
  const r = await fetch(`${BASE}/orders.php?${q}`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}

export async function updateManagerOrderStatus(order_id: number, status: string): Promise<void> {
  const r = await fetch(`${BASE}/orders.php`, {
    ...opts,
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ order_id, status }),
  })
  if (!r.ok) throw new Error('Failed to update order')
}

export interface ManagerStudent {
  id: number
  full_name: string
  email: string
  phone: string | null
  is_approved: number
  created_at: string
  enrollment_count: number
  order_count: number
}

export interface ManagerStudentsData {
  students: ManagerStudent[]
  total: number
  page: number
  pages: number
}

export async function fetchManagerStudents(params: {
  search?: string; status?: string; page?: number
}): Promise<ManagerStudentsData> {
  const q = new URLSearchParams()
  if (params.search) q.set('search', params.search)
  if (params.status !== undefined) q.set('status', params.status)
  if (params.page)   q.set('page', String(params.page))
  const r = await fetch(`${BASE}/students.php?${q}`, opts)
  if (!r.ok) throw new Error('Unauthorized')
  return r.json()
}
