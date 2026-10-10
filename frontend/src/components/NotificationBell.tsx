import { useState, useRef, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { useNotifications } from '@/hooks/useNotifications'
import type { Notification } from '@/api/student'

const TYPE_ICON: Record<string, string> = {
  order_approved:    '✓',
  enrollment_active: '◈',
  course_completed:  '🎉',
  welcome:           '👋',
}

const TYPE_COLOR: Record<string, string> = {
  order_approved:    'bg-emerald-500/20 text-emerald-400',
  enrollment_active: 'bg-primary-500/20 text-primary-400',
  course_completed:  'bg-amber-500/20  text-amber-400',
  welcome:           'bg-indigo-500/20  text-indigo-400',
}

function timeAgo(dateStr: string): string {
  const diff = Date.now() - new Date(dateStr).getTime()
  const m = Math.floor(diff / 60000)
  if (m < 1)  return 'just now'
  if (m < 60) return `${m}m ago`
  const h = Math.floor(m / 60)
  if (h < 24) return `${h}h ago`
  return `${Math.floor(h / 24)}d ago`
}

function NotifItem({ n, onClose, onRead }: {
  n: Notification
  onClose: () => void
  onRead: (id: number) => void
}) {
  const navigate = useNavigate()
  const icon  = TYPE_ICON[n.type]  ?? '◉'
  const color = TYPE_COLOR[n.type] ?? 'bg-white/10 text-white/40'

  const handleClick = () => {
    if (!n.is_read) onRead(n.id)
    if (n.link) { navigate(n.link); onClose() }
  }

  return (
    <button
      onClick={handleClick}
      className={`w-full flex items-start gap-3 px-4 py-3.5 text-left transition-colors hover:bg-white/5 ${!n.is_read ? 'bg-white/3' : ''}`}
    >
      <div className={`w-8 h-8 rounded-xl flex items-center justify-center text-sm shrink-0 mt-0.5 ${color}`}>
        {icon}
      </div>
      <div className="flex-1 min-w-0">
        <p className={`text-xs font-semibold leading-snug ${n.is_read ? 'text-white/40' : 'text-white/85'}`}>
          {n.title}
        </p>
        {n.body && (
          <p className="text-[10px] text-white/25 mt-0.5 leading-snug line-clamp-2">{n.body}</p>
        )}
        <p className="text-[10px] text-white/20 mt-1">{timeAgo(n.created_at)}</p>
      </div>
      {!n.is_read && (
        <span className="w-1.5 h-1.5 rounded-full bg-primary-400 shrink-0 mt-2" />
      )}
    </button>
  )
}

interface Props {
  /** 'dark' for admin/manager sidebars, 'light' for any light bg */
  theme?: 'dark' | 'light'
}

export default function NotificationBell({ theme = 'dark' }: Props) {
  const { notifications, unread, markRead } = useNotifications()
  const [open, setOpen] = useState(false)
  const ref  = useRef<HTMLDivElement>(null)

  // close on outside click
  useEffect(() => {
    const handler = (e: MouseEvent) => {
      if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false)
    }
    document.addEventListener('mousedown', handler)
    return () => document.removeEventListener('mousedown', handler)
  }, [])

  const handleOpen = () => {
    setOpen(o => !o)
  }

  const handleMarkAll = () => markRead('all')

  const handleReadOne = (id: number) => markRead([id])

  const btnCls = theme === 'dark'
    ? 'relative text-white/30 hover:text-white/70 transition-colors'
    : 'relative text-gray-400 hover:text-gray-700 transition-colors'

  return (
    <div ref={ref} className="relative">
      <button onClick={handleOpen} className={btnCls} aria-label="Notifications">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
          <path d="M13.73 21a2 2 0 0 1-3.46 0" />
        </svg>
        {unread > 0 && (
          <span className="absolute -top-1.5 -right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-primary-500 text-white text-[9px] font-black flex items-center justify-center leading-none">
            {unread > 9 ? '9+' : unread}
          </span>
        )}
      </button>

      {open && (
        <div className="absolute right-0 top-8 w-[320px] bg-gray-900 border border-white/10 rounded-2xl shadow-2xl shadow-black/60 z-50 overflow-hidden">
          {/* header */}
          <div className="flex items-center justify-between px-4 py-3.5 border-b border-white/8">
            <div className="flex items-center gap-2">
              <p className="text-white/80 text-xs font-bold uppercase tracking-widest">Notifications</p>
              {unread > 0 && (
                <span className="bg-primary-500/20 text-primary-400 text-[10px] font-black px-2 py-0.5 rounded-full">
                  {unread} new
                </span>
              )}
            </div>
            {unread > 0 && (
              <button
                onClick={handleMarkAll}
                className="text-[10px] font-bold text-white/25 hover:text-white/60 transition-colors"
              >
                Mark all read
              </button>
            )}
          </div>

          {/* list */}
          <div className="max-h-[360px] overflow-y-auto divide-y divide-white/5">
            {notifications.length === 0 ? (
              <div className="py-12 text-center">
                <p className="text-2xl mb-2">🔔</p>
                <p className="text-white/20 text-xs">No notifications yet</p>
              </div>
            ) : (
              notifications.map(n => (
                <NotifItem
                  key={n.id}
                  n={n}
                  onClose={() => setOpen(false)}
                  onRead={handleReadOne}
                />
              ))
            )}
          </div>
        </div>
      )}
    </div>
  )
}
