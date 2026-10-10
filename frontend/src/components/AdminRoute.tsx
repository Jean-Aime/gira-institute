import { Navigate, Outlet } from 'react-router-dom'
import { useAuth } from '@/contexts/AuthContext'

export default function AdminRoute() {
  const { user } = useAuth()
  if (!user) return null
  return ['admin', 'manager'].includes(user.role)
    ? <Outlet />
    : <Navigate to="/dashboard" replace />
}
