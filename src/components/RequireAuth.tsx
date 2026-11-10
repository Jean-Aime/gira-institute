import { Link, Navigate, useLocation } from 'react-router-dom';
import type { ReactNode } from 'react';
import { useAuth } from '../contexts/AuthContext';
import { LoadingBlock } from './common';
import type { Role } from '../types';
import { Button, Card } from './ui';

export function RequireAuth({
  children,
  roles,
  permission,
}: {
  children: ReactNode;
  roles?: Role[];
  permission?: string;
}) {
  const { user, loading, can, homePath, sessionExpired } = useAuth();
  const location = useLocation();

  if (loading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-navy-50">
        <LoadingBlock label="Checking your session…" />
      </div>
    );
  }
  if (!user) {
    const next = encodeURIComponent(location.pathname + location.search);
    return <Navigate to={`/login?next=${next}${sessionExpired ? '&expired=1' : ''}`} replace />;
  }
  if (roles && !roles.includes(user.role)) {
    return <Navigate to={homePath} replace />;
  }
  if (permission && !can(permission)) {
    return (
      <div className="flex min-h-[60vh] items-center justify-center p-6">
        <Card className="max-w-md p-8 text-center">
          <p className="text-xs font-semibold uppercase tracking-[0.16em] text-gold-600">Access restricted</p>
          <h1 className="mt-2 font-serif text-2xl font-semibold text-navy-950">This area requires additional permission</h1>
          <p className="mt-2 text-sm text-navy-500">
            Your account does not include access to this module. Contact an administrator if you believe this is an error.
          </p>
          <Link to={homePath} className="mt-5 inline-block">
            <Button variant="secondary">Return to your portal</Button>
          </Link>
        </Card>
      </div>
    );
  }
  return <>{children}</>;
}
