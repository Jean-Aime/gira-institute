import { Navigate, Route, Routes } from 'react-router-dom';
import { PublicLayout } from './components/PublicLayout';
import { PortalLayout } from './components/PortalLayout';
import { RequireAuth } from './components/RequireAuth';
import { AboutPage, ContactPage, FocusAreasPage, HomePage, LegalPage, LoginPage, NotFoundPage, RegisterPage, SearchPage, SupportPage } from './pages/public/PublicPages';
import { CourseDetailPage, CoursesPage, PublicationDetailPage, PublicationsPage, ProductsPage, RequestServicePage, ServiceCategoryPage, ServiceDetailPage, ServicesPage } from './pages/public/CatalogPages';
import { CertificateVerifyPage, CertificatesPage, MyCoursesPage, ResourcesPage, StudentDashboardPage, ZoomClassesPage } from './pages/student/LearningPages';
import { LearnPage } from './pages/student/LearnPage';
import { CheckoutPage, InvoicePage, MyServicesPage, OrdersPage, ProductCheckoutPage, ServicePayPage } from './pages/student/CommercePages';
import { PaymentPage } from './pages/student/PaymentPage';
import { ProfilePage } from './pages/student/ProfilePage';
import { AdminChatPage } from './pages/admin/AdminChat';
import { AdminAnalyticsPage, AdminDashboardPage, AdminSettingsPage } from './pages/admin/AdminDashboard';
import { AdminCourseBuilderPage } from './pages/admin/AdminCourseBuilder';
import { AdminBannersPage, AdminCategoriesPage, AdminCoursesPage, AdminProductsPage, AdminPublicationsPage, AdminResourcesPage, AdminServiceCategoriesPage, AdminServicesPage, AdminTeamPage, AdminVideosPage, AdminZoomPage } from './pages/admin/AdminContent';
import { AdminEnrollmentsPage, AdminManagersPage, AdminMessagesPage, AdminOrdersPage, AdminProductOrdersPage, AdminServicePaymentsPage, AdminServiceRequestsPage, AdminStudentsPage } from './pages/admin/AdminOperations';
import { AdminPaymentsPage } from './pages/admin/AdminPayments';
import { ManagerAnalyticsPage, ManagerChatPage, ManagerDashboardPage, ManagerEnrollmentsPage, ManagerOrdersPage, ManagerSettingsPage, ManagerStudentsPage } from './pages/manager/ManagerPages';

export default function App() {
  return (
    <Routes>
      <Route element={<PublicLayout />}>
        <Route index element={<HomePage />} />
        <Route path="about" element={<AboutPage />} />
        <Route path="focus-areas" element={<FocusAreasPage />} />
        <Route path="services" element={<ServicesPage />} />
        <Route path="services/detail/:id" element={<ServiceDetailPage />} />
        <Route path="services/:id" element={<ServiceCategoryPage />} />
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
        <Route path="login" element={<LoginPage />} />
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
  );
}
