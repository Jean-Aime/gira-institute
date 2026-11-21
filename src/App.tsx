import { lazy, Suspense } from 'react';
import { Navigate, Route, Routes } from 'react-router-dom';
import { CookieConsent } from './components/CookieConsent';
import { PublicLayout } from './components/PublicLayout';
import { PortalLayout } from './components/PortalLayout';
import { RequireAuth } from './components/RequireAuth';
import {
  AboutPage,
  CertificateVerifyPage,
  ContactPage,
  ForgotPasswordPage,
  FocusAreasPage,
  GetStartedPage,
  HomePage,
  LegalPage,
  LoginPage,
  NotFoundPage,
  RegisterPage,
  ResetPasswordPage,
  SearchPage,
  SupportPage,
  VerifyEmailPage,
} from './pages/public/PublicPages';
import {
  CourseDetailPage,
  CoursesPage,
  PublicationDetailPage,
  PublicationsPage,
  ProductsPage,
  RequestServicePage,
  ServicesPage,
  ServiceCategoryPage,
  ServiceDetailPage,
} from './pages/public/CatalogPages';

/**
 * Public pages stay in the initial bundle so navigation into the institutional
 * site is immediate. Portal, administration and learning modules are split into
 * their own chunks: a visitor reading the public site never downloads the
 * administrator tools, course builder or learning player.
 */
const StudentDashboardPage = lazy(() =>
  import('./pages/student/LearningPages').then(({ StudentDashboardPage: Page }) => ({ default: Page })),
);
const MyCoursesPage = lazy(() => import('./pages/student/LearningPages').then(({ MyCoursesPage: Page }) => ({ default: Page })));
const ResourcesPage = lazy(() => import('./pages/student/LearningPages').then(({ ResourcesPage: Page }) => ({ default: Page })));
const ZoomClassesPage = lazy(() => import('./pages/student/LearningPages').then(({ ZoomClassesPage: Page }) => ({ default: Page })));
const CertificatesPage = lazy(() => import('./pages/student/LearningPages').then(({ CertificatesPage: Page }) => ({ default: Page })));
const LearnPage = lazy(() => import('./pages/student/LearnPage').then(({ LearnPage: Page }) => ({ default: Page })));
const CheckoutPage = lazy(() => import('./pages/student/CommercePages').then(({ CheckoutPage: Page }) => ({ default: Page })));
const ProductCheckoutPage = lazy(() =>
  import('./pages/student/CommercePages').then(({ ProductCheckoutPage: Page }) => ({ default: Page })),
);
const MyServicesPage = lazy(() => import('./pages/student/CommercePages').then(({ MyServicesPage: Page }) => ({ default: Page })));
const ServicePayPage = lazy(() => import('./pages/student/CommercePages').then(({ ServicePayPage: Page }) => ({ default: Page })));
const OrdersPage = lazy(() => import('./pages/student/CommercePages').then(({ OrdersPage: Page }) => ({ default: Page })));
const InvoicePage = lazy(() => import('./pages/student/CommercePages').then(({ InvoicePage: Page }) => ({ default: Page })));
const PaymentPage = lazy(() => import('./pages/student/PaymentPage').then(({ PaymentPage: Page }) => ({ default: Page })));
const ProfilePage = lazy(() => import('./pages/student/ProfilePage').then(({ ProfilePage: Page }) => ({ default: Page })));
const AdminChatPage = lazy(() => import('./pages/admin/AdminChat').then(({ AdminChatPage: Page }) => ({ default: Page })));

const AdminDashboardPage = lazy(() =>
  import('./pages/admin/AdminDashboard').then(({ AdminDashboardPage: Page }) => ({ default: Page })),
);
const AdminAnalyticsPage = lazy(() =>
  import('./pages/admin/AdminDashboard').then(({ AdminAnalyticsPage: Page }) => ({ default: Page })),
);
const AdminSettingsPage = lazy(() =>
  import('./pages/admin/AdminDashboard').then(({ AdminSettingsPage: Page }) => ({ default: Page })),
);
const AdminCourseBuilderPage = lazy(() =>
  import('./pages/admin/AdminCourseBuilder').then(({ AdminCourseBuilderPage: Page }) => ({ default: Page })),
);
const AdminCoursesPage = lazy(() => import('./pages/admin/AdminContent').then(({ AdminCoursesPage: Page }) => ({ default: Page })));
const AdminCategoriesPage = lazy(() =>
  import('./pages/admin/AdminContent').then(({ AdminCategoriesPage: Page }) => ({ default: Page })),
);
const AdminServiceCategoriesPage = lazy(() =>
  import('./pages/admin/AdminContent').then(({ AdminServiceCategoriesPage: Page }) => ({ default: Page })),
);
const AdminServicesPage = lazy(() => import('./pages/admin/AdminContent').then(({ AdminServicesPage: Page }) => ({ default: Page })));
const AdminProductsPage = lazy(() => import('./pages/admin/AdminContent').then(({ AdminProductsPage: Page }) => ({ default: Page })));
const AdminPublicationsPage = lazy(() =>
  import('./pages/admin/AdminContent').then(({ AdminPublicationsPage: Page }) => ({ default: Page })),
);
const AdminBannersPage = lazy(() => import('./pages/admin/AdminContent').then(({ AdminBannersPage: Page }) => ({ default: Page })));
const AdminTeamPage = lazy(() => import('./pages/admin/AdminContent').then(({ AdminTeamPage: Page }) => ({ default: Page })));
const AdminVideosPage = lazy(() => import('./pages/admin/AdminContent').then(({ AdminVideosPage: Page }) => ({ default: Page })));
const AdminResourcesPage = lazy(() =>
  import('./pages/admin/AdminContent').then(({ AdminResourcesPage: Page }) => ({ default: Page })),
);
const AdminZoomPage = lazy(() => import('./pages/admin/AdminContent').then(({ AdminZoomPage: Page }) => ({ default: Page })));
const AdminOrdersPage = lazy(() => import('./pages/admin/AdminOperations').then(({ AdminOrdersPage: Page }) => ({ default: Page })));
const AdminEnrollmentsPage = lazy(() =>
  import('./pages/admin/AdminOperations').then(({ AdminEnrollmentsPage: Page }) => ({ default: Page })),
);
const AdminStudentsPage = lazy(() =>
  import('./pages/admin/AdminOperations').then(({ AdminStudentsPage: Page }) => ({ default: Page })),
);
const AdminServiceRequestsPage = lazy(() =>
  import('./pages/admin/AdminOperations').then(({ AdminServiceRequestsPage: Page }) => ({ default: Page })),
);
const AdminServicePaymentsPage = lazy(() =>
  import('./pages/admin/AdminOperations').then(({ AdminServicePaymentsPage: Page }) => ({ default: Page })),
);
const AdminProductOrdersPage = lazy(() =>
  import('./pages/admin/AdminOperations').then(({ AdminProductOrdersPage: Page }) => ({ default: Page })),
);
const AdminMessagesPage = lazy(() =>
  import('./pages/admin/AdminOperations').then(({ AdminMessagesPage: Page }) => ({ default: Page })),
);
const AdminManagersPage = lazy(() =>
  import('./pages/admin/AdminOperations').then(({ AdminManagersPage: Page }) => ({ default: Page })),
);
const AdminPaymentsPage = lazy(() =>
  import('./pages/admin/AdminPayments').then(({ AdminPaymentsPage: Page }) => ({ default: Page })),
);

const ManagerDashboardPage = lazy(() =>
  import('./pages/manager/ManagerPages').then(({ ManagerDashboardPage: Page }) => ({ default: Page })),
);
const ManagerOrdersPage = lazy(() =>
  import('./pages/manager/ManagerPages').then(({ ManagerOrdersPage: Page }) => ({ default: Page })),
);
const ManagerStudentsPage = lazy(() =>
  import('./pages/manager/ManagerPages').then(({ ManagerStudentsPage: Page }) => ({ default: Page })),
);
const ManagerEnrollmentsPage = lazy(() =>
  import('./pages/manager/ManagerPages').then(({ ManagerEnrollmentsPage: Page }) => ({ default: Page })),
);
const ManagerAnalyticsPage = lazy(() =>
  import('./pages/manager/ManagerPages').then(({ ManagerAnalyticsPage: Page }) => ({ default: Page })),
);
const ManagerChatPage = lazy(() =>
  import('./pages/manager/ManagerPages').then(({ ManagerChatPage: Page }) => ({ default: Page })),
);
const ManagerSettingsPage = lazy(() =>
  import('./pages/manager/ManagerPages').then(({ ManagerSettingsPage: Page }) => ({ default: Page })),
);

function RouteFallback() {
  return (
    <div className="flex min-h-[60vh] items-center justify-center bg-white font-mono text-[10px] uppercase tracking-[0.18em] text-ink/40">
      Opening the portal…
    </div>
  );
}

export default function App() {
  return (
    <>
      <Suspense fallback={<RouteFallback />}>
        <Routes>
        <Route path="get-started" element={<GetStartedPage standalone />} />
        <Route path="login" element={<LoginPage />} />
        <Route path="verify-email" element={<VerifyEmailPage />} />
        <Route path="forgot-password" element={<ForgotPasswordPage />} />
        <Route path="reset-password" element={<ResetPasswordPage />} />

        <Route element={<PublicLayout />}>
          <Route index element={<HomePage />} />
          <Route path="about" element={<AboutPage />} />
          <Route path="focus-areas" element={<FocusAreasPage />} />
          <Route path="services" element={<ServicesPage />} />
          <Route path="services/detail/:id" element={<ServiceDetailPage />} />
          <Route path="services/:categorySlug/:serviceSlug" element={<ServiceDetailPage />} />
          <Route path="services/:categorySlug" element={<ServiceCategoryPage />} />
          <Route path="request-service" element={<RequireAuth><RequestServicePage /></RequireAuth>} />
          <Route path="support" element={<SupportPage />} />
          <Route path="technical-support" element={<SupportPage technical />} />
          <Route path="courses" element={<CoursesPage />} />
          <Route path="courses/:id" element={<CourseDetailPage />} />
          <Route path="products" element={<ProductsPage />} />
          <Route path="publications" element={<PublicationsPage />} />
          <Route path="publications/:id" element={<PublicationDetailPage />} />
          <Route path="search" element={<SearchPage />} />
          <Route path="contact" element={<ContactPage />} />
          <Route path="verify/:number" element={<CertificateVerifyPage />} />
          <Route path="privacy-policy" element={<LegalPage path="privacy" />} />
          <Route path="terms" element={<LegalPage path="terms" />} />
          <Route path="cookies" element={<LegalPage path="cookies" />} />
          <Route path="register" element={<RegisterPage />} />
          <Route path="*" element={<NotFoundPage />} />
        </Route>

        <Route element={<RequireAuth roles={['student']}><PortalLayout /></RequireAuth>}>
          <Route path="dashboard" element={<StudentDashboardPage />} />
          <Route path="my-courses" element={<MyCoursesPage />} />
          <Route path="learn/:courseId" element={<LearnPage />} />
          <Route path="checkout/products" element={<ProductCheckoutPage />} />
          <Route path="checkout/:id" element={<CheckoutPage />} />
          <Route path="my-services" element={<MyServicesPage />} />
          <Route path="service-pay/:id" element={<ServicePayPage />} />
          <Route path="resources" element={<ResourcesPage />} />
          <Route path="zoom-classes" element={<ZoomClassesPage />} />
          <Route path="certificates" element={<CertificatesPage />} />
          <Route path="orders" element={<OrdersPage />} />
          <Route path="pay/:id" element={<PaymentPage />} />
          <Route path="invoice/:id" element={<InvoicePage />} />
          <Route path="chat" element={<AdminChatPage />} />
          <Route path="profile" element={<ProfilePage />} />
        </Route>

        <Route element={<RequireAuth roles={['admin']}><PortalLayout /></RequireAuth>}>
          <Route path="admin" element={<AdminDashboardPage />} />
          <Route path="admin/analytics" element={<AdminAnalyticsPage />} />
          <Route path="admin/orders" element={<AdminOrdersPage />} />
          <Route path="admin/payments" element={<AdminPaymentsPage />} />
          <Route path="admin/enrollments" element={<AdminEnrollmentsPage />} />
          <Route path="admin/students" element={<AdminStudentsPage />} />
          <Route path="admin/service-requests" element={<AdminServiceRequestsPage />} />
          <Route path="admin/service-payments" element={<AdminServicePaymentsPage />} />
          <Route path="admin/product-orders" element={<AdminProductOrdersPage />} />
          <Route path="admin/courses" element={<AdminCoursesPage />} />
          <Route path="admin/courses/:id" element={<AdminCourseBuilderPage />} />
          <Route path="admin/categories" element={<AdminCategoriesPage />} />
          <Route path="admin/service-categories" element={<AdminServiceCategoriesPage />} />
          <Route path="admin/services" element={<AdminServicesPage />} />
          <Route path="admin/products" element={<AdminProductsPage />} />
          <Route path="admin/publications" element={<AdminPublicationsPage />} />
          <Route path="admin/banners" element={<AdminBannersPage />} />
          <Route path="admin/team" element={<AdminTeamPage />} />
          <Route path="admin/videos" element={<AdminVideosPage />} />
          <Route path="admin/resources" element={<AdminResourcesPage />} />
          <Route path="admin/zoom" element={<AdminZoomPage />} />
          <Route path="admin/messages" element={<AdminMessagesPage />} />
          <Route path="admin/managers" element={<AdminManagersPage />} />
          <Route path="admin/settings" element={<AdminSettingsPage />} />
          <Route path="admin/chat" element={<AdminChatPage />} />
          <Route path="admin/*" element={<NotFoundPage />} />
        </Route>

        <Route element={<RequireAuth roles={['manager']}><PortalLayout /></RequireAuth>}>
          <Route path="manager" element={<ManagerDashboardPage />} />
          <Route path="manager/courses" element={<AdminCoursesPage />} />
          <Route path="manager/courses/:id" element={<AdminCourseBuilderPage />} />
          <Route path="manager/zoom" element={<AdminZoomPage />} />
          <Route path="manager/orders" element={<ManagerOrdersPage />} />
          <Route path="manager/payments" element={<AdminPaymentsPage />} />
          <Route path="manager/students" element={<ManagerStudentsPage />} />
          <Route path="manager/enrollments" element={<ManagerEnrollmentsPage />} />
          <Route path="manager/analytics" element={<ManagerAnalyticsPage />} />
          <Route path="manager/chat" element={<ManagerChatPage />} />
          <Route path="manager/settings" element={<ManagerSettingsPage />} />
          <Route path="manager/*" element={<NotFoundPage />} />
        </Route>

        <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
      </Suspense>
      <CookieConsent />
    </>
  );
}
