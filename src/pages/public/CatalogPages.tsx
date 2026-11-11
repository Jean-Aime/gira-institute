import type * as React from 'react';
import { useState } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import {
  ArrowLeft,
  ArrowRight,
  CheckCircle2,
  Clock,
  Filter,
  MapPin,
  Search,
  ShieldCheck,
  ShoppingBag,
  Trash2,
  Users,
} from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useCart } from '../../contexts/CartContext';
import { ApiError, api, queryString } from '../../lib/api';
import { currency, formatDate, titleCase } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import type { Category, Course, Paginated, Product, Publication, Service } from '../../types';
import { EmptyBlock, ErrorBlock, LoadingBlock, Pagination, SectionHeading } from '../../components/common';
import { CourseCard, ProductCard, PublicationCard, ServiceCard } from '../../components/cards';
import { Alert, Badge, Button, Card, Field, Input, Select, Textarea, cn } from '../../components/ui';

export function CoursesPage() {
  const [params, setParams] = useSearchParams();
  const page = Number(params.get('page') ?? 1);
  const [filters, setFilters] = useState({
    q: params.get('q') ?? '',
    category: params.get('category') ?? '',
    level: params.get('level') ?? '',
    mode: params.get('mode') ?? '',
    max_price: params.get('max_price') ?? '',
  });
  const [search, setSearch] = useState(filters.q);

  const path = `/courses${queryString({ ...filters, q: params.get('q'), page, per_page: 9 })}`;
  const { data, loading, error, reload } = useApi<Paginated<Course>>(path, [path]);
  const categories = useApi<Category[]>('/course-categories');

  const apply = (next: Partial<typeof filters>) => {
    const merged = { ...filters, ...next };
    setFilters(merged);
    setParams({ ...merged, page: '1' });
  };

  return (
    <div>
      <CatalogHeader eyebrow="Training" title="Professional programmes" description="Accredited short courses for professionals and institutions, delivered online or in person.">
        <form
          className="flex gap-2"
          onSubmit={(event) => {
            event.preventDefault();
            apply({ q: search });
          }}
        >
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-white/50" />
            <input
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              placeholder="Search courses…"
              className="w-full rounded-lg border border-white/20 bg-white/10 px-9 py-2.5 text-sm text-white placeholder:text-white/40 focus:border-gold-400 focus:outline-none"
            />
          </div>
          <Button type="submit" variant="gold">Search</Button>
        </form>
      </CatalogHeader>

      <section className="mx-auto max-w-7xl px-6 py-10">
        <div className="grid gap-8 lg:grid-cols-[240px_1fr]">
          <aside className="h-fit rounded-xl border border-navy-100 bg-white p-4 shadow-card">
            <p className="flex items-center gap-2 text-sm font-semibold text-navy-800"><Filter className="h-4 w-4" /> Refine</p>
            <div className="mt-4 space-y-4">
              <Field label="Category">
                <Select value={params.get('category') ?? ''} onChange={(event) => apply({ category: event.target.value })}>
                  <option value="">All categories</option>
                  {(categories.data ?? []).map((category) => (
                    <option key={category.id} value={category.id}>{category.name} ({category.course_count ?? 0})</option>
                  ))}
                </Select>
              </Field>
              <Field label="Level">
                <Select value={params.get('level') ?? ''} onChange={(event) => apply({ level: event.target.value })}>
                  <option value="">All levels</option>
                  {['beginner', 'intermediate', 'advanced'].map((level) => <option key={level} value={level}>{titleCase(level)}</option>)}
                </Select>
              </Field>
              <Field label="Delivery">
                <Select value={params.get('mode') ?? ''} onChange={(event) => apply({ mode: event.target.value })}>
                  <option value="">All modes</option>
                  <option value="online">Online</option>
                  <option value="physical">In person</option>
                  <option value="hybrid">Hybrid</option>
                </Select>
              </Field>
              <Field label="Maximum fee (RWF)">
                <Input type="number" min={0} value={params.get('max_price') ?? ''} onChange={(event) => apply({ max_price: event.target.value })} placeholder="Any" />
              </Field>
              <button
                type="button"
                onClick={() => {
                  setSearch('');
                  setFilters({ q: '', category: '', level: '', mode: '', max_price: '' });
                  setParams({});
                }}
                className="text-xs font-medium text-royal-700 hover:underline"
              >
                Clear all filters
              </button>
            </div>
          </aside>

          <div>
            {loading ? (
              <LoadingBlock />
            ) : error ? (
              <ErrorBlock message={error} onRetry={reload} />
            ) : (data?.items.length ?? 0) === 0 ? (
              <EmptyBlock title="No courses match these filters" description="Adjust the filters or search for a different topic." />
            ) : (
              <>
                <div className="mb-4 flex items-center justify-between text-sm text-navy-500">
                  <span>{data?.meta.total} course(s)</span>
                  <span>Page {data?.meta.page} of {data?.meta.pages}</span>
                </div>
                <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                  {data?.items.map((course) => <CourseCard key={course.id} course={course} />)}
                </div>
                <Pagination
                  page={data?.meta.page ?? 1}
                  pages={data?.meta.pages ?? 1}
                  onChange={(next) => {
                    setParams({ ...filters, page: String(next) });
                    window.scrollTo({ top: 0, behavior: ' smooth' as ScrollBehavior });
                  }}
                />
              </>
            )}
          </div>
        </div>
      </section>
    </div>
  );
}

export function CourseDetailPage() {
  const { id } = useParams();
  const { user } = useAuth();
  const navigate = useNavigate();
  const courseKey = String(id ?? '');
  const { data: course, loading, error } = useApi<Course>(/^[a-z0-9][a-z0-9-]*$/i.test(courseKey) ? `/courses/${courseKey}` : null);

  if (loading) return <LoadingBlock className="min-h-[50vh]" />;
  if (error || !course) return <div className="mx-auto max-w-3xl px-6 py-16"><ErrorBlock message={error ?? 'Course not found.'} /></div>;

  const enroll = () => {
    if (!user) {
      navigate(`/login?next=${encodeURIComponent(`/checkout/${course.slug ?? course.id}`)}`);
      return;
    }
    navigate(`/checkout/${course.slug ?? course.id}`);
  };

  return (
    <div>
      <section className="border-b border-navy-100 bg-navy-950 py-10 text-white">
        <div className="mx-auto grid max-w-7xl gap-8 px-6 lg:grid-cols-[1.4fr_0.6fr]">
          <div>
            <Link to="/courses" className="inline-flex items-center gap-1 text-xs text-white/60 hover:text-white">
              <ArrowLeft className="h-3.5 w-3.5" /> All courses
            </Link>
            <p className="mt-4 text-xs font-semibold uppercase tracking-[0.16em] text-gold-400">{course.category?.name}</p>
            <h1 className="mt-2 font-serif text-3xl font-semibold leading-tight sm:text-4xl">{course.title}</h1>
            <p className="mt-3 max-w-2xl text-sm leading-relaxed text-white/65">{course.summary}</p>
            <div className="mt-5 flex flex-wrap gap-3 text-xs text-white/70">
              <span className="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-3 py-1"><Clock className="h-3.5 w-3.5" /> {course.duration ?? 'Flexible'}</span>
              <span className="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-3 py-1 capitalize"><Users className="h-3.5 w-3.5" /> {course.level ?? 'Professional'}</span>
              <span className="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-3 py-1 capitalize"><MapPin className="h-3.5 w-3.5" /> {course.delivery_mode}</span>
            </div>
          </div>
          <Card className="h-fit border-white/10 bg-white p-5">
            <p className="text-xs uppercase tracking-wide text-navy-400">Course fee</p>
            <p className="mt-1 font-serif text-3xl font-semibold text-navy-950">{currency(course.price, course.currency)}</p>
            <p className="mt-1 text-xs text-navy-500">{course.enrollment_count ?? 0} enrolled · {course.curriculum?.length ?? 0} chapters</p>
            <Button className="mt-4 w-full" onClick={enroll}>
              {user ? 'Enrol in this course' : 'Sign in to enrol'} <ArrowRight className="h-4 w-4" />
            </Button>
            <p className="mt-3 text-center text-[11px] text-navy-400">Mobile Money or bank transfer · confirmed by institute staff</p>
            <ul className="mt-4 space-y-2 border-t border-navy-100 pt-4 text-xs text-navy-600">
              {['Lifetime access to course materials', 'Assessments with backend scoring', 'Certificate on successful completion'].map((item) => (
                <li key={item} className="flex items-center gap-2"><CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> {item}</li>
              ))}
            </ul>
          </Card>
        </div>
      </section>

      <section className="mx-auto grid max-w-7xl gap-10 px-6 py-12 lg:grid-cols-[1.4fr_0.6fr]">
        <div className="space-y-8">
          <div>
            <h2 className="font-serif text-2xl font-semibold text-navy-950">Programme overview</h2>
            <p className="mt-2 whitespace-pre-line text-sm leading-relaxed text-navy-600">{course.description}</p>
          </div>
          {course.learning_objectives.length > 0 ? (
            <div>
              <h2 className="font-serif text-xl font-semibold text-navy-950">What you will be able to do</h2>
              <ul className="mt-3 grid gap-2 sm:grid-cols-2">
                {course.learning_objectives.map((objective) => (
                  <li key={objective} className="flex gap-2 text-sm text-navy-600"><CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-royal-600" /> {objective}</li>
                ))}
              </ul>
            </div>
          ) : null}
          <div>
            <h2 className="font-serif text-xl font-semibold text-navy-950">Course outline</h2>
            <div className="mt-3 space-y-2">
              {(course.curriculum ?? []).length === 0 ? (
                <p className="text-sm text-navy-500">The detailed outline is being finalised. Contact the institute for the current syllabus.</p>
              ) : (
                course.curriculum?.map((chapter) => (
                  <details key={chapter.id} className="rounded-lg border border-navy-100 bg-white p-4" open>
                    <summary className="cursor-pointer text-sm font-medium text-navy-800">
                      {chapter.number ? `Chapter ${chapter.number}: ` : ''}{chapter.title}
                      <span className="ml-2 text-xs font-normal text-navy-400">({chapter.lessons.length} lessons)</span>
                    </summary>
                    {chapter.summary ? <p className="mt-2 text-sm text-navy-500">{chapter.summary}</p> : null}
                    <ul className="mt-2 space-y-1 text-sm text-navy-600">
                      {chapter.lessons.map((lesson) => <li key={lesson.id} className="flex items-center gap-2"><span className="h-1 w-1 rounded-full bg-navy-300" /> {lesson.title}</li>)}
                      {chapter.subheaders.map((sub) => <li key={`s-${sub.id}`} className="flex items-center gap-2 text-navy-500"><span className="h-1 w-1 rounded-full bg-gold-400" /> {sub.title}</li>)}
                    </ul>
                  </details>
                ))
              )}
            </div>
          </div>
        </div>
        <aside className="space-y-4">
          {course.prerequisites ? (
            <Card className="p-5">
              <h3 className="font-serif text-lg font-semibold">Prerequisites</h3>
              <p className="mt-2 whitespace-pre-line text-sm text-navy-600">{course.prerequisites}</p>
            </Card>
          ) : null}
          {course.target_audience ? (
            <Card className="p-5">
              <h3 className="font-serif text-lg font-semibold">Who this is for</h3>
              <p className="mt-2 whitespace-pre-line text-sm text-navy-600">{course.target_audience}</p>
            </Card>
          ) : null}
          <Card className="bg-royal-50 p-5">
            <ShieldCheck className="h-5 w-5 text-royal-700" />
            <p className="mt-2 font-medium text-navy-900">Institutional enrolment</p>
            <p className="mt-1 text-sm text-navy-600">Enrolment is activated after the institute confirms your payment. You will receive a notification in your portal.</p>
          </Card>
        </aside>
      </section>
    </div>
  );
}

export function ServicesPage() {
  const [params, setParams] = useSearchParams();
  const q = params.get('q') ?? '';
  const category = params.get('category') ?? '';
  const [search, setSearch] = useState(q);
  const path = `/services${queryString({ q, category })}`;
  const { data: services, loading, error, reload } = useApi<Service[]>(path, [path]);
  const { data: categories } = useApi<Category[]>('/service-categories');

  return (
    <div>
      <CatalogHeader eyebrow="Advisory" title="Research and advisory services" description="Institutional research, evaluation, strategy and capacity support delivered by senior practitioners.">
        <form
          className="flex gap-2"
          onSubmit={(event) => {
            event.preventDefault();
            setParams({ ...(category ? { category } : {}), ...(search ? { q: search } : {}) });
          }}
        >
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-white/50" />
            <input
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              placeholder="Search advisory services…"
              className="w-full rounded-lg border border-white/20 bg-white/10 px-9 py-2.5 text-sm text-white placeholder:text-white/40 focus:border-gold-400 focus:outline-none"
            />
          </div>
          <Button type="submit" variant="gold">Search</Button>
        </form>
      </CatalogHeader>

      <section className="mx-auto max-w-7xl px-6 py-10">
        <div className="flex flex-wrap gap-2">
          <button
            type="button"
            onClick={() => setParams(q ? { q } : {})}
            className={cn('rounded-full border px-3 py-1.5 text-sm', !category ? 'border-royal-600 bg-royal-600 text-white' : 'border-navy-200 bg-white text-navy-600 hover:border-royal-300')}
          >
            All services
          </button>
          {(categories ?? []).map((item) => (
            <button
              key={item.id}
              type="button"
              onClick={() => setParams({ ...(q ? { q } : {}), category: String(item.id) })}
              className={cn('rounded-full border px-3 py-1.5 text-sm', category === String(item.id) ? 'border-royal-600 bg-royal-600 text-white' : 'border-navy-200 bg-white text-navy-600 hover:border-royal-300')}
            >
              {item.name} <span className="text-xs opacity-70">({item.service_count})</span>
            </button>
          ))}
        </div>

        <div className="mt-8">
          {loading ? (
            <LoadingBlock />
          ) : error ? (
            <ErrorBlock message={error} onRetry={reload} />
          ) : (services ?? []).length === 0 ? (
            <EmptyBlock title="No services match this search" description="Try a broader term or select a different focus area." />
          ) : (
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {services?.map((service) => <ServiceCard key={service.id} service={service} />)}
            </div>
          )}
        </div>
      </section>
    </div>
  );
}

export function ServiceCategoryPage() {
  const { id } = useParams();
  const { data, loading, error } = useApi<Service[]>(`/services?category=${id}`, [id]);
  const categories = useApi<Category[]>('/service-categories');
  const category = (categories.data ?? []).find((item) => String(item.id) === id);

  return (
    <div>
      <CatalogHeader
        eyebrow="Focus area"
        title={category?.name ?? 'Advisory services'}
        description={category?.description ?? 'Services in this institutional focus area.'}
      >
        <Link to="/services" className="text-sm font-medium text-white/80 hover:text-white">All advisory services →</Link>
      </CatalogHeader>
      <section className="mx-auto max-w-7xl px-6 py-10">
        {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} /> : (data ?? []).length === 0 ? (
          <EmptyBlock title="No published services in this area" description="Contact the institute to discuss a custom mandate." action={<Link to="/request-service"><Button>Request a service</Button></Link>} />
        ) : (
          <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{data?.map((service) => <ServiceCard key={service.id} service={service} />)}</div>
        )}
      </section>
    </div>
  );
}

export function ServiceDetailPage() {
  const { id } = useParams();
  const { data: service, loading, error } = useApi<Service>(`/services/${id}`);

  if (loading) return <LoadingBlock className="min-h-[50vh]" />;
  if (error || !service) return <div className="mx-auto max-w-3xl px-6 py-16"><ErrorBlock message={error ?? 'Service not found.'} /></div>;

  return (
    <div>
      <CatalogHeader eyebrow={service.category?.name ?? 'Advisory'} title={service.title} description={service.summary}>
        <Link to={`/request-service?service=${service.id}`}>
          <Button variant="gold">Request this service <ArrowRight className="h-4 w-4" /></Button>
        </Link>
      </CatalogHeader>
      <section className="mx-auto grid max-w-6xl gap-10 px-6 py-12 lg:grid-cols-[1.4fr_0.6fr]">
        <div className="space-y-7">
          <div>
            <h2 className="font-serif text-2xl font-semibold">Service scope</h2>
            <p className="mt-2 whitespace-pre-line text-sm leading-relaxed text-navy-600">{service.description ?? service.summary}</p>
          </div>
          {service.features.length > 0 ? (
            <div>
              <h2 className="font-serif text-xl font-semibold">What the engagement includes</h2>
              <ul className="mt-3 grid gap-2 sm:grid-cols-2">
                {service.features.map((feature) => (
                  <li key={feature} className="flex gap-2 text-sm text-navy-600"><CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-royal-600" /> {feature}</li>
                ))}
              </ul>
            </div>
          ) : null}
          {service.requirements ? (
            <div>
              <h2 className="font-serif text-xl font-semibold">Client requirements</h2>
              <p className="mt-2 whitespace-pre-line text-sm text-navy-600">{service.requirements}</p>
            </div>
          ) : null}
        </div>
        <aside className="space-y-4">
          <Card className="p-5">
            <p className="text-xs uppercase tracking-wide text-navy-400">Indicative fee</p>
            <p className="mt-1 font-serif text-2xl font-semibold text-navy-950">
              {service.base_price !== null
                ? currency(service.base_price, service.currency)
                : service.price_min !== null
                  ? `${currency(service.price_min, service.currency)} – ${currency(service.price_max ?? service.price_min, service.currency)}`
                  : 'Fee on assessment'}
            </p>
            <p className="mt-1 text-xs text-navy-500">{service.pricing_notes ?? 'Final scope and fee are confirmed after review of your brief.'}</p>
            <dl className="mt-4 space-y-2 border-t border-navy-100 pt-4 text-sm">
              <div className="flex justify-between gap-3"><dt className="text-navy-400">Duration</dt><dd className="text-navy-700">{service.duration ?? 'To be agreed'}</dd></div>
              <div className="flex justify-between gap-3"><dt className="text-navy-400">Delivery</dt><dd className="capitalize text-navy-700">{service.delivery_method ?? 'Hybrid'}</dd></div>
              <div className="flex justify-between gap-3"><dt className="text-navy-400">Unit</dt><dd className="capitalize text-navy-700">{service.pricing_unit ?? 'Project'}</dd></div>
            </dl>
            <Link to={`/request-service?service=${service.id}`}><Button className="mt-4 w-full">Submit a project brief</Button></Link>
          </Card>
          <Card className="bg-gold-50 p-5 text-sm text-navy-700">
            <p className="font-medium">How engagements begin</p>
            <ol className="mt-2 list-decimal space-y-1 pl-4 text-navy-600">
              <li>Submit your project brief.</li>
              <li>The advisory office reviews scope and feasibility.</li>
              <li>You receive a proposal and fee confirmation.</li>
              <li>Work begins after engagement confirmation.</li>
            </ol>
          </Card>
        </aside>
      </section>
    </div>
  );
}

export function ProductsPage() {
  const [params, setParams] = useSearchParams();
  const q = params.get('q') ?? '';
  const category = params.get('category') ?? '';
  const [search, setSearch] = useState(q);
  const path = `/products${queryString({ q, category })}`;
  const { data, loading, error, reload } = useApi<{ items: Product[]; categories: string[] }>(path, [path]);
  const { lines, total, count, setQuantity, remove } = useCart();

  return (
    <div>
      <CatalogHeader eyebrow="Institutional store" title="Books, tools and learning materials" description="Curated publications and professional supplies for students, researchers and institutions.">
        <form
          className="flex gap-2"
          onSubmit={(event) => {
            event.preventDefault();
            setParams({ ...(category ? { category } : {}), ...(search ? { q: search } : {}) });
          }}
        >
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-white/50" />
            <input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search products…" className="w-full rounded-lg border border-white/20 bg-white/10 px-9 py-2.5 text-sm text-white placeholder:text-white/40 focus:border-gold-400 focus:outline-none" />
          </div>
          <Button type="submit" variant="gold">Search</Button>
        </form>
      </CatalogHeader>

      <section className="mx-auto max-w-7xl px-6 py-10">
        <div className="grid gap-8 lg:grid-cols-[1fr_320px]">
          <div>
            <div className="flex flex-wrap gap-2">
              <button type="button" onClick={() => setParams(q ? { q } : {})} className={cn('rounded-full border px-3 py-1.5 text-sm', !category ? 'border-royal-600 bg-royal-600 text-white' : 'border-navy-200 bg-white text-navy-600')}>All products</button>
              {(data?.categories ?? []).map((item) => (
                <button key={item} type="button" onClick={() => setParams({ ...(q ? { q } : {}), category: item })} className={cn('rounded-full border px-3 py-1.5 text-sm', category === item ? 'border-royal-600 bg-royal-600 text-white' : 'border-navy-200 bg-white text-navy-600')}>
                  {item}
                </button>
              ))}
            </div>
            <div className="mt-6">
              {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (data?.items.length ?? 0) === 0 ? (
                <EmptyBlock title="No products found" description="Try a different search or category." />
              ) : (
                <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">{data?.items.map((product) => <ProductCard key={product.id} product={product} />)}</div>
              )}
            </div>
          </div>

          <aside className="h-fit rounded-xl border border-navy-100 bg-white p-4 shadow-card lg:sticky lg:top-24">
            <p className="flex items-center gap-2 font-serif text-lg font-semibold text-navy-950"><ShoppingBag className="h-4 w-4" /> Your cart <span className="text-sm font-normal text-navy-400">({count})</span></p>
            {lines.length === 0 ? (
              <p className="mt-3 text-sm text-navy-500">Your cart is empty. Add a product to continue.</p>
            ) : (
              <>
                <ul className="mt-3 divide-y divide-navy-50">
                  {lines.map((line) => (
                    <li key={line.product.id} className="py-2.5">
                      <div className="flex items-start justify-between gap-2">
                        <p className="text-sm font-medium text-navy-800">{line.product.name}</p>
                        <button type="button" onClick={() => remove(line.product.id)} className="text-navy-400 hover:text-red-600" aria-label="Remove item"><Trash2 className="h-3.5 w-3.5" /></button>
                      </div>
                      <div className="mt-1 flex items-center justify-between gap-2">
                        <input type="number" min={1} max={line.product.stock_quantity} value={line.quantity} onChange={(event) => setQuantity(line.product.id, Number(event.target.value))} className="w-16 rounded border border-navy-200 px-2 py-1 text-sm" aria-label={`Quantity for ${line.product.name}`} />
                        <span className="text-sm font-medium text-navy-700">{currency(line.product.price * line.quantity, line.product.currency)}</span>
                      </div>
                    </li>
                  ))}
                </ul>
                <div className="mt-3 flex items-center justify-between border-t border-navy-100 pt-3 text-sm font-semibold text-navy-900">
                  <span>Total</span><span>{currency(total)}</span>
                </div>
                <Link to="/checkout/products"><Button className="mt-3 w-full">Proceed to checkout</Button></Link>
              </>
            )}
          </aside>
        </div>
      </section>
    </div>
  );
}

export function PublicationsPage() {
  const [params, setParams] = useSearchParams();
  const page = Number(params.get('page') ?? 1);
  const q = params.get('q') ?? '';
  const category = params.get('category') ?? '';
  const [search, setSearch] = useState(q);
  const path = `/publications${queryString({ q, category, page, per_page: 9 })}`;
  const { data, loading, error, reload } = useApi<Paginated<Publication>>(path, [path]);

  return (
    <div>
      <CatalogHeader eyebrow="Knowledge" title="Research, news and commentary" description="Institutional publications, research briefs, event records and analysis from GIRA faculty.">
        <form className="flex gap-2" onSubmit={(event) => { event.preventDefault(); setParams({ ...(category ? { category } : {}), ...(search ? { q: search } : {}), page: '1' }); }}>
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-white/50" />
            <input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search publications…" className="w-full rounded-lg border border-white/20 bg-white/10 px-9 py-2.5 text-sm text-white placeholder:text-white/40 focus:border-gold-400 focus:outline-none" />
          </div>
          <Button type="submit" variant="gold">Search</Button>
        </form>
      </CatalogHeader>

      <section className="mx-auto max-w-7xl px-6 py-10">
        <div className="flex flex-wrap gap-2">
          <button type="button" onClick={() => setParams(q ? { q } : {})} className={cn('rounded-full border px-3 py-1.5 text-sm capitalize', !category ? 'border-royal-600 bg-royal-600 text-white' : 'border-navy-200 bg-white text-navy-600')}>All</button>
          {['news', 'events', 'research', 'blog'].map((kind) => (
            <button key={kind} type="button" onClick={() => setParams({ ...(q ? { q } : {}), category: kind })} className={cn('rounded-full border px-3 py-1.5 text-sm capitalize', category === kind ? 'border-royal-600 bg-royal-600 text-white' : 'border-navy-200 bg-white text-navy-600')}>{kind}</button>
          ))}
        </div>
        <div className="mt-6">
          {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error} onRetry={reload} /> : (data?.items.length ?? 0) === 0 ? (
            <EmptyBlock title="No publications found" description="Try a different category or search term." />
          ) : (
            <>
              <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{data?.items.map((publication) => <PublicationCard key={publication.id} publication={publication} />)}</div>
              <Pagination page={data?.meta.page ?? 1} pages={data?.meta.pages ?? 1} onChange={(next) => setParams({ ...(q ? { q } : {}), ...(category ? { category } : {}), page: String(next) })} />
            </>
          )}
        </div>
      </section>
    </div>
  );
}

export function PublicationDetailPage() {
  const { id } = useParams();
  const { data: publication, loading, error } = useApi<Publication>(`/publications/${id}`);

  if (loading) return <LoadingBlock className="min-h-[50vh]" />;
  if (error || !publication) return <div className="mx-auto max-w-3xl px-6 py-16"><ErrorBlock message={error ?? 'Publication not found.'} /></div>;

  return (
    <article>
      <div className="border-b border-navy-100 bg-white py-10">
        <div className="mx-auto max-w-3xl px-6">
          <Link to="/publications" className="inline-flex items-center gap-1 text-xs font-medium text-royal-700 hover:underline"><ArrowLeft className="h-3.5 w-3.5" /> All publications</Link>
          <div className="mt-4 flex items-center gap-2 text-xs text-navy-400">
            <Badge tone="info">{titleCase(publication.kind)}</Badge>
            <span>{formatDate(publication.published_at)}</span>
            <span>·</span>
            <span>{publication.author ?? 'GIRA Institute'}</span>
          </div>
          <h1 className="mt-3 font-serif text-3xl font-semibold leading-tight text-navy-950 sm:text-4xl">{publication.title}</h1>
          <p className="mt-3 text-base leading-relaxed text-navy-500">{publication.excerpt}</p>
        </div>
      </div>
      <div className="mx-auto max-w-3xl px-6 py-10">
        {publication.image_url ? <img src={publication.image_url.startsWith('/') ? publication.image_url : `/${publication.image_url}`} alt={publication.title} className="mb-8 w-full rounded-xl object-cover" /> : null}
        <div className="whitespace-pre-line text-[15px] leading-7 text-navy-700">{publication.content}</div>
        {(publication.related ?? []).length > 0 ? (
          <div className="mt-12 border-t border-navy-100 pt-8">
            <SectionHeading eyebrow="Continue reading" title="Related publications" />
            <div className="mt-4 grid gap-4 sm:grid-cols-2">{publication.related?.map((item) => <PublicationCard key={item.id} publication={item} />)}</div>
          </div>
        ) : null}
      </div>
    </article>
  );
}

export function RequestServicePage() {
  const [params] = useSearchParams();
  const { user } = useAuth();
  const navigate = useNavigate();
  const services = useApi<Service[]>('/services');
  const [form, setForm] = useState({
    service_id: params.get('service') ?? '',
    title: '',
    description: '',
    requirements: '',
    urgency: 'medium',
    budget_range: '',
    deadline: '',
  });
  const [result, setResult] = useState<{ id: number; reference: string } | null>(null);
  const [fields, setFields] = useState<Record<string, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    setFields({});
    try {
      const response = await api.post<{ id: number; reference: string }>('/me/service-requests', form);
      setResult(response);
      if (!user) navigate(`/login?next=${encodeURIComponent('/my-services')}`);
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
        setFields(err.fields);
      } else {
        setError('Your request could not be submitted.');
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <div>
      <CatalogHeader eyebrow="Advisory" title="Submit a project brief" description="Tell us what your institution needs. The advisory office reviews every brief and responds with scope and fee guidance.">
        <Link to="/services" className="text-sm text-white/70 hover:text-white">Browse services →</Link>
      </CatalogHeader>
      <section className="mx-auto max-w-3xl px-6 py-10">
        {!user ? (
          <Alert tone="info" className="mb-5">
            You can prepare a brief now, but you will be asked to <Link to="/login" className="font-medium underline">sign in</Link> before it can be submitted.
          </Alert>
        ) : null}
        {result ? (
          <Card className="p-8 text-center">
            <CheckCircle2 className="mx-auto h-10 w-10 text-emerald-600" />
            <h1 className="mt-3 font-serif text-2xl font-semibold">Request received</h1>
            <p className="mt-2 text-sm text-navy-500">Your reference is <strong>{result.reference}</strong>. The advisory office will review the brief and contact you through the portal.</p>
            <div className="mt-5 flex justify-center gap-2">
              <Link to="/my-services"><Button>Track my requests</Button></Link>
              <Button variant="secondary" onClick={() => setResult(null)}>Submit another</Button>
            </div>
          </Card>
        ) : (
          <Card className="p-6">
            <form onSubmit={submit} className="space-y-4">
              {error ? <Alert tone="danger">{error}</Alert> : null}
              <Field label="Service" required error={fields.service_id}>
                <Select value={form.service_id} onChange={(event) => setForm({ ...form, service_id: event.target.value })} required>
                  <option value="">Select a service…</option>
                  {(services.data ?? []).map((service) => <option key={service.id} value={service.id}>{service.name} — {service.title}</option>)}
                </Select>
              </Field>
              <Field label="Project title" required error={fields.title}>
                <Input value={form.title} onChange={(event) => setForm({ ...form, title: event.target.value })} required minLength={5} placeholder="e.g. Institutional evaluation framework review" />
              </Field>
              <Field label="Project description" required error={fields.description} hint="At least 20 characters. Describe the problem, context and intended outcome.">
                <Textarea rows={7} value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} required minLength={20} />
              </Field>
              <Field label="Requirements or supporting information" error={fields.requirements}>
                <Textarea rows={4} value={form.requirements} onChange={(event) => setForm({ ...form, requirements: event.target.value })} />
              </Field>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Urgency">
                  <Select value={form.urgency} onChange={(event) => setForm({ ...form, urgency: event.target.value })}>
                    {['low', 'medium', 'high', 'urgent'].map((level) => <option key={level} value={level}>{titleCase(level)}</option>)}
                  </Select>
                </Field>
                <Field label="Indicative budget range">
                  <Input value={form.budget_range} onChange={(event) => setForm({ ...form, budget_range: event.target.value })} placeholder="e.g. RWF 2–4 million" />
                </Field>
              </div>
              <Field label="Expected deadline" error={fields.deadline}>
                <Input type="date" value={form.deadline} onChange={(event) => setForm({ ...form, deadline: event.target.value })} />
              </Field>
              <div className="flex items-center justify-between gap-3 border-t border-navy-100 pt-4">
                <p className="text-xs text-navy-400">Submitting a brief does not create a binding engagement.</p>
                <Button type="submit" loading={busy}>{user ? 'Submit project brief' : 'Sign in to submit'}</Button>
              </div>
            </form>
          </Card>
        )}
      </section>
    </div>
  );
}

function CatalogHeader({ eyebrow, title, description, children }: { eyebrow: string; title: string; description: string; children?: React.ReactNode }) {
  return (
    <section className="bg-navy-950 py-12 text-white">
      <div className="mx-auto max-w-7xl px-6">
        <p className="text-xs font-semibold uppercase tracking-[0.18em] text-gold-400">{eyebrow}</p>
        <h1 className="mt-2 max-w-3xl font-serif text-3xl font-semibold sm:text-4xl">{title}</h1>
        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-white/65">{description}</p>
        {children ? <div className="mt-6 max-w-lg">{children}</div> : null}
      </div>
    </section>
  );
}
