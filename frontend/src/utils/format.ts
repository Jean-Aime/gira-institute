/**
 * Shared presentation helpers for money and dates.
 *
 * Amounts arrive from MySQL DECIMAL columns as strings; these helpers render
 * them consistently (RWF with thousands separators, localised dates) so pages
 * don't each reimplement the same formatting.
 */

export function formatRWF(amount: number | string | null | undefined): string {
  const n = Number(amount ?? 0)
  return `RWF ${Number.isFinite(n) ? Math.round(n).toLocaleString() : '0'}`
}

export function formatNumber(amount: number | string | null | undefined): string {
  const n = Number(amount ?? 0)
  return Number.isFinite(n) ? n.toLocaleString() : '0'
}

export function formatDate(value: string | Date | null | undefined): string {
  if (!value) return '—'
  const d = value instanceof Date ? value : new Date(value)
  return Number.isNaN(d.getTime()) ? '—' : d.toLocaleDateString()
}

export function formatDateTime(value: string | Date | null | undefined): string {
  if (!value) return '—'
  const d = value instanceof Date ? value : new Date(value)
  if (Number.isNaN(d.getTime())) return '—'
  return `${d.toLocaleDateString()} ${d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}
