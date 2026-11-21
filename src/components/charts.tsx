import { useId } from 'react';
import { cn } from './ui';

export interface ChartPoint {
  label: string;
  value: number;
}

/** Lightweight SVG line chart (no chart dependency). */
export function LineChart({
  points,
  height = 180,
  format = (value: number) => String(value),
  className,
}: {
  points: ChartPoint[];
  height?: number;
  format?: (value: number) => string;
  className?: string;
}) {
  const gradientId = useId().replace(/:/g, '');
  if (points.length === 0) {
    return <div className={cn('flex items-center justify-center text-sm text-navy-400', className)} style={{ height }}>No data for this period.</div>;
  }
  const width = 640;
  const padding = { top: 16, right: 16, bottom: 28, left: 16 };
  const innerWidth = width - padding.left - padding.right;
  const innerHeight = height - padding.top - padding.bottom;
  const max = Math.max(...points.map((p) => p.value), 1);
  const step = points.length > 1 ? innerWidth / (points.length - 1) : innerWidth;
  const coords = points.map((point, index) => ({
    x: padding.left + index * step,
    y: padding.top + innerHeight - (point.value / max) * innerHeight,
    ...point,
  }));
  const line = coords.map((c, i) => `${i === 0 ? 'M' : 'L'}${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ');
  const area = `${line} L${coords[coords.length - 1].x.toFixed(1)},${padding.top + innerHeight} L${coords[0].x.toFixed(1)},${padding.top + innerHeight} Z`;
  const labelEvery = Math.ceil(points.length / 6);

  return (
    <div className={cn('w-full', className)}>
      <svg viewBox={`0 0 ${width} ${height}`} className="w-full" role="img" aria-label="Trend chart">
        <defs>
          <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stopColor="#1f47d6" stopOpacity="0.22" />
            <stop offset="100%" stopColor="#1f47d6" stopOpacity="0" />
          </linearGradient>
        </defs>
        {[0, 0.25, 0.5, 0.75, 1].map((ratio) => (
          <line
            key={ratio}
            x1={padding.left}
            x2={width - padding.right}
            y1={padding.top + innerHeight * ratio}
            y2={padding.top + innerHeight * ratio}
            stroke="#e4eaf4"
            strokeDasharray="3 4"
          />
        ))}
        <path d={area} fill={`url(#${gradientId})`} />
        <path d={line} fill="none" stroke="#1f47d6" strokeWidth="2.5" strokeLinejoin="round" strokeLinecap="round" />
        {coords.map((c) => (
          <circle key={`${c.label}-${c.x}`} cx={c.x} cy={c.y} r="3" fill="#fff" stroke="#1f47d6" strokeWidth="2">
            <title>{`${c.label}: ${format(c.value)}`}</title>
          </circle>
        ))}
        {coords.map((c, index) =>
          index % labelEvery === 0 ? (
            <text key={`t-${c.label}-${index}`} x={c.x} y={height - 8} textAnchor="middle" fontSize="10" fill="#67809f">
              {c.label}
            </text>
          ) : null,
        )}
      </svg>
    </div>
  );
}

/** Horizontal comparison bars for ranked data. */
export function BarList({
  points,
  format = (value: number) => String(value),
  emptyLabel = 'No records yet.',
}: {
  points: ChartPoint[];
  format?: (value: number) => string;
  emptyLabel?: string;
}) {
  if (points.length === 0) return <p className="py-6 text-center text-sm text-navy-400">{emptyLabel}</p>;
  const max = Math.max(...points.map((p) => p.value), 1);
  return (
    <ul className="space-y-3">
      {points.map((point) => (
        <li key={point.label}>
          <div className="flex items-baseline justify-between gap-3 text-sm">
            <span className="truncate text-navy-700">{point.label}</span>
            <span className="shrink-0 font-medium text-navy-900">{format(point.value)}</span>
          </div>
          <div className="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-navy-100">
            <div className="h-full rounded-full bg-royal-600" style={{ width: `${Math.max(2, (point.value / max) * 100)}%` }} />
          </div>
        </li>
      ))}
    </ul>
  );
}

export function DonutStat({ value, total, label }: { value: number; total: number; label: string }) {
  const ratio = total > 0 ? Math.min(1, value / total) : 0;
  const circumference = 2 * Math.PI * 42;
  return (
    <div className="flex items-center gap-4">
      <svg viewBox="0 0 100 100" className="h-24 w-24 -rotate-90">
        <circle cx="50" cy="50" r="42" fill="none" stroke="#e4eaf4" strokeWidth="10" />
        <circle
          cx="50"
          cy="50"
          r="42"
          fill="none"
          stroke="#1f47d6"
          strokeWidth="10"
          strokeLinecap="round"
          strokeDasharray={`${circumference * ratio} ${circumference}`}
        />
        <text x="50" y="54" textAnchor="middle" fontSize="18" fill="#06122a" transform="rotate(90 50 50)" fontWeight="600">
          {Math.round(ratio * 100)}%
        </text>
      </svg>
      <div>
        <p className="text-sm font-medium text-navy-800">{label}</p>
        <p className="text-xs text-navy-500">
          {value} of {total}
        </p>
      </div>
    </div>
  );
}
