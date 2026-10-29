import { lazy, Suspense, useEffect } from 'react'
import { Routes, Route, useLocation } from 'react-router-dom'
import { API_ROOT } from '@/api/config'
import ProtectedRoute  from '@/components/ProtectedRoute'
import AdminRoute      from '@/components/AdminRoute'
import ManagerRoute    from '@/components/ManagerRoute'
import StudentLayout   from '@/components/StudentLayout'
import AdminLayout     from '@/components/AdminLayout'
import ManagerLayout   from '@/components/ManagerLayout'
import PublicLayout    from '@/components/PublicLayout'
import CookieConsent   from '@/components/CookieConsent'
import { capturePageView } from '@/utils/analytics'

const HomePage           = lazy(() => import('@/pages/public/HomePage'))
const AboutPage          = lazy(() => import('@/pages/public/AboutPage'))
const ContactPage        = lazy(() => import('@/pages/public/ContactPage'))
const ServicesPage       = lazy(() => import('@/pages/public/ServicesPage'))
const PublicationsPage   = lazy(() => import('@/pages/public/PublicationsPage'))
const FocusAreasPage     = lazy(() => import('@/pages/public/FocusAreasPage'))
const ProductsPage       = lazy(() => import('@/pages/public/ProductsPage'))
const PrivacyPolicyPage  = lazy(() => import('@/pages/public/PrivacyPolicyPage'))
const TermsPage          = lazy(() => import('@/pages/public/TermsPage'))
const CookiesPage        = lazy(() => import('@/pages/public/CookiesPage'))
const PublicationDetailPage = lazy(() => import('@/pages/public/PublicationDetailPage'))
const SearchPage          = lazy(() => import('@/pages/public/SearchPage'))
const ServiceCategoryPage = lazy(() => import('@/pages/public/ServiceCategoryPage'))
const ServiceDetailPage   = lazy(() => import('@/pages/public/ServiceDetailPage'))
const SupportPage         = lazy(() => import('@/pages/public/SupportPage'))
const ServiceRequestPage  = lazy(() => import('@/pages/public/ServiceRequestPage'))
const CourseDetailPage   = lazy(() => import('@/pages/CourseDetailPage'))
const LoginPage          = lazy(() => import('@/pages/LoginPage'))
const RegisterPage       = lazy(() => import('@/pages/RegisterPage'))
const DashboardPage      = lazy(() => import('@/pages/DashboardPage'))
const CoursesPage        = lazy(() => import('@/pages/CoursesPage'))
const MyCoursesPage      = lazy(() => import('@/pages/MyCoursesPage'))
const CheckoutPage       = lazy(() => import('@/pages/CheckoutPage'))
const ProductCheckoutPage = lazy(() => import('@/pages/ProductCheckoutPage'))
const ProfilePage        = lazy(() => import('@/pages/ProfilePage'))
const CertificatesPage   = lazy(() => import('@/pages/CertificatesPage'))
const StudentOrdersPage  = lazy(() => import('@/pages/StudentOrdersPage'))
const NotFoundPage       = lazy(() => import('@/pages/NotFoundPage'))
const AdminDashboardPage     = lazy(() => import('@/pages/admin/AdminDashboardPage'))
const AdminOrdersPage        = lazy(() => import('@/pages/admin/AdminOrdersPage'))
const AdminCoursesPage       = lazy(() => import('@/pages/admin/AdminCoursesPage'))
const AdminCourseBuilderPage = lazy(() => import('@/pages/admin/AdminCourseBuilderPage'))
const AdminStudentsPage      = lazy(() => import('@/pages/admin/AdminStudentsPage'))
const AdminCategoriesPage    = lazy(() => import('@/pages/admin/AdminCategoriesPage'))
const AdminAnalyticsPage     = lazy(() => import('@/pages/admin/AdminAnalyticsPage'))
const AdminSettingsPage      = lazy(() => import('@/pages/admin/AdminSettingsPage'))
const AdminPublicationsPage  = lazy(() => import('@/pages/admin/AdminPublicationsPage'))
const AdminTeamPage          = lazy(() => import('@/pages/admin/AdminTeamPage'))
const AdminBannersPage       = lazy(() => import('@/pages/admin/AdminBannersPage'))
const AdminServicesPage           = lazy(() => import('@/pages/admin/AdminServicesPage'))
const AdminContactMessagesPage    = lazy(() => import('@/pages/admin/AdminContactMessagesPage'))
const AdminServiceRequestsPage    = lazy(() => import('@/pages/admin/AdminServiceRequestsPage'))
const AdminManagersPage           = lazy(() => import('@/pages/admin/AdminManagersPage'))
const AdminEnrollmentsPage        = lazy(() => import('@/pages/admin/AdminEnrollmentsPage'))
const AdminProductsPage           = lazy(() => import('@/pages/admin/AdminProductsPage'))
const AdminProductOrdersPage      = lazy(() => import('@/pages/admin/AdminProductOrdersPage'))
const AdminVideosPage             = lazy(() => import('@/pages/admin/AdminVideosPage'))
const AdminChatPage               = lazy(() => import('@/pages/admin/AdminChatPage'))
const AdminResourcesPage          = lazy(() => import('@/pages/admin/AdminResourcesPage'))
const AdminZoomSchedulerPage      = lazy(() => import('@/pages/admin/AdminZoomSchedulerPage'))
const AdminServicePaymentsPage    = lazy(() => import('@/pages/admin/AdminServicePaymentsPage'))
const CoursePlayerPage       = lazy(() => import('@/pages/CoursePlayerPage'))
const ManagerDashboardPage      = lazy(() => import('@/pages/manager/ManagerDashboardPage'))
const ManagerOrdersPage         = lazy(() => import('@/pages/manager/ManagerOrdersPage'))
const ManagerStudentsPage       = lazy(() => import('@/pages/manager/ManagerStudentsPage'))
const ManagerEnrollmentsPage    = lazy(() => import('@/pages/manager/ManagerEnrollmentsPage'))
const ManagerAnalyticsPage      = lazy(() => import('@/pages/manager/ManagerAnalyticsPage'))
const ManagerChatPage           = lazy(() => import('@/pages/manager/ManagerChatPage'))
const ManagerSettingsPage       = lazy(() => import('@/pages/manager/ManagerSettingsPage'))
const MyServicesPage         = lazy(() => import('@/pages/student/MyServicesPage'))
const StudentResourcesPage   = lazy(() => import('@/pages/student/StudentResourcesPage'))
const StudentZoomClassesPage = lazy(() => import('@/pages/student/StudentZoomClassesPage'))
const StudentInvoicePage     = lazy(() => import('@/pages/student/StudentInvoicePage'))
const StudentChatPage        = lazy(() => import('@/pages/student/StudentChatPage'))
const ServicePayPage         = lazy(() => import('@/pages/student/ServicePayPage'))

function PageSpinner() {
  return (
    <div className="flex min-h-screen items-center justify-center bg-[#f5f4f0]">
      <div className="w-8 h-8 rounded-full border-2 border-primary-500 border-t-transparent animate-spin" />
    </div>
  )
}

/** Stable per-tab id so one visit is not counted as many visitors. */
function analyticsSessionId(): string {
  const key = 'gira.analytics.sid'
  try {
    let id = sessionStorage.getItem(key)
    if (!id) {
      id = crypto.randomUUID?.() ?? `${Date.now()}-${Math.random().toString(36).slice(2)}`
      sessionStorage.setItem(key, id)
    }
    return id
  } catch {
    return `${Date.now()}-${Math.random().toString(36).slice(2)}`
  }
}

/**
 * Records one page_view per navigation so /admin/analytics → Website traffic
 * measures the React app, not the old PHP pages. Failures are ignored: a
 * blocked beacon must never affect the visitor's experience.
 *
 * The same navigation is sent to PostHog (when the visitor has accepted
 * analytics), which is what makes the discovery → enrolment → learning funnel
 * visible there.
 */
function PageTracker() {
  const { pathname, search } = useLocation()

  useEffect(() => {
    capturePageView(`${pathname}${search}`.slice(0, 500))
    const timer = setTimeout(() => {
      fetch(`${API_ROOT}/public/track.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        keepalive: true,
        body: JSON.stringify({
          session_id: analyticsSessionId(),
          event_type: 'page_view',
          page_url: `${pathname}${search}`.slice(0, 500),
        }),
      }).catch(() => {})
    }, 300)
    return () => clearTimeout(timer)
  }, [pathname, search])

  return null
}

function App() {
  return (
    <Suspense fallback={<PageSpinner />}>
      <PageTracker />
      <CookieConsent />
      <Routes>
        {/* Public pages with shared navbar/footer */}
        <Route element={<PublicLayout />}>
          <Route path="/"                    element={<HomePage />}             />
          <Route path="/about"               element={<AboutPage />}            />
          <Route path="/focus-areas"         element={<FocusAreasPage />}       />
          <Route path="/contact"             element={<ContactPage />}          />
          <Route path="/services"            element={<ServicesPage />}         />
          <Route path="/products"            element={<ProductsPage />}         />
          <Route path="/publications"        element={<PublicationsPage />}     />
          <Route path="/publications/:id"    element={<PublicationDetailPage />}/>
          <Route path="/privacy-policy"      element={<PrivacyPolicyPage />}    />
          <Route path="/terms"               element={<TermsPage />}            />
          <Route path="/cookies"             element={<CookiesPage />}          />
          <Route path="/search"              element={<SearchPage />}           />
          <Route path="/services/detail/:id" element={<ServiceDetailPage />}    />
          <Route path="/services/:id"        element={<ServiceCategoryPage />}  />
          <Route path="/request-service"     element={<ServiceRequestPage />}   />
          <Route path="/support"             element={<SupportPage variant="student" />}   />
          <Route path="/technical-support"   element={<SupportPage variant="technical" />} />
          <Route path="/courses"            element={<CoursesPage />}          />
          <Route path="/courses/:id"         element={<CourseDetailPage />}     />
          <Route path="/login"               element={<LoginPage />}            />
          <Route path="/register"            element={<RegisterPage />}         />
        </Route>

        <Route element={<ProtectedRoute />}>
          <Route element={<StudentLayout />}>
            <Route path="/dashboard"    element={<DashboardPage />}     />
            <Route path="/my-courses"   element={<MyCoursesPage />}     />
            <Route path="/my-services"  element={<MyServicesPage />}    />
            <Route path="/resources"    element={<StudentResourcesPage />} />
            <Route path="/zoom-classes" element={<StudentZoomClassesPage />} />
            <Route path="/chat"         element={<StudentChatPage />}   />
            <Route path="/profile"      element={<ProfilePage />}       />
            <Route path="/certificates" element={<CertificatesPage />}  />
            <Route path="/orders"       element={<StudentOrdersPage />} />
          </Route>
          <Route path="/checkout/products" element={<ProductCheckoutPage />} />
          <Route path="/checkout/:id"    element={<CheckoutPage />}     />
          <Route path="/invoice/:id"     element={<StudentInvoicePage />} />
          <Route path="/service-pay/:id" element={<ServicePayPage />}  />
          <Route path="/learn/:courseId" element={<CoursePlayerPage />} />

          <Route element={<AdminRoute />}>
            <Route element={<AdminLayout />}>
              <Route path="/admin"               element={<AdminDashboardPage />}     />
              <Route path="/admin/orders"         element={<AdminOrdersPage />}        />
              <Route path="/admin/courses"        element={<AdminCoursesPage />}       />
              <Route path="/admin/courses/:id"    element={<AdminCourseBuilderPage />} />
              <Route path="/admin/students"       element={<AdminStudentsPage />}      />
              <Route path="/admin/categories"     element={<AdminCategoriesPage />}    />
              <Route path="/admin/analytics"      element={<AdminAnalyticsPage />}     />
              <Route path="/admin/settings"       element={<AdminSettingsPage />}      />
              <Route path="/admin/publications"   element={<AdminPublicationsPage />}  />
              <Route path="/admin/team"           element={<AdminTeamPage />}          />
              <Route path="/admin/banners"        element={<AdminBannersPage />}       />
              <Route path="/admin/services"          element={<AdminServicesPage />}           />
              <Route path="/admin/messages"          element={<AdminContactMessagesPage />}    />
              <Route path="/admin/service-requests" element={<AdminServiceRequestsPage />}   />
              <Route path="/admin/managers"          element={<AdminManagersPage />}          />
              <Route path="/admin/enrollments"       element={<AdminEnrollmentsPage />}       />
              <Route path="/admin/products"           element={<AdminProductsPage />}          />
              <Route path="/admin/product-orders"     element={<AdminProductOrdersPage />}     />
              <Route path="/admin/videos"             element={<AdminVideosPage />}            />
              <Route path="/admin/resources"          element={<AdminResourcesPage />}         />
              <Route path="/admin/zoom"               element={<AdminZoomSchedulerPage />}     />
              <Route path="/admin/service-payments"   element={<AdminServicePaymentsPage />}   />
              <Route path="/admin/chat"               element={<AdminChatPage />}              />
            </Route>
          </Route>

          <Route element={<ManagerRoute />}>
            <Route element={<ManagerLayout />}>
              <Route path="/manager"               element={<ManagerDashboardPage />}   />
              <Route path="/manager/orders"         element={<ManagerOrdersPage />}      />
              <Route path="/manager/students"       element={<ManagerStudentsPage />}    />
              <Route path="/manager/enrollments"    element={<ManagerEnrollmentsPage />} />
              <Route path="/manager/analytics"      element={<ManagerAnalyticsPage />}   />
              <Route path="/manager/chat"           element={<ManagerChatPage />}        />
              <Route path="/manager/settings"       element={<ManagerSettingsPage />}    />
            </Route>
          </Route>
        </Route>

        <Route path="*" element={<NotFoundPage />} />
      </Routes>
    </Suspense>
  )
}

export default App
