import { Outlet, useLocation } from 'react-router-dom'
import StudentSidebar from '@/components/StudentSidebar'
import { usePageMeta } from '@/hooks/usePageMeta'

const SECTION_TITLES: Record<string, string> = {
  '/dashboard': 'Dashboard',
  '/my-courses': 'My Courses',
  '/my-services': 'My Services',
  '/resources': 'Resources',
  '/zoom-classes': 'Zoom Classes',
  '/chat': 'Chat',
  '/profile': 'Profile',
  '/certificates': 'Certificates',
  '/orders': 'My Orders',
  '/checkout': 'Checkout',
  '/invoice': 'Invoice',
  '/learn': 'Course Player',
}

export default function StudentLayout() {
  const { pathname } = useLocation()
  const section =
    Object.entries(SECTION_TITLES).find(([route]) => pathname.startsWith(route))?.[1] ?? 'Dashboard'

  usePageMeta(`${section} — Student Portal`)

  return (
    <div className="flex min-h-screen bg-[#f5f4f0]">
      <StudentSidebar />
      <main className="flex-1 overflow-y-auto">
        <Outlet />
      </main>
    </div>
  )
}
