import type * as React from 'react';
import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import {
  ArrowLeft,
  ArrowRight,
  ArrowUpRight,
  CheckCircle2,
  ChevronDown,
  Clock,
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
import { useApi, useDebounced } from '../../lib/hooks';
import type { Category, Course, Paginated, Product, Publication, Service } from '../../types';
import { AssetImage, EmptyBlock, ErrorBlock, LoadingBlock } from '../../components/common';
import { CourseCard, ProductCard, PublicationCard, ServiceCard } from '../../components/cards';
import { openWhatsApp, WHATSAPP_CONTACTS } from '../../components/WhatsAppLinks';
import { Alert, Button, Field, Input, Select, Textarea, cn } from '../../components/ui';
import { ArrowLink, Eyebrow, PageHero } from '../../components/editorial';
import { Reveal } from '../../components/motion';

function servicePrice(service: Service): string {
  if (service.base_price !== null) return currency(service.base_price, service.currency);
  if (service.price_min !== null) {
    return `${currency(service.price_min, service.currency)} – ${currency(service.price_max ?? service.price_min, service.currency)}`;
  }
  return 'Fee on assessment';
}

function normalizeServiceCategory(value: string): string {
  return value.toLowerCase().replace(/[^a-z0-9]/g, '');
}

function CatalogSearch({
  value,
  onChange,
  onSubmit,
  placeholder,
  label,
}: {
  value: string;
  onChange: (value: string) => void;
  onSubmit: () => void;
  placeholder: string;
  label: string;
}) {
  return (
    <form
      role="search"
      className="flex max-w-2xl items-center gap-3 border-b border-ink/25 pb-3"
      onSubmit={(event) => {
        event.preventDefault();
        onSubmit();
      }}
    >
      <Search className="h-5 w-5 shrink-0 text-ink/35" strokeWidth={1.5} />
      <input
        value={value}
        onChange={(event) => onChange(event.target.value)}
        placeholder={placeholder}
        aria-label={label}
        className="min-w-0 flex-1 bg-transparent py-1 font-display text-lg text-ink outline-none placeholder:text-ink/30 sm:text-xl"
      />
      <button type="submit" className="eyebrow shrink-0 text-brass-600 transition hover:text-ink">
        Search
      </button>
    </form>
  );
}

function FilterSelect({
  label,
  value,
  onChange,
  children,
}: {
  label: string;
  value: string;
  onChange: (value: string) => void;
  children: React.ReactNode;
}) {
  return (
    <label className="block">
      <span className="eyebrow text-ink/35">{label}</span>
      <select
        value={value}
        onChange={(event) => onChange(event.target.value)}
        className="mt-1 block w-full min-w-[8.5rem] border-b border-ink/20 bg-transparent py-1.5 pr-8 text-sm text-ink focus:border-brass-500 focus:outline-none focus:ring-0"
      >
        {children}
      </select>
    </label>
  );
}

function PaginationBar({ page, pages, onChange }: { page: number; pages: number; onChange: (page: number) => void }) {
  if (pages <= 1) return null;
  return (
    <nav className="mt-12 flex items-center justify-between border-t border-ink/15 pt-5" aria-label="Pagination">
      <p className="font-mono text-[10px] uppercase tracking-[0.16em] text-ink/40">
        Page {page} of {pages}
      </p>
      <div className="flex gap-2">
        <button
          type="button"
          onClick={() => onChange(page - 1)}
          disabled={page <= 1}
          className="border border-ink/20 px-4 py-2 text-xs font-medium text-ink transition hover:border-ink/60 disabled:opacity-30"
        >
          Previous
        </button>
        <button
          type="button"
          onClick={() => onChange(page + 1)}
          disabled={page >= pages}
          className="border border-ink/20 px-4 py-2 text-xs font-medium text-ink transition hover:border-ink/60 disabled:opacity-30"
        >
          Next
        </button>
      </div>
    </nav>
  );
}

function ServiceRow({ service, index }: { service: Service; index: number }) {
  return (
    <Link
      to={service.url ?? `/services/detail/${service.id}`}
      className="group grid gap-4 border-b border-ink/15 py-7 transition-colors duration-500 hover:bg-paper/60 md:grid-cols-12 md:items-start md:gap-6 md:px-2"
    >
      <span className="font-mono text-[10px] text-brass-600 md:col-span-1 md:pt-2">{String(index + 1).padStart(2, '0')}</span>
      <div className="md:col-span-7">
        <p className="eyebrow text-ink/35">{service.category?.name ?? 'Advisory'}</p>
        <h2 className="mt-2 font-display text-2xl leading-tight text-ink transition group-hover:translate-x-1">{service.title}</h2>
        <p className="mt-2 line-clamp-2 max-w-2xl text-sm leading-relaxed text-ink/55">{service.summary}</p>
      </div>
      <div className="md:col-span-3">
        <p className="font-mono text-xs text-ink/70">{servicePrice(service)}</p>
        <p className="mt-1 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/35">{service.duration ?? 'Scope-based'}</p>
      </div>
      <div className="flex md:col-span-1 md:justify-end">
        <ArrowUpRight
          className="h-5 w-5 text-ink/30 transition duration-500 ease-editorial group-hover:-translate-y-1 group-hover:translate-x-1 group-hover:text-brass-600"
          strokeWidth={1.5}
        />
      </div>
    </Link>
  );
}

export function CoursesPage() {
  const [params, setParams] = useSearchParams();
  const page = Number(params.get('page') ?? 1) || 1;
  const [filters, setFilters] = useState({
    q: params.get('q') ?? '',
    category: params.get('category') ?? '',
    level: params.get('level') ?? '',
    mode: params.get('mode') ?? '',
    max_price: params.get('max_price') ?? '',
  });
  const [search, setSearch] = useState(filters.q);
  const debouncedSearch = useDebounced(search, 350);

  useEffect(() => {
    const next = debouncedSearch.trim();
    if (next === filters.q) return;
    const merged = { ...filters, q: next };
    setFilters(merged);
    setParams({ ...merged, page: '1' }, { replace: true });
  }, [debouncedSearch, filters, setParams]);
  useEffect(() => setSearch(filters.q), [filters.q]);

  const path = `/courses${queryString({ ...filters, q: params.get('q'), page, per_page: 9 })}`;
  const { data, loading, error, reload } = useApi<Paginated<Course>>(path, [path]);
  const categories = useApi<Category[]>('/course-categories');

  const apply = (next: Partial<typeof filters>) => {
    const merged = { ...filters, ...next };
    setFilters(merged);
    setParams({ ...merged, page: '1' });
  };

  const total = data?.meta.total ?? 0;
  const items = data?.items ?? [];

  return (
    <div>
      <PageHero
        index="Study / 01"
        eyebrow="Professional training"
        title={
          <>
            Professional <em className="italic text-ink">programmes.</em>
          </>
        }
        lead="Accredited short courses for professionals and institutions, delivered online or in person."
        meta={[
          { label: 'Catalogue', value: `${total} published programme${total === 1 ? '' : 's'}` },
          { label: 'Delivery', value: 'Online · In person · Hybrid' },
        ]}
      >
        <CatalogSearch
          value={search}
          onChange={setSearch}
          onSubmit={() => apply({ q: search })}
          placeholder="Search the programme catalogue…"
          label="Search courses"
        />
      </PageHero>

      <section className="border-b border-ink/10 bg-paper-light">
        <div className="shell flex flex-col gap-5 py-5 lg:flex-row lg:items-end lg:justify-between">
          <div className="flex flex-wrap items-end gap-x-7 gap-y-4">
            <FilterSelect label="Category" value={params.get('category') ?? ''} onChange={(value) => apply({ category: value })}>
              <option value="">All categories</option>
              {(categories.data ?? []).map((category) => (
                <option key={category.id} value={category.id}>
                  {category.name} ({category.course_count ?? 0})
                </option>
              ))}
            </FilterSelect>
            <FilterSelect label="Level" value={params.get('level') ?? ''} onChange={(value) => apply({ level: value })}>
              <option value="">All levels</option>
              {['beginner', 'intermediate', 'advanced'].map((level) => (
                <option key={level} value={level}>
                  {titleCase(level)}
                </option>
              ))}
            </FilterSelect>
            <FilterSelect label="Delivery" value={params.get('mode') ?? ''} onChange={(value) => apply({ mode: value })}>
              <option value="">All modes</option>
              <option value="online">Online</option>
              <option value="physical">In person</option>
              <option value="hybrid">Hybrid</option>
            </FilterSelect>
            <label className="block">
              <span className="eyebrow text-ink/35">Maximum fee (RWF)</span>
              <input
                type="number"
                min={0}
                value={params.get('max_price') ?? ''}
                onChange={(event) => apply({ max_price: event.target.value })}
                placeholder="Any"
                className="mt-1 block w-28 border-b border-ink/20 bg-transparent py-1.5 text-sm text-ink placeholder:text-ink/30 focus:border-brass-500 focus:outline-none"
              />
            </label>
            <button
              type="button"
              onClick={() => {
                setSearch('');
                setFilters({ q: '', category: '', level: '', mode: '', max_price: '' });
                setParams({});
              }}
              className="eyebrow pb-2 text-brass-600 transition hover:text-ink"
            >
              Clear filters
            </button>
          </div>
          <p className="font-mono text-[10px] uppercase tracking-[0.16em] text-ink/40">
            {data ? `${data.meta.total} programme${data.meta.total === 1 ? '' : 's'}` : 'Loading catalogue'}
          </p>
        </div>
      </section>

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell">
          {loading ? (
            <LoadingBlock />
          ) : error ? (
            <ErrorBlock message={error} onRetry={reload} />
          ) : items.length === 0 ? (
            <EmptyBlock title="No courses match these filters" description="Adjust the filters or search for a different topic." />
          ) : (
            <>
              <div className="grid gap-x-8 gap-y-12 sm:grid-cols-2 xl:grid-cols-3">
                {items.map((course, index) => (
                  <Reveal key={course.id} delay={(index % 3) * 70} className="h-full">
                    <CourseCard course={course} />
                  </Reveal>
                ))}
              </div>
              <PaginationBar
                page={data?.meta.page ?? 1}
                pages={data?.meta.pages ?? 1}
                onChange={(next) => {
                  setParams({ ...filters, page: String(next) });
                  window.scrollTo({ top: 0, behavior: 'smooth' });
                }}
              />
            </>
          )}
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
  const { data: course, loading, error } = useApi<Course>(
    /^[a-z0-9][a-z0-9-]*$/i.test(courseKey) ? `/courses/${courseKey}` : null,
  );

  if (loading) return <LoadingBlock className="min-h-[50vh]" />;
  if (error || !course) {
    return (
      <div className="mx-auto max-w-3xl px-6 py-10">
        <ErrorBlock message={error ?? 'Course not found.'} />
      </div>
    );
  }

  const curriculum = course.curriculum ?? [];

  const enroll = () => {
    if (!user) {
      navigate(`/login?next=${encodeURIComponent(`/checkout/${course.slug ?? course.id}`)}`);
      return;
    }
    navigate(`/checkout/${course.slug ?? course.id}`);
  };

  return (
    <div>
      <section className="relative overflow-hidden bg-sky-500 text-ink">
        <div className="pointer-events-none absolute inset-0 blueprint opacity-30" aria-hidden="true" />
        <div className="shell relative py-8 lg:py-10">
          <Link to="/courses" className="eyebrow inline-flex items-center gap-2 text-ink/80 transition hover:text-ink">
            <ArrowLeft className="h-3.5 w-3.5" /> All programmes
          </Link>

          <div className="mt-8 grid gap-10 lg:grid-cols-12 lg:gap-12">
            <div className="lg:col-span-8">
              <p className="eyebrow text-ink/80">{course.category?.name ?? 'Professional training'}</p>
              <h1 className="mt-4 display-1 max-w-3xl text-ink">{course.title}</h1>
              <p className="mt-5 max-w-2xl lead text-ink">{course.summary}</p>
            </div>

            <div className="lg:col-span-4">
              <div className="bg-paper p-6 text-ink shadow-lift">
                <p className="eyebrow text-ink/40">Course fee</p>
                <p className="mt-2 font-display text-3xl text-ink">{currency(course.price, course.currency)}</p>
                <p className="mt-1 text-xs text-ink/45">
                  {course.enrollment_count ?? 0} enrolled · {curriculum.length} chapter{curriculum.length === 1 ? '' : 's'}
                </p>
                <Button className="mt-5 w-full" onClick={enroll}>
                  {user ? 'Enrol in this course' : 'Sign in to enrol'} <ArrowRight className="h-4 w-4" />
                </Button>
                <p className="mt-3 text-center text-[10px] leading-relaxed text-ink/40">
                  Mobile Money or bank transfer · confirmed by institute staff
                </p>
                <ul className="mt-5 space-y-2.5 border-t border-ink/10 pt-4 text-xs text-ink/60">
                  {[
                    'Lifetime access to course materials',
                    'Assessments scored on the server',
                    'Certificate on successful completion',
                  ].map((item) => (
                    <li key={item} className="flex items-start gap-2">
                      <CheckCircle2 className="mt-0.5 h-3.5 w-3.5 shrink-0 text-brass-600" strokeWidth={1.5} /> {item}
                    </li>
                  ))}
                </ul>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="border-b border-ink/10 bg-paper">
        <div className="shell grid grid-cols-2 gap-4 py-5 sm:grid-cols-4">
          {[
            { icon: <Clock className="h-3.5 w-3.5" />, label: 'Duration', value: course.duration ?? 'Flexible' },
            { icon: <Users className="h-3.5 w-3.5" />, label: 'Level', value: titleCase(course.level ?? 'Professional') },
            { icon: <MapPin className="h-3.5 w-3.5" />, label: 'Delivery', value: titleCase(course.delivery_mode) },
            { icon: <CheckCircle2 className="h-3.5 w-3.5" />, label: 'Curriculum', value: `${curriculum.length} chapters` },
          ].map((item) => (
            <div key={item.label} className="flex items-start gap-2.5">
              <span className="mt-0.5 text-brass-600">{item.icon}</span>
              <div>
                <p className="eyebrow text-ink/35">{item.label}</p>
                <p className="mt-0.5 text-sm text-ink/80">{item.value}</p>
              </div>
            </div>
          ))}
        </div>
      </section>

      <section className="bg-paper-light py-9 lg:py-12">
        <div className="shell grid gap-12 lg:grid-cols-12">
          <div className="space-y-12 lg:col-span-8">
            <div>
              <Eyebrow className="text-brass-600">01 / Programme overview</Eyebrow>
              <h2 className="mt-3 display-2 max-w-2xl text-ink">What the programme covers</h2>
              <p className="mt-5 max-w-prose whitespace-pre-line text-[15px] leading-[1.85] text-ink/65">{course.description}</p>
            </div>

            {course.learning_objectives.length > 0 ? (
              <div className="border-t border-ink/15 pt-8">
                <Eyebrow className="text-brass-600">02 / Learning outcomes</Eyebrow>
                <h2 className="mt-3 display-3 text-ink">What you will be able to do</h2>
                <ul className="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                  {course.learning_objectives.map((objective, index) => (
                    <li key={objective} className="flex gap-3 text-sm leading-relaxed text-ink/65">
                      <span className="mt-0.5 font-mono text-[10px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                      {objective}
                    </li>
                  ))}
                </ul>
              </div>
            ) : null}

            <div className="border-t border-ink/15 pt-8">
              <Eyebrow className="text-brass-600">03 / Curriculum</Eyebrow>
              <h2 className="mt-3 display-3 text-ink">Course outline</h2>

              {curriculum.length === 0 ? (
                <p className="mt-5 text-sm leading-relaxed text-ink/55">
                  The detailed outline is being finalised. Contact the institute for the current syllabus.
                </p>
              ) : (
                <div className="mt-5 border-t border-ink/15">
                  {curriculum.map((chapter, index) => (
                    <details key={chapter.id} open={index === 0} className="group border-b border-ink/15">
                      <summary className="flex cursor-pointer list-none items-baseline gap-3 py-5 [&::-webkit-details-marker]:hidden sm:gap-4">
                        <span className="font-mono text-[10px] text-brass-600">
                          {String(chapter.number ?? index + 1).padStart(2, '0')}
                        </span>
                        <span className="flex-1 font-display text-lg leading-tight text-ink sm:text-xl">{chapter.title}</span>
                        <span className="hidden shrink-0 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/35 sm:block">
                          {chapter.lessons.length} lessons
                        </span>
                        <ChevronDown className="h-4 w-4 shrink-0 text-ink/40 transition-transform duration-300 group-open:rotate-180" />
                      </summary>
                      <div className="pb-5 pl-7 sm:pl-9">
                        {chapter.summary ? <p className="mb-3 text-sm leading-relaxed text-ink/55">{chapter.summary}</p> : null}
                        <ul className="space-y-2 text-sm text-ink/65">
                          {chapter.lessons.map((lesson) => (
                            <li key={lesson.id} className="flex items-start gap-2.5">
                              <span className="mt-2 h-1 w-1 shrink-0 rounded-full bg-brass-500" />
                              {lesson.title}
                            </li>
                          ))}
                          {chapter.subheaders.map((sub) => (
                            <li key={`sub-${sub.id}`} className="flex items-start gap-2.5 text-ink/45">
                              <span className="mt-2 h-1 w-1 shrink-0 rounded-full bg-ink/30" />
                              {sub.title}
                            </li>
                          ))}
                        </ul>
                      </div>
                    </details>
                  ))}
                </div>
              )}
            </div>
          </div>

          <aside className="lg:col-span-4">
            <div className="space-y-5 lg:sticky lg:top-28">
              {course.prerequisites ? (
                <div className="border-t border-ink/15 pt-4">
                  <Eyebrow className="text-ink/35">Prerequisites</Eyebrow>
                  <p className="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink/65">{course.prerequisites}</p>
                </div>
              ) : null}

              {course.target_audience ? (
                <div className="border-t border-ink/15 pt-4">
                  <Eyebrow className="text-ink/35">Who this is for</Eyebrow>
                  <p className="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink/65">{course.target_audience}</p>
                </div>
              ) : null}

              <div className="border border-ink/10 bg-paper p-6">
                <ShieldCheck className="h-5 w-5 text-brass-600" strokeWidth={1.5} />
                <p className="mt-3 font-display text-lg text-ink">Institutional enrolment</p>
                <p className="mt-2 text-sm leading-relaxed text-ink/55">
                  Enrolment is activated after the institute confirms your payment. You will receive a notification in
                  your portal.
                </p>
              </div>

              <div className="border-t border-ink/15 pt-4">
                <ArrowLink to="/contact">Speak to the institute</ArrowLink>
              </div>
            </div>
          </aside>
        </div>
      </section>
    </div>
  );
}

export function ServicesPage() {
  const [params, setParams] = useSearchParams();
  const q = params.get('q') ?? '';
  const category = params.get('category') ?? '';
  const [search, setSearch] = useState(q);
  const debouncedSearch = useDebounced(search, 350);

  useEffect(() => {
    const next = debouncedSearch.trim();
    if (next === q) return;
    setParams({ ...(category ? { category } : {}), ...(next ? { q: next } : {}) }, { replace: true });
  }, [debouncedSearch, q, category, setParams]);
  useEffect(() => setSearch(q), [q]);

  const path = `/services${queryString({ q, category })}`;
  const { data: services, loading, error, reload } = useApi<Service[]>(path, [path]);
  const { data: categories } = useApi<Category[]>('/service-categories');

  return (
    <div>
      <PageHero
        index="Advisory / 01"
        eyebrow="Advisory"
        title={
          <>
            Research and advisory <em className="italic text-ink">services.</em>
          </>
        }
        lead="Institutional research, evaluation, strategy and capacity support delivered by senior practitioners."
        meta={[
          { label: 'Portfolio', value: `${services?.length ?? 0} published services` },
          { label: 'Practice', value: 'Research · Evaluation · Strategy' },
        ]}
      >
        <CatalogSearch
          value={search}
          onChange={setSearch}
          onSubmit={() => setParams({ ...(category ? { category } : {}), ...(search ? { q: search } : {}) })}
          placeholder="Search advisory services…"
          label="Search advisory services"
        />
      </PageHero>

      <section className="border-b border-ink/10 bg-paper-light">
        <div className="shell flex flex-wrap items-center gap-x-7 gap-y-3 py-4">
          <button
            type="button"
            onClick={() => setParams(q ? { q } : {})}
            className={cn(
              'eyebrow border-b-2 pb-1 transition',
              !category ? 'border-brass-500 text-ink' : 'border-transparent text-ink/40 hover:text-ink',
            )}
          >
            All services
          </button>
          {(categories ?? []).map((item) => (
            <button
              key={item.id}
              type="button"
              onClick={() => setParams({ ...(q ? { q } : {}), category: item.slug ?? String(item.id) })}
              className={cn(
                'eyebrow border-b-2 pb-1 transition',
                category === (item.slug ?? String(item.id)) || category === String(item.id)
                  ? 'border-brass-500 text-ink'
                  : 'border-transparent text-ink/40 hover:text-ink',
              )}
            >
              {item.name} <span className="text-ink/25">({item.service_count})</span>
            </button>
          ))}
        </div>
      </section>

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell">
          {loading ? (
            <LoadingBlock />
          ) : error ? (
            <ErrorBlock message={error} onRetry={reload} />
          ) : (services ?? []).length === 0 ? (
            <EmptyBlock title="No services match this search" description="Try a broader term or select a different focus area." />
          ) : (
            <div className="border-t border-ink/15">
              {services?.map((service, index) => (
                <Reveal key={service.id} delay={Math.min(index, 5) * 50}>
                  <ServiceRow service={service} index={index} />
                </Reveal>
              ))}
            </div>
          )}
        </div>
      </section>
    </div>
  );
}

export function ServiceCategoryPage() {
  const { categorySlug: key } = useParams();
  const navigate = useNavigate();
  const categories = useApi<Category[]>('/service-categories');
  const routeKey = key ?? '';
  const normalizedKey = normalizeServiceCategory(routeKey);
  const category = (categories.data ?? []).find(
    (item) =>
      normalizeServiceCategory(item.name) === normalizedKey ||
      normalizeServiceCategory(item.slug ?? '') === normalizedKey ||
      String(item.id) === routeKey,
  );
  const serviceCategory = category ? normalizeServiceCategory(category.name) : routeKey;
  const { data, loading, error } = useApi<Service[]>(
    `/services?category=${encodeURIComponent(serviceCategory)}`,
    [serviceCategory],
  );

  useEffect(() => {
    const canonicalSlug = category ? normalizeServiceCategory(category.name) : '';
    if (canonicalSlug && routeKey !== canonicalSlug) {
      navigate(`/services/${canonicalSlug}`, { replace: true });
    }
  }, [category, navigate, routeKey]);

  return (
    <div>
      <PageHero
        tone="paper"
        index="Advisory / Focus area"
        eyebrow="Focus area"
        title={category?.name ?? 'Advisory services'}
        lead={category?.description ?? 'Services in this institutional focus area.'}
        meta={[{ label: 'Services', value: `${data?.length ?? 0} published` }]}
        aside={<ArrowLink to="/services">Advisory services</ArrowLink>}
      />

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell">
          {loading ? (
            <LoadingBlock />
          ) : error ? (
            <ErrorBlock message={error} />
          ) : (data ?? []).length === 0 ? (
            <EmptyBlock
              title="No published services in this area"
              description="Contact the institute to discuss a custom mandate."
              action={
                <Link to="/request-service">
                  <Button>Request a service</Button>
                </Link>
              }
            />
          ) : (
            <div className="grid gap-x-10 gap-y-2 md:grid-cols-2">
              {data?.map((service, index) => (
                <Reveal key={service.id} delay={(index % 2) * 70} className="h-full">
                  <ServiceCard service={service} />
                </Reveal>
              ))}
            </div>
          )}
        </div>
      </section>
    </div>
  );
}

export function ServiceDetailPage() {
  const { id, categorySlug, serviceSlug } = useParams();
  const navigate = useNavigate();
  const key = serviceSlug ?? id;
  const path = key
    ? `/services/${encodeURIComponent(key)}${categorySlug ? `?category=${encodeURIComponent(categorySlug)}` : ''}`
    : null;
  const { data: service, loading, error } = useApi<Service>(path);

  // Old /services/detail/:id links move to the readable canonical address.
  useEffect(() => {
    if (id && service?.url) navigate(service.url, { replace: true });
  }, [id, service?.url, navigate]);

  if (loading) return <LoadingBlock className="min-h-[50vh]" />;
  if (error || !service) {
    return (
      <div className="mx-auto max-w-3xl px-6 py-10">
        <ErrorBlock message={error ?? 'Service not found.'} />
      </div>
    );
  }

  return (
    <div>
      <section className="relative overflow-hidden bg-paper text-ink">
        <div className="pointer-events-none absolute inset-0 blueprint opacity-70" aria-hidden="true" />
        <div className="shell relative py-8 lg:py-10">
          <nav className="eyebrow flex items-center gap-2 text-ink/80" aria-label="Breadcrumb">
            <Link to="/services" className="transition hover:text-ink">
              Services
            </Link>
            <span aria-hidden="true">/</span>
            {service.category?.slug ? (
              <Link to={`/services/${normalizeServiceCategory(service.category.name)}`} className="transition hover:text-ink">
                {service.category.name}
              </Link>
            ) : (
              <span className="text-ink">{service.category?.name ?? 'Service'}</span>
            )}
          </nav>

          <div className="mt-8 grid gap-10 lg:grid-cols-12 lg:gap-12">
            <div className="lg:col-span-8">
              <p className="eyebrow text-ink/80">{service.category?.name ?? 'Advisory'}</p>
              <h1 className="mt-4 display-1 max-w-3xl text-ink">{service.title}</h1>
              <p className="mt-5 max-w-2xl lead text-ink">{service.summary}</p>
              <div className="mt-8 flex flex-wrap gap-3">
                <Link
                  to={`/request-service?service=${service.id}`}
                  className="group inline-flex items-center gap-3 bg-ink px-6 py-3.5 text-sm font-medium text-paper transition hover:bg-brass-400 hover:text-ink"
                >
                  Request this service
                  <ArrowRight className="h-4 w-4 transition-transform duration-500 group-hover:translate-x-1" />
                </Link>
                <Link
                  to="/contact"
                  className="inline-flex items-center gap-3 border border-ink/30 px-6 py-3.5 text-sm text-ink transition hover:border-ink/60 hover:bg-ink/5"
                >
                  Discuss a mandate <ArrowUpRight className="h-4 w-4" />
                </Link>
              </div>
            </div>

            <div className="lg:col-span-4">
              <div className="border border-ink/20 p-6">
                <p className="eyebrow text-ink/70">Indicative fee</p>
                <p className="mt-2 font-display text-3xl text-ink">{servicePrice(service)}</p>
                <p className="mt-2 text-xs leading-relaxed text-ink">
                  {service.pricing_notes ?? 'Final scope and fee are confirmed after review of your brief.'}
                </p>
                <dl className="mt-5 space-y-3 border-t border-ink/20 pt-4 text-sm">
                  <div className="flex justify-between gap-3">
                    <dt className="text-ink/70">Duration</dt>
                    <dd className="text-right text-ink">{service.duration ?? 'To be agreed'}</dd>
                  </div>
                  <div className="flex justify-between gap-3">
                    <dt className="text-ink/70">Delivery</dt>
                    <dd className="text-right capitalize text-ink">{service.delivery_method ?? 'Hybrid'}</dd>
                  </div>
                  <div className="flex justify-between gap-3">
                    <dt className="text-ink/70">Unit</dt>
                    <dd className="text-right capitalize text-ink">{service.pricing_unit ?? 'Project'}</dd>
                  </div>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="bg-paper-light py-9 lg:py-12">
        <div className="shell grid gap-12 lg:grid-cols-12">
          <div className="space-y-12 lg:col-span-8">
            <div>
              <Eyebrow className="text-brass-600">01 / Scope</Eyebrow>
              <h2 className="mt-3 display-2 max-w-2xl text-ink">Service scope</h2>
              <p className="mt-5 max-w-prose whitespace-pre-line text-[15px] leading-[1.85] text-ink/65">
                {service.description ?? service.summary}
              </p>
            </div>

            {service.features.length > 0 ? (
              <div className="border-t border-ink/15 pt-8">
                <Eyebrow className="text-brass-600">02 / Engagement</Eyebrow>
                <h2 className="mt-3 display-3 text-ink">What the engagement includes</h2>
                <ul className="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                  {service.features.map((feature, index) => (
                    <li key={feature} className="flex gap-3 text-sm leading-relaxed text-ink/65">
                      <span className="mt-0.5 font-mono text-[10px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                      {feature}
                    </li>
                  ))}
                </ul>
              </div>
            ) : null}

            {service.requirements ? (
              <div className="border-t border-ink/15 pt-8">
                <Eyebrow className="text-brass-600">03 / Client requirements</Eyebrow>
                <h2 className="mt-3 display-3 text-ink">What we need from you</h2>
                <p className="mt-4 max-w-prose whitespace-pre-line text-sm leading-relaxed text-ink/60">{service.requirements}</p>
              </div>
            ) : null}
          </div>

          <aside className="lg:col-span-4">
            <div className="border border-ink/10 bg-paper p-6 lg:sticky lg:top-28">
              <Eyebrow className="text-brass-600">How engagements begin</Eyebrow>
              <ol className="mt-5 space-y-5">
                {[
                  'Submit your project brief through the advisory office.',
                  'The office reviews scope, feasibility and requirements.',
                  'You receive a proposal and fee confirmation.',
                  'Work begins after engagement confirmation.',
                ].map((step, index) => (
                  <li key={step} className="flex gap-3">
                    <span className="font-mono text-[10px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                    <span className="text-sm leading-relaxed text-ink/60">{step}</span>
                  </li>
                ))}
              </ol>
              <Link to={`/request-service?service=${service.id}`} className="mt-6 block">
                <Button className="w-full">Submit a project brief</Button>
              </Link>
            </div>
          </aside>
        </div>
      </section>
    </div>
  );
}

export function ProductsPage() {
  const [params, setParams] = useSearchParams();
  const q = params.get('q') ?? '';
  const category = params.get('category') ?? '';
  const [search, setSearch] = useState(q);
  const debouncedSearch = useDebounced(search, 350);

  useEffect(() => {
    const next = debouncedSearch.trim();
    if (next === q) return;
    setParams({ ...(category ? { category } : {}), ...(next ? { q: next } : {}) }, { replace: true });
  }, [debouncedSearch, q, category, setParams]);
  useEffect(() => setSearch(q), [q]);

  const path = `/products${queryString({ q, category })}`;
  const { data, loading, error, reload } = useApi<{ items: Product[]; categories: string[] }>(path, [path]);
  const { lines, total, count, setQuantity, remove } = useCart();

  return (
    <div>
      <PageHero
        index="Store / 01"
        eyebrow="Institutional store"
        title={
          <>
            <em className="italic text-ink">learning materials</em>
          </>
        }
        lead="Curated publications and professional supplies for students, researchers and institutions."
        meta={[{ label: 'Catalogue', value: `${data?.items.length ?? 0} products on this view` }]}
      >
        <CatalogSearch
          value={search}
          onChange={setSearch}
          onSubmit={() => setParams({ ...(category ? { category } : {}), ...(search ? { q: search } : {}) })}
          placeholder="Search the institutional store…"
          label="Search products"
        />
      </PageHero>

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell grid gap-10 lg:grid-cols-[1fr_20rem] xl:grid-cols-[1fr_22rem]">
          <div>
            <div className="flex flex-wrap items-center gap-x-6 gap-y-2 border-b border-ink/10 pb-4">
              <button
                type="button"
                onClick={() => setParams(q ? { q } : {})}
                className={cn(
                  'eyebrow border-b-2 pb-1 transition',
                  !category ? 'border-brass-500 text-ink' : 'border-transparent text-ink/40 hover:text-ink',
                )}
              >
                All products
              </button>
              {(data?.categories ?? []).map((item) => (
                <button
                  key={item}
                  type="button"
                  onClick={() => setParams({ ...(q ? { q } : {}), category: item })}
                  className={cn(
                    'eyebrow border-b-2 pb-1 transition',
                    category === item ? 'border-brass-500 text-ink' : 'border-transparent text-ink/40 hover:text-ink',
                  )}
                >
                  {item}
                </button>
              ))}
            </div>

            <div className="mt-8">
              {loading ? (
                <LoadingBlock />
              ) : error ? (
                <ErrorBlock message={error} onRetry={reload} />
              ) : (data?.items.length ?? 0) === 0 ? (
                <EmptyBlock title="No products found" description="Try a different search or category." />
              ) : (
                <div className="grid gap-x-6 gap-y-10 sm:grid-cols-2 xl:grid-cols-3">
                  {data?.items.map((product, index) => (
                    <Reveal key={product.id} delay={(index % 3) * 70} className="h-full">
                      <ProductCard product={product} />
                    </Reveal>
                  ))}
                </div>
              )}
            </div>
          </div>

          <aside className="h-fit border border-ink/10 bg-paper p-5 lg:sticky lg:top-28">
            <div className="flex items-center justify-between border-b border-ink/10 pb-3">
              <p className="flex items-center gap-2 font-display text-lg text-ink">
                <ShoppingBag className="h-4 w-4" strokeWidth={1.5} /> Your cart
              </p>
              <span className="font-mono text-[10px] uppercase tracking-[0.14em] text-ink/40">{count} items</span>
            </div>

            {lines.length === 0 ? (
              <p className="mt-4 text-sm leading-relaxed text-ink/50">Your cart is empty. Add a product to continue.</p>
            ) : (
              <>
                <ul className="divide-y divide-ink/10">
                  {lines.map((line) => (
                    <li key={line.product.id} className="py-3">
                      <div className="flex items-start justify-between gap-2">
                        <p className="text-sm font-medium text-ink">{line.product.name}</p>
                        <button
                          type="button"
                          onClick={() => remove(line.product.id)}
                          className="text-ink/35 transition hover:text-red-600"
                          aria-label={`Remove ${line.product.name} from cart`}
                        >
                          <Trash2 className="h-3.5 w-3.5" />
                        </button>
                      </div>
                      <div className="mt-2 flex items-center justify-between gap-2">
                        <input
                          type="number"
                          min={1}
                          max={line.product.stock_quantity}
                          value={line.quantity}
                          onChange={(event) => setQuantity(line.product.id, Number(event.target.value))}
                          className="w-16 border border-ink/20 bg-transparent px-2 py-1 text-sm text-ink focus:border-brass-500 focus:outline-none"
                          aria-label={`Quantity for ${line.product.name}`}
                        />
                        <span className="font-mono text-sm text-ink/75">
                          {currency(line.product.price * line.quantity, line.product.currency)}
                        </span>
                      </div>
                    </li>
                  ))}
                </ul>
                <div className="mt-3 flex items-center justify-between border-t border-ink/15 pt-3 text-sm">
                  <span className="text-ink/50">Total</span>
                  <span className="font-mono text-ink">{currency(total)}</span>
                </div>
                <Link to="/checkout/products" className="mt-4 block">
                  <Button className="w-full">Proceed to checkout</Button>
                </Link>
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
  const page = Number(params.get('page') ?? 1) || 1;
  const q = params.get('q') ?? '';
  const category = params.get('category') ?? '';
  const [search, setSearch] = useState(q);
  const debouncedSearch = useDebounced(search, 350);

  useEffect(() => {
    const next = debouncedSearch.trim();
    if (next === q) return;
    setParams({ ...(category ? { category } : {}), ...(next ? { q: next } : {}), page: '1' }, { replace: true });
  }, [debouncedSearch, q, category, setParams]);
  useEffect(() => setSearch(q), [q]);

  const path = `/publications${queryString({ q, category, page, per_page: 9 })}`;
  const { data, loading, error, reload } = useApi<Paginated<Publication>>(path, [path]);

  const items = data?.items ?? [];
  const lead = items[0];
  const rest = items.slice(1);

  return (
    <div>
      <PageHero
        index="Knowledge / 01"
        eyebrow="Knowledge"
        title={
          <>
            Research, news and <em className="italic text-ink">commentary.</em>
          </>
        }
        lead="Institutional publications, research briefs, event records and analysis from GLOBAL faculty."
        meta={[{ label: 'Published', value: `${data?.meta.total ?? 0} entries` }]}
      >
        <CatalogSearch
          value={search}
          onChange={setSearch}
          onSubmit={() => setParams({ ...(category ? { category } : {}), ...(search ? { q: search } : {}), page: '1' })}
          placeholder="Search publications…"
          label="Search publications"
        />
      </PageHero>

      <section className="border-b border-ink/10 bg-paper-light">
        <div className="shell flex flex-wrap items-center gap-x-7 gap-y-3 py-4">
          <button
            type="button"
            onClick={() => setParams(q ? { q } : {})}
            className={cn(
              'eyebrow border-b-2 pb-1 capitalize transition',
              !category ? 'border-brass-500 text-ink' : 'border-transparent text-ink/40 hover:text-ink',
            )}
          >
            All
          </button>
          {[
            ['News', 'news'],
            ['Events', 'events'],
            ['Research', 'research'],
            ['Blog', 'blog'],
            ['Trade Briefs', 'trade-briefs'],
            ['Research Tips', 'research-tips'],
            ['Legal Tips', 'legal-tips'],
            ['Articles', 'articles'],
          ].map(([label, kind]) => (
            <button
              key={kind}
              type="button"
              onClick={() => setParams({ ...(q ? { q } : {}), category: kind })}
              className={cn(
                'eyebrow border-b-2 pb-1 capitalize transition',
                category === kind ? 'border-brass-500 text-ink' : 'border-transparent text-ink/40 hover:text-ink',
              )}
            >
              {label}
            </button>
          ))}
        </div>
      </section>

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell">
          {loading ? (
            <LoadingBlock />
          ) : error ? (
            <ErrorBlock message={error} onRetry={reload} />
          ) : items.length === 0 ? (
            <EmptyBlock title="No publications found" description="Try a different category or search term." />
          ) : (
            <>
              {lead ? (
                <article className="grid gap-8 border-b border-ink/15 pb-12 lg:grid-cols-12 lg:gap-12">
                  <Reveal className="lg:col-span-7">
                    <Link to={`/publications/${lead.id}`} className="img-mask block aspect-[16/10] bg-paper-dark">
                      <AssetImage src={lead.image_url} alt={lead.title} className="h-full w-full" />
                    </Link>
                  </Reveal>
                  <Reveal delay={100} className="flex flex-col justify-center lg:col-span-5">
                    <p className="font-mono text-[9px] uppercase tracking-[0.16em] text-ink/40">
                      <span className="text-brass-600">{titleCase(lead.kind)}</span> · {formatDate(lead.published_at)}
                    </p>
                    <h2 className="mt-4 display-2 text-ink">
                      <Link to={`/publications/${lead.id}`} className="link-underline">
                        {lead.title}
                      </Link>
                    </h2>
                    <p className="mt-4 line-clamp-4 text-sm leading-relaxed text-ink/55">{lead.excerpt}</p>
                    <p className="mt-5 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/35">
                      {lead.author ?? 'GLOBAL Institute'} · {lead.views_count} views
                    </p>
                    <div className="mt-5">
                      <ArrowLink to={`/publications/${lead.id}`}>Read publication</ArrowLink>
                    </div>
                  </Reveal>
                </article>
              ) : null}

              {rest.length > 0 ? (
                <div className="mt-12 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                  {rest.map((publication, index) => (
                    <Reveal key={publication.id} delay={(index % 3) * 70} className="h-full">
                      <PublicationCard publication={publication} />
                    </Reveal>
                  ))}
                </div>
              ) : null}

              <PaginationBar
                page={data?.meta.page ?? 1}
                pages={data?.meta.pages ?? 1}
                onChange={(next) =>
                  setParams({ ...(q ? { q } : {}), ...(category ? { category } : {}), page: String(next) })
                }
              />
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
  if (error || !publication) {
    return (
      <div className="mx-auto max-w-3xl px-6 py-10">
        <ErrorBlock message={error ?? 'Publication not found.'} />
      </div>
    );
  }

  const paragraphs = (publication.content ?? '')
    .split(/\n{2,}/)
    .map((paragraph) => paragraph.trim())
    .filter(Boolean);

  return (
    <article>
      <header className="relative overflow-hidden border-b border-ink/10 bg-paper">
        <div className="pointer-events-none absolute inset-0 blueprint opacity-60" aria-hidden="true" />
        <div className="shell-narrow relative py-8 lg:py-10">
          <Link to="/publications" className="eyebrow inline-flex items-center gap-2 text-ink/45 transition hover:text-ink">
            <ArrowLeft className="h-3.5 w-3.5" /> All publications
          </Link>
          <div className="mt-7 flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/40">
            <span className="text-brass-600">{titleCase(publication.kind)}</span>
            <span aria-hidden="true">·</span>
            <span>{formatDate(publication.published_at)}</span>
            <span aria-hidden="true">·</span>
            <span>{publication.author ?? 'GLOBAL Institute'}</span>
          </div>
          <h1 className="mt-4 display-1 max-w-4xl text-ink">{publication.title}</h1>
          <p className="mt-5 max-w-2xl lead text-ink/60">{publication.excerpt}</p>
        </div>
      </header>

      {publication.image_url ? (
        <div className="shell py-8">
          <div className="img-mask aspect-[21/9] bg-paper-dark">
            <AssetImage src={publication.image_url} alt={publication.title} className="h-full w-full" />
          </div>
        </div>
      ) : null}

      <div className="shell grid gap-10 py-8 lg:grid-cols-12 lg:gap-14 lg:py-12">
        <aside className="lg:col-span-3">
          <div className="border-t border-ink/15 pt-4 lg:sticky lg:top-28">
            <Eyebrow className="text-brass-600">Publication record</Eyebrow>
            <dl className="mt-4 space-y-3 text-sm">
              <div>
                <dt className="eyebrow text-ink/30">Type</dt>
                <dd className="mt-1 capitalize text-ink/70">{titleCase(publication.kind)}</dd>
              </div>
              <div>
                <dt className="eyebrow text-ink/30">Published</dt>
                <dd className="mt-1 text-ink/70">{formatDate(publication.published_at)}</dd>
              </div>
              <div>
                <dt className="eyebrow text-ink/30">Author</dt>
                <dd className="mt-1 text-ink/70">{publication.author ?? 'GLOBAL Institute'}</dd>
              </div>
              <div>
                <dt className="eyebrow text-ink/30">Record views</dt>
                <dd className="mt-1 text-ink/70">{publication.views_count}</dd>
              </div>
            </dl>
            <div className="mt-5 border-t border-ink/10 pt-4">
              <ArrowLink to="/publications">Back to the archive</ArrowLink>
            </div>
          </div>
        </aside>

        <div className="lg:col-span-8 lg:col-start-5">
          {paragraphs.length > 0 ? (
            <div className="prose-editorial max-w-prose">
              {paragraphs.map((paragraph, index) => (
                <p key={index}>{paragraph}</p>
              ))}
            </div>
          ) : (
            <p className="text-sm leading-relaxed text-ink/55">The full text of this publication is being prepared.</p>
          )}
        </div>
      </div>

      {(publication.related ?? []).length > 0 ? (
        <div className="border-t border-ink/10 bg-paper-light py-8 lg:py-10">
          <div className="shell">
            <div className="flex flex-wrap items-end justify-between gap-4">
              <div>
                <Eyebrow className="text-brass-600">Continue reading</Eyebrow>
                <h2 className="mt-3 display-2 text-ink">Related publications</h2>
              </div>
              <ArrowLink to="/publications">All publications</ArrowLink>
            </div>
            <div className="mt-10 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
              {publication.related?.map((item, index) => (
                <Reveal key={item.id} delay={(index % 3) * 70} className="h-full">
                  <PublicationCard publication={item} />
                </Reveal>
              ))}
            </div>
          </div>
        </div>
      ) : null}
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
      openWhatsApp(
        WHATSAPP_CONTACTS[0].number,
        `Hello, I submitted service request ${response.reference}. Please assist me with my request.`,
      );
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
      <PageHero
        tone="paper"
        index="Advisory / Brief"
        eyebrow="Advisory"
        title={
          <>
            Submit a <em className="italic text-ink">project brief.</em>
          </>
        }
        lead="Tell us what your institution needs. The advisory office reviews every brief and responds with scope and fee guidance."
        aside={<ArrowLink to="/services" tone="paper">Review advisory services</ArrowLink>}
      />

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell grid gap-12 lg:grid-cols-12">
          <div className="lg:col-span-8">
            {!user ? (
              <Alert tone="info" className="mb-6">
                You can prepare a brief now, but you will be asked to{' '}
                <Link to="/login" className="font-medium underline">
                  sign in
                </Link>{' '}
                before it can be submitted.
              </Alert>
            ) : null}

            {result ? (
              <div className="border border-ink/10 bg-paper p-8 text-center sm:p-12">
                <CheckCircle2 className="mx-auto h-9 w-9 text-brass-600" strokeWidth={1.5} />
                <h1 className="mt-4 display-3 text-ink">Request received</h1>
                <p className="mx-auto mt-3 max-w-md text-sm leading-relaxed text-ink/55">
                  Your reference is <strong className="font-medium text-ink">{result.reference}</strong>. The advisory
                  office will review the brief and contact you through the portal.
                </p>
                <div className="mx-auto mt-5 max-w-md border border-ink/10 p-4 text-left">
                  <p className="text-sm font-medium text-ink">Need help with your request?</p>
                  <p className="mt-1 text-xs text-ink/55">A prepared WhatsApp message should open automatically. If it was blocked, use the button below.</p>
                  <Button
                    size="sm"
                    className="mt-3"
                    onClick={() => openWhatsApp(
                      WHATSAPP_CONTACTS[0].number,
                      `Hello, I submitted service request ${result.reference}. Please assist me with my request.`,
                    )}
                  >
                    Open WhatsApp
                  </Button>
                </div>
                <div className="mt-6 flex flex-wrap justify-center gap-3">
                  <Link to="/my-services">
                    <Button>Track my requests</Button>
                  </Link>
                  <Button variant="secondary" onClick={() => setResult(null)}>
                    Submit another
                  </Button>
                </div>
              </div>
            ) : (
              <form onSubmit={submit} className="border border-ink/10 bg-paper p-6 sm:p-9">
                {error ? <Alert tone="danger" className="mb-6">{error}</Alert> : null}

                <fieldset className="border-t border-ink/15 pt-5">
                  <legend className="eyebrow px-0 text-brass-600">01 — Engagement</legend>
                  <div className="mt-4 space-y-4">
                    <Field label="Service" required error={fields.service_id}>
                      <Select value={form.service_id} onChange={(event) => setForm({ ...form, service_id: event.target.value })} required>
                        <option value="">Select a service…</option>
                        {(services.data ?? []).map((service) => (
                          <option key={service.id} value={service.id}>
                            {service.name} — {service.title}
                          </option>
                        ))}
                      </Select>
                    </Field>
                    <Field label="Project title" required error={fields.title}>
                      <Input
                        value={form.title}
                        onChange={(event) => setForm({ ...form, title: event.target.value })}
                        required
                        minLength={5}
                        placeholder="e.g. Institutional evaluation framework review"
                      />
                    </Field>
                  </div>
                </fieldset>

                <fieldset className="mt-8 border-t border-ink/15 pt-5">
                  <legend className="eyebrow px-0 text-brass-600">02 — Scope</legend>
                  <div className="mt-4 space-y-4">
                    <Field
                      label="Project description"
                      required
                      error={fields.description}
                      hint="At least 20 characters. Describe the problem, context and intended outcome."
                    >
                      <Textarea
                        rows={7}
                        value={form.description}
                        onChange={(event) => setForm({ ...form, description: event.target.value })}
                        required
                        minLength={20}
                      />
                    </Field>
                    <Field label="Requirements or supporting information" error={fields.requirements}>
                      <Textarea
                        rows={4}
                        value={form.requirements}
                        onChange={(event) => setForm({ ...form, requirements: event.target.value })}
                      />
                    </Field>
                  </div>
                </fieldset>

                <fieldset className="mt-8 border-t border-ink/15 pt-5">
                  <legend className="eyebrow px-0 text-brass-600">03 — Timing</legend>
                  <div className="mt-4 grid gap-4 sm:grid-cols-2">
                    <Field label="Urgency">
                      <Select value={form.urgency} onChange={(event) => setForm({ ...form, urgency: event.target.value })}>
                        {['low', 'medium', 'high', 'urgent'].map((level) => (
                          <option key={level} value={level}>
                            {titleCase(level)}
                          </option>
                        ))}
                      </Select>
                    </Field>
                    <Field label="Indicative budget range">
                      <Input
                        value={form.budget_range}
                        onChange={(event) => setForm({ ...form, budget_range: event.target.value })}
                        placeholder="e.g. RWF 2–4 million"
                      />
                    </Field>
                  </div>
                  <div className="mt-4">
                    <Field label="Expected deadline" error={fields.deadline}>
                      <Input type="date" value={form.deadline} onChange={(event) => setForm({ ...form, deadline: event.target.value })} />
                    </Field>
                  </div>
                </fieldset>

                <div className="mt-8 flex flex-col gap-3 border-t border-ink/15 pt-5 sm:flex-row sm:items-center sm:justify-between">
                  <p className="max-w-xs text-xs leading-relaxed text-ink/45">
                    Submitting a brief does not create a binding engagement.
                  </p>
                  <Button type="submit" loading={busy}>
                    {user ? 'Submit project brief' : 'Sign in to submit'} <ArrowRight className="h-4 w-4" />
                  </Button>
                </div>
              </form>
            )}
          </div>

          <aside className="lg:col-span-4">
            <div className="border border-ink/10 bg-paper p-6 lg:sticky lg:top-28">
              <Eyebrow className="text-brass-600">What happens next</Eyebrow>
              <ol className="mt-5 space-y-5">
                {[
                  'Your brief reaches the advisory office.',
                  'Scope, feasibility and requirements are reviewed.',
                  'You receive a proposal and fee guidance.',
                  'Work begins after the engagement is confirmed.',
                ].map((step, index) => (
                  <li key={step} className="flex gap-3">
                    <span className="font-mono text-[10px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                    <span className="text-sm leading-relaxed text-ink/60">{step}</span>
                  </li>
                ))}
              </ol>
              <div className="mt-6 border-t border-ink/10 pt-4 text-xs leading-relaxed text-ink/45">
                The institute works with public institutions, development organisations, enterprises and academic
                partners.
              </div>
            </div>
          </aside>
        </div>
      </section>
    </div>
  );
}
