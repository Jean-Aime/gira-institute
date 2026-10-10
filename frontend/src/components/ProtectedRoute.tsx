import { Navigate, Outlet } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'

export default function ProtectedRoute() {
  const { user, loading } = useAuth()

  if (loading) return (
    <div className="flex min-h-screen items-center justify-center bg-[#f5f4f0]">
      <div className="w-8 h-8 rounded-full border-2 border-primary-500 border-t-transparent animate-spin" />
    </div>
  )

  return user ? <Outlet /> : <Navigate to="/login" replace />
}
