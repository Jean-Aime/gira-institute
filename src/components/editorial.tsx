import type { ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { ArrowUpRight } from 'lucide-react';
import { cn } from './ui';
import { Reveal } from './motion';

export function Eyebrow({ children, className }: { children: ReactNode; className?: string }) {
  return <p className={cn('eyebrow', className)}>{children}</p>;
}

export function ArrowLink({
  to,
  children,
  tone = 'ink',
  className,
}: {
  to: string;
  children: ReactNode;
  tone?: 'ink' | 'paper' | 'brass';
  className?: string;
}) {
  const color = tone === 'paper' ? 'text-paper' : tone === 'brass' ? 'text-brass-600' : 'text-ink';
  return (
    <Link to={to} className={cn('group inline-flex items-center gap-2 text-sm font-medium', color, className)}>
      <span className="link-underline">{children}</span>
      <ArrowUpRight
        className="h-4 w-4 transition-transform duration-500 ease-editorial group-hover:-translate-y-0.5 group-hover:translate-x-0.5"
        strokeWidth={1.75}
      />
    </Link>
  );
}

/**
 * Editorial page introduction. `variant` intentionally changes the composition
 * so catalogue and institutional pages do not share an identical hero.
 */
export function PageHero({
  index,
  eyebrow,
  title,
  lead,
  meta,
  aside,
  variant = 'split',
  tone = 'paper',
  children,
}: {
  index?: string;
  eyebrow: string;
  title: ReactNode;
  lead?: string;
  meta?: { label: string; value: string }[];
  aside?: ReactNode;
  variant?: 'split' | 'stack' | 'compact';
  tone?: 'paper' | 'ink';
  children?: ReactNode;
}) {
  const ink = tone === 'ink';
  return (
    <section className={cn('relative overflow-hidden', ink ? 'bg-ink text-paper' : 'bg-paper text-ink')}>
      <div
        className={cn('pointer-events-none absolute inset-0', ink ? 'blueprint-dark opacity-60' : 'blueprint opacity-70')}
        aria-hidden="true"
      />
      <div className="shell relative">
        <div className={cn('flex items-center justify-between gap-6 border-b py-4', ink ? 'border-paper/15' : 'border-ink/10')}>
          <p className={cn('eyebrow', ink ? 'text-paper/55' : 'text-ink/45')}>{eyebrow}</p>
          <p className={cn('eyebrow hidden sm:block', ink ? 'text-paper/30' : 'text-ink/30')}>{index ?? 'GIRA Institute'}</p>
        </div>

        <div className={cn('grid gap-8 py-12 lg:gap-12 lg:py-16', variant === 'split' && 'lg:grid-cols-12')}>
          <div className={variant === 'split' ? 'lg:col-span-8' : 'max-w-4xl'}>
            <h1 className={cn(variant === 'compact' ? 'display-2' : 'display-1', 'max-w-4xl text-balance', ink && 'text-paper')}>
              {title}
            </h1>
          </div>

          {lead || meta?.length || aside ? (
            <div
              className={cn(
                'flex flex-col gap-6',
                variant === 'split' && cn('lg:col-span-4 lg:border-l lg:pl-8', ink ? 'lg:border-paper/15' : 'lg:border-ink/10'),
                variant !== 'split' && 'max-w-2xl',
              )}
            >
              {lead ? <p className={cn('lead', ink ? 'text-paper/65' : 'text-ink/60')}>{lead}</p> : null}
              {meta?.length ? (
                <dl className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                  {meta.map((item) => (
                    <div key={item.label} className={cn('border-t pt-3', ink ? 'border-paper/15' : 'border-ink/10')}>
                      <dt className={cn('eyebrow', ink ? 'text-paper/35' : 'text-ink/35')}>{item.label}</dt>
                      <dd className={cn('mt-1 text-sm', ink ? 'text-paper/80' : 'text-ink/75')}>{item.value}</dd>
                    </div>
                  ))}
                </dl>
              ) : null}
              {aside}
            </div>
          ) : null}
        </div>

        {children ? <div className="pb-10 lg:pb-12">{children}</div> : null}
      </div>
    </section>
  );
}

export function SectionHead({
  index,
  eyebrow,
  title,
  description,
  action,
  tone = 'ink',
  className,
}: {
  index?: string;
  eyebrow: string;
  title: ReactNode;
  description?: string;
  action?: ReactNode;
  tone?: 'ink' | 'paper';
  className?: string;
}) {
  const ink = tone === 'ink';
  return (
    <div className={cn('grid gap-6 lg:grid-cols-12 lg:items-end', className)}>
      <div className="lg:col-span-8">
        <Reveal>
          <div className="flex items-center gap-3">
            {index ? <span className={cn('font-mono text-[10px]', ink ? 'text-brass-600' : 'text-brass-300')}>{index}</span> : null}
            <span className={cn('h-px w-8', ink ? 'bg-ink/20' : 'bg-paper/25')} />
            <p className={cn('eyebrow', ink ? 'text-ink/45' : 'text-paper/50')}>{eyebrow}</p>
          </div>
        </Reveal>
        <Reveal delay={70}>
          <h2 className={cn(ink ? 'display-2 mt-4 text-ink' : 'display-2 mt-4 text-paper', 'max-w-3xl text-balance')}>{title}</h2>
        </Reveal>
        {description ? (
          <Reveal delay={130}>
            <p className={cn('mt-4 max-w-xl text-sm leading-relaxed', ink ? 'text-ink/55' : 'text-paper/55')}>{description}</p>
          </Reveal>
        ) : null}
      </div>
      {action ? (
        <Reveal delay={160} className="lg:col-span-4 lg:justify-self-end">
          {action}
        </Reveal>
      ) : null}
    </div>
  );
}

/** Consistent editorial rule used between blocks. */
export function Hairline({ tone = 'ink', className }: { tone?: 'ink' | 'paper'; className?: string }) {
  return <div className={cn('h-px w-full', tone === 'ink' ? 'bg-ink/10' : 'bg-paper/15', className)} />;
}
