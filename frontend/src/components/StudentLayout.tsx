import { Outlet } from 'react-router-dom'
import StudentSidebar from '@/components/StudentSidebar'

export default function StudentLayout() {
  return (
    <div className="flex min-h-screen bg-[#f5f4f0]">
      <StudentSidebar />
      <main className="flex-1 overflow-y-auto">
        <Outlet />
      </main>
    </div>
  )
}
