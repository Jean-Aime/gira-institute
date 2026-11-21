import { useEffect, useRef, useState, type CSSProperties, type ReactNode } from 'react';
import { cn } from './ui';

/**
 * Lightweight motion primitives built on IntersectionObserver and CSS.
 * They add no runtime dependency, animate only transform/opacity/clip-path,
 * and degrade to fully visible content when JS or motion is unavailable.
 */
export function useInView<T extends HTMLElement>(rootMargin = '0px 0px -10% 0px') {
  const ref = useRef<T | null>(null);
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const node = ref.current;
    if (!node) return;
    if (typeof IntersectionObserver === 'undefined') {
      setVisible(true);
      return;
    }
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            setVisible(true);
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.08, rootMargin },
    );
    observer.observe(node);
    return () => observer.disconnect();
  }, [rootMargin]);

  return { ref, visible };
}

export function Reveal({
  children,
  className,
  delay = 0,
  variant = 'up',
}: {
  children?: ReactNode;
  className?: string;
  delay?: number;
  variant?: 'up' | 'mask' | 'line';
}) {
  const { ref, visible } = useInView<HTMLDivElement>();
  const variantClass = variant === 'mask' ? 'reveal-mask' : variant === 'line' ? 'reveal-line' : 'reveal';
  return (
    <div
      ref={ref}
      className={cn(variantClass, className)}
      data-visible={visible ? 'true' : 'false'}
      style={{ '--reveal-delay': `${delay}ms` } as CSSProperties}
    >
      {children}
    </div>
  );
}

/** Animated figure that keeps the original formatting and suffix. */
export function Counter({ value, className }: { value: number | string | null | undefined; className?: string }) {
  const raw = String(value ?? '');
  const numeric = raw.replace(/,/g, '').match(/\d+(?:\.\d+)?/);
  const target = numeric ? Number(numeric[0]) : null;
  const [display, setDisplay] = useState<string>(target === null ? raw : '0');
  const { ref, visible } = useInView<HTMLSpanElement>();

  useEffect(() => {
    if (target === null) {
      setDisplay(raw);
      return;
    }
    if (!visible) {
      // Never leave a real figure reading "0" if the observer is unavailable
      // or the element is never scrolled into view.
      const fallback = window.setTimeout(() => setDisplay(raw), 3200);
      return () => window.clearTimeout(fallback);
    }
    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (reduce) {
      setDisplay(raw);
      return;
    }
    let frame = 0;
    const start = performance.now();
    const duration = 1500;
    const tick = (now: number) => {
      const progress = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - progress, 3);
      setDisplay(Math.round(target * eased).toLocaleString('en-RW'));
      if (progress < 1) frame = requestAnimationFrame(tick);
      else setDisplay(raw);
    };
    frame = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(frame);
  }, [visible, target, raw]);

  return (
    <span ref={ref} className={className}>
      {display}
    </span>
  );
}

/** Thin reading-progress line for the public header. */
export function ScrollProgress() {
  const bar = useRef<HTMLDivElement>(null);

  useEffect(() => {
    let frame = 0;
    const update = () => {
      frame = 0;
      const documentElement = document.documentElement;
      const max = documentElement.scrollHeight - window.innerHeight;
      const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
      if (bar.current) bar.current.style.transform = `scaleX(${ratio})`;
    };
    const onScroll = () => {
      if (!frame) frame = requestAnimationFrame(update);
    };
    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    return () => {
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('resize', onScroll);
      cancelAnimationFrame(frame);
    };
  }, []);

  return (
    <div className="pointer-events-none h-px w-full overflow-hidden bg-transparent" aria-hidden="true">
      <div ref={bar} className="h-px origin-left scale-x-0 bg-brass-500" />
    </div>
  );
}

/** Subtle scroll-linked drift for editorial imagery. Desktop and motion-safe only. */
export function Parallax({ children, className, strength = 0.07 }: { children: ReactNode; className?: string; strength?: number }) {
  const outer = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (reduce) return;
    let frame = 0;
    const update = () => {
      frame = 0;
      const element = outer.current;
      if (!element || window.innerWidth < 1024) return;
      const rect = element.getBoundingClientRect();
      const offset = -(rect.top + rect.height / 2 - window.innerHeight / 2) * strength;
      element.style.setProperty('--parallax-y', `${Math.max(-48, Math.min(48, offset))}px`);
    };
    const onScroll = () => {
      if (!frame) frame = requestAnimationFrame(update);
    };
    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    return () => {
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('resize', onScroll);
      cancelAnimationFrame(frame);
    };
  }, [strength]);

  return (
    <div ref={outer} className={cn('overflow-hidden', className)}>
      <div className="parallax-inner">{children}</div>
    </div>
  );
}

/** Duplicated track for a seamless, pausable marquee. */
export function Marquee({ children, className }: { children: ReactNode; className?: string }) {
  return (
    <div className={cn('marquee', className)}>
      <div className="marquee-track">
        <div className="flex shrink-0 items-center">{children}</div>
        <div className="flex shrink-0 items-center" aria-hidden="true">
          {children}
        </div>
      </div>
    </div>
  );
}
