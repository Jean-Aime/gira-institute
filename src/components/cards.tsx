import { useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, ArrowUpRight, Check, Clock, MapPin, ShoppingCart, Users } from 'lucide-react';
import { currency, formatDate, titleCase } from '../lib/format';
import type { Course, Product, Publication, Service } from '../types';
import { AssetImage } from './common';
import { Badge, Button, Card, cn } from './ui';
import { useCart } from '../contexts/CartContext';

const metaClass = 'font-mono text-[9px] uppercase tracking-[0.16em] text-ink/45';

export function CourseCard({ course }: { course: Course }) {
  const href = `/courses/${course.slug ?? course.id}`;
  return (
    <article className="group flex h-full flex-col">
      <Link to={href} className="img-mask relative block aspect-[5/4] bg-paper-dark" tabIndex={-1} aria-hidden="true">
        <AssetImage src={course.image_url} alt="" className="h-full w-full" />
        <span className="absolute left-0 top-0 bg-paper/95 px-3 py-1.5 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/70">
          {course.category?.name ?? 'Professional training'}
        </span>
        <span className="absolute bottom-3 right-3 flex h-9 w-9 items-center justify-center rounded-full bg-ink text-paper opacity-0 transition duration-500 ease-editorial group-hover:opacity-100 group-focus-within:opacity-100">
          <ArrowUpRight className="h-4 w-4" strokeWidth={1.75} />
        </span>
      </Link>

      <div className="flex flex-1 flex-col border-t border-ink/15 pt-4">
        <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
          {course.level ? <span className={cn(metaClass, 'capitalize')}>{course.level}</span> : null}
          {course.delivery_mode ? <span className={cn(metaClass, 'capitalize')}>{course.delivery_mode}</span> : null}
          {course.duration ? (
            <span className={cn(metaClass, 'inline-flex items-center gap-1')}>
              <Clock className="h-3 w-3" /> {course.duration}
            </span>
          ) : null}
        </div>

        <h3 className="mt-2 font-display text-xl leading-tight text-ink">
          <Link to={href} className="link-underline">
            {course.title}
          </Link>
        </h3>
        <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-ink/55">{course.summary}</p>

        <div className="mt-auto flex items-end justify-between gap-3 pt-5">
          <span className="font-mono text-sm text-ink">{currency(course.price, course.currency)}</span>
          <Link to={href} className="inline-flex items-center gap-1.5 text-xs font-medium text-brass-600 hover:text-ink">
            View programme <ArrowRight className="h-3.5 w-3.5" />
          </Link>
        </div>
      </div>
    </article>
  );
}

export function ServiceCard({ service }: { service: Service }) {
  const price =
    service.base_price !== null
      ? `From ${currency(service.base_price, service.currency)}`
      : service.price_min !== null
        ? `From ${currency(service.price_min, service.currency)}`
        : 'Fee on assessment';
  return (
    <Link
      to={service.url ?? `/services/detail/${service.id}`}
      className="group flex h-full flex-col border-t border-ink/15 py-6 transition-colors duration-300 hover:border-ink/40"
    >
      <div className="flex items-start justify-between gap-4">
        <p className="eyebrow text-brass-600">{service.category?.name ?? 'Advisory'}</p>
        <ArrowUpRight
          className="h-4 w-4 text-ink/30 transition duration-500 ease-editorial group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-ink"
          strokeWidth={1.75}
        />
      </div>
      <h3 className="mt-3 font-display text-xl leading-tight text-ink">{service.title}</h3>
      <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-ink/55">{service.summary}</p>
      {service.features.length > 0 ? (
        <ul className="mt-3 space-y-1.5 text-sm text-ink/60">
          {service.features.slice(0, 3).map((feature) => (
            <li key={feature} className="flex gap-2">
              <span className="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-brass-500" />
              <span className="line-clamp-1">{feature}</span>
            </li>
          ))}
        </ul>
      ) : null}
      <div className="mt-auto flex items-center justify-between gap-3 pt-5 text-xs">
        <span className="font-mono text-ink/70">{price}</span>
        <span className="font-medium text-brass-600">Explore service</span>
      </div>
    </Link>
  );
}

export function ProductCard({ product }: { product: Product }) {
  const { add } = useCart();
  const [added, setAdded] = useState(false);

  const addToCart = () => {
    add(product);
    setAdded(true);
    window.setTimeout(() => setAdded(false), 1600);
  };

  return (
    <article className="group flex h-full flex-col">
      <div className="img-mask relative aspect-[4/5] bg-paper-dark">
        <AssetImage src={product.image_url} alt={product.name} className="h-full w-full" />
        <span className="absolute right-0 top-0">
          <Badge tone={product.in_stock ? 'success' : 'danger'} className="rounded-none">
            {product.in_stock ? `${product.stock_quantity} in stock` : 'Out of stock'}
          </Badge>
        </span>
      </div>
      <div className="flex flex-1 flex-col border-t border-ink/15 pt-3">
        <p className="font-mono text-[9px] uppercase tracking-[0.16em] text-ink/40">{product.category}</p>
        <h3 className="mt-1.5 font-display text-lg leading-tight text-ink">{product.name}</h3>
        <p className="mt-1 line-clamp-2 text-sm text-ink/50">{product.description}</p>
        <div className="mt-auto pt-4">
          <p className="font-mono text-sm text-ink">{currency(product.price, product.currency)}</p>
          <Button
            size="sm"
            variant={added ? 'subtle' : 'secondary'}
            className="mt-3 w-full rounded-none"
            disabled={!product.in_stock}
            onClick={addToCart}
            aria-label={`Add ${product.name} to cart`}
          >
            {added ? (
              <>
                <Check className="h-3.5 w-3.5" /> Added to cart
              </>
            ) : (
              <>
                <ShoppingCart className="h-3.5 w-3.5" /> Add to cart
              </>
            )}
          </Button>
        </div>
      </div>
    </article>
  );
}

export function PublicationCard({ publication }: { publication: Publication }) {
  return (
    <article className="group flex h-full flex-col">
      <Link to={`/publications/${publication.id}`} className="img-mask block aspect-[16/10] bg-paper-dark" tabIndex={-1} aria-hidden="true">
        <AssetImage src={publication.image_url} alt="" className="h-full w-full" />
      </Link>
      <div className="flex flex-1 flex-col border-t border-ink/15 pt-3">
        <div className="flex items-center gap-2 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/40">
          <span className="text-brass-600">{titleCase(publication.kind)}</span>
          <span aria-hidden="true">·</span>
          <span>{formatDate(publication.published_at)}</span>
        </div>
        <h3 className="mt-2 font-display text-xl leading-tight text-ink">
          <Link to={`/publications/${publication.id}`} className="link-underline">
            {publication.title}
          </Link>
        </h3>
        <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-ink/55">{publication.excerpt}</p>
        <div className="mt-auto flex items-center justify-between gap-3 pt-4 text-[11px] text-ink/40">
          <span>{publication.author ?? 'GLOBAL Institute'}</span>
          <span className="inline-flex items-center gap-1">
            <Users className="h-3 w-3" /> {publication.views_count} views
          </span>
        </div>
      </div>
    </article>
  );
}

export function MiniCourseRow({ title, progress, image, to }: { title: string; progress: number; image: string | null; to: string }) {
  return (
    <Link to={to} className="flex items-center gap-3 rounded-lg border border-navy-100 bg-white p-3 hover:border-royal-200">
      <AssetImage src={image} alt={title} className="h-12 w-16 shrink-0 rounded-md" />
      <div className="min-w-0 flex-1">
        <p className="truncate text-sm font-medium text-navy-800">{title}</p>
        <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-navy-100">
          <div className="h-full rounded-full bg-royal-600" style={{ width: `${Math.min(100, Math.max(0, progress))}%` }} />
        </div>
      </div>
      <span className="text-xs font-medium text-navy-500">{progress}%</span>
    </Link>
  );
}

export function EmptyCatalog({ title }: { title: string }) {
  return (
    <Card className="border-dashed py-16 text-center text-sm text-ink/50">
      <MapPin className="mx-auto mb-2 h-5 w-5 text-ink/25" />
      {title}
    </Card>
  );
}
