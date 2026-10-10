import { useEffect, useState, useCallback, useRef } from 'react'
import { fetchNotifications, markNotificationsRead } from '@/api/student'
import type { Notification } from '@/api/student'

const POLL_MS = 30_000

export function useNotifications() {
  const [notifications, setNotifications] = useState<Notification[]>([])
  const [unread,        setUnread]        = useState(0)
  const timer = useRef<ReturnType<typeof setInterval> | null>(null)

  const load = useCallback(() => {
    fetchNotifications()
      .then(d => { setNotifications(d.notifications); setUnread(d.unread) })
      .catch(() => {})
  }, [])

  useEffect(() => {
    load()
    timer.current = setInterval(load, POLL_MS)
    return () => { if (timer.current) clearInterval(timer.current) }
  }, [load])

  const markRead = useCallback(async (ids: number[] | 'all') => {
    await markNotificationsRead(ids)
    setNotifications(prev =>
      ids === 'all'
        ? prev.map(n => ({ ...n, is_read: true }))
        : prev.map(n => (ids.includes(n.id) ? { ...n, is_read: true } : n))
    )
    setUnread(0)
  }, [])

  return { notifications, unread, markRead, reload: load }
}
