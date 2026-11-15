import type * as React from 'react';
import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import {
  ArrowRight,
  ArrowUpRight,
  Building2,
  CheckCircle2,
  GraduationCap,
  Mail,
  MapPin,
  Phone,
  Play,
  Search,
  ShieldCheck,
  Users,
} from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useSite } from '../../contexts/SiteContext';
import { ApiError, api } from '../../lib/api';
import { formatDate, titleCase } from '../../lib/format';
import { useApi, useDebounced } from '../../lib/hooks';
import type { Course, Product, Publication, Service } from '../../types';
import { AssetImage, EmptyBlock, ErrorBlock, LoadingBlock, SocialLinks } from '../../components/common';
import { Alert, Button, Field, Input, Select, Textarea, cn } from '../../components/ui';
import { ArrowLink, Eyebrow, PageHero, SectionHead } from '../../components/editorial';
import { Counter, Reveal } from '../../components/motion';

const STAT_LABELS: Record<string, string> = {
  students: 'Learners served',
  courses: 'Professional courses',
  services: 'Advisory services',
  products: 'Institutional products',
  enrollments: 'Active enrollments',
  publications: 'Publications',
  team: 'Faculty & advisors',
};

function useSiteStats() {
  const { site } = useSite();
  const stats = site?.stats ?? {};
  return Object.entries(stats)
    .filter(([key]) => STAT_LABELS[key] || /^[a-z_]+$/.test(key))
    .slice(0, 4)
    .map(([key, value]) => ({ key, label: STAT_LABELS[key] ?? titleCase(key), value }));
}

const courseHref = (course: Course) => `/courses/${course.slug ?? course.id}`;

/** Accept the YouTube URL shapes stored by the admin, but only embed a real video. */
function youtubeVideoId(url: string | null | undefined): string | null {
  if (!url) return null;
  const match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{6,})/);
  return match?.[1] ?? null;
}

export function HomePage() {
  const { site, loading, error } = useSite();
  const stats = useSiteStats();
  const [previewCourse, setPreviewCourse] = useState<Course | null>(null);

  if (loading) return <LoadingBlock label="Loading the institute…" className="min-h-[60vh]" />;
  if (error || !site) {
    return (
      <div className="mx-auto max-w-3xl px-6 py-12">
        <ErrorBlock message={error ?? 'Institute information is unavailable.'} />
      </div>
    );
  }

  const settings = site.settings;
  const leadCourse = site.featured_courses[0];
  const leadPublication = site.latest_publications[0];
  const otherPublications = site.latest_publications.slice(1, 4);

  // The capability band carries the institution's active notice.
  const advertBanner = site.banners[0] ?? null;
  const advertLinkUrl = advertBanner?.link_url ?? '';
  const advertInternalLink = /^\/(?!\/)/.test(advertLinkUrl) ? advertLinkUrl : null;
  const advertExternalLink = /^https?:\/\//i.test(advertLinkUrl) ? advertLinkUrl : null;

  // hero_videos also contains Instagram and YouTube post links. Only URLs that
  // can actually be embedded are offered as films.
  const youtubeVideos = (site.videos ?? []).flatMap((video) => {
    const videoId = youtubeVideoId(video.youtube_url);
    // The hero-video table also carries the sport channel's clips; this section
    // is specifically the institute's research, learning and advisory film room.
    return videoId && !/sport/i.test(video.title) ? [{ ...video, videoId }] : [];
  });
  const featuredVideo = youtubeVideos[0] ?? null;
  const featuredVideoDescription = featuredVideo?.description?.replace(/\s+/g, ' ').trim() ?? '';
  const activeCourse = previewCourse ?? leadCourse;

  return (
    <div>
      <section className="relative flex min-h-[calc(100vh-4rem)] flex-col overflow-hidden bg-paper text-ink md:min-h-[calc(100vh-6.25rem)] lg:min-h-[calc(100vh-7.25rem)]">
        <img
          src="/PIC.png"
          alt=""
          aria-hidden="true"
          className="pointer-events-none absolute inset-0 h-full w-full object-cover"
        />
        <div
          className="pointer-events-none absolute inset-0 bg-gradient-to-r from-white/90 via-white/70 to-white/35"
          aria-hidden="true"
        />

        <div className="shell relative z-10 flex flex-1 flex-col justify-center">
          <div className="grid gap-10 py-8 lg:grid-cols-12 lg:gap-10 lg:py-12">
            <div className="lg:col-span-7">
              <div className="flex flex-wrap items-center gap-x-4 gap-y-2 font-mono text-[10px] uppercase tracking-[0.22em] text-ink/55">
                <span className="h-1.5 w-1.5 rounded-full bg-brass-400" aria-hidden="true" />
                <span>{settings.contact_address ?? 'Kigali, Rwanda'}</span>
                <span className="h-px w-10 bg-ink/25" aria-hidden="true" />
                <span>Research · Education · Advisory</span>
              </div>

              <h1 className="mt-8 display-1 text-ink">
                <span className="hero-line">
                  <span style={{ '--d': '60ms' } as React.CSSProperties}>Where evidence</span>
                </span>
                <span className="hero-line">
                  <span style={{ '--d': '170ms' } as React.CSSProperties}>becomes</span>
                </span>
                <span className="hero-line">
                  <span style={{ '--d': '290ms' } as React.CSSProperties} className="italic text-ink">
                    institutional practice.
                  </span>
                </span>
              </h1>

              <p className="mt-7 max-w-xl text-[15px] leading-relaxed text-ink/65">
                {settings.tagline ??
                  'GLOBAL Institute equips professionals, organisations and public institutions with the research, advisory support and professional training needed to act with confidence.'}
              </p>

              <div className="mt-9 flex flex-wrap items-center gap-3">
                <Link
                  to="/courses"
                  className="group inline-flex items-center gap-3 bg-ink px-6 py-3.5 text-sm font-medium text-paper transition hover:bg-brass-400 hover:text-ink"
                >
                  Explore programmes
                  <ArrowRight className="h-4 w-4 transition-transform duration-500 ease-editorial group-hover:translate-x-1" strokeWidth={1.75} />
                </Link>
                <Link
                  to="/services/advisoryservices"
                  className="group inline-flex items-center gap-3 bg-ink px-6 py-3.5 text-sm text-paper transition hover:bg-brass-400 hover:text-ink"
                >
                  Advisory services
                  <ArrowUpRight className="h-4 w-4 transition-transform duration-500 ease-editorial group-hover:-translate-y-0.5 group-hover:translate-x-0.5" strokeWidth={1.75} />
                </Link>
              </div>

              {stats.length > 0 ? (
                <dl className="mt-12 grid max-w-xl grid-cols-2 gap-x-8 gap-y-6 border-t border-ink/15 pt-6 sm:grid-cols-4">
                  {stats.map((stat, index) => (
                    <Reveal key={stat.key} delay={index * 80}>
                      <dt className="eyebrow text-ink/45">{stat.label}</dt>
                      <dd className="mt-1 font-display text-3xl text-ink">
                        <Counter value={stat.value} />
                      </dd>
                    </Reveal>
                  ))}
                </dl>
              ) : null}
            </div>

          </div>

        </div>
      </section>

      <section className="relative overflow-hidden border-b border-ink/10 bg-paper-light py-10 lg:py-14">
        <div className="pointer-events-none absolute inset-0 blueprint opacity-35" aria-hidden="true" />
        <div className="shell relative">
          <div className="grid gap-6 lg:grid-cols-12 lg:items-end">
            <div className="lg:col-span-7">
              <Reveal>
                <Eyebrow className="text-brass-600">The institute, in motion</Eyebrow>
              </Reveal>
              <Reveal delay={70}>
                <h2 className="mt-4 display-2 max-w-3xl text-ink">See the work behind the mandate.</h2>
              </Reveal>
            </div>
            <Reveal delay={120} className="lg:col-span-4 lg:col-start-9">
              <p className="text-sm leading-relaxed text-ink/60">
                A short film on how GLOBAL connects research, professional education and advisory practice for the
                institutions it serves.
              </p>
            </Reveal>
          </div>

          {featuredVideo ? (
            <div className="mt-10 grid gap-8 lg:grid-cols-12">
              <Reveal className="lg:col-span-8">
                <div className="group relative aspect-video overflow-hidden border border-ink/15 bg-ink shadow-lift">
                  <iframe
                    src={`https://www.youtube-nocookie.com/embed/${featuredVideo.videoId}?rel=0`}
                    title={featuredVideo.title}
                    className="absolute inset-0 h-full w-full"
                    loading="lazy"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    referrerPolicy="strict-origin-when-cross-origin"
                    allowFullScreen
                  />
                  <span className="pointer-events-none absolute left-0 top-0 bg-ink/90 px-3 py-1.5 font-mono text-[9px] uppercase tracking-[0.16em] text-paper/75">
                    GLOBAL / Film 01
                  </span>
                </div>
                <div className="mt-5 flex flex-col gap-5 border-t border-ink/15 pt-4 sm:flex-row sm:items-start sm:justify-between">
                  <div className="max-w-2xl">
                    <p className="eyebrow text-brass-600">Now showing</p>
                    <h3 className="mt-2 font-display text-2xl leading-tight text-ink">{featuredVideo.title}</h3>
                    {featuredVideoDescription ? (
                      <p className="mt-2 text-sm leading-relaxed text-ink/60">{featuredVideoDescription}</p>
                    ) : null}
                  </div>
                  <a
                    href={`https://www.youtube.com/watch?v=${featuredVideo.videoId}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex shrink-0 items-center gap-2 text-sm font-semibold text-ink transition hover:text-brass-700"
                  >
                    Watch on YouTube <ArrowUpRight className="h-4 w-4" />
                  </a>
                </div>
              </Reveal>

              <Reveal delay={120} className="lg:col-span-4">
                <div className="border-t border-ink/15 pt-4">
                  <div className="flex items-center justify-between gap-4">
                    <p className="eyebrow text-ink/50">The film room</p>
                    <Play className="h-4 w-4 text-brass-600" strokeWidth={1.5} />
                  </div>
                  <p className="mt-3 text-sm leading-relaxed text-ink/60">
                    Lectures, field notes and institutional conversations from the people doing the work.
                  </p>
                </div>

                {youtubeVideos.length > 1 ? (
                  <div className="mt-4 border-t border-ink/15">
                    {youtubeVideos.slice(1, 4).map((video) => (
                      <a
                        key={video.id}
                        href={`https://www.youtube.com/watch?v=${video.videoId}`}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="group flex items-center gap-3 border-b border-ink/15 py-3"
                      >
                        <AssetImage
                          src={`https://i.ytimg.com/vi/${video.videoId}/mqdefault.jpg`}
                          alt=""
                          className="h-14 w-24 shrink-0 bg-paper-dark"
                        />
                        <span className="min-w-0">
                          <span className="block truncate text-sm font-semibold text-ink transition group-hover:text-brass-700">
                            {video.title}
                          </span>
                          <span className="mt-1 block font-mono text-[9px] uppercase tracking-[0.16em] text-ink/40">
                            Watch film
                          </span>
                        </span>
                      </a>
                    ))}
                  </div>
                ) : (
                  <div className="mt-4 border-t border-ink/15">
                    {[
                      ['Read the mandate', '/about'],
                      ['Explore programmes', '/courses'],
                      ['Meet the faculty', '/about'],
                    ].map(([label, to]) => (
                      <Link
                        key={label}
                        to={to}
                        className="flex items-center justify-between gap-4 border-b border-ink/15 py-3 text-sm font-semibold text-ink transition hover:text-brass-700"
                      >
                        {label} <ArrowUpRight className="h-4 w-4 text-ink/30" />
                      </Link>
                    ))}
                  </div>
                )}

                <a
                  href={`https://www.youtube.com/watch?v=${featuredVideo.videoId}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="group mt-5 inline-flex items-center gap-2 text-xs font-semibold text-brass-700"
                >
                  Visit the institute on YouTube
                  <ArrowRight className="h-3.5 w-3.5 transition-transform duration-500 group-hover:translate-x-1" />
                </a>
              </Reveal>
            </div>
          ) : (
            <div className="mt-10 flex min-h-[18rem] flex-col justify-between border border-ink/15 bg-ink p-7 text-paper sm:p-9 lg:flex-row lg:items-end">
              <div className="max-w-xl">
                <p className="eyebrow text-brass-300">Film library</p>
                <p className="mt-4 font-display text-3xl leading-tight">The institute's film room is being prepared.</p>
                <p className="mt-3 text-sm leading-relaxed text-paper/60">
                  New films, lectures and field notes will appear here. In the meantime, explore the mandate and the
                  people behind it.
                </p>
              </div>
              <ArrowLink to="/about" tone="paper">
                About the institute
              </ArrowLink>
            </div>
          )}
        </div>
      </section>

      <section className="relative overflow-hidden border-b border-ink/10 bg-brass-400 py-8 text-ink lg:py-10">
        <div className="shell grid gap-8 lg:grid-cols-12 lg:items-stretch">
          <div className="lg:col-span-7">
            <div className="flex items-end justify-between gap-4 border-b border-ink/20 pb-3">
              <div>
                <p className="eyebrow text-ink/60">Institutional practice index</p>
                <p className="mt-2 font-display text-2xl leading-tight">Built around the work institutions actually do.</p>
              </div>
              <span className="hidden font-mono text-[9px] uppercase tracking-[0.18em] text-ink/45 sm:block">2026 / Portfolio</span>
            </div>
            <div className="mt-4 grid grid-cols-1 gap-x-8 sm:grid-cols-2">
              {site.focus_areas.slice(0, 8).map((area) => (
                <Link
                  key={area.id}
                  to={`/services/${area.slug ?? area.id}`}
                  className="group flex items-center justify-between gap-4 border-b border-ink/20 py-3 text-sm font-semibold transition hover:pl-1"
                >
                  <span>{area.name}</span>
                  <ArrowUpRight className="h-4 w-4 shrink-0 text-ink/35 transition group-hover:text-ink" strokeWidth={1.5} />
                </Link>
              ))}
            </div>
            <p className="mt-4 font-mono text-[9px] uppercase tracking-[0.17em] text-ink/55">
              Research · Professional education · Institutional advisory
            </p>
          </div>

          <div className="lg:col-span-5">
            {advertInternalLink ? (
              <Link to={advertInternalLink} className="group relative flex min-h-[22rem] flex-col justify-between overflow-hidden bg-ink p-7 text-paper">
                <div className="absolute inset-0">
                  <AssetImage src={advertBanner?.image_path} alt={advertBanner?.title ?? 'Institute announcement'} className="h-full w-full opacity-45 transition duration-700 group-hover:scale-[1.03] group-hover:opacity-55" />
                </div>
                <div className="absolute inset-0 bg-gradient-to-r from-ink via-ink/85 to-ink/25" aria-hidden="true" />
                <div className="relative flex items-center justify-between gap-4">
                  <span className="eyebrow text-brass-300">Institute notice</span>
                  <span className="font-mono text-[9px] uppercase tracking-[0.18em] text-paper/35">AD / 01</span>
                </div>
                <div className="relative max-w-sm">
                  <p className="font-display text-2xl leading-tight">{advertBanner?.title ?? 'Advertise with the institute'}</p>
                  <p className="mt-2 text-sm leading-relaxed text-paper/65">{advertBanner?.subtitle ?? 'Reach researchers, institutions and professionals across the GLOBAL network.'}</p>
                  <span className="mt-5 inline-flex items-center gap-2 text-xs font-semibold text-brass-200">Read the notice <ArrowRight className="h-3.5 w-3.5" /></span>
                </div>
              </Link>
            ) : advertExternalLink ? (
              <a href={advertExternalLink} target="_blank" rel="noopener noreferrer" className="group relative flex min-h-[22rem] flex-col justify-between overflow-hidden bg-ink p-7 text-paper">
                <div className="absolute inset-0">
                  <AssetImage src={advertBanner?.image_path} alt={advertBanner?.title ?? 'Institute announcement'} className="h-full w-full opacity-45 transition duration-700 group-hover:scale-[1.03] group-hover:opacity-55" />
                </div>
                <div className="absolute inset-0 bg-gradient-to-r from-ink via-ink/85 to-ink/25" aria-hidden="true" />
                <div className="relative flex items-center justify-between gap-4">
                  <span className="eyebrow text-brass-300">Institute notice</span>
                  <span className="font-mono text-[9px] uppercase tracking-[0.18em] text-paper/35">AD / 01</span>
                </div>
                <div className="relative max-w-sm">
                  <p className="font-display text-2xl leading-tight">{advertBanner?.title ?? 'Advertise with the institute'}</p>
                  <p className="mt-2 text-sm leading-relaxed text-paper/65">{advertBanner?.subtitle ?? 'Reach researchers, institutions and professionals across the GLOBAL network.'}</p>
                  <span className="mt-5 inline-flex items-center gap-2 text-xs font-semibold text-brass-200">Read the notice <ArrowUpRight className="h-3.5 w-3.5" /></span>
                </div>
              </a>
            ) : (
              <Link to="/contact" className="group relative flex min-h-[22rem] flex-col justify-between overflow-hidden bg-ink p-7 text-paper">
                <div className="pointer-events-none absolute inset-0 blueprint-dark opacity-50" aria-hidden="true" />
                <div className="relative flex items-center justify-between gap-4">
                  <span className="eyebrow text-brass-300">Advertise with GLOBAL</span>
                  <span className="font-mono text-[9px] uppercase tracking-[0.18em] text-paper/35">AD / 02</span>
                </div>
                <div className="relative max-w-sm">
                  <p className="font-display text-2xl leading-tight">Put your work in front of an evidence-led audience.</p>
                  <p className="mt-2 text-sm leading-relaxed text-paper/65">Reach researchers, institutions and professionals across the GLOBAL network.</p>
                  <span className="mt-5 inline-flex items-center gap-2 text-xs font-semibold text-brass-200">Start a conversation <ArrowRight className="h-3.5 w-3.5" /></span>
                </div>
              </Link>
            )}
          </div>
        </div>
      </section>

      <section id="mandate" className="scroll-mt-24 border-b border-ink/10 bg-paper-light">
        <div className="shell grid gap-8 py-10 lg:grid-cols-12 lg:gap-12 lg:py-14">
          <div className="lg:col-span-3">
            <Reveal>
              <Eyebrow className="text-brass-600">01 — The mandate</Eyebrow>
            </Reveal>
            <Reveal delay={80}>
              <div className="mt-5 hidden h-px w-16 bg-ink/20 lg:block" aria-hidden="true" />
            </Reveal>
          </div>
          <div className="lg:col-span-9">
            <Reveal>
              <h2 className="max-w-4xl font-display text-[clamp(1.7rem,3.2vw,2.85rem)] font-light leading-[1.16] tracking-[-0.025em] text-ink">
                {settings.about_intro ??
                  'GLOBAL Institute connects rigorous research with practical institutional support across education, governance and enterprise.'}
              </h2>
            </Reveal>
            <div className="mt-10 grid gap-8 border-t border-ink/10 pt-8 sm:grid-cols-2">
              <Reveal delay={100}>
                <p className="lead max-w-lg text-ink/60">
                  {settings.about_mission ??
                    'To advance evidence-informed decision-making by combining research, professional education and institutional advisory services.'}
                </p>
              </Reveal>
              <Reveal delay={170} className="sm:border-l sm:border-ink/10 sm:pl-8">
                <p className="font-display text-xl leading-snug text-ink">
                  We work alongside institutions rather than at a distance from them.
                </p>
                <div className="mt-6 flex flex-wrap gap-x-8 gap-y-3">
                  <ArrowLink to="/about">About the institute</ArrowLink>
                  <ArrowLink to="/focus-areas">Focus areas</ArrowLink>
                </div>
              </Reveal>
            </div>
          </div>
        </div>
      </section>

      <section className="border-b border-ink/10 bg-paper py-9 lg:py-12">
        <div className="shell grid gap-10 lg:grid-cols-12 lg:gap-12">
          <div className="lg:col-span-5">
            <Reveal>
              <Eyebrow className="text-brass-600">02 — The GLOBAL method</Eyebrow>
            </Reveal>
            <Reveal delay={70}>
              <h2 className="mt-4 display-2 max-w-lg text-ink">We do not stop at the report.</h2>
            </Reveal>
            <Reveal delay={130}>
              <p className="mt-5 max-w-lg text-sm leading-relaxed text-ink/65">
                Every engagement moves from a sharper question to stronger capability to practice that lasts after the
                project closes. Research, learning and advisory are designed together, not sold separately.
              </p>
              <div className="mt-6">
                <ArrowLink to="/about">How the institute works</ArrowLink>
              </div>
            </Reveal>
          </div>

          <div className="lg:col-span-7">
            <ol className="grid gap-px border border-ink/10 bg-ink/10 sm:grid-cols-3">
              {[
                ['01', 'Frame', 'We define the decision, the evidence gap and the institutional context before proposing work.'],
                ['02', 'Build', 'We combine research, training and advisory support around the capability the institution needs.'],
                ['03', 'Apply', 'We stay through application, so the evidence becomes practice rather than a document.'],
              ].map(([number, title, text], index) => (
                <li key={title} className={cn('flex flex-col justify-between p-6', index === 1 ? 'bg-ink text-paper' : 'bg-paper-light text-ink')}>
                  <span className={cn('font-mono text-[10px]', index === 1 ? 'text-brass-300' : 'text-brass-600')}>{number}</span>
                  <div className="mt-10">
                    <h3 className={cn('font-display text-2xl leading-tight', index === 1 ? 'text-paper' : 'text-ink')}>{title}</h3>
                    <p className={cn('mt-2 text-sm leading-relaxed', index === 1 ? 'text-paper/70' : 'text-ink/60')}>{text}</p>
                  </div>
                </li>
              ))}
            </ol>
            <div className="mt-5 flex flex-wrap items-center gap-x-6 gap-y-2 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/55">
              <span>Research</span><span className="h-px w-6 bg-ink/20" aria-hidden="true" />
              <span>Professional education</span><span className="h-px w-6 bg-ink/20" aria-hidden="true" />
              <span>Institutional advisory</span>
            </div>
          </div>
        </div>
      </section>

      <section className="bg-paper-light py-10 lg:py-14">
        <div className="shell">
          <SectionHead
            index="03"
            eyebrow="Professional training"
            title="Programmes built for practitioners"
            description="Short, rigorous courses designed around real institutional problems — delivered online, in person or hybrid."
            action={<ArrowLink to="/courses">All programmes</ArrowLink>}
          />

          {site.featured_courses.length === 0 ? (
            <div className="mt-10">
              <EmptyBlock title="Courses are being prepared" description="The catalogue will appear here as soon as programmes are published." />
            </div>
          ) : (
            <div className="mt-12 grid gap-10 lg:grid-cols-12">
              <Reveal className="lg:col-span-7">
                {activeCourse ? (
                  <article className="group">
                    <Link to={courseHref(activeCourse)} className="img-mask relative block aspect-[16/11] bg-paper-dark">
                      <AssetImage
                        key={activeCourse.id}
                        src={activeCourse.image_url}
                        alt={activeCourse.title}
                        className="image-swap h-full w-full"
                      />
                      <span className="absolute left-0 top-0 bg-paper/95 px-3 py-1.5 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/70">
                        Programme preview
                      </span>
                      <span className="absolute bottom-3 right-3 bg-ink/85 px-2.5 py-1 font-mono text-[9px] uppercase tracking-[0.16em] text-paper/75">
                        {String(site.featured_courses.findIndex((course) => course.id === activeCourse.id) + 1).padStart(2, '0')} /{' '}
                        {String(site.featured_courses.length).padStart(2, '0')}
                      </span>
                    </Link>
                    <div className="mt-5 flex items-start justify-between gap-6 border-t border-ink/15 pt-4">
                      <div>
                        <p className="eyebrow text-ink/45">
                          {activeCourse.category?.name ?? 'Professional training'}
                          {activeCourse.level ? ` · ${titleCase(activeCourse.level)}` : ''}
                        </p>
                        <h3 className="mt-2 max-w-xl font-display text-2xl leading-tight text-ink sm:text-3xl">
                          <Link to={courseHref(activeCourse)} className="link-underline">
                            {activeCourse.title}
                          </Link>
                        </h3>
                        <p className="mt-2 line-clamp-2 max-w-xl text-sm leading-relaxed text-ink/60">{activeCourse.summary}</p>
                        <div className="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/45">
                          <span>{activeCourse.duration ?? 'Flexible duration'}</span>
                          <span className="h-1 w-1 rounded-full bg-brass-500" aria-hidden="true" />
                          <span>{activeCourse.delivery_mode?.replace(/_/g, ' ') ?? 'Online or hybrid'}</span>
                        </div>
                      </div>
                      <div className="shrink-0 text-right">
                        <p className="font-mono text-sm text-ink">
                          {new Intl.NumberFormat('en-RW', { maximumFractionDigits: 0 }).format(Number(activeCourse.price))} {activeCourse.currency}
                        </p>
                        <Link to={courseHref(activeCourse)} className="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-brass-700 transition hover:text-ink">
                          View programme <ArrowUpRight className="h-3.5 w-3.5" />
                        </Link>
                      </div>
                    </div>
                  </article>
                ) : null}
                <p className="mt-4 hidden font-mono text-[9px] uppercase tracking-[0.16em] text-ink/40 lg:block">
                  Hover a programme to preview its image
                </p>
              </Reveal>

              <div className="lg:col-span-5">
                <div className="border-t border-ink/15">
                  {site.featured_courses.map((course, index) => (
                    <Link
                      key={course.id}
                      to={courseHref(course)}
                      onMouseEnter={() => setPreviewCourse(course)}
                      onFocus={() => setPreviewCourse(course)}
                      className={cn(
                        'group block border-b border-ink/15 px-2 py-5 transition-colors duration-300 sm:px-3',
                        activeCourse?.id === course.id ? 'bg-paper/80' : 'hover:bg-paper/50',
                      )}
                    >
                      <div className="grid grid-cols-[auto_1fr_auto] items-start gap-4">
                        <span className="pt-1 font-mono text-[10px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                        <div className="min-w-0">
                          <p className="eyebrow text-ink/40">{course.category?.name ?? 'Programme'}</p>
                          <h3 className="mt-1.5 font-display text-xl leading-tight text-ink transition group-hover:text-brass-700">{course.title}</h3>
                          <p className="mt-1 line-clamp-2 text-sm text-ink/55">{course.summary}</p>
                        </div>
                        <ArrowUpRight
                          className="mt-1 h-4 w-4 text-ink/30 transition duration-500 ease-editorial group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-ink"
                          strokeWidth={1.75}
                        />
                      </div>
                      <div className="mt-3 pl-8 lg:hidden">
                        <AssetImage src={course.image_url} alt={course.title} className="h-32 w-full bg-paper-dark" />
                      </div>
                    </Link>
                  ))}
                </div>

                <Reveal delay={160}>
                  <div className="mt-8 bg-ink p-7 text-paper">
                    <p className="eyebrow text-brass-300">Flexible delivery</p>
                    <p className="mt-3 font-display text-xl leading-snug">
                      Online, in person or hybrid — designed around working professionals and institutional teams.
                    </p>
                    <ArrowLink to="/courses" tone="paper" className="mt-5">
                      Browse the catalogue
                    </ArrowLink>
                  </div>
                </Reveal>
              </div>
            </div>
          )}
        </div>
      </section>

      <section className="relative overflow-hidden border-b border-ink/10 bg-paper-light py-10 lg:py-14">
        <div className="pointer-events-none absolute inset-0 blueprint opacity-30" aria-hidden="true" />
        <div className="shell relative">
          <SectionHead
            index="04"
            eyebrow="Research & advisory"
            title="Where evidence meets institutional practice"
            description="Our advisory work spans governance, monitoring and evaluation, digital transformation, and institutional strengthening."
            action={<ArrowLink to="/services/advisoryservices">Advisory services</ArrowLink>}
          />

          {site.focus_areas.length === 0 ? (
            <div className="mt-10 border border-ink/10 bg-paper p-8 sm:p-10">
              <p className="eyebrow text-brass-600">Advisory portfolio</p>
              <p className="mt-3 max-w-xl font-display text-2xl leading-tight text-ink">
                The portfolio is being published.
              </p>
              <p className="mt-2 max-w-xl text-sm leading-relaxed text-ink/65">
                Contact the institute to discuss a research or advisory mandate directly.
              </p>
              <div className="mt-5"><ArrowLink to="/contact">Contact the advisory office</ArrowLink></div>
            </div>
          ) : (
            <div className="mt-12 grid gap-8 lg:grid-cols-12">
              <Reveal className="lg:col-span-4">
                <div className="relative overflow-hidden bg-ink p-7 text-paper grain grain-light sm:p-8">
                  <div className="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full border border-paper/10" aria-hidden="true" />
                  <p className="eyebrow text-brass-300">How we engage</p>
                  <p className="mt-4 font-display text-[1.65rem] leading-[1.12] text-paper">
                    We bring the question, the method and the institution into the same room.
                  </p>
                  <ol className="mt-8 border-t border-paper/15">
                    {[
                      ['01', 'Brief', 'The institutional problem, context and intended outcome.'],
                      ['02', 'Review', 'Scope, feasibility and the evidence required.'],
                      ['03', 'Proposal', 'Timeline, team and fee guidance before work begins.'],
                    ].map(([number, title, text]) => (
                      <li key={title} className="grid grid-cols-[2rem_1fr] gap-3 border-b border-paper/15 py-4">
                        <span className="font-mono text-[9px] text-brass-300">{number}</span>
                        <div>
                          <p className="text-sm font-semibold text-paper">{title}</p>
                          <p className="mt-1 text-xs leading-relaxed text-paper/65">{text}</p>
                        </div>
                      </li>
                    ))}
                  </ol>
                  <ArrowLink to="/request-service" tone="paper" className="mt-5">
                    Submit a project brief
                  </ArrowLink>
                </div>
              </Reveal>

              <div className="lg:col-span-8">
                <div className="grid gap-px border border-ink/10 bg-ink/10 sm:grid-cols-2">
                  {site.focus_areas.slice(0, 6).map((area, index) => (
                    <Link
                      key={area.id}
                      to={`/services/${area.slug ?? area.id}`}
                      className="group flex flex-col justify-between bg-paper p-6 transition-colors duration-300 hover:bg-white sm:p-7"
                    >
                      <div className="flex items-center justify-between gap-3">
                        <span className="font-mono text-[9px] uppercase tracking-[0.16em] text-brass-700">
                          {String(index + 1).padStart(2, '0')} / Portfolio
                        </span>
                        <ArrowUpRight className="h-4 w-4 text-ink/30 transition duration-500 ease-editorial group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-ink" strokeWidth={1.5} />
                      </div>
                      <div className="mt-8">
                        <h3 className="font-display text-2xl leading-tight text-ink transition group-hover:text-brass-700">{area.name}</h3>
                        <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-ink/65">
                          {area.description ?? 'Advisory support tailored to institutional priorities.'}
                        </p>
                      </div>
                      <p className="mt-5 border-t border-ink/10 pt-3 font-mono text-[9px] uppercase tracking-[0.16em] text-ink/45">
                        {area.service_count} services · Explore practice
                      </p>
                    </Link>
                  ))}
                </div>
                <p className="mt-5 max-w-2xl text-sm leading-relaxed text-ink/60">
                  Each practice is delivered by the same faculty and advisors who teach the institute's programmes, so the
                  method is consistent from the classroom to the institutional mandate.
                </p>
              </div>
            </div>
          )}
        </div>
      </section>

      <section className="relative isolate overflow-hidden bg-ink py-10 text-paper grain grain-light lg:py-14">
        <img src="/three.png" alt="" aria-hidden="true" className="pointer-events-none absolute inset-0 h-full w-full object-cover" />
        <div className="pointer-events-none absolute inset-0 bg-ink/75" aria-hidden="true" />
        <div className="pointer-events-none absolute inset-0 blueprint-dark opacity-50" aria-hidden="true" />
        <div className="shell relative z-10">
          <SectionHead
            index="05"
            eyebrow="The platform"
            title="One environment for the full institutional cycle."
            description="From the first course to the final advisory deliverable, the institute keeps learning, evidence and engagement in one account."
            action={<ArrowLink to="/get-started" tone="paper">Open an account</ArrowLink>}
            tone="paper"
          />

          <div className="mt-12 grid gap-px border border-paper/15 bg-paper/15 lg:grid-cols-3">
            {[
              {
                number: '01',
                title: 'Learner portal',
                text: 'Enrol, follow your curriculum, submit assessments and collect certificates without losing the thread.',
                link: '/get-started',
                action: 'Start learning',
                icon: GraduationCap,
              },
              {
                number: '02',
                title: 'Advisory desk',
                text: 'Submit a brief, follow scope and deliverables, and keep the institutional record of an engagement together.',
                link: '/services/advisoryservices',
                action: 'Explore advisory',
                icon: Building2,
              },
              {
                number: '03',
                title: 'Knowledge library',
                text: 'Read research, commentary and practical briefings produced by the institute’s faculty and advisors.',
                link: '/publications',
                action: 'Open the library',
                icon: Search,
              },
            ].map(({ number, title, text, link, action, icon: Icon }) => (
              <Link key={title} to={link} className="group flex flex-col justify-between bg-ink p-7 transition-colors duration-500 hover:bg-ink-800 sm:p-8">
                <div className="flex items-center justify-between gap-4">
                  <span className="font-mono text-[10px] text-brass-300">{number}</span>
                  <Icon className="h-5 w-5 text-paper/40 transition group-hover:text-brass-300" strokeWidth={1.5} />
                </div>
                <div className="mt-12">
                  <h3 className="font-display text-2xl leading-tight text-paper">{title}</h3>
                  <p className="mt-3 text-sm leading-relaxed text-paper/70">{text}</p>
                  <span className="mt-6 inline-flex items-center gap-2 border-t border-paper/15 pt-4 text-xs font-semibold text-brass-200">
                    {action} <ArrowRight className="h-3.5 w-3.5 transition-transform duration-500 group-hover:translate-x-1" />
                  </span>
                </div>
              </Link>
            ))}
          </div>

          <div className="mt-7 flex flex-col justify-between gap-3 border-t border-paper/15 pt-5 sm:flex-row sm:items-center">
            <p className="text-sm text-paper/60">Already registered? Your portal keeps every programme and advisory record in one place.</p>
            <div className="flex flex-wrap gap-x-6 gap-y-2 text-xs font-semibold text-paper">
              <Link to="/login" className="link-underline">Sign in</Link>
              <Link to="/get-started" className="link-underline text-brass-200">Create an account</Link>
            </div>
          </div>
        </div>
      </section>

      <section className="bg-paper py-10 lg:py-14">
        <div className="shell">
          <SectionHead
            index="06"
            eyebrow="Knowledge"
            title="Latest from the institute"
            description="Research commentary, institutional updates and practical briefings from our faculty and advisors."
            action={<ArrowLink to="/publications">All publications</ArrowLink>}
          />

          {site.latest_publications.length === 0 ? (
            <div className="mt-10">
              <EmptyBlock title="No publications yet" description="Published research and commentary will appear here." />
            </div>
          ) : (
            <div className="mt-12 grid gap-10 lg:grid-cols-12">
              {leadPublication ? (
                <Reveal className="lg:col-span-7">
                  <article className="group">
                    <Link to={`/publications/${leadPublication.id}`} className="img-mask block aspect-[16/10] bg-paper-dark">
                      <AssetImage src={leadPublication.image_url} alt={leadPublication.title} className="h-full w-full" />
                    </Link>
                    <div className="mt-5 border-t border-ink/15 pt-4">
                      <p className="font-mono text-[9px] uppercase tracking-[0.16em] text-ink/40">
                        <span className="text-brass-600">{titleCase(leadPublication.kind)}</span> · {formatDate(leadPublication.published_at)}
                      </p>
                      <h3 className="mt-2 max-w-2xl font-display text-2xl leading-tight text-ink sm:text-3xl">
                        <Link to={`/publications/${leadPublication.id}`} className="link-underline">
                          {leadPublication.title}
                        </Link>
                      </h3>
                      <p className="mt-2 line-clamp-2 max-w-2xl text-sm leading-relaxed text-ink/55">{leadPublication.excerpt}</p>
                    </div>
                  </article>
                </Reveal>
              ) : null}

              <div className="lg:col-span-5">
                <div className="border-t border-ink/15">
                  {otherPublications.map((publication, index) => (
                    <Reveal key={publication.id} delay={index * 80}>
                      <Link
                        to={`/publications/${publication.id}`}
                        className="group block border-b border-ink/15 py-5 transition-colors duration-300 hover:bg-paper-light"
                      >
                        <div className="flex items-center justify-between gap-4">
                          <p className="font-mono text-[9px] uppercase tracking-[0.16em] text-ink/40">
                            {titleCase(publication.kind)} · {formatDate(publication.published_at)}
                          </p>
                          <ArrowUpRight className="h-4 w-4 shrink-0 text-ink/25 transition group-hover:text-brass-600" strokeWidth={1.75} />
                        </div>
                        <h3 className="mt-2 font-display text-xl leading-snug text-ink transition group-hover:text-brass-700">{publication.title}</h3>
                      </Link>
                    </Reveal>
                  ))}
                </div>
                <Reveal delay={140}>
                  <div className="mt-7 flex items-center justify-between gap-4 border border-ink/10 bg-paper-light p-5">
                    <p className="max-w-[15rem] text-sm text-ink/55">Research briefs, event records and institutional analysis.</p>
                    <ArrowLink to="/publications">Archive</ArrowLink>
                  </div>
                </Reveal>
              </div>
            </div>
          )}
        </div>
      </section>

      {site.team.length > 0 ? (
        <section className="border-t border-ink/10 bg-paper-light py-10 lg:py-14">
          <div className="shell">
            <SectionHead
              index="07"
              eyebrow="Leadership"
              title="Faculty and advisory leadership"
              description="Practitioners and researchers who lead our teaching and advisory engagements."
              action={<ArrowLink to="/about">About the institute</ArrowLink>}
            />
            <div className="mt-12 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
              {site.team.slice(0, 4).map((member, index) => (
                <Reveal key={member.id} delay={index * 90} className={cn(index % 2 === 1 && 'md:translate-y-8')}>
                  <figure className="group">
                    <div className="img-mask aspect-[3/4] bg-paper-dark">
                      <AssetImage
                        src={member.image_url}
                        alt={member.name}
                        className="h-full w-full grayscale-[18%] transition duration-700 group-hover:grayscale-0"
                      />
                    </div>
                    <figcaption className="border-t border-ink/15 pt-3">
                      <p className="font-display text-lg leading-tight text-ink">{member.name}</p>
                      <p className="mt-1 font-mono text-[9px] uppercase tracking-[0.16em] text-brass-600">{member.position}</p>
                    </figcaption>
                  </figure>
                </Reveal>
              ))}
            </div>
          </div>
        </section>
      ) : null}

      <section className="relative overflow-hidden bg-brass-400 text-ink grain">
        <div className="shell relative grid items-end gap-10 py-10 lg:grid-cols-12 lg:py-12">
          <div className="lg:col-span-8">
            <p className="eyebrow text-ink/50">Work with the institute</p>
            <h2 className="mt-4 max-w-4xl font-display text-[clamp(2.2rem,5vw,4.2rem)] font-light leading-[1.02] tracking-[-0.03em]">
              Bring us the problem.
              <br />
              <span className="italic">We will bring the evidence.</span>
            </h2>
          </div>
          <div className="lg:col-span-4 lg:border-l lg:border-ink/20 lg:pl-8">
            <p className="max-w-sm text-sm leading-relaxed text-ink/70">
              Submit a project brief and the advisory office will respond with scope, timeline and fee guidance.
            </p>
            <div className="mt-6 flex flex-col gap-3">
              <Link
                to="/request-service"
                className="group inline-flex items-center justify-between gap-4 bg-ink px-5 py-3.5 text-sm font-medium text-paper transition hover:bg-brass-400 hover:text-ink"
              >
                Request a service
                <ArrowRight className="h-4 w-4 transition-transform duration-500 group-hover:translate-x-1" />
              </Link>
              <Link
                to="/contact"
                className="inline-flex items-center justify-between gap-4 bg-ink px-5 py-3.5 text-sm font-medium text-paper transition hover:bg-brass-400 hover:text-ink"
              >
                Contact the institute <ArrowUpRight className="h-4 w-4" />
              </Link>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}

export function AboutPage() {
  const { site, loading } = useSite();
  if (loading) return <LoadingBlock className="min-h-[50vh]" />;
  const settings = site?.settings ?? {};
  const values = [
    ['Evidence', 'We begin with data, literature and institutional context — not assumptions.', ShieldCheck],
    ['Integrity', 'Independent advice, transparent methods and accountable delivery.', CheckCircle2],
    ['Capability', 'Every engagement should leave the client stronger than we found them.', GraduationCap],
    ['Partnership', 'We work alongside institutions rather than at a distance from them.', Users],
  ] as const;

  return (
    <div>
      <PageHero
        index="Institute / 01"
        eyebrow="The institute"
        title={
          <>
            A research and advisory institute <em className="italic text-ink">built for application.</em>
          </>
        }
        lead={
          settings.about_intro ??
          'GLOBAL Institute connects rigorous research with practical institutional support across education, governance and enterprise.'
        }
        meta={[
          { label: 'Legal name', value: settings.institution_full_name ?? 'Global Institute of Research & Advisory' },
          { label: 'Location', value: settings.contact_address ?? 'Kigali, Rwanda' },
        ]}
      />

      <section className="bg-paper-light">
        <div className="shell grid gap-8 py-10 lg:grid-cols-12 lg:gap-12 lg:py-14">
          <div className="lg:col-span-3">
            <Reveal>
              <Eyebrow className="text-brass-600">01 / Mission</Eyebrow>
            </Reveal>
          </div>
          <div className="lg:col-span-9">
            <Reveal>
              <h2 className="max-w-4xl font-display text-[clamp(1.8rem,3.6vw,3.2rem)] font-light leading-[1.14] tracking-[-0.028em] text-ink">
                {settings.about_mission ??
                  'To advance evidence-informed decision-making by combining research, professional education and institutional advisory services.'}
              </h2>
            </Reveal>
            <Reveal delay={120}>
              <div className="mt-9 flex max-w-3xl gap-6 border-t border-ink/10 pt-6">
                <span className="mt-2 h-px w-16 shrink-0 bg-brass-500" aria-hidden="true" />
                <p className="max-w-prose text-sm leading-relaxed text-ink/55">
                  The institute brings research, professional education and advisory practice into one institutional
                  environment, so that evidence is not only produced but applied.
                </p>
              </div>
            </Reveal>
          </div>
        </div>
      </section>

      <section className="relative overflow-hidden bg-ink py-10 text-paper grain grain-light lg:py-14">
        <div className="pointer-events-none absolute inset-0 blueprint-dark opacity-50" aria-hidden="true" />
        <div className="shell relative grid gap-8 lg:grid-cols-12 lg:gap-12">
          <div className="lg:col-span-4">
            <Reveal>
              <Eyebrow className="text-brass-300">02 / Vision</Eyebrow>
            </Reveal>
            <Reveal delay={90}>
              <p className="mt-6 max-w-xs text-sm leading-relaxed text-paper/45">
                The long view: institutions across Africa and beyond using reliable evidence to deliver better outcomes.
              </p>
            </Reveal>
          </div>
          <div className="lg:col-span-8">
            <Reveal>
              <p className="font-display text-[clamp(1.7rem,3.4vw,3rem)] font-light leading-[1.18] tracking-[-0.025em] text-paper">
                {settings.about_vision ??
                  'Institutions across Africa and beyond using reliable evidence to deliver better outcomes for the people they serve.'}
              </p>
            </Reveal>
            <Reveal delay={150}>
              <div className="mt-10 grid gap-4 border-t border-paper/15 pt-5 sm:grid-cols-2">
                <p className="font-mono text-[9px] uppercase tracking-[0.18em] text-paper/40">Research · Education · Advisory</p>
                <p className="text-sm text-paper/50 sm:text-right">One institutional environment, three connected practices.</p>
              </div>
            </Reveal>
          </div>
        </div>
      </section>

      <section className="bg-paper py-10 lg:py-14">
        <div className="shell">
          <SectionHead
            index="03"
            eyebrow="Principles"
            title="How the institute works"
            description="The standards that shape every programme, mandate and institutional relationship."
          />
          <div className="mt-12 grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
            {values.map(([name, description, Icon], index) => (
              <Reveal key={name} delay={index * 90}>
                <div className="border-t border-ink/15 pt-4">
                  <div className="flex items-center justify-between">
                    <Icon className="h-5 w-5 text-brass-600" strokeWidth={1.5} />
                    <span className="font-mono text-[10px] text-ink/30">0{index + 1}</span>
                  </div>
                  <h3 className="mt-6 font-display text-xl text-ink">{name}</h3>
                  <p className="mt-2 text-sm leading-relaxed text-ink/55">{description}</p>
                </div>
              </Reveal>
            ))}
          </div>
        </div>
      </section>

      <section className="border-y border-ink/10 bg-paper-light">
        <div className="shell grid gap-10 py-9 lg:grid-cols-12 lg:gap-12">
          <div className="lg:col-span-4">
            <img src="/logo-512.png" alt="Global Institute logo" className="h-16 w-16 object-contain" />
            <h2 className="mt-5 display-2 text-ink">Institutional profile</h2>
            <p className="mt-4 max-w-sm text-sm leading-relaxed text-ink/50">
              Institutional policies, registration details and accreditation statements are maintained by the
              administrator in platform settings.
            </p>
          </div>
          <dl className="lg:col-span-8">
            {[
              ['Legal name', settings.institution_full_name ?? 'Global Institute of Research & Advisory'],
              ['Location', settings.contact_address ?? 'Kigali, Rwanda'],
              ['Email', settings.contact_email ?? '—'],
              ['Telephone', settings.contact_phone ?? '—'],
            ].map(([label, value]) => (
              <div key={label} className="grid gap-1 border-b border-ink/10 py-4 sm:grid-cols-[12rem_1fr] sm:items-baseline">
                <dt className="eyebrow text-ink/35">{label}</dt>
                <dd className="text-sm text-ink/80">{value}</dd>
              </div>
            ))}
          </dl>
        </div>
      </section>

      {site && site.team.length > 0 ? (
        <section className="bg-paper py-10 lg:py-14">
          <div className="shell">
            <SectionHead
              index="04"
              eyebrow="People"
              title="Faculty and advisors"
              description="The practitioners and researchers who lead teaching, research and advisory engagements."
            />
            <div className="mt-12 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
              {site.team.map((member, index) => (
                <Reveal key={member.id} delay={(index % 4) * 80} className={cn(index % 2 === 1 && 'md:translate-y-6')}>
                  <figure className="group">
                    <div className="img-mask aspect-[3/4] bg-paper-dark">
                      <AssetImage
                        src={member.image_url}
                        alt={member.name}
                        className="h-full w-full grayscale-[15%] transition duration-700 group-hover:grayscale-0"
                      />
                    </div>
                    <figcaption className="border-t border-ink/15 pt-3">
                      <p className="font-display text-lg leading-tight text-ink">{member.name}</p>
                      <p className="mt-1 font-mono text-[9px] uppercase tracking-[0.16em] text-brass-600">{member.position}</p>
                      {member.bio ? <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-ink/50">{member.bio}</p> : null}
                    </figcaption>
                  </figure>
                </Reveal>
              ))}
            </div>
          </div>
        </section>
      ) : null}

      <section className="bg-ink text-paper">
        <div className="shell flex flex-col items-start justify-between gap-6 py-12 sm:flex-row sm:items-center">
          <div>
            <p className="eyebrow text-brass-300">Collaborate</p>
            <h2 className="mt-2 max-w-2xl font-display text-2xl leading-snug text-paper sm:text-3xl">
              Work with a team that treats evidence as a starting point, not a conclusion.
            </h2>
          </div>
          <ArrowLink to="/contact" tone="paper">
            Contact the institute
          </ArrowLink>
        </div>
      </section>
    </div>
  );
}

export function FocusAreasPage() {
  const { site, loading } = useSite();
  if (loading) return <LoadingBlock className="min-h-[50vh]" />;
  const areas = site?.focus_areas ?? [];
  const serviceCount = areas.reduce((total, area) => total + Number(area.service_count ?? 0), 0);

  return (
    <div>
      <PageHero
        index="Institute / 02"
        eyebrow="Institutional focus"
        title={
          <>
            Research and advisory <em className="italic text-ink">focus areas.</em>
          </>
        }
        lead="Our service portfolio is organised around the institutional systems that determine whether evidence becomes action."
        meta={[
          { label: 'Focus areas', value: String(areas.length) },
          { label: 'Published services', value: String(serviceCount) },
        ]}
      />

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell">
          {areas.length === 0 ? (
            <EmptyBlock
              title="Focus areas are being published"
              description="Contact the institute to discuss a research or advisory mandate directly."
              action={
                <Link to="/contact">
                  <Button>Contact the institute</Button>
                </Link>
              }
            />
          ) : (
            <ol className="border-t border-ink/15">
              {areas.map((area, index) => (
                <li key={area.id}>
                  <Link
                    to={`/services/${area.slug ?? area.id}`}
                    className="group grid gap-4 border-b border-ink/15 py-8 transition-colors duration-500 hover:bg-paper/60 lg:grid-cols-12 lg:items-start lg:gap-6 lg:px-2 lg:py-10"
                  >
                    <div className="lg:col-span-2">
                      <span className="font-display text-4xl font-light text-brass-500/70">{String(index + 1).padStart(2, '0')}</span>
                    </div>
                    <div className="lg:col-span-6">
                      <h2 className="display-3 text-ink transition group-hover:translate-x-1">{area.name}</h2>
                      <p className="mt-3 max-w-xl text-sm leading-relaxed text-ink/55">
                        {area.description ?? 'Advisory support tailored to this institutional priority.'}
                      </p>
                    </div>
                    <div className="lg:col-span-3">
                      <p className="eyebrow text-ink/35">Portfolio</p>
                      <p className="mt-1 font-mono text-sm text-ink/70">{area.service_count} published services</p>
                    </div>
                    <div className="flex lg:col-span-1 lg:justify-end">
                      <ArrowUpRight
                        className="h-5 w-5 text-ink/30 transition duration-500 ease-editorial group-hover:-translate-y-1 group-hover:translate-x-1 group-hover:text-brass-600"
                        strokeWidth={1.5}
                      />
                    </div>
                  </Link>
                </li>
              ))}
            </ol>
          )}
        </div>
      </section>

      <section className="bg-paper py-9 lg:py-12">
        <div className="shell grid gap-10 lg:grid-cols-12">
          <div className="lg:col-span-4">
            <Eyebrow className="text-brass-600">How an engagement begins</Eyebrow>
            <h2 className="mt-4 display-2 max-w-sm text-ink">A clear route from brief to delivery.</h2>
          </div>
          <div className="lg:col-span-8">
            <ol className="grid gap-6 border-t border-ink/15 pt-6 sm:grid-cols-3">
              {[
                ['01', 'Brief', 'Submit the institutional problem, context and intended outcome.'],
                ['02', 'Review', 'The advisory office reviews scope, feasibility and requirements.'],
                ['03', 'Proposal', 'You receive scope, timeline and fee guidance before work begins.'],
              ].map(([number, title, text], index) => (
                <li key={title}>
                  <Reveal delay={index * 90}>
                    <span className="font-mono text-[10px] text-brass-600">{number}</span>
                    <h3 className="mt-3 font-display text-xl text-ink">{title}</h3>
                    <p className="mt-1.5 text-sm leading-relaxed text-ink/55">{text}</p>
                  </Reveal>
                </li>
              ))}
            </ol>
            <div className="mt-8">
              <ArrowLink to="/request-service">Submit a project brief</ArrowLink>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}

export function ContactPage() {
  const { site } = useSite();
  const settings = site?.settings ?? {};
  const contactAddress = settings.contact_address?.trim() || 'KK 554 St, KK 15 Rd, Kigali, Rwanda';
  const officeMapPoint = '-1.9857408,30.1006848';
  const mapEmbedUrl = `https://www.google.com/maps?q=${officeMapPoint}&z=17&output=embed`;
  const directionsUrl = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(officeMapPoint)}`;
  const [form, setForm] = useState({ name: '', email: '', subject: '', message: '' });
  const [sent, setSent] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    try {
      await api.post('/contact', form);
      setSent(true);
      setForm({ name: '', email: '', subject: '', message: '' });
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Your message could not be sent.');
    } finally {
      setBusy(false);
    }
  };

  const rows = [
    {
      icon: <Mail className="h-4 w-4" strokeWidth={1.5} />,
      label: 'Email',
      value: settings.contact_email ?? '—',
      href: settings.contact_email ? `mailto:${settings.contact_email}` : undefined,
    },
    {
      icon: <Phone className="h-4 w-4" strokeWidth={1.5} />,
      label: 'Telephone',
      value: settings.contact_phone ?? '—',
      href: settings.contact_phone ? `tel:${settings.contact_phone.replace(/\s+/g, '')}` : undefined,
    },
    {
      icon: <MapPin className="h-4 w-4" strokeWidth={1.5} />,
      label: 'Office',
      value: settings.contact_address ?? '—',
      href: undefined,
    },
    {
      icon: <Building2 className="h-4 w-4" strokeWidth={1.5} />,
      label: 'Institution',
      value: settings.institution_full_name ?? 'Global Institute of Research & Advisory',
      href: undefined,
    },
  ];

  return (
    <div>
      <PageHero
        index="Contact / 01"
        eyebrow="Contact"
        title={
          <>
            Speak with <em className="italic text-ink">the institute.</em>
          </>
        }
        lead="Enquiries about training, research partnerships, advisory mandates or institutional collaboration are welcome."
        meta={[
          { label: 'Response', value: 'Messages are reviewed by authorised institute staff.' },
          { label: 'Support desk', value: 'For access or payment issues, the support desk may be faster.' },
        ]}
      />

      <section className="bg-paper-light py-9 lg:py-12">
        <div className="shell grid gap-12 lg:grid-cols-12">
          <div className="lg:col-span-5">
            <Eyebrow className="text-brass-600">Direct lines</Eyebrow>
            <dl className="mt-6 border-t border-ink/15">
              {rows.map((row) => (
                <div key={row.label} className="grid gap-2 border-b border-ink/10 py-5 sm:grid-cols-[9rem_1fr] sm:items-baseline">
                  <dt className="flex items-center gap-2">
                    <span className="text-brass-600">{row.icon}</span>
                    <span className="eyebrow text-ink/40">{row.label}</span>
                  </dt>
                  <dd className="text-base text-ink">
                    {row.href ? (
                      <a href={row.href} className="link-underline transition hover:text-brass-700">
                        {row.value}
                      </a>
                    ) : (
                      row.value
                    )}
                  </dd>
                </div>
              ))}
            </dl>

            <SocialLinks settings={settings} title="Follow us" className="mt-8 border-t border-ink/15 pt-5" />

            <div className="mt-10 bg-ink p-6 text-paper">
              <p className="eyebrow text-brass-300">Support desk</p>
              <p className="mt-3 text-sm leading-relaxed text-paper/60">
                Course access, assessment, account and payment questions can be logged with the support desk and
                tracked to resolution.
              </p>
              <ArrowLink to="/support" tone="paper" className="mt-4">
                Open support
              </ArrowLink>
            </div>
          </div>

          <div className="lg:col-span-7">
            <div className="border border-ink/10 bg-paper p-6 sm:p-9">
              {sent ? (
                <div className="py-14 text-center">
                  <CheckCircle2 className="mx-auto h-9 w-9 text-brass-600" strokeWidth={1.5} />
                  <h2 className="mt-4 font-display text-2xl text-ink">Message received</h2>
                  <p className="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-ink/55">
                    The institute has recorded your enquiry and will respond using the email address you supplied.
                  </p>
                  <Button className="mt-6" variant="secondary" onClick={() => setSent(false)}>
                    Send another message
                  </Button>
                </div>
              ) : (
                <form onSubmit={submit} className="space-y-5">
                  <div>
                    <Eyebrow className="text-brass-600">Enquiry form</Eyebrow>
                    <h2 className="mt-3 display-3 text-ink">Send an enquiry</h2>
                  </div>
                  {error ? <Alert tone="danger">{error}</Alert> : null}
                  <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Full name" required>
                      <Input value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} required autoComplete="name" />
                    </Field>
                    <Field label="Email address" required>
                      <Input
                        type="email"
                        value={form.email}
                        onChange={(event) => setForm({ ...form, email: event.target.value })}
                        required
                        autoComplete="email"
                      />
                    </Field>
                  </div>
                  <Field label="Subject" required>
                    <Input value={form.subject} onChange={(event) => setForm({ ...form, subject: event.target.value })} required />
                  </Field>
                  <Field label="Message" required>
                    <Textarea rows={7} value={form.message} onChange={(event) => setForm({ ...form, message: event.target.value })} required />
                  </Field>
                  <div className="flex flex-col gap-3 border-t border-ink/10 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p className="max-w-xs text-xs leading-relaxed text-ink/45">
                      Your message is stored securely and visible only to authorised institute staff.
                    </p>
                    <Button type="submit" loading={busy}>
                      Send message <ArrowRight className="h-4 w-4" />
                    </Button>
                  </div>
                </form>
              )}
            </div>
          </div>
        </div>

        <div className="shell mt-12">
          <div className="flex flex-wrap items-end justify-between gap-4 border-t border-ink/15 pt-6">
            <div>
              <Eyebrow className="text-brass-600">Visit the institute</Eyebrow>
              <h2 className="mt-2 font-display text-2xl text-ink">Find us in Kigali.</h2>
              <p className="mt-2 text-sm text-ink/60">{contactAddress}</p>
            </div>
            <a
              href={directionsUrl}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center gap-2 text-sm font-semibold text-ink transition hover:text-brass-700"
            >
              Open directions <ArrowUpRight className="h-4 w-4" />
            </a>
          </div>
          <div className="mt-5 aspect-[16/7] min-h-64 overflow-hidden border border-ink/15 bg-paper-dark">
            <iframe
              src={mapEmbedUrl}
              title="Google Map showing the GLOBAL Institute office in Kigali"
              className="h-full w-full border-0"
              loading="lazy"
              referrerPolicy="no-referrer-when-downgrade"
              allowFullScreen
            />
          </div>
        </div>
      </section>
    </div>
  );
}

export function SupportPage({ technical = false }: { technical?: boolean }) {
  const { user } = useAuth();
  const [form, setForm] = useState({
    name: user?.full_name ?? '',
    email: user?.email ?? '',
    subject: '',
    category: technical ? 'technical' : 'general',
    priority: 'normal',
    message: '',
  });
  const [reference, setReference] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const result = await api.post<{ id: number; reference?: string }>('/support', form);
      setReference(result.reference ?? `Ticket #${result.id}`);
      setForm({ ...form, subject: '', message: '' });
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Your request could not be submitted.');
    } finally {
      setBusy(false);
    }
  };

  const topics = [
    ['Learning support', 'Course access, lesson content, assessments and certificates.'],
    ['Account support', 'Registration, sign-in, profile and notification issues.'],
    ['Payment support', 'Mobile Money and bank transfer confirmation for courses, products and services.'],
    ['Technical support', 'Platform errors, uploads, browser compatibility and performance.'],
  ];

  return (
    <div>
      <PageHero
        index="Support / 01"
        eyebrow="Support"
        title={
          technical ? (
            <>
              Technical <em className="italic text-ink">support.</em>
            </>
          ) : (
            <>
              Student and client <em className="italic text-ink">support.</em>
            </>
          )
        }
        lead={
          technical
            ? 'Report a platform issue, access problem or technical fault to the institute support desk.'
            : 'Ask a question about learning, assessments, payments, resources or advisory engagements.'
        }
      />

      <section className="bg-paper-light py-9 lg:py-12">
        <div className="shell grid gap-12 lg:grid-cols-12">
          <div className="lg:col-span-5">
            <Eyebrow className="text-brass-600">What we can help with</Eyebrow>
            <ol className="mt-6 border-t border-ink/15">
              {topics.map(([title, text], index) => (
                <li key={title} className="grid grid-cols-[2.5rem_1fr] gap-3 border-b border-ink/10 py-5">
                  <span className="pt-1 font-mono text-[10px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                  <div>
                    <h2 className="font-display text-lg leading-tight text-ink">{title}</h2>
                    <p className="mt-1 text-sm leading-relaxed text-ink/55">{text}</p>
                  </div>
                </li>
              ))}
            </ol>
            <div className="mt-8 border border-ink/10 bg-paper p-5">
              <p className="eyebrow text-ink/35">Before you write</p>
              <p className="mt-2 text-sm leading-relaxed text-ink/55">
                Include the course or order reference where relevant. Never send your password or full payment
                credentials in a support request.
              </p>
            </div>
          </div>

          <div className="lg:col-span-7">
            <div className="border border-ink/10 bg-paper p-6 sm:p-9">
              {reference ? (
                <div className="py-14 text-center">
                  <CheckCircle2 className="mx-auto h-9 w-9 text-brass-600" strokeWidth={1.5} />
                  <h2 className="mt-4 font-display text-2xl text-ink">Support request logged</h2>
                  <p className="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-ink/55">
                    Reference <strong className="font-medium text-ink">{reference}</strong>. Institute staff can now
                    review your request.
                  </p>
                  <Button className="mt-6" variant="secondary" onClick={() => setReference(null)}>
                    Submit another request
                  </Button>
                </div>
              ) : (
                <form onSubmit={submit} className="space-y-5">
                  <div>
                    <Eyebrow className="text-brass-600">Support desk</Eyebrow>
                    <h2 className="mt-3 display-3 text-ink">Submit a support request</h2>
                  </div>
                  {error ? <Alert tone="danger">{error}</Alert> : null}
                  <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Full name" required>
                      <Input value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} required autoComplete="name" />
                    </Field>
                    <Field label="Email" required>
                      <Input
                        type="email"
                        value={form.email}
                        onChange={(event) => setForm({ ...form, email: event.target.value })}
                        required
                        autoComplete="email"
                      />
                    </Field>
                  </div>
                  <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Category">
                      <Select value={form.category} onChange={(event) => setForm({ ...form, category: event.target.value })}>
                        {['general', 'technical', 'billing', 'course', 'account'].map((option) => (
                          <option key={option} value={option}>
                            {titleCase(option)}
                          </option>
                        ))}
                      </Select>
                    </Field>
                    <Field label="Priority">
                      <Select value={form.priority} onChange={(event) => setForm({ ...form, priority: event.target.value })}>
                        {['low', 'normal', 'high'].map((option) => (
                          <option key={option} value={option}>
                            {titleCase(option)}
                          </option>
                        ))}
                      </Select>
                    </Field>
                  </div>
                  <Field label="Subject" required>
                    <Input value={form.subject} onChange={(event) => setForm({ ...form, subject: event.target.value })} required />
                  </Field>
                  <Field label="Describe the issue" required>
                    <Textarea rows={7} value={form.message} onChange={(event) => setForm({ ...form, message: event.target.value })} required />
                  </Field>
                  <Button type="submit" loading={busy}>
                    Submit request <ArrowRight className="h-4 w-4" />
                  </Button>
                </form>
              )}
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}

interface SearchGroups {
  courses?: Course[];
  services?: Service[];
  products?: Product[];
  publications?: Publication[];
}

interface SearchResponse {
  groups?: SearchGroups;
}

interface CertificateRecord {
  valid?: boolean;
  certificate_number?: string;
  holder?: string;
  course?: string;
  issued_at?: string;
  completion_date?: string;
  duration?: string;
  institution?: string;
}

export function SearchPage() {
  const [params, setParams] = useSearchParams();
  const query = params.get('q') ?? '';
  const [input, setInput] = useState(query);
  const debouncedInput = useDebounced(input, 350);
  useEffect(() => setInput(query), [query]);
  useEffect(() => {
    const next = debouncedInput.trim();
    if (next === query) return;
    setParams(next ? { q: next } : {}, { replace: true });
  }, [debouncedInput, query, setParams]);
  const { data, loading, error } = useApi<SearchResponse>(query ? `/search?q=${encodeURIComponent(query)}` : null, [query]);

  const courses = data?.groups?.courses ?? [];
  const services = data?.groups?.services ?? [];
  const products = data?.groups?.products ?? [];
  const publications = data?.groups?.publications ?? [];
  const total = courses.length + services.length + products.length + publications.length;

  return (
    <div>
      <PageHero
        index="Search / 01"
        eyebrow="Search"
        variant="compact"
        title={
          <>
            Find <em className="italic text-ink">institute content.</em>
          </>
        }
        lead="Search published courses, advisory services, products and institutional publications."
      >
        <form
          className="flex max-w-3xl items-center gap-3 border-b border-ink/25 pb-3"
          onSubmit={(event) => {
            event.preventDefault();
            setParams(input.trim() ? { q: input.trim() } : {});
          }}
        >
          <Search className="h-5 w-5 shrink-0 text-ink/35" strokeWidth={1.5} />
          <input
            value={input}
            onChange={(event) => setInput(event.target.value)}
            placeholder="Search the institute…"
            aria-label="Search the institute"
            className="min-w-0 flex-1 bg-transparent py-1 font-display text-xl text-ink outline-none placeholder:text-ink/30 sm:text-2xl"
          />
          <button type="submit" className="eyebrow shrink-0 text-brass-600 transition hover:text-ink">
            Search
          </button>
        </form>
      </PageHero>

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell max-w-5xl">
          {!query ? (
            <EmptyBlock
              title="Enter a search term"
              description="Search across training programmes, advisory services, products and published research."
            />
          ) : loading ? (
            <LoadingBlock />
          ) : error ? (
            <ErrorBlock message={error} />
          ) : total === 0 ? (
            <EmptyBlock
              title={`No results for “${query}”`}
              description="Try a broader term or browse the course and service catalogues."
            />
          ) : (
            <div className="space-y-12">
              <p className="font-mono text-[10px] uppercase tracking-[0.18em] text-ink/40">
                {total} result{total === 1 ? '' : 's'} for “{query}”
              </p>

              {courses.length > 0 ? (
                <SearchGroup label="Programmes" count={courses.length}>
                  {courses.map((course, index) => (
                    <SearchResultRow
                      key={course.id}
                      to={courseHref(course)}
                      index={index}
                      meta={`Programme${course.category?.name ? ` · ${course.category.name}` : ''}`}
                      title={course.title}
                      summary={course.summary}
                    />
                  ))}
                </SearchGroup>
              ) : null}

              {services.length > 0 ? (
                <SearchGroup label="Advisory services" count={services.length}>
                  {services.map((service, index) => (
                    <SearchResultRow
                      key={service.id}
                      to={service.url ?? `/services/detail/${service.id}`}
                      index={index}
                      meta={`Advisory${service.category?.name ? ` · ${service.category.name}` : ''}`}
                      title={service.title}
                      summary={service.summary}
                    />
                  ))}
                </SearchGroup>
              ) : null}

              {products.length > 0 ? (
                <SearchGroup label="Institutional store" count={products.length}>
                  {products.map((product, index) => (
                    <SearchResultRow
                      key={product.id}
                      to="/products"
                      index={index}
                      meta={`Store${product.category ? ` · ${product.category}` : ''}`}
                      title={product.name}
                      summary={product.description}
                    />
                  ))}
                </SearchGroup>
              ) : null}

              {publications.length > 0 ? (
                <SearchGroup label="Publications" count={publications.length}>
                  {publications.map((publication, index) => (
                    <SearchResultRow
                      key={publication.id}
                      to={`/publications/${publication.id}`}
                      index={index}
                      meta={`${titleCase(publication.kind)} · ${formatDate(publication.published_at)}`}
                      title={publication.title}
                      summary={publication.excerpt}
                    />
                  ))}
                </SearchGroup>
              ) : null}
            </div>
          )}
        </div>
      </section>
    </div>
  );
}

function SearchGroup({ label, count, children }: { label: string; count: number; children: React.ReactNode }) {
  return (
    <div>
      <div className="flex items-baseline justify-between border-b border-ink/20 pb-3">
        <h2 className="font-display text-xl text-ink">{label}</h2>
        <span className="font-mono text-[10px] text-ink/35">{String(count).padStart(2, '0')}</span>
      </div>
      <div>{children}</div>
    </div>
  );
}

function SearchResultRow({
  to,
  index,
  meta,
  title,
  summary,
}: {
  to: string;
  index: number;
  meta: string;
  title: string;
  summary: string;
}) {
  return (
    <Link
      to={to}
      className="group grid gap-2 border-b border-ink/10 py-5 transition-colors duration-300 hover:bg-paper sm:grid-cols-[3rem_1fr_auto] sm:items-baseline sm:gap-4 sm:px-2"
    >
      <span className="font-mono text-[10px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
      <div>
        <p className="eyebrow text-ink/35">{meta}</p>
        <h3 className="mt-1 font-display text-xl leading-tight text-ink transition group-hover:text-brass-700">{title}</h3>
        <p className="mt-1 line-clamp-2 text-sm text-ink/50">{summary}</p>
      </div>
      <ArrowUpRight
        className="h-4 w-4 text-ink/25 transition duration-500 ease-editorial group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-brass-600"
        strokeWidth={1.5}
      />
    </Link>
  );
}

export function LegalPage({ path }: { path: 'privacy' | 'terms' | 'cookies' }) {
  const content = {
    privacy: {
      title: 'Privacy policy',
      intro: 'This policy explains how GLOBAL Institute handles personal information collected through this platform.',
      sections: [
        ['Information we collect', 'Account details (name, email, telephone), enrollment and order records, service requests, uploaded documents, assessment results, and technical logs required to operate the platform securely.'],
        ['How information is used', 'To deliver training and advisory services, process payments and enrollments, issue certificates and invoices, respond to support requests, and maintain institutional records.'],
        ['Access and disclosure', 'Personal information is available to authorised institute staff with a legitimate operational need. It is not sold or shared with third parties for marketing.'],
        ['Retention and security', 'Records are retained according to institutional requirements. Access is protected by authentication, role-based authorisation, audit logging and access-controlled document delivery.'],
        ['Your choices', 'You may request correction of your account details or ask the institute about your records using the contact address published on this site.'],
      ],
    },
    terms: {
      title: 'Terms of use',
      intro: 'By using this platform you agree to these institutional terms. They should be read together with the policies published by GLOBAL Institute.',
      sections: [
        ['Accounts', 'You are responsible for the accuracy of your account information and for keeping your credentials confidential. Accounts are personal and may not be shared.'],
        ['Learning content', 'Course materials are provided for the enrolled learner’s personal study. Redistribution, resale or public reproduction is not permitted without written authorisation.'],
        ['Payments', 'Course, product and advisory fees are payable using the methods published by the institute. Access and fulfilment follow confirmation of payment by authorised staff.'],
        ['Advisory engagements', 'Advisory services are governed by the scope, timeline and fee guidance confirmed for each engagement. Submitting a request does not create a binding engagement until accepted by the institute.'],
        ['Acceptable use', 'You must not attempt to access records that do not belong to you, interfere with platform operation, or upload unlawful or malicious material.'],
      ],
    },
    cookies: {
      title: 'Cookie policy',
      intro: 'This platform uses a minimal set of first-party technologies required to operate securely.',
      sections: [
        ['Essential cookies', 'A session cookie maintains your authenticated session. It is required for sign-in and portal access and cannot be disabled while using those features.'],
        ['Security storage', 'A CSRF token is held for the session to protect state-changing requests. Cart contents are stored locally in your browser under the key gira_cart.'],
        ['Consent preference', 'Your cookie choice is stored in the gira_cookie_consent first-party cookie for up to one year, with a local fallback, so the notice is not shown on every visit.'],
        ['Analytics', 'With your consent, the institute records page views in its own database to understand which institutional content is used. If you decline, analytics storage is not used. Third-party analytics are not enabled.'],
        ['Managing cookies', 'You can change your choice at any time using Cookie settings in the footer. You may also clear cookies and local storage through your browser. Essential cookies will be recreated when you next sign in.'],
      ],
    },
  }[path];

  const slug = (heading: string) => heading.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');

  return (
    <div>
      <PageHero
        index="Institute / Policy"
        eyebrow="Institutional policy"
        variant="compact"
        title={content.title}
        lead={content.intro}
      />

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell grid gap-10 lg:grid-cols-12 lg:gap-14">
          <aside className="lg:col-span-3">
            <div className="lg:sticky lg:top-28">
              <Eyebrow className="text-brass-600">Contents</Eyebrow>
              <ul className="mt-4 space-y-2.5">
                {content.sections.map(([heading], index) => (
                  <li key={heading}>
                    <a href={`#${slug(heading)}`} className="group flex items-baseline gap-3 text-sm text-ink/55 transition hover:text-ink">
                      <span className="font-mono text-[9px] text-ink/30 group-hover:text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                      {heading}
                    </a>
                  </li>
                ))}
              </ul>
            </div>
          </aside>

          <div className="lg:col-span-9">
            <div className="max-w-prose">
              {content.sections.map(([heading, body], index) => (
                <section key={heading} id={slug(heading)} className="scroll-mt-28 border-t border-ink/10 py-8 first:border-t-0 first:pt-0">
                  <div className="flex items-baseline gap-4">
                    <span className="font-mono text-[10px] text-brass-600">{String(index + 1).padStart(2, '0')}</span>
                    <h2 className="font-display text-2xl leading-tight text-ink">{heading}</h2>
                  </div>
                  <p className="mt-3 pl-8 text-[15px] leading-[1.85] text-ink/65">{body}</p>
                </section>
              ))}
              <p className="mt-4 border-l-2 border-brass-400 pl-4 text-xs leading-relaxed text-ink/45">
                This summary is maintained as configurable institutional content. Formal legal documents should be
                approved by the institute and published by an administrator.
              </p>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}

type AuthMode = 'signin' | 'register';

export function GetStartedPage({ initialMode = 'signin', standalone = false }: { initialMode?: AuthMode; standalone?: boolean }) {
  const { login, register, user, homePath } = useAuth();
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const [mode, setMode] = useState<AuthMode>(initialMode);
  const [loginForm, setLoginForm] = useState({ email: '', password: '' });
  const [registerForm, setRegisterForm] = useState({ fullName: '', email: '', password: '', confirmation: '' });
  const [fields, setFields] = useState<Record<string, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  // Only same-site paths are accepted as a post-auth destination; protocol-
  // relative and absolute URLs would allow an open redirect.
  const requestedNext = params.get('next');
  const safeNext = requestedNext && requestedNext.startsWith('/') && !requestedNext.startsWith('//') ? requestedNext : null;

  useEffect(() => setMode(initialMode), [initialMode]);

  useEffect(() => {
    if (user) navigate(safeNext ?? homePath, { replace: true });
  }, [user, homePath, navigate, safeNext]);

  const switchMode = (next: AuthMode) => {
    if (next === mode) return;
    setMode(next);
    setError(null);
    setFields({});
  };

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    setFields({});
    try {
      if (mode === 'signin') {
        const account = await login(loginForm.email.trim(), loginForm.password);
        const destination =
          safeNext ?? (account.role === 'admin' ? '/admin' : account.role === 'manager' ? '/manager' : '/dashboard');
        navigate(destination, { replace: true });
      } else {
        await register(
          registerForm.fullName.trim(),
          registerForm.email.trim(),
          registerForm.password,
          registerForm.confirmation,
        );
        const verificationParams = new URLSearchParams({ email: registerForm.email.trim() });
        if (safeNext) verificationParams.set('next', safeNext);
        navigate(`/verify-email?${verificationParams.toString()}`, { replace: true });
      }
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
        setFields(err.fields);
      } else {
        setError(mode === 'signin' ? 'Sign-in failed.' : 'Registration could not be completed.');
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthShell
      standalone={standalone}
      scrollable={standalone && mode === 'register'}
      title={mode === 'signin' ? 'Welcome back.' : 'Begin your institutional file.'}
      subtitle={
        mode === 'signin'
          ? 'Access your courses, advisory engagements, orders and institutional records.'
          : 'One account for professional training, advisory engagements and the institute’s knowledge library.'
      }
    >
      <div className="grid grid-cols-2 gap-1 border border-ink/15 bg-paper p-1" role="tablist" aria-label="Account access">
        <button
          type="button"
          role="tab"
          aria-selected={mode === 'signin'}
          onClick={() => switchMode('signin')}
          className={cn(
            'px-3 py-2.5 font-mono text-[10px] font-bold uppercase tracking-[0.16em] transition',
            mode === 'signin' ? 'bg-ink text-paper' : 'text-ink/60 hover:bg-paper-light hover:text-ink',
          )}
        >
          Sign in
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={mode === 'register'}
          onClick={() => switchMode('register')}
          className={cn(
            'px-3 py-2.5 font-mono text-[10px] font-bold uppercase tracking-[0.16em] transition',
            mode === 'register' ? 'bg-ink text-paper' : 'text-ink/60 hover:bg-paper-light hover:text-ink',
          )}
        >
          Create account
        </button>
      </div>

      <form onSubmit={submit} className="mt-6 space-y-4">
        {mode === 'signin' && params.get('expired') ? (
          <Alert tone="warning">Your session expired. Sign in again to continue where you left off.</Alert>
        ) : null}
        {mode === 'signin' && params.get('verified') === '1' ? (
          <Alert tone="success">Your email is verified. You can now sign in.</Alert>
        ) : null}
        {error ? <Alert tone="danger">{error}</Alert> : null}

        {mode === 'signin' ? (
          <>
            <Field label="Email address" required>
              <Input
                type="email"
                autoComplete="email"
                value={loginForm.email}
                onChange={(event) => setLoginForm({ ...loginForm, email: event.target.value })}
                required
                className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
              />
            </Field>
            <Field label="Password" required>
              <Input
                type="password"
                autoComplete="current-password"
                value={loginForm.password}
                onChange={(event) => setLoginForm({ ...loginForm, password: event.target.value })}
                required
                className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
              />
            </Field>
            <div className="-mt-2 flex flex-wrap items-center justify-between gap-2 text-xs">
              <Link to="/forgot-password" className="font-semibold text-brass-700 underline underline-offset-4 hover:text-ink">
                Forgot your password?
              </Link>
              {error?.toLowerCase().includes('verify') && loginForm.email.trim() ? (
                <Link
                  to={`/verify-email?email=${encodeURIComponent(loginForm.email.trim())}`}
                  className="font-semibold text-brass-700 underline underline-offset-4 hover:text-ink"
                >
                  Verify your email
                </Link>
              ) : null}
            </div>
          </>
        ) : (
          <>
            <Field label="Full name" required error={fields.full_name}>
              <Input
                value={registerForm.fullName}
                onChange={(event) => setRegisterForm({ ...registerForm, fullName: event.target.value })}
                required
                autoComplete="name"
                className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
              />
            </Field>
            <Field label="Email address" required error={fields.email}>
              <Input
                type="email"
                value={registerForm.email}
                onChange={(event) => setRegisterForm({ ...registerForm, email: event.target.value })}
                required
                autoComplete="email"
                className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
              />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Password" required error={fields.password} hint="At least 8 characters.">
                <Input
                  type="password"
                  value={registerForm.password}
                  onChange={(event) => setRegisterForm({ ...registerForm, password: event.target.value })}
                  required
                  minLength={8}
                  autoComplete="new-password"
                  className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
                />
              </Field>
              <Field label="Confirm password" required>
                <Input
                  type="password"
                  value={registerForm.confirmation}
                  onChange={(event) => setRegisterForm({ ...registerForm, confirmation: event.target.value })}
                  required
                  autoComplete="new-password"
                  className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
                />
              </Field>
            </div>
          </>
        )}

        <Button
          type="submit"
          loading={busy}
          className="w-full !rounded-none px-5 py-3.5 text-sm font-semibold shadow-none"
        >
          {mode === 'signin' ? 'Enter the portal' : 'Create my account'}
          <ArrowRight className="h-4 w-4" />
        </Button>

        <p className="border-t border-ink/10 pt-4 text-center text-xs leading-relaxed text-ink/50">
          {mode === 'signin' ? 'New to the institute?' : 'Already registered?'}{' '}
          <button
            type="button"
            onClick={() => switchMode(mode === 'signin' ? 'register' : 'signin')}
            className="font-semibold text-brass-700 underline underline-offset-4 transition hover:text-ink"
          >
            {mode === 'signin' ? 'Create an account' : 'Sign in instead'}
          </button>
        </p>

        <p className="text-center text-[11px] leading-relaxed text-ink/45">
          By continuing you agree to the institute’s{' '}
          <Link to="/terms" className="underline underline-offset-2 hover:text-ink">terms</Link> and{' '}
          <Link to="/privacy-policy" className="underline underline-offset-2 hover:text-ink">privacy policy</Link>.
        </p>
      </form>
    </AuthShell>
  );
}

export function LoginPage() {
  return <GetStartedPage initialMode="signin" standalone />;
}

export function VerifyEmailPage() {
  const [params] = useSearchParams();
  const [email, setEmail] = useState(params.get('email') ?? '');
  const [code, setCode] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [verified, setVerified] = useState(false);
  const requestedNext = params.get('next');
  const safeNext = requestedNext && requestedNext.startsWith('/') && !requestedNext.startsWith('//') ? requestedNext : null;
  const loginParams = new URLSearchParams({ verified: '1' });
  if (safeNext) loginParams.set('next', safeNext);
  const loginUrl = `/login?${loginParams.toString()}`;

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    setNotice(null);
    try {
      await api.post<{ verified: boolean }>('/auth/verify-email', { email: email.trim(), code: code.trim() });
      setVerified(true);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Email verification could not be completed.');
    } finally {
      setBusy(false);
    }
  };

  const resend = async () => {
    setBusy(true);
    setError(null);
    setNotice(null);
    try {
      const result = await api.post<{ message: string }>('/auth/resend-verification', { email: email.trim() });
      setNotice(result.message);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'A verification code could not be sent.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthShell
      standalone
      scrollable
      title="Verify your email."
      subtitle="Enter the six-digit code sent to your email address to activate your account."
    >
      {verified ? (
        <div className="space-y-5">
          <Alert tone="success">Your email address has been verified.</Alert>
          <Link to={loginUrl} className="inline-flex items-center gap-2 text-sm font-semibold text-brass-700 hover:text-ink">
            Continue to sign in <ArrowRight className="h-4 w-4" />
          </Link>
        </div>
      ) : (
        <form onSubmit={submit} className="space-y-4">
          {error ? <Alert tone="danger">{error}</Alert> : null}
          {notice ? <Alert tone="success">{notice}</Alert> : null}
          <Field label="Email address" required>
            <Input
              type="email"
              autoComplete="email"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              required
              className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
            />
          </Field>
          <Field label="Verification code" required hint="The code expires after 15 minutes.">
            <Input
              inputMode="numeric"
              autoComplete="one-time-code"
              maxLength={6}
              pattern="[0-9]{6}"
              value={code}
              onChange={(event) => setCode(event.target.value.replace(/\D/g, '').slice(0, 6))}
              required
              className="!rounded-none border-ink/20 bg-white px-4 py-3.5 font-mono tracking-[0.3em] focus:border-brass-500 focus:ring-brass-200/40"
            />
          </Field>
          <Button type="submit" loading={busy} className="w-full !rounded-none px-5 py-3.5 text-sm font-semibold shadow-none">
            Verify email <ArrowRight className="h-4 w-4" />
          </Button>
          <button type="button" onClick={resend} disabled={busy || !email.trim()} className="w-full text-center text-xs font-semibold text-brass-700 underline underline-offset-4 disabled:opacity-50">
            Resend verification code
          </button>
          <p className="text-center text-xs text-ink/55">
            <Link to="/login" className="underline underline-offset-4 hover:text-ink">Return to sign in</Link>
          </p>
        </form>
      )}
    </AuthShell>
  );
}

export function ForgotPasswordPage() {
  const navigate = useNavigate();
  const [email, setEmail] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    try {
      await api.post<{ message: string }>('/auth/forgot-password', { email: email.trim() });
      navigate(`/reset-password?email=${encodeURIComponent(email.trim())}&requested=1`, { replace: true });
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'A password reset code could not be requested.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthShell
      standalone
      scrollable
      title="Reset your password."
      subtitle="We’ll send a one-time reset code to the email address on your account."
    >
      <form onSubmit={submit} className="space-y-4">
        {error ? <Alert tone="danger">{error}</Alert> : null}
        <Field label="Email address" required>
          <Input
            type="email"
            autoComplete="email"
            value={email}
            onChange={(event) => setEmail(event.target.value)}
            required
            className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
          />
        </Field>
        <Button type="submit" loading={busy} className="w-full !rounded-none px-5 py-3.5 text-sm font-semibold shadow-none">
          Send reset code <ArrowRight className="h-4 w-4" />
        </Button>
        <p className="text-center text-xs text-ink/55">
          <Link to="/login" className="underline underline-offset-4 hover:text-ink">Return to sign in</Link>
        </p>
      </form>
    </AuthShell>
  );
}

export function ResetPasswordPage() {
  const [params] = useSearchParams();
  const [email, setEmail] = useState(params.get('email') ?? '');
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [fields, setFields] = useState<Record<string, string>>({});
  const [reset, setReset] = useState(false);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    setFields({});
    try {
      await api.post<{ password_reset: boolean }>('/auth/reset-password', {
        email: email.trim(),
        code: code.trim(),
        password,
        password_confirmation: confirmation,
      });
      setReset(true);
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
        setFields(err.fields);
      } else {
        setError('The password could not be reset.');
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthShell
      standalone
      scrollable
      title="Choose a new password."
      subtitle="Use the six-digit code emailed to you to set a new password."
    >
      {reset ? (
        <div className="space-y-5">
          <Alert tone="success">Your password has been reset. You can sign in with the new password.</Alert>
          <Link to="/login" className="inline-flex items-center gap-2 text-sm font-semibold text-brass-700 hover:text-ink">
            Continue to sign in <ArrowRight className="h-4 w-4" />
          </Link>
        </div>
      ) : (
        <form onSubmit={submit} className="space-y-4">
          {params.get('requested') === '1' ? (
            <Alert tone="info">If an account exists for this address, we’ll send a reset code. Check your inbox and spam folder; if no email arrives, contact the institute.</Alert>
          ) : null}
          {error ? <Alert tone="danger">{error}</Alert> : null}
          <Field label="Email address" required>
            <Input
              type="email"
              autoComplete="email"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              required
              className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
            />
          </Field>
          <Field label="Reset code" required error={fields.code}>
            <Input
              inputMode="numeric"
              autoComplete="one-time-code"
              maxLength={6}
              pattern="[0-9]{6}"
              value={code}
              onChange={(event) => setCode(event.target.value.replace(/\D/g, '').slice(0, 6))}
              required
              className="!rounded-none border-ink/20 bg-white px-4 py-3.5 font-mono tracking-[0.3em] focus:border-brass-500 focus:ring-brass-200/40"
            />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="New password" required hint="At least 8 characters." error={fields.password}>
              <Input
                type="password"
                autoComplete="new-password"
                minLength={8}
                value={password}
                onChange={(event) => setPassword(event.target.value)}
                required
                className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
              />
            </Field>
            <Field label="Confirm password" required error={fields.password_confirmation}>
              <Input
                type="password"
                autoComplete="new-password"
                value={confirmation}
                onChange={(event) => setConfirmation(event.target.value)}
                required
                className="!rounded-none border-ink/20 bg-white px-4 py-3.5 focus:border-brass-500 focus:ring-brass-200/40"
              />
            </Field>
          </div>
          <Button type="submit" loading={busy} className="w-full !rounded-none px-5 py-3.5 text-sm font-semibold shadow-none">
            Reset password <ArrowRight className="h-4 w-4" />
          </Button>
        </form>
      )}
    </AuthShell>
  );
}
export function RegisterPage() {
  return <GetStartedPage initialMode="register" />;
}

export function NotFoundPage() {
  return (
    <div className="relative overflow-hidden bg-paper">
      <div className="pointer-events-none absolute inset-0 blueprint opacity-60" aria-hidden="true" />
      <div className="shell relative flex min-h-[75vh] flex-col justify-center py-10">
        <p className="eyebrow text-brass-600">Index / Not found</p>
        <div className="mt-6 flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
          <div>
            <p className="font-display text-[clamp(6rem,20vw,15rem)] font-light leading-[0.75] tracking-[-0.05em] text-ink/10">404</p>
            <h1 className="mt-4 display-2 max-w-2xl text-ink">This page is not part of the platform.</h1>
            <p className="mt-4 max-w-md text-sm leading-relaxed text-ink/55">
              The address may have changed, or the record you are looking for is no longer published.
            </p>
            <div className="mt-8 flex flex-wrap gap-3">
              <Link to="/" className="inline-flex items-center gap-2 bg-ink px-5 py-3 text-sm font-medium text-paper transition hover:bg-brass-400 hover:text-ink">
                Return home <ArrowRight className="h-4 w-4" />
              </Link>
              <Link to="/courses" className="inline-flex items-center gap-2 border border-ink/20 px-5 py-3 text-sm font-medium text-ink transition hover:border-ink/60">
                Browse programmes
              </Link>
            </div>
          </div>
          <div className="hidden max-w-[14rem] border-l border-ink/15 pl-6 lg:block">
            <p className="eyebrow text-ink/35">Useful routes</p>
            <ul className="mt-4 space-y-2 text-sm text-ink/55">
              <li><Link className="link-underline hover:text-ink" to="/about">About the institute</Link></li>
              <li><Link className="link-underline hover:text-ink" to="/services/advisoryservices">Services</Link></li>
              <li><Link className="link-underline hover:text-ink" to="/publications">Publications</Link></li>
              <li><Link className="link-underline hover:text-ink" to="/contact">Contact</Link></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  );
}

export function CertificateVerifyPage() {
  const { number } = useParams();
  const { data, loading, error } = useApi<CertificateRecord>(
    number ? `/certificates/verify/${encodeURIComponent(number)}` : null,
  );

  const records: { label: string; value: string | null | undefined }[] = data
    ? [
        { label: 'Certificate number', value: data.certificate_number },
        { label: 'Holder', value: data.holder },
        { label: 'Programme', value: data.course },
        { label: 'Issued', value: data.issued_at ? formatDate(data.issued_at) : null },
        { label: 'Completed', value: data.completion_date ? formatDate(data.completion_date) : null },
        { label: 'Duration', value: data.duration },
        { label: 'Institution', value: data.institution },
      ]
    : [];

  return (
    <div>
      <PageHero
        index="Register / Verify"
        eyebrow="Certificate register"
        variant="compact"
        title={
          <>
            Certificate <em className="italic text-ink">verification.</em>
          </>
        }
        lead="Confirm that a certificate is recorded in the GLOBAL Institute register."
      />

      <section className="bg-paper-light py-8 lg:py-10">
        <div className="shell-narrow">
          {loading ? (
            <LoadingBlock label="Checking the register…" />
          ) : error ? (
            <div className="border border-red-200 bg-white p-8 text-center sm:p-12">
              <p className="eyebrow text-red-600">Not verified</p>
              <h1 className="mt-3 display-3 text-ink">No matching certificate</h1>
              <p className="mx-auto mt-3 max-w-md text-sm leading-relaxed text-ink/55">{error}</p>
              <div className="mt-6">
                <ArrowLink to="/contact">Contact the institute</ArrowLink>
              </div>
            </div>
          ) : data ? (
            <div className="border border-ink/10 bg-paper">
              <div className="flex flex-col gap-4 border-b border-ink/10 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                <div className="flex items-center gap-4">
                  <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-brass-400/60 text-brass-600">
                    <CheckCircle2 className="h-5 w-5" strokeWidth={1.5} />
                  </span>
                  <div>
                    <p className="eyebrow text-brass-600">Record verified</p>
                    <h1 className="mt-1 font-display text-2xl leading-tight text-ink">Certificate in good standing</h1>
                  </div>
                </div>
                <p className="font-mono text-[9px] uppercase tracking-[0.18em] text-ink/35">GLOBAL register</p>
              </div>
              <dl className="p-6 sm:p-8">
                {records
                  .filter((record) => Boolean(record.value))
                  .map((record) => (
                    <div key={record.label} className="grid gap-1 border-b border-ink/10 py-3 last:border-b-0 sm:grid-cols-[12rem_1fr]">
                      <dt className="eyebrow text-ink/35">{record.label}</dt>
                      <dd className="text-sm text-ink/80">{record.value}</dd>
                    </div>
                  ))}
              </dl>
              <p className="border-t border-ink/10 p-6 text-xs leading-relaxed text-ink/45 sm:px-8">
                Verification confirms the record held by the institute. It does not replace the signed certificate
                document.
              </p>
            </div>
          ) : null}

          <div className="mt-8 flex flex-wrap gap-x-8 gap-y-3">
            <ArrowLink to="/">Return to the institute</ArrowLink>
            <ArrowLink to="/courses">Browse programmes</ArrowLink>
          </div>
        </div>
      </section>
    </div>
  );
}

function AuthShell({
  title,
  subtitle,
  children,
  standalone = false,
  scrollable = false,
}: {
  title: string;
  subtitle: string;
  children: React.ReactNode;
  standalone?: boolean;
  scrollable?: boolean;
}) {
  useEffect(() => {
    if (standalone && !scrollable) window.scrollTo(0, 0);
  }, [standalone, scrollable]);

  if (standalone) {
    return (
      <div
        className={cn(
          'relative flex items-center justify-center bg-[#fbfaf6] p-4 text-ink sm:p-6',
          scrollable ? 'min-h-[100dvh] overflow-y-auto' : 'h-[100dvh] overflow-hidden',
        )}
      >
        <div className="relative w-full max-w-md">
          <div className="text-ink">
            <div className="p-2 sm:p-4">
              <AuthPanelHeading title={title} subtitle={subtitle} />
              <div className="mt-6 border-t border-ink/15 pt-5">{children}</div>
            </div>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="relative min-h-[calc(100vh-5rem)] overflow-hidden bg-ink py-10 text-paper sm:py-14 lg:py-12">
      <div className="pointer-events-none absolute inset-0 blueprint-dark opacity-45" aria-hidden="true" />
      <div
        className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_15%_18%,rgba(185,140,53,0.24),transparent_36%),radial-gradient(circle_at_82%_82%,rgba(34,68,95,0.55),transparent_42%)]"
        aria-hidden="true"
      />
      <div className="pointer-events-none absolute -left-32 top-1/4 h-[28rem] w-[28rem] rounded-full border border-paper/10" aria-hidden="true" />
      <div className="pointer-events-none absolute -right-20 bottom-0 h-[20rem] w-[20rem] rounded-full border border-brass-400/20" aria-hidden="true" />
      <p
        aria-hidden="true"
        className="pointer-events-none absolute -bottom-10 left-1/2 -translate-x-1/2 select-none font-display text-[clamp(8rem,22vw,24rem)] leading-none tracking-[-0.06em] text-paper/[0.035]"
      >
        GLOBAL
      </p>

      <div className="shell relative flex min-h-[calc(100vh-13rem)] items-center">
        <div className="mx-auto w-full max-w-5xl">
          <div className="relative overflow-hidden border border-paper/15 bg-paper-light text-ink shadow-[0_45px_120px_-45px_rgba(0,0,0,0.85)]">
            <div className="grid lg:grid-cols-[0.88fr_1.12fr]">
              <aside className="relative overflow-hidden bg-[#0b1c2b] p-7 text-paper sm:p-9 lg:p-10">
                <div className="pointer-events-none absolute inset-0 blueprint-dark opacity-40" aria-hidden="true" />
                <div className="pointer-events-none absolute -right-24 -top-24 h-64 w-64 rounded-full border border-brass-400/20" aria-hidden="true" />
                <div className="pointer-events-none absolute -bottom-24 -left-24 h-56 w-56 rounded-full border border-paper/10" aria-hidden="true" />

                <div className="relative flex h-full flex-col justify-between">
                  <Link to="/" aria-label="GLOBAL Institute home" className="inline-flex items-center gap-3">
                    <img src="/logo-512.png" alt="" className="h-11 w-11 object-contain" />
                    <span className="leading-tight">
                      <span className="block font-display text-lg text-paper">GLOBAL Institute</span>
                      <span className="block font-mono text-[9px] font-semibold uppercase tracking-[0.16em] text-paper/55">
                        Research &amp; Advisory
                      </span>
                    </span>
                  </Link>

                  <div className="my-12">
                    <div className="auth-rule h-px w-20" aria-hidden="true" />
                    <p className="eyebrow mt-5 text-brass-300">One institutional account</p>
                    <p className="mt-4 max-w-sm font-display text-[clamp(2rem,3.2vw,3rem)] font-light leading-[1.04] tracking-[-0.03em] text-paper">
                      One file. The whole institute.
                    </p>
                    <p className="mt-4 max-w-sm text-sm leading-relaxed text-paper/65">
                      Professional training, research and advisory work stay connected from first enquiry to final
                      certificate.
                    </p>
                    <ul className="mt-8 space-y-3 border-t border-paper/15 pt-5 text-sm text-paper/75">
                      {[
                        'Track course progress and certificates',
                        'Follow advisory requests and deliverables',
                        'Keep orders, invoices and records together',
                      ].map((item) => (
                        <li key={item} className="flex items-start gap-2.5">
                          <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-brass-400" strokeWidth={1.5} />
                          {item}
                        </li>
                      ))}
                    </ul>
                  </div>

                  <div className="relative flex flex-wrap items-center justify-between gap-2 border-t border-paper/15 pt-4 font-mono text-[8px] uppercase tracking-[0.16em] text-paper/40">
                    <span>Research · Education · Advisory</span>
                    <span>Kigali / RW</span>
                  </div>
                </div>
              </aside>

              <div className="relative bg-paper-light p-6 sm:p-9 lg:p-10">
                <AuthPanelHeading title={title} subtitle={subtitle} />
                <div className="mt-7 border-t border-ink/15 pt-6">{children}</div>
              </div>
            </div>

            <div className="flex flex-col justify-between gap-2 border-t border-ink/10 bg-paper px-5 py-3 font-mono text-[8px] uppercase tracking-[0.16em] text-ink/40 sm:flex-row sm:items-center sm:px-7">
              <span>GLOBAL / Institute portal</span>
              <span>Encrypted session · Kigali, Rwanda</span>
            </div>
          </div>

          <p className="mt-5 text-center text-xs leading-relaxed text-paper/50">
            Need help with access?{' '}
            <Link to="/contact" className="font-semibold text-paper/80 underline underline-offset-4 transition hover:text-paper">
              Contact the institute
            </Link>
            .
          </p>
        </div>
      </div>
    </div>
  );
}

function AuthPanelHeading({ title, subtitle }: { title: string; subtitle: string }) {
  return (
    <>
      <div className="flex items-center justify-between gap-4">
        <p className="eyebrow text-brass-600">Portal access</p>
        <span className="inline-flex items-center gap-1.5 font-mono text-[8px] uppercase tracking-[0.16em] text-ink/40">
          <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true" /> Secure session
        </span>
      </div>
      <h1 className="mt-5 display-2 max-w-md text-ink">{title}</h1>
      <p className="mt-3 max-w-md text-sm leading-relaxed text-ink/60">{subtitle}</p>
    </>
  );
}
