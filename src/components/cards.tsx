import { Link } from 'react-router-dom';
import { ArrowRight, Clock, MapPin, ShoppingCart, Users } from 'lucide-react';
import { currency, formatDate, titleCase } from '../lib/format';
import type { Course, Product, Publication, Service } from '../types';
import { AssetImage } from './common';
import { Badge, Button, Card } from './ui';
import { useCart } from '../contexts/CartContext';

export function CourseCard({ course }: { course: Course }) {
  return (
    <Card className="group flex h-full flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lg">
      <Link to={`/courses/${course.slug ?? course.id}`} className="relative block aspect-[16/9] overflow-hidden bg-navy-100">
        <AssetImage src={course.image_url} alt={course.title} className="h-full w-full transition duration-500 group-hover:scale-[1.03]" />
        <span className="absolute left-3 top-3">
          <Badge tone="info" className="bg-white/95 shadow-sm">
            {course.category?.name ?? 'Professional training'}
          </Badge>
        </span>
      </Link>
      <div className="flex flex-1 flex-col p-4">
        <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-navy-500">
          {course.level ? <span className="capitalize">{course.level}</span> : null}
          {course.delivery_mode ? <span className="capitalize">{course.delivery_mode}</span> : null}
          {course.duration ? (
            <span className="inline-flex items-center gap-1">
              <Clock className="h-3 w-3" /> {course.duration}
            </span>
          ) : null}
        </div>
        <h3 className="mt-2 font-serif text-lg font-semibold leading-snug text-navy-950">
          <Link to={`/courses/${course.slug ?? course.id}`} className="hover:text-royal-700">
            {course.title}
          </Link>
        </h3>
        <p className="mt-1.5 line-clamp-3 text-sm leading-relaxed text-navy-500">{course.summary}</p>
        <div className="mt-auto flex items-center justify-between gap-3 pt-4">
          <span className="font-semibold text-navy-900">{currency(course.price, course.currency)}</span>
          <Link to={`/courses/${course.slug ?? course.id}`} className="inline-flex items-center gap-1 text-sm font-medium text-royal-700 hover:underline">
            View course <ArrowRight className="h-3.5 w-3.5" />
          </Link>
        </div>
      </div>
    </Card>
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
    <Card className="flex h-full flex-col p-5">
      <p className="text-xs font-semibold uppercase tracking-[0.14em] text-gold-600">{service.category?.name ?? 'Advisory'}</p>
      <h3 className="mt-2 font-serif text-lg font-semibold text-navy-950">{service.title}</h3>
      <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-navy-500">{service.summary}</p>
      {service.features.length > 0 ? (
        <ul className="mt-3 space-y-1.5 text-sm text-navy-600">
          {service.features.slice(0, 3).map((feature) => (
            <li key={feature} className="flex gap-2">
              <span className="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gold-500" />
              <span className="line-clamp-1">{feature}</span>
            </li>
          ))}
        </ul>
      ) : null}
      <div className="mt-auto flex items-center justify-between gap-3 pt-4">
        <span className="text-sm font-medium text-navy-800">{price}</span>
        <Link to={`/services/detail/${service.id}`} className="inline-flex items-center gap-1 text-sm font-medium text-royal-700 hover:underline">
          Explore <ArrowRight className="h-3.5 w-3.5" />
        </Link>
      </div>
    </Card>
  );
}

export function ProductCard({ product }: { product: Product }) {
  const { add } = useCart();
  return (
    <Card className="flex h-full flex-col overflow-hidden">
      <div className="aspect-[4/3] overflow-hidden bg-navy-100">
        <AssetImage src={product.image_url} alt={product.name} className="h-full w-full" />
      </div>
      <div className="flex flex-1 flex-col p-4">
        <p className="text-[11px] font-medium uppercase tracking-wide text-navy-400">{product.category}</p>
        <h3 className="mt-1 font-serif text-base font-semibold text-navy-950">{product.name}</h3>
        <p className="mt-1 line-clamp-2 text-sm text-navy-500">{product.description}</p>
        <div className="mt-auto pt-3">
          <div className="flex items-center justify-between gap-2">
            <span className="font-semibold text-navy-900">{currency(product.price, product.currency)}</span>
            <Badge tone={product.in_stock ? 'success' : 'danger'}>{product.in_stock ? `${product.stock_quantity} in stock` : 'Out of stock'}</Badge>
          </div>
          <Button
            size="sm"
            className="mt-3 w-full"
            disabled={!product.in_stock}
            onClick={() => add(product)}
          >
            <ShoppingCart className="h-3.5 w-3.5" /> Add to cart
          </Button>
        </div>
      </div>
    </Card>
  );
}

export function PublicationCard({ publication }: { publication: Publication }) {
  return (
    <Card className="group flex h-full flex-col overflow-hidden">
      <Link to={`/publications/${publication.id}`} className="block aspect-[16/9] overflow-hidden bg-navy-100">
        <AssetImage src={publication.image_url} alt={publication.title} className="h-full w-full transition duration-500 group-hover:scale-[1.03]" />
      </Link>
      <div className="flex flex-1 flex-col p-4">
        <div className="flex items-center gap-2 text-xs text-navy-400">
          <span className="font-medium uppercase tracking-wide text-royal-600">{titleCase(publication.kind)}</span>
          <span>·</span>
          <span>{formatDate(publication.published_at)}</span>
        </div>
        <h3 className="mt-2 font-serif text-lg font-semibold leading-snug text-navy-950">
          <Link to={`/publications/${publication.id}`} className="hover:text-royal-700">
            {publication.title}
          </Link>
        </h3>
        <p className="mt-1.5 line-clamp-3 text-sm leading-relaxed text-navy-500">{publication.excerpt}</p>
        <div className="mt-auto flex items-center justify-between pt-4 text-xs text-navy-400">
          <span>{publication.author ?? 'GIRA Institute'}</span>
          <span className="inline-flex items-center gap-1">
            <Users className="h-3 w-3" /> {publication.views_count} views
          </span>
        </div>
      </div>
    </Card>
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
    <div className="rounded-xl border border-dashed border-navy-200 py-16 text-center text-sm text-navy-500">
      <MapPin className="mx-auto mb-2 h-5 w-5 text-navy-300" />
      {title}
    </div>
  );
}
