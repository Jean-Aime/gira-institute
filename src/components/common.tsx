import { useState, type ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { ChevronLeft, ChevronRight, Facebook, Instagram, Linkedin, Loader2, X, Youtube } from 'lucide-react';
import { assetUrl } from '../lib/api';
import { initials, statusTone } from '../lib/format';
import type { SettingMap } from '../types';
import { Badge, Card, cn } from './ui';

const SOCIAL_LINKS = [
  ['YouTube', 'social_youtube', Youtube],
  ['LinkedIn', 'social_linkedin', Linkedin],
  ['X', 'social_x', X],
  ['Instagram', 'social_instagram', Instagram],
  ['Facebook', 'social_facebook', Facebook],
] as const;

const DEFAULT_SOCIAL_URLS: Record<(typeof SOCIAL_LINKS)[number][1], string> = {
  social_youtube: 'https://www.youtube.com/@globalinstitute250',
  social_linkedin: 'https://www.linkedin.com/in/gira-institute-4bb9513ba/',
  social_x: 'https://x.com/Girainstitute1',
  social_instagram: 'https://www.instagram.com/global_institute__/',
  social_facebook: 'https://www.facebook.com/girasporttv/',
};

export function Logo({ compact = false, light = false, name = 'GLOBAL' }: { compact?: boolean; light?: boolean; name?: string }) {
  return (
    <Link to="/" className="flex items-center gap-2.5" aria-label={`${name} Institute home`}>
      <img src="/logo-512.png" alt="Global Institute logo" className="h-10 w-10 rounded-full object-contain" />
      {!compact ? (
        <span className="w-[11.25rem] shrink-0 leading-tight">
          <span className={cn('block whitespace-nowrap font-serif text-lg font-bold tracking-tight', light ? 'text-white' : 'text-navy-950')}>
            {name} INSTITUTE
          </span>
          <span className={cn('block whitespace-nowrap text-[10px] font-semibold uppercase tracking-[0.37em]', light ? 'text-white/75' : 'text-navy-600')}>
            Research &amp; Advisory
          </span>
        </span>
      ) : null}
    </Link>
  );
}

export function SocialLinks({
  settings,
  title,
  className,
}: {
  settings: SettingMap;
  title: string;
  className?: string;
}) {
  const links = SOCIAL_LINKS.flatMap(([label, key, Icon]) => {
    const href = Object.prototype.hasOwnProperty.call(settings, key)
      ? settings[key]?.trim()
      : DEFAULT_SOCIAL_URLS[key];
    return href && /^https?:\/\//i.test(href) ? [{ label, href, Icon }] : [];
  });

  if (links.length === 0) return null;

  return (
    <div className={className}>
      <p className="eyebrow text-brass-700">{title}</p>
      <ul className="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-sm text-ink/65" aria-label="Social media links">
        {links.map(({ label, href, Icon }) => (
          <li key={label}>
            <a
              href={href}
              target="_blank"
              rel="noopener noreferrer"
              aria-label={`Visit GLOBAL on ${label}`}
              title={label}
              className="inline-flex items-center justify-center text-current transition hover:text-brass-700"
            >
              <Icon className="h-5 w-5" aria-hidden="true" />
            </a>
          </li>
        ))}
      </ul>
    </div>
  );
}

export function AssetImage({
  src,
  alt,
  className,
  fallbackLabel,
}: {
  src: string | null | undefined;
  alt: string;
  className?: string;
  fallbackLabel?: string;
}) {
  const [failed, setFailed] = useState(false);
  const url = assetUrl(src);

  if (!url || failed) {
    return (
      <div
        className={cn('relative flex items-center justify-center overflow-hidden bg-ink-800', className)}
        role="img"
        aria-label={alt}
      >
        <span className="absolute inset-0 blueprint-dark opacity-70" aria-hidden="true" />
        <span className="relative font-display text-[clamp(0.95rem,2.2vw,2.4rem)] font-light tracking-wide text-brass-200/80">
          {fallbackLabel ?? initials(alt)}
        </span>
        <span className="absolute bottom-2 right-2 font-mono text-[8px] uppercase tracking-[0.18em] text-paper/25">GLOBAL</span>
      </div>
    );
  }

  return (
    <img
      src={url}
      alt={alt}
      loading="lazy"
      decoding="async"
      className={cn('object-cover', className)}
      onError={() => setFailed(true)}
    />
  );
}

export function StatusBadge({ value }: { value: string | null | undefined }) {
  return <Badge tone={statusTone(value)}>{(value ?? 'unknown').replace(/_/g, ' ')}</Badge>;
}

export function StatCard({
  label,
  value,
  hint,
  icon,
  tone = 'royal',
}: {
  label: string;
  value: ReactNode;
  hint?: string;
  icon?: ReactNode;
  tone?: 'royal' | 'gold' | 'cyan' | 'navy';
}) {
  const ring = {
    royal: 'bg-royal-50 text-royal-700',
    gold: 'bg-gold-50 text-gold-700',
    cyan: 'bg-cyan-50 text-cyan-700',
    navy: 'bg-navy-100 text-navy-700',
  }[tone];
  return (
    <Card className="p-4">
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="text-xs font-medium uppercase tracking-wide text-navy-500">{label}</p>
          <p className="mt-1.5 truncate font-serif text-2xl font-semibold text-navy-950">{value}</p>
          {hint ? <p className="mt-1 text-xs text-navy-500">{hint}</p> : null}
        </div>
        {icon ? <span className={cn('flex h-9 w-9 shrink-0 items-center justify-center rounded-lg', ring)}>{icon}</span> : null}
      </div>
    </Card>
  );
}

export function PageHeader({
  title,
  description,
  actions,
  eyebrow,
}: {
  title: string;
  description?: string;
  actions?: ReactNode;
  eyebrow?: string;
}) {
  return (
    <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        {eyebrow ? <p className="text-xs font-semibold uppercase tracking-[0.16em] text-royal-600">{eyebrow}</p> : null}
        <h1 className="mt-1 font-serif text-2xl font-semibold text-navy-950 sm:text-3xl">{title}</h1>
        {description ? <p className="mt-1 max-w-2xl text-sm text-navy-500">{description}</p> : null}
      </div>
      {actions ? <div className="flex flex-wrap items-center gap-2">{actions}</div> : null}
    </div>
  );
}

export function SectionHeading({
  eyebrow,
  title,
  description,
  action,
  align = 'left',
}: {
  eyebrow?: string;
  title: string;
  description?: string;
  action?: ReactNode;
  align?: 'left' | 'center';
}) {
  return (
    <div className={cn('flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between', align === 'center' && 'sm:flex-col sm:items-center sm:text-center')}>
      <div className={cn('max-w-2xl', align === 'center' && 'mx-auto text-center')}>
        {eyebrow ? <p className="text-xs font-semibold uppercase tracking-[0.18em] text-gold-600">{eyebrow}</p> : null}
        <h2 className="mt-2 font-serif text-2xl font-semibold text-navy-950 sm:text-3xl">{title}</h2>
        {description ? <p className="mt-2 text-sm leading-relaxed text-navy-500">{description}</p> : null}
      </div>
      {action}
    </div>
  );
}

export function LoadingBlock({ label = 'Loading…', className }: { label?: string; className?: string }) {
  return (
    <div className={cn('flex items-center justify-center gap-2 py-14 text-sm text-navy-500', className)}>
      <Loader2 className="h-4 w-4 animate-spin" />
      {label}
    </div>
  );
}

export function ErrorBlock({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return (
    <Card className="border-red-100 bg-red-50/40 p-6 text-center">
      <p className="text-sm text-red-700">{message}</p>
      {onRetry ? (
        <button type="button" onClick={onRetry} className="mt-3 text-sm font-medium text-royal-700 underline">
          Try again
        </button>
      ) : null}
    </Card>
  );
}

export function EmptyBlock({ title, description, action }: { title: string; description?: string; action?: ReactNode }) {
  return (
    <div className="rounded-xl border border-dashed border-navy-200 bg-navy-50/40 px-6 py-12 text-center">
      <p className="font-medium text-navy-800">{title}</p>
      {description ? <p className="mx-auto mt-1 max-w-md text-sm text-navy-500">{description}</p> : null}
      {action ? <div className="mt-4 flex justify-center">{action}</div> : null}
    </div>
  );
}

export function Pagination({
  page,
  pages,
  onChange,
}: {
  page: number;
  pages: number;
  onChange: (page: number) => void;
}) {
  if (pages <= 1) return null;
  return (
    <div className="flex items-center justify-between gap-3 pt-4 text-sm text-navy-600">
      <span>
        Page {page} of {pages}
      </span>
      <div className="flex gap-2">
        <button
          type="button"
          onClick={() => onChange(page - 1)}
          disabled={page <= 1}
          className="inline-flex items-center gap-1 rounded-lg border border-navy-200 px-3 py-1.5 disabled:opacity-40"
        >
          <ChevronLeft className="h-4 w-4" /> Previous
        </button>
        <button
          type="button"
          onClick={() => onChange(page + 1)}
          disabled={page >= pages}
          className="inline-flex items-center gap-1 rounded-lg border border-navy-200 px-3 py-1.5 disabled:opacity-40"
        >
          Next <ChevronRight className="h-4 w-4" />
        </button>
      </div>
    </div>
  );
}

export function ProgressBar({ value, className }: { value: number; className?: string }) {
  const safe = Math.max(0, Math.min(100, Math.round(value)));
  return (
    <div className={cn('h-1.5 w-full overflow-hidden rounded-full bg-navy-100', className)} aria-label={`${safe}% complete`}>
      <div className="h-full rounded-full bg-royal-600 transition-all" style={{ width: `${safe}%` }} />
    </div>
  );
}

export function Avatar({ name, className }: { name: string | null | undefined; className?: string }) {
  return (
    <span className={cn('flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-royal-50 text-xs font-semibold text-royal-700', className)}>
      {initials(name)}
    </span>
  );
}

export function TableShell({ children, className }: { children: ReactNode; className?: string }) {
  return (
    <div className={cn('overflow-x-auto rounded-xl border border-navy-100 bg-white shadow-card', className)}>
      <table className="w-full min-w-[640px] border-collapse text-left text-sm">{children}</table>
    </div>
  );
}

export function Th({ children, className }: { children?: ReactNode; className?: string }) {
  return (
    <th className={cn('border-b border-navy-100 bg-navy-50/60 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-navy-500', className)}>
      {children}
    </th>
  );
}

export function Td({ children, className }: { children?: ReactNode; className?: string }) {
  return <td className={cn('border-b border-navy-50 px-4 py-3 align-middle text-navy-700', className)}>{children}</td>;
}

export function Notice({ children, tone = 'info' }: { children: ReactNode; tone?: 'info' | 'warning' | 'success' }) {
  const styles = {
    info: 'border-cyan-200 bg-cyan-50 text-cyan-900',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    success: 'border-emerald-200 bg-emerald-50 text-emerald-900',
  }[tone];
  return <div className={cn('rounded-lg border px-3 py-2.5 text-sm', styles)}>{children}</div>;
}
