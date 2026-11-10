import { AdminAnalyticsPage, AdminDashboardPage } from '../admin/AdminDashboard';
import { AdminEnrollmentsPage, AdminOrdersPage, AdminStudentsPage } from '../admin/AdminOperations';
import { AdminChatPage } from '../admin/AdminChat';
import { ProfilePage } from '../student/ProfilePage';

export function ManagerDashboardPage() {
  return <AdminDashboardPage />;
}

export function ManagerOrdersPage() {
  return <AdminOrdersPage />;
}

export function ManagerStudentsPage() {
  return <AdminStudentsPage />;
}

export function ManagerEnrollmentsPage() {
  return <AdminEnrollmentsPage />;
}

export function ManagerAnalyticsPage() {
  return <AdminAnalyticsPage />;
}

export function ManagerChatPage() {
  return <AdminChatPage />;
}

export function ManagerSettingsPage() {
  return <ProfilePage />;
}
