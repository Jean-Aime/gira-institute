import type * as React from 'react';
import { useEffect, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import {
  ArrowRight,
  BookOpen,
  Building2,
  CheckCircle2,
  GraduationCap,
  Mail,
  MapPin,
  Phone,
  Search,
  ShieldCheck,
  Sparkles,
  Users,
} from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useSite } from '../../contexts/SiteContext';
import { ApiError, api } from '../../lib/api';
import { titleCase } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import type { Course, Publication, Service } from '../../types';
import { AssetImage, EmptyBlock, ErrorBlock, LoadingBlock, SectionHeading } from '../../components/common';
import { CourseCard, PublicationCard, ServiceCard } from '../../components/cards';
import { Alert, Button, Card, Field, Input, Select, Textarea } from '../../components/ui';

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

export function HomePage() {
  const { site, loading, error } = useSite();
  const stats = useSiteStats();
  const [bannerIndex, setBannerIndex] = useState(0);

  useEffect(() => {
    if (!site?.banners || site.banners.length < 2) return;
    const timer = window.setInterval(() => setBannerIndex((index) => (index + 1) % site.banners.length), 7000);
    return () => window.clearInterval(timer);
  }, [site?.banners]);

  if (loading) return <LoadingBlock label="Loading the institute…" className="min-h-[60vh]" />;
  if (error || !site) return <div className="mx-auto max-w-3xl px-6 py-20"><ErrorBlock message={error ?? 'Institute information is unavailable.'} /></div>;

  const banner = site.banners[bannerIndex];
  const settings = site.settings;

  return (
    <div>
      <section className="relative overflow-hidden bg-navy-950 text-white">
        <div className="absolute inset-0 opacity-25">
          <div className="absolute -right-20 top-0 h-[32rem] w-[32rem] rounded-full bg-royal-600 blur-3xl" />
          <div className="absolute -left-24 bottom-0 h-80 w-80 rounded-full bg-cyan-700 blur-3xl" />
        </div>
        <div className="relative mx-auto grid max-w-7xl gap-10 px-6 py-16 lg:grid-cols-[1.15fr_0.85fr] lg:py-24">
          <div>
            <div className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs text-white/75">
              <Sparkles className="h-3.5 w-3.5 text-gold-400" />
              {settings.institution_full_name ?? 'Global Institute of Research & Advisory'}
            </div>
            <h1 className="mt-5 max-w-2xl font-serif text-4xl font-semibold leading-[1.1] sm:text-5xl lg:text-6xl">
              Evidence-led research. <span className="text-gold-400">Professional education.</span> Institutional impact.
            </h1>
            <p className="mt-5 max-w-xl text-base leading-relaxed text-white/70">
              {settings.tagline ??
                'GIRA Institute equips professionals, organisations and public institutions with the research, advisory support and accredited training needed to act with confidence.'}
            </p>
            <div className="mt-7 flex flex-wrap gap-3">
              <Link to="/courses">
                <Button size="lg" variant="gold">
                  Explore training <ArrowRight className="h-4 w-4" />
                </Button>
              </Link>
              <Link to="/services">
                <Button size="lg" className="border border-white/20 bg-white/5 text-white hover:bg-white/10">
                  Advisory services
                </Button>
              </Link>
            </div>
            {banner ? (
              <div className="mt-10 max-w-xl rounded-xl border border-white/15 bg-white/5 p-4 backdrop-blur">
                <p className="text-[10px] font-semibold uppercase tracking-[0.18em] text-gold-400">Institutional announcement</p>
                <p className="mt-1 font-serif text-lg text-white">{banner.title}</p>
                {banner.subtitle ? <p className="mt-1 text-sm text-white/60">{banner.subtitle}</p> : null}
                {banner.link_url ? (
                  <Link to={banner.link_url} className="mt-2 inline-flex items-center gap-1 text-xs font-medium text-gold-300 hover:underline">
                    Learn more <ArrowRight className="h-3 w-3" />
                  </Link>
                ) : null}
              </div>
            ) : null}
          </div>

          <div className="relative">
            <div className="rounded-2xl border border-white/15 bg-white/5 p-6 backdrop-blur">
              <div className="flex items-center gap-3">
                <img src="/logo-512.png" alt="" className="h-12 w-12 rounded-full bg-white/10 p-1" />
                <div>
                  <p className="text-sm font-semibold">GIRA Institute</p>
                  <p className="text-xs text-white/50">{settings.contact_address ?? 'Kigali, Rwanda'}</p>
                </div>
              </div>
              <div className="mt-6 grid grid-cols-2 gap-4">
                {(stats.length > 0 ? stats : [
                  { key: 'research', label: 'Research projects', value: '—' },
                  { key: 'learners', label: 'Professionals trained', value: '—' },
                  { key: 'services', label: 'Advisory mandates', value: '—' },
                  { key: 'partners', label: 'Institutional partners', value: '—' },
                ]).map((stat) => (
                  <div key={stat.key} className="rounded-lg border border-white/10 bg-navy-900/50 p-3">
                    <p className="font-serif text-2xl font-semibold text-gold-300">{Number(stat.value).toLocaleString()}</p>
                    <p className="mt-0.5 text-[11px] leading-tight text-white/50">{stat.label}</p>
                  </div>
                ))}
              </div>
              <div className="mt-5 space-y-2 border-t border-white/10 pt-4 text-xs text-white/60">
                {['Accredited professional development', 'Institutional research partnerships', 'Advisory with measurable outcomes'].map((item) => (
                  <p key={item} className="flex items-center gap-2">
                    <CheckCircle2 className="h-3.5 w-3.5 text-gold-400" /> {item}
                  </p>
                ))}
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="border-b border-navy-100 bg-white">
        <div className="mx-auto grid max-w-7xl grid-cols-2 gap-4 px-6 py-8 sm:grid-cols-4">
          {[
            { icon: <GraduationCap className="h-5 w-5" />, label: 'Professional education', value: `${site.stats?.courses ?? 0} courses` },
            { icon: <ShieldCheck className="h-5 w-5" />, label: 'Advisory practice', value: `${site.stats?.services ?? 0} services` },
            { icon: <Users className="h-5 w-5" />, label: 'Learner community', value: `${site.stats?.students ?? 0} members` },
            { icon: <BookOpen className="h-5 w-5" />, label: 'Knowledge output', value: `${site.stats?.publications ?? 0} publications` },
          ].map((item) => (
            <div key={item.label} className="flex items-start gap-3">
              <span className="rounded-lg bg-royal-50 p-2 text-royal-700">{item.icon}</span>
              <div>
                <p className="text-sm font-semibold text-navy-900">{item.value}</p>
                <p className="text-xs text-navy-500">{item.label}</p>
              </div>
            </div>
          ))}
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-6 py-16">
        <SectionHeading
          eyebrow="Professional training"
          title="Programmes built for practitioners"
          description="Short, rigorous courses designed around real institutional problems — delivered online, in person or hybrid."
          action={
            <Link to="/courses">
              <Button variant="secondary">
                Browse all courses <ArrowRight className="h-4 w-4" />
              </Button>
            </Link>
          }
        />
        {site.featured_courses.length === 0 ? (
          <div className="mt-8">
            <EmptyBlock title="Courses are being prepared" description="The catalogue will appear here as soon as programmes are published." />
          </div>
        ) : (
          <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {site.featured_courses.slice(0, 3).map((course) => (
              <CourseCard key={course.id} course={course} />
            ))}
          </div>
        )}
      </section>

      <section className="bg-navy-50/60 py-16">
        <div className="mx-auto max-w-7xl px-6">
          <SectionHeading
            eyebrow="Research & advisory"
            title="Where evidence meets institutional practice"
            description="Our advisory work spans governance, monitoring and evaluation, digital transformation, and institutional strengthening."
            action={
              <Link to="/services">
                <Button variant="secondary">
                  Explore services <ArrowRight className="h-4 w-4" />
                </Button>
              </Link>
            }
          />
          <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {site.focus_areas.slice(0, 6).map((area) => (
              <Link key={area.id} to={`/services/${area.id}`}>
                <Card className="h-full p-5 transition hover:border-royal-200 hover:shadow-lg">
                  <p className="text-xs font-semibold uppercase tracking-[0.14em] text-gold-600">{area.service_count} services</p>
                  <h3 className="mt-2 font-serif text-lg font-semibold text-navy-950">{area.name}</h3>
                  <p className="mt-2 line-clamp-3 text-sm text-navy-500">{area.description ?? 'Advisory support tailored to institutional priorities.'}</p>
                  <span className="mt-3 inline-flex items-center gap-1 text-sm font-medium text-royal-700">
                    View services <ArrowRight className="h-3.5 w-3.5" />
                  </span>
                </Card>
              </Link>
            ))}
          </div>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-6 py-16">
        <SectionHeading
          eyebrow="Knowledge"
          title="Latest from the institute"
          description="Research commentary, institutional updates and practical briefings from our faculty and advisors."
          action={
            <Link to="/publications">
              <Button variant="secondary">
                All publications <ArrowRight className="h-4 w-4" />
              </Button>
            </Link>
          }
        />
        {site.latest_publications.length === 0 ? (
          <div className="mt-8">
            <EmptyBlock title="No publications yet" description="Published research and commentary will appear here." />
          </div>
        ) : (
          <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {site.latest_publications.slice(0, 3).map((publication) => (
              <PublicationCard key={publication.id} publication={publication} />
            ))}
          </div>
        )}
      </section>

      {site.team.length > 0 ? (
        <section className="border-t border-navy-100 bg-white py-16">
          <div className="mx-auto max-w-7xl px-6">
            <SectionHeading eyebrow="Leadership" title="Faculty and advisory leadership" description="Practitioners and researchers who lead our teaching and advisory engagements." action={<Link to="/about"><Button variant="secondary">About the institute</Button></Link>} />
            <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {site.team.slice(0, 4).map((member) => (
                <Card key={member.id} className="overflow-hidden">
                  <AssetImage src={member.image_url} alt={member.name} className="aspect-[4/3] w-full" />
                  <div className="p-4">
                    <p className="font-serif text-base font-semibold text-navy-950">{member.name}</p>
                    <p className="text-xs font-medium uppercase tracking-wide text-royal-600">{member.position}</p>
                    {member.bio ? <p className="mt-2 line-clamp-3 text-sm text-navy-500">{member.bio}</p> : null}
                  </div>
                </Card>
              ))}
            </div>
          </div>
        </section>
      ) : null}

      <section className="bg-royal-700 py-14 text-white">
        <div className="mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 px-6 sm:flex-row sm:items-center">
          <div>
            <p className="text-xs font-semibold uppercase tracking-[0.18em] text-gold-300">Work with GIRA</p>
            <h2 className="mt-2 max-w-2xl font-serif text-2xl font-semibold sm:text-3xl">
              Bring a research or advisory mandate to a team that works with evidence.
            </h2>
            <p className="mt-2 max-w-xl text-sm text-white/70">
              Submit a project brief and our advisory office will respond with scope, timeline and fee guidance.
            </p>
          </div>
          <div className="flex gap-2">
            <Link to="/request-service">
              <Button variant="gold">Request a service</Button>
            </Link>
            <Link to="/contact">
              <Button className="border border-white/25 bg-transparent text-white hover:bg-white/10">Contact us</Button>
            </Link>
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
      <PageIntro eyebrow="The institute" title="A research and advisory institute built for application" description={settings.about_intro ?? 'GIRA Institute connects rigorous research with practical institutional support across education, governance and enterprise.'} />
      <section className="mx-auto grid max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[1.2fr_0.8fr]">
        <div className="space-y-8">
          <div>
            <h2 className="font-serif text-2xl font-semibold text-navy-950">Our mission</h2>
            <p className="mt-2 leading-relaxed text-navy-600">{settings.about_mission ?? 'To advance evidence-informed decision-making by combining research, professional education and institutional advisory services.'}</p>
          </div>
          <div>
            <h2 className="font-serif text-2xl font-semibold text-navy-950">Our vision</h2>
            <p className="mt-2 leading-relaxed text-navy-600">{settings.about_vision ?? 'Institutions across Africa and beyond using reliable evidence to deliver better outcomes for the people they serve.'}</p>
          </div>
          <div className="grid gap-4 sm:grid-cols-2">
            {values.map(([name, description, Icon]) => (
              <Card key={name} className="p-5">
                <Icon className="h-5 w-5 text-royal-600" />
                <p className="mt-3 font-serif text-lg font-semibold text-navy-950">{name}</p>
                <p className="mt-1 text-sm text-navy-500">{description}</p>
              </Card>
            ))}
          </div>
        </div>
        <Card className="h-fit p-6">
          <img src="/logo-512.png" alt="GIRA Institute" className="h-16 w-16" />
          <h3 className="mt-4 font-serif text-xl font-semibold">Institutional profile</h3>
          <dl className="mt-4 space-y-3 text-sm">
            <div><dt className="text-navy-400">Legal name</dt><dd className="font-medium text-navy-800">{settings.institution_full_name ?? 'Global Institute of Research & Advisory'}</dd></div>
            <div><dt className="text-navy-400">Location</dt><dd className="font-medium text-navy-800">{settings.contact_address ?? 'Kigali, Rwanda'}</dd></div>
            <div><dt className="text-navy-400">Email</dt><dd className="font-medium text-navy-800">{settings.contact_email ?? '—'}</dd></div>
            <div><dt className="text-navy-400">Telephone</dt><dd className="font-medium text-navy-800">{settings.contact_phone ?? '—'}</dd></div>
          </dl>
          <div className="mt-5 border-t border-navy-100 pt-4 text-xs text-navy-500">
            Institutional policies, registration details and accreditation statements are maintained by the administrator in platform settings.
          </div>
        </Card>
      </section>

      {site && site.team.length > 0 ? (
        <section className="bg-navy-50/60 py-14">
          <div className="mx-auto max-w-7xl px-6">
            <SectionHeading eyebrow="People" title="Faculty and advisors" />
            <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {site.team.map((member) => (
                <Card key={member.id} className="overflow-hidden">
                  <AssetImage src={member.image_url} alt={member.name} className="aspect-[4/3] w-full" />
                  <div className="p-4">
                    <p className="font-serif font-semibold text-navy-950">{member.name}</p>
                    <p className="text-xs uppercase tracking-wide text-royal-600">{member.position}</p>
                    {member.bio ? <p className="mt-2 text-sm text-navy-500">{member.bio}</p> : null}
                  </div>
                </Card>
              ))}
            </div>
          </div>
        </section>
      ) : null}
    </div>
  );
}

export function FocusAreasPage() {
  const { site, loading } = useSite();
  if (loading) return <LoadingBlock className="min-h-[50vh]" />;
  return (
    <div>
      <PageIntro eyebrow="Institutional focus" title="Research and advisory focus areas" description="Our service portfolio is organised around the institutional systems that determine whether evidence becomes action." />
      <section className="mx-auto max-w-7xl px-6 py-14">
        <div className="grid gap-5 md:grid-cols-2">
          {(site?.focus_areas ?? []).map((area, index) => (
            <Card key={area.id} className="p-6">
              <div className="flex items-start justify-between gap-4">
                <span className="font-serif text-3xl font-semibold text-navy-200">{String(index + 1).padStart(2, '0')}</span>
                <span className="text-xs font-medium uppercase tracking-wide text-gold-600">{area.service_count} services</span>
              </div>
              <h2 className="mt-3 font-serif text-xl font-semibold text-navy-950">{area.name}</h2>
              <p className="mt-2 text-sm leading-relaxed text-navy-500">{area.description ?? 'Advisory support tailored to this institutional priority.'}</p>
              <Link to={`/services/${area.id}`} className="mt-4 inline-flex items-center gap-1 text-sm font-medium text-royal-700 hover:underline">
                Explore services <ArrowRight className="h-4 w-4" />
              </Link>
            </Card>
          ))}
        </div>
      </section>
    </div>
  );
}

export function ContactPage() {
  const { site } = useSite();
  const settings = site?.settings ?? {};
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

  return (
    <div>
      <PageIntro eyebrow="Contact" title="Speak with the institute" description="Enquiries about training, research partnerships, advisory mandates or institutional collaboration are welcome." />
      <section className="mx-auto grid max-w-7xl gap-8 px-6 py-14 lg:grid-cols-[0.9fr_1.1fr]">
        <div className="space-y-4">
          {[
            { icon: <Mail className="h-5 w-5" />, label: 'Email', value: settings.contact_email ?? '—', href: `mailto:${settings.contact_email ?? ''}` },
            { icon: <Phone className="h-5 w-5" />, label: 'Telephone', value: settings.contact_phone ?? '—', href: `tel:${settings.contact_phone ?? ''}` },
            { icon: <MapPin className="h-5 w-5" />, label: 'Office', value: settings.contact_address ?? '—' },
            { icon: <Building2 className="h-5 w-5" />, label: 'Institution', value: settings.institution_full_name ?? 'Global Institute of Research & Advisory' },
          ].map((item) => (
            <Card key={item.label} className="flex items-start gap-3 p-4">
              <span className="rounded-lg bg-royal-50 p-2 text-royal-700">{item.icon}</span>
              <div>
                <p className="text-xs uppercase tracking-wide text-navy-400">{item.label}</p>
                {item.href ? (
                  <a href={item.href} className="text-sm font-medium text-navy-800 hover:text-royal-700">{item.value}</a>
                ) : (
                  <p className="text-sm font-medium text-navy-800">{item.value}</p>
                )}
              </div>
            </Card>
          ))}
        </div>
        <Card className="p-6">
          {sent ? (
            <div className="py-10 text-center">
              <CheckCircle2 className="mx-auto h-10 w-10 text-emerald-600" />
              <h2 className="mt-3 font-serif text-xl font-semibold">Message received</h2>
              <p className="mt-2 text-sm text-navy-500">The institute has recorded your enquiry and will respond using the email address you supplied.</p>
              <Button className="mt-5" variant="secondary" onClick={() => setSent(false)}>Send another message</Button>
            </div>
          ) : (
            <form onSubmit={submit} className="space-y-4">
              <h2 className="font-serif text-xl font-semibold">Send an enquiry</h2>
              {error ? <Alert tone="danger">{error}</Alert> : null}
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Full name" required><Input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required /></Field>
                <Field label="Email address" required><Input type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} required /></Field>
              </div>
              <Field label="Subject" required><Input value={form.subject} onChange={(e) => setForm({ ...form, subject: e.target.value })} required /></Field>
              <Field label="Message" required><Textarea rows={6} value={form.message} onChange={(e) => setForm({ ...form, message: e.target.value })} required /></Field>
              <Button type="submit" loading={busy}>Send message</Button>
              <p className="text-xs text-navy-400">Your message is stored securely and visible only to authorised institute staff.</p>
            </form>
          )}
        </Card>
      </section>
    </div>
  );
}

export function SupportPage({ technical = false }: { technical?: boolean }) {
  const { user } = useAuth();
  const [form, setForm] = useState({ name: user?.full_name ?? '', email: user?.email ?? '', subject: '', category: technical ? 'technical' : 'general', priority: 'normal', message: '' });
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

  return (
    <div>
      <PageIntro
        eyebrow="Support"
        title={technical ? 'Technical support' : 'Student and client support'}
        description={technical ? 'Report a platform issue, access problem or technical fault to the institute support desk.' : 'Ask a question about learning, assessments, payments, resources or advisory engagements.'}
      />
      <section className="mx-auto grid max-w-6xl gap-8 px-6 py-14 lg:grid-cols-[1fr_1.2fr]">
        <div className="space-y-4">
          {[
            ['Learning support', 'Course access, lesson content, assessments and certificates.'],
            ['Account support', 'Registration, sign-in, profile and notification issues.'],
            ['Payment support', 'Mobile Money and bank transfer confirmation for courses, products and services.'],
            ['Technical support', 'Platform errors, uploads, browser compatibility and performance.'],
          ].map(([title, text]) => (
            <Card key={title} className="p-4">
              <p className="font-medium text-navy-800">{title}</p>
              <p className="mt-1 text-sm text-navy-500">{text}</p>
            </Card>
          ))}
        </div>
        <Card className="p-6">
          {reference ? (
            <div className="py-10 text-center">
              <CheckCircle2 className="mx-auto h-10 w-10 text-emerald-600" />
              <h2 className="mt-3 font-serif text-xl font-semibold">Support request logged</h2>
              <p className="mt-2 text-sm text-navy-500">Reference {reference}. Institute staff can now review your request.</p>
              <Button className="mt-5" variant="secondary" onClick={() => setReference(null)}>Submit another request</Button>
            </div>
          ) : (
            <form onSubmit={submit} className="space-y-4">
              <h2 className="font-serif text-xl font-semibold">Submit a support request</h2>
              {error ? <Alert tone="danger">{error}</Alert> : null}
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Full name" required><Input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required /></Field>
                <Field label="Email" required><Input type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} required /></Field>
              </div>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Category">
                  <Select value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })}>
                    {['general', 'technical', 'billing', 'course', 'account'].map((option) => <option key={option} value={option}>{titleCase(option)}</option>)}
                  </Select>
                </Field>
                <Field label="Priority">
                  <Select value={form.priority} onChange={(e) => setForm({ ...form, priority: e.target.value })}>
                    {['low', 'normal', 'high'].map((option) => <option key={option} value={option}>{titleCase(option)}</option>)}
                  </Select>
                </Field>
              </div>
              <Field label="Subject" required><Input value={form.subject} onChange={(e) => setForm({ ...form, subject: e.target.value })} required /></Field>
              <Field label="Describe the issue" required><Textarea rows={6} value={form.message} onChange={(e) => setForm({ ...form, message: e.target.value })} required /></Field>
              <Button type="submit" loading={busy}>Submit request</Button>
            </form>
          )}
        </Card>
      </section>
    </div>
  );
}

export function SearchPage() {
  const [params, setParams] = useSearchParams();
  const query = params.get('q') ?? '';
  const [input, setInput] = useState(query);
  useEffect(() => setInput(query), [query]);
  const { data, loading, error } = useApi<any>(query ? `/search?q=${encodeURIComponent(query)}` : null, [query]);

  const courses: Course[] = data?.courses ?? [];
  const services: Service[] = data?.services ?? [];
  const publications: Publication[] = data?.publications ?? [];
  const total = courses.length + services.length + publications.length;

  return (
    <div>
      <PageIntro eyebrow="Search" title="Find institute content" description="Search published courses, advisory services and institutional publications." />
      <section className="mx-auto max-w-7xl px-6 py-10">
        <form
          className="flex max-w-xl gap-2"
          onSubmit={(event) => {
            event.preventDefault();
            setParams(input.trim() ? { q: input.trim() } : {});
          }}
        >
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-navy-400" />
            <Input value={input} onChange={(event) => setInput(event.target.value)} placeholder="Search the institute…" className="pl-9" />
          </div>
          <Button type="submit">Search</Button>
        </form>

        <div className="mt-8 space-y-8">
          {!query ? (
            <EmptyBlock title="Enter a search term" description="Search across training programmes, advisory services and published research." />
          ) : loading ? (
            <LoadingBlock />
          ) : error ? (
            <ErrorBlock message={error} />
          ) : total === 0 ? (
            <EmptyBlock title={`No results for “${query}”`} description="Try a broader term or browse the course and service catalogues." />
          ) : (
            <>
              <p className="text-sm text-navy-500">{total} result(s) for “{query}”</p>
              {courses.length > 0 ? (
                <div>
                  <h2 className="font-serif text-xl font-semibold">Courses</h2>
                  <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{courses.map((course) => <CourseCard key={course.id} course={course} />)}</div>
                </div>
              ) : null}
              {services.length > 0 ? (
                <div>
                  <h2 className="font-serif text-xl font-semibold">Advisory services</h2>
                  <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{services.map((service) => <ServiceCard key={service.id} service={service} />)}</div>
                </div>
              ) : null}
              {publications.length > 0 ? (
                <div>
                  <h2 className="font-serif text-xl font-semibold">Publications</h2>
                  <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{publications.map((publication) => <PublicationCard key={publication.id} publication={publication} />)}</div>
                </div>
              ) : null}
            </>
          )}
        </div>
      </section>
    </div>
  );
}

export function LegalPage({ path }: { path: 'privacy' | 'terms' | 'cookies' }) {
  const content = {
    privacy: {
      title: 'Privacy policy',
      intro: 'This policy explains how GIRA Institute handles personal information collected through this platform.',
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
      intro: 'By using this platform you agree to these institutional terms. They should be read together with the policies published by GIRA Institute.',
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
        ['Analytics', 'The institute records page views in its own database to understand which institutional content is used. Optional third-party analytics are not enabled unless explicitly configured and consented to.'],
        ['Managing cookies', 'You can clear cookies and local storage through your browser. Essential cookies will be recreated when you next sign in.'],
      ],
    },
  }[path];

  return (
    <div>
      <PageIntro eyebrow="Institutional policy" title={content.title} description={content.intro} />
      <section className="mx-auto max-w-3xl space-y-6 px-6 py-12">
        {content.sections.map(([heading, body]) => (
          <div key={heading}>
            <h2 className="font-serif text-lg font-semibold text-navy-950">{heading}</h2>
            <p className="mt-1.5 text-sm leading-relaxed text-navy-600">{body}</p>
          </div>
        ))}
        <p className="border-t border-navy-100 pt-4 text-xs text-navy-400">
          This summary is maintained as configurable institutional content. Formal legal documents should be approved by the institute and published by an administrator.
        </p>
      </section>
    </div>
  );
}

export function LoginPage() {
  const { login, user, homePath } = useAuth();
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const [form, setForm] = useState({ email: '', password: '' });
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (user) navigate(params.get('next') ?? homePath, { replace: true });
  }, [user, homePath, navigate, params]);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const account = await login(form.email, form.password);
      const destination = params.get('next');
      navigate(destination ?? (account.role === 'admin' ? '/admin' : account.role === 'manager' ? '/manager' : '/dashboard'), { replace: true });
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Sign-in failed.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthShell title="Sign in to your portal" subtitle="Access your courses, advisory engagements, orders and institutional records.">
      <form onSubmit={submit} className="space-y-4">
        {params.get('expired') ? (
          <Alert tone="warning">Your session expired. Sign in again to continue where you left off.</Alert>
        ) : null}
        {error ? <Alert tone="danger">{error}</Alert> : null}
        <Field label="Email address" required>
          <Input type="email" autoComplete="email" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} required autoFocus />
        </Field>
        <Field label="Password" required>
          <Input type="password" autoComplete="current-password" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} required />
        </Field>
        <Button type="submit" className="w-full" loading={busy}>Sign in</Button>
        <p className="text-center text-sm text-navy-500">
          New to the institute? <Link to="/register" className="font-medium text-royal-700 hover:underline">Create an account</Link>
        </p>
      </form>
    </AuthShell>
  );
}

export function RegisterPage() {
  const { register, user, homePath } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({ fullName: '', email: '', password: '', confirmation: '' });
  const [fields, setFields] = useState<Record<string, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (user) navigate(homePath, { replace: true });
  }, [user, homePath, navigate]);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    setFields({});
    try {
      await register(form.fullName, form.email, form.password, form.confirmation);
      navigate('/dashboard', { replace: true });
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
        setFields(err.fields);
      } else {
        setError('Registration could not be completed.');
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthShell title="Create your institute account" subtitle="Register to enrol in courses, request advisory services and track your engagement with GIRA.">
      <form onSubmit={submit} className="space-y-4">
        {error ? <Alert tone="danger">{error}</Alert> : null}
        <Field label="Full name" required error={fields.full_name}>
          <Input value={form.fullName} onChange={(event) => setForm({ ...form, fullName: event.target.value })} required />
        </Field>
        <Field label="Email address" required error={fields.email}>
          <Input type="email" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} required />
        </Field>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Password" required error={fields.password} hint="At least 8 characters.">
            <Input type="password" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} required minLength={8} />
          </Field>
          <Field label="Confirm password" required>
            <Input type="password" value={form.confirmation} onChange={(event) => setForm({ ...form, confirmation: event.target.value })} required />
          </Field>
        </div>
        <Button type="submit" className="w-full" loading={busy}>Create account</Button>
        <p className="text-center text-sm text-navy-500">
          Already registered? <Link to="/login" className="font-medium text-royal-700 hover:underline">Sign in</Link>
        </p>
      </form>
    </AuthShell>
  );
}

export function NotFoundPage() {
  return (
    <div className="flex min-h-[70vh] items-center justify-center px-6 py-16">
      <div className="max-w-lg text-center">
        <img src="/logo-512.png" alt="GIRA Institute" className="mx-auto h-16 w-16" />
        <p className="mt-6 font-serif text-6xl font-semibold text-navy-200">404</p>
        <h1 className="mt-2 font-serif text-2xl font-semibold text-navy-950">This page is not part of the platform</h1>
        <p className="mt-2 text-sm text-navy-500">
          The address may have changed, or the record you are looking for is no longer published.
        </p>
        <div className="mt-6 flex justify-center gap-2">
          <Link to="/"><Button>Return home</Button></Link>
          <Link to="/courses"><Button variant="secondary">Browse courses</Button></Link>
        </div>
      </div>
    </div>
  );
}

function PageIntro({ eyebrow, title, description }: { eyebrow: string; title: string; description: string }) {
  return (
    <section className="border-b border-navy-100 bg-navy-950 py-14 text-white">
      <div className="mx-auto max-w-7xl px-6">
        <p className="text-xs font-semibold uppercase tracking-[0.18em] text-gold-400">{eyebrow}</p>
        <h1 className="mt-2 max-w-3xl font-serif text-3xl font-semibold sm:text-4xl">{title}</h1>
        <p className="mt-3 max-w-2xl text-sm leading-relaxed text-white/65">{description}</p>
      </div>
    </section>
  );
}

function AuthShell({ title, subtitle, children }: { title: string; subtitle: string; children: React.ReactNode }) {
  return (
    <div className="mx-auto grid min-h-[75vh] max-w-6xl items-center gap-10 px-6 py-12 lg:grid-cols-2">
      <div className="hidden rounded-2xl bg-navy-950 p-10 text-white lg:block">
        <img src="/logo-512.png" alt="GIRA Institute" className="h-14 w-14" />
        <h2 className="mt-6 font-serif text-3xl font-semibold leading-tight">One account for learning, advisory and institutional records.</h2>
        <p className="mt-3 text-sm leading-relaxed text-white/60">
          GIRA Institute connects professional training, research, advisory engagements and commerce in a single secure environment.
        </p>
        <div className="mt-8 space-y-2 text-sm text-white/70">
          {['Track course progress and certificates', 'Follow advisory requests and deliverables', 'Manage orders, invoices and payments'].map((item) => (
            <p key={item} className="flex items-center gap-2"><CheckCircle2 className="h-4 w-4 text-gold-400" /> {item}</p>
          ))}
        </div>
        <p className="mt-10 border-t border-white/10 pt-4 text-xs text-white/40">Payments are confirmed by institute staff after Mobile Money or bank transfer.</p>
      </div>
      <div className="mx-auto w-full max-w-md">
        <h1 className="font-serif text-2xl font-semibold text-navy-950">{title}</h1>
        <p className="mt-1 text-sm text-navy-500">{subtitle}</p>
        <div className="mt-6">{children}</div>
      </div>
    </div>
  );
}
