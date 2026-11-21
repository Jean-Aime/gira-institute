export function currency(value: number | string | null | undefined, code = 'RWF'): string {
  const amount = Number(value ?? 0);
  if (!Number.isFinite(amount)) return `0 ${code}`;
  return `${new Intl.NumberFormat('en-RW', { maximumFractionDigits: 0 }).format(amount)} ${code}`;
}

export function compactCurrency(value: number | string | null | undefined, code = 'RWF'): string {
  const amount = Number(value ?? 0);
  if (amount >= 1_000_000) return `${(amount / 1_000_000).toFixed(1)}M ${code}`;
  if (amount >= 1_000) return `${Math.round(amount / 1_000)}K ${code}`;
  return currency(amount, code);
}

export function formatDate(value: string | null | undefined, withTime = false): string {
  if (!value) return '—';
  const date = new Date(value.replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) return '—';
  return date.toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
  });
}

export function relativeTime(value: string | null | undefined): string {
  if (!value) return '—';
  const date = new Date(value.replace(' ', 'T')).getTime();
  if (Number.isNaN(date)) return '—';
  const diff = Math.round((date - Date.now()) / 1000);
  const formatter = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });
  const units: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 31536000],
    ['month', 2592000],
    ['week', 604800],
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
  ];
  for (const [unit, seconds] of units) {
    if (Math.abs(diff) >= seconds) return formatter.format(Math.round(diff / seconds), unit);
  }
  return 'just now';
}

export function titleCase(value: string | null | undefined): string {
  if (!value) return '—';
  return value.replace(/[_-]/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

export type Tone = 'neutral' | 'success' | 'warning' | 'danger' | 'info';

export function statusTone(value: string | null | undefined): Tone {
  switch ((value ?? '').toLowerCase()) {
    case 'paid':
    case 'completed':
    case 'active':
    case 'delivered':
    case 'confirmed':
    case 'accepted':
    case 'resolved':
      return 'success';
    case 'pending':
    case 'in_progress':
    case 'assigned':
    case 'processing':
    case 'shipped':
    case 'open':
    case 'unread':
    case 'invited':
      return 'warning';
    case 'failed':
    case 'cancelled':
    case 'declined':
    case 'closed':
      return 'danger';
    case 'refunded':
    case 'paused':
      return 'info';
    default:
      return 'neutral';
  }
}

export function initials(name: string | null | undefined): string {
  if (!name) return 'GI';
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase() ?? '')
    .join('');
}

export function truncate(text: string | null | undefined, length = 120): string {
  if (!text) return '';
  return text.length > length ? `${text.slice(0, length).trimEnd()}…` : text;
}

export function toInputDate(value: string | null | undefined): string {
  if (!value) return '';
  return value.slice(0, 10);
}
