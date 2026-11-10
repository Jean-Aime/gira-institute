import type * as React from 'react';
import { useState } from 'react';
import { KeyRound, UserRound } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { ApiError, api } from '../../lib/api';
import { formatDate, titleCase } from '../../lib/format';
import { useApi } from '../../lib/hooks';
import type { DashboardStats } from '../../types';
import { LoadingBlock, PageHeader, StatCard } from '../../components/common';
import { Alert, Button, Card, Field, Input, Textarea } from '../../components/ui';

export function ProfilePage() {
  const { user, refresh } = useAuth();
  const dashboard = useApi<{ stats: DashboardStats }>('/me/dashboard');
  const [profile, setProfile] = useState({ full_name: user?.full_name ?? '', phone: user?.phone ?? '', bio: user?.bio ?? '' });
  const [profileNotice, setProfileNotice] = useState<{ tone: 'success' | 'danger'; message: string } | null>(null);
  const [profileBusy, setProfileBusy] = useState(false);
  const [passwords, setPasswords] = useState({ current_password: '', new_password: '', new_password_confirmation: '' });
  const [passwordNotice, setPasswordNotice] = useState<{ tone: 'success' | 'danger'; message: string } | null>(null);
  const [passwordBusy, setPasswordBusy] = useState(false);
  const [fields, setFields] = useState<Record<string, string>>({});

  const saveProfile = async (event: React.FormEvent) => {
    event.preventDefault();
    setProfileBusy(true);
    setProfileNotice(null);
    setFields({});
    try {
      await api.patch('/auth/profile', profile);
      await refresh();
      setProfileNotice({ tone: 'success', message: 'Profile updated.' });
    } catch (err) {
      setProfileNotice({ tone: 'danger', message: err instanceof ApiError ? err.message : 'Profile could not be saved.' });
      if (err instanceof ApiError) setFields(err.fields);
    } finally {
      setProfileBusy(false);
    }
  };

  const changePassword = async (event: React.FormEvent) => {
    event.preventDefault();
    setPasswordBusy(true);
    setPasswordNotice(null);
    try {
      await api.post('/auth/password', passwords);
      setPasswords({ current_password: '', new_password: '', new_password_confirmation: '' });
      setPasswordNotice({ tone: 'success', message: 'Password changed.' });
    } catch (err) {
      setPasswordNotice({ tone: 'danger', message: err instanceof ApiError ? err.message : 'Password could not be changed.' });
    } finally {
      setPasswordBusy(false);
    }
  };

  if (!user) return null;

  return (
    <div className="space-y-5">
      <PageHeader title="Profile & account" description="Manage your institutional account details and security." />

      <div className="grid gap-3 sm:grid-cols-3">
        <StatCard label="Member since" value={formatDate(user.created_at)} icon={<UserRound className="h-4 w-4" />} />
        <StatCard label="Role" value={titleCase(user.role)} icon={<UserRound className="h-4 w-4" />} tone="navy" />
        <StatCard label="Total invested" value={dashboard.data ? Number(dashboard.data.stats.total_invested ?? 0).toLocaleString() : '—'} icon={<KeyRound className="h-4 w-4" />} tone="gold" />
      </div>

      <div className="grid gap-5 lg:grid-cols-2">
        <Card className="p-5">
          <h2 className="font-serif text-lg font-semibold">Account details</h2>
          <form onSubmit={saveProfile} className="mt-3 space-y-4">
            {profileNotice ? <Alert tone={profileNotice.tone}>{profileNotice.message}</Alert> : null}
            <Field label="Full name" required error={fields.full_name}>
              <Input value={profile.full_name} onChange={(event) => setProfile({ ...profile, full_name: event.target.value })} required />
            </Field>
            <Field label="Email address" hint="Contact the institute to change your sign-in email.">
              <Input value={user.email} readOnly disabled />
            </Field>
            <Field label="Telephone" error={fields.phone}>
              <Input value={profile.phone} onChange={(event) => setProfile({ ...profile, phone: event.target.value })} />
            </Field>
            <Field label="Short biography" error={fields.bio}>
              <Textarea rows={3} value={profile.bio} onChange={(event) => setProfile({ ...profile, bio: event.target.value })} />
            </Field>
            <Button type="submit" loading={profileBusy}>Save profile</Button>
          </form>
        </Card>

        <Card className="p-5">
          <h2 className="font-serif text-lg font-semibold">Security</h2>
          <form onSubmit={changePassword} className="mt-3 space-y-4">
            {passwordNotice ? <Alert tone={passwordNotice.tone}>{passwordNotice.message}</Alert> : null}
            <Field label="Current password" required>
              <Input type="password" autoComplete="current-password" value={passwords.current_password} onChange={(event) => setPasswords({ ...passwords, current_password: event.target.value })} required />
            </Field>
            <Field label="New password" required hint="At least 8 characters.">
              <Input type="password" autoComplete="new-password" minLength={8} value={passwords.new_password} onChange={(event) => setPasswords({ ...passwords, new_password: event.target.value })} required />
            </Field>
            <Field label="Confirm new password" required>
              <Input type="password" autoComplete="new-password" value={passwords.new_password_confirmation} onChange={(event) => setPasswords({ ...passwords, new_password_confirmation: event.target.value })} required />
            </Field>
            <Button type="submit" loading={passwordBusy}>Change password</Button>
          </form>
        </Card>
      </div>

      {dashboard.loading ? <LoadingBlock /> : null}
    </div>
  );
}
