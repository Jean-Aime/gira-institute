import { API_ROOT } from './config'
const BASE = API_ROOT

export interface Product {
  id: number
  name: string
  description: string | null
  price: number
  image_url: string | null
  category: string | null
  stock_quantity: number
}

export interface ProductCheckoutItem {
  id: number
  quantity: number
}

export interface ProductCheckoutResult {
  success: boolean
  order_id: number
  order_number: string
  total_amount: number
}

export async function placeProductOrder(data: {
  cart: ProductCheckoutItem[]
  shipping_address: string
  notes?: string
  payment_method: string
}): Promise<ProductCheckoutResult> {
  const res = await fetch(`${BASE}/product-checkout.php`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json()
  if (!res.ok || !json.success) throw new Error(json.error ?? 'Failed to place order')
  return json
}
