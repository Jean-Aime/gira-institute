import { API_ROOT } from '@/api/config'
import { useEffect, useRef, useState, useCallback } from 'react'
import { useAuth } from '@/contexts/AuthContext'

const BASE = `${API_ROOT}/student`

interface Message { id: number; sender_id: number; message: string; sender_name: string; created_at: string }

export default function StudentChatPage() {
  const { user }                    = useAuth()
  const [messages, setMessages]     = useState<Message[]>([])
  const [adminId, setAdminId]       = useState<number>(0)
  const [text, setText]             = useState('')
  const [sending, setSending]       = useState(false)
  const [loading, setLoading]       = useState(true)
  const bottomRef                   = useRef<HTMLDivElement>(null)
  const pollRef                     = useRef<ReturnType<typeof setInterval> | null>(null)

  const load = useCallback(() => {
    fetch(`${BASE}/chat.php`, { credentials: 'include' }).then(r => r.json()).then(d => {
      setMessages(d.messages ?? [])
      setAdminId(d.admin_id ?? 0)
      setLoading(false)
    })
  }, [])

  useEffect(() => {
    load()
    pollRef.current = setInterval(load, 4000)
    return () => { if (pollRef.current) clearInterval(pollRef.current) }
  }, [load])

  useEffect(() => { bottomRef.current?.scrollIntoView({ behavior: 'smooth' }) }, [messages])

  const send = async () => {
    if (!text.trim() || sending) return
    setSending(true)
    await fetch(`${BASE}/chat.php`, {
      method: 'POST', credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: text.trim() }),
    })
    setText(''); setSending(false); load()
  }

  const onKey = (e: React.KeyboardEvent) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send() } }

  return (
    <div className="min-h-screen bg-[#f5f4f0] flex flex-col">
      {/* Hero */}
      <div className="bg-gray-950 px-8 py-10 relative overflow-hidden shrink-0">
        <div className="absolute inset-0 opacity-20" style={{ background: 'radial-gradient(ellipse at 70% 50%, #6366f1 0%, transparent 60%)' }} />
        <div className="relative">
          <p className="text-primary-400 text-xs font-bold uppercase tracking-widest mb-2">Support</p>
          <h1 className="text-2xl font-black text-white">Chat with Admin</h1>
          <p className="text-white/40 text-sm mt-1">Get instant help from our support team</p>
        </div>
      </div>

      {/* Chat window */}
      <div className="flex-1 flex flex-col max-w-3xl w-full mx-auto px-6 py-6 gap-4">
        <div className="flex-1 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col" style={{ minHeight: '60vh' }}>
          {/* Messages */}
          <div className="flex-1 overflow-y-auto px-6 py-5 space-y-3">
            {loading ? (
              <div className="flex items-center justify-center h-full">
                <div className="w-6 h-6 rounded-full border-2 border-gray-300 border-t-gray-900 animate-spin" />
              </div>
            ) : messages.length === 0 ? (
              <div className="flex flex-col items-center justify-center h-full text-gray-300 gap-3">
                <span className="text-4xl">💬</span>
                <p className="font-medium text-sm">Send a message to get started</p>
              </div>
            ) : messages.map(m => {
              const isMe = m.sender_id !== adminId
              return (
                <div key={m.id} className={`flex ${isMe ? 'justify-end' : 'justify-start'} items-end gap-2`}>
                  {!isMe && (
                    <div className="w-7 h-7 rounded-full bg-gray-900 flex items-center justify-center text-white text-xs font-black shrink-0">A</div>
                  )}
                  <div className={`max-w-[65%] rounded-2xl px-4 py-2.5 ${isMe ? 'bg-gray-900 text-white rounded-br-sm' : 'bg-gray-100 text-gray-800 rounded-bl-sm'}`}>
                    <p className="text-sm leading-relaxed whitespace-pre-wrap">{m.message}</p>
                    <p className={`text-[10px] mt-1 ${isMe ? 'text-white/50' : 'text-gray-400'}`}>
                      {new Date(m.created_at).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}
                    </p>
                  </div>
                  {isMe && (
                    <div className="w-7 h-7 rounded-full bg-primary-500 flex items-center justify-center text-white text-xs font-black shrink-0">
                      {user?.full_name?.[0]?.toUpperCase() ?? 'S'}
                    </div>
                  )}
                </div>
              )
            })}
            <div ref={bottomRef} />
          </div>

          {/* Input */}
          <div className="px-5 py-4 border-t border-gray-100">
            <div className="flex items-end gap-3">
              <textarea value={text} onChange={e => setText(e.target.value)} onKeyDown={onKey}
                placeholder="Type a message… (Enter to send)"
                rows={1}
                className="flex-1 border border-gray-200 rounded-2xl px-4 py-3 text-gray-900 text-sm placeholder:text-gray-300 focus:outline-none focus:border-gray-900 resize-none max-h-28 overflow-y-auto" />
              <button onClick={send} disabled={!text.trim() || sending}
                className="w-10 h-10 rounded-full bg-gray-900 hover:bg-gray-700 disabled:opacity-30 flex items-center justify-center transition-colors shrink-0">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="white"><path d="M2 21L23 12L2 3V10L17 12L2 14V21Z"/></svg>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
