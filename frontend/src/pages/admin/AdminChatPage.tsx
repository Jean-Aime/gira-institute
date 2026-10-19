import { API_ROOT } from '@/api/config'
import { useEffect, useRef, useState, useCallback } from 'react'

const BASE = `${API_ROOT}/admin`
const opts = { credentials: 'include' as const }

interface Conversation { student_id: number; student_name: string; email: string; unread: number; updated_at: string }
interface Message { id: number; sender_id: number; message: string; sender_name: string; created_at: string }

export default function AdminChatPage() {
  const [convos, setConvos]           = useState<Conversation[]>([])
  const [selected, setSelected]       = useState<Conversation | null>(null)
  const [messages, setMessages]       = useState<Message[]>([])
  const [text, setText]               = useState('')
  const [sending, setSending]         = useState(false)
  const bottomRef                     = useRef<HTMLDivElement>(null)
  const pollRef                       = useRef<ReturnType<typeof setInterval> | null>(null)

  const loadConvos = useCallback(() => {
    fetch(`${BASE}/chat.php`, opts).then(r => r.json()).then(d => setConvos(d.conversations ?? []))
  }, [])

  const loadMessages = useCallback((studentId: number) => {
    fetch(`${BASE}/chat.php?student_id=${studentId}`, opts).then(r => r.json()).then(d => {
      setMessages(d.messages ?? [])
    })
  }, [])

  useEffect(() => { loadConvos() }, [loadConvos])

  useEffect(() => {
    if (!selected) return
    loadMessages(selected.student_id)
    pollRef.current = setInterval(() => loadMessages(selected.student_id), 4000)
    return () => { if (pollRef.current) clearInterval(pollRef.current) }
  }, [selected, loadMessages])

  useEffect(() => { bottomRef.current?.scrollIntoView({ behavior: 'smooth' }) }, [messages])

  const send = async () => {
    if (!text.trim() || !selected || sending) return
    setSending(true)
    await fetch(`${BASE}/chat.php`, {
      ...opts, method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ student_id: selected.student_id, message: text.trim() }),
    })
    setText(''); setSending(false)
    loadMessages(selected.student_id); loadConvos()
  }

  const onKey = (e: React.KeyboardEvent) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send() } }

  return (
    <div className="flex h-screen bg-[#0f1117]">
      {/* Sidebar — conversations */}
      <div className="w-72 shrink-0 border-r border-white/8 flex flex-col">
        <div className="px-6 py-5 border-b border-white/8">
          <h1 className="text-white font-black text-lg">Chat</h1>
          <p className="text-white/30 text-xs mt-0.5">{convos.length} conversations</p>
        </div>
        <div className="flex-1 overflow-y-auto">
          {convos.length === 0 ? (
            <div className="flex flex-col items-center justify-center h-full text-white/20 text-sm gap-2">
              <span className="text-3xl">💬</span>
              <p>No conversations yet</p>
            </div>
          ) : convos.map(c => (
            <button key={c.student_id} onClick={() => setSelected(c)}
              className={`w-full flex items-center gap-3 px-5 py-3.5 text-left transition-colors border-b border-white/5 ${selected?.student_id === c.student_id ? 'bg-white/10' : 'hover:bg-white/5'}`}>
              <div className="w-9 h-9 rounded-full bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-sm shrink-0">
                {c.student_name[0].toUpperCase()}
              </div>
              <div className="flex-1 min-w-0">
                <div className="flex items-center justify-between">
                  <p className="text-white text-sm font-medium truncate">{c.student_name}</p>
                  {c.unread > 0 && (
                    <span className="shrink-0 bg-orange-500 text-white text-[10px] font-black w-4 h-4 rounded-full flex items-center justify-center">{c.unread}</span>
                  )}
                </div>
                <p className="text-white/30 text-xs truncate">{c.email}</p>
              </div>
            </button>
          ))}
        </div>
      </div>

      {/* Chat area */}
      <div className="flex-1 flex flex-col">
        {!selected ? (
          <div className="flex-1 flex flex-col items-center justify-center text-white/20 gap-3">
            <span className="text-5xl">💬</span>
            <p className="font-medium">Select a conversation</p>
          </div>
        ) : (
          <>
            {/* Header */}
            <div className="px-6 py-4 border-b border-white/8 flex items-center gap-3">
              <div className="w-9 h-9 rounded-full bg-gradient-to-br from-primary-500 to-indigo-500 flex items-center justify-center text-white font-black text-sm">
                {selected.student_name[0].toUpperCase()}
              </div>
              <div>
                <p className="text-white font-bold text-sm">{selected.student_name}</p>
                <p className="text-white/30 text-xs">{selected.email}</p>
              </div>
            </div>

            {/* Messages */}
            <div className="flex-1 overflow-y-auto px-6 py-5 space-y-3">
              {messages.length === 0 ? (
                <div className="flex flex-col items-center justify-center h-full text-white/20 gap-2">
                  <span className="text-3xl">💬</span>
                  <p className="text-sm">No messages yet</p>
                </div>
              ) : messages.map(m => {
                const isAdmin = m.sender_id !== selected.student_id
                return (
                  <div key={m.id} className={`flex ${isAdmin ? 'justify-end' : 'justify-start'}`}>
                    <div className={`max-w-[65%] rounded-2xl px-4 py-2.5 ${isAdmin ? 'bg-orange-500 text-white rounded-br-sm' : 'bg-white/8 text-white/80 rounded-bl-sm'}`}>
                      <p className="text-sm leading-relaxed whitespace-pre-wrap">{m.message}</p>
                      <p className={`text-[10px] mt-1 ${isAdmin ? 'text-white/60' : 'text-white/30'}`}>
                        {new Date(m.created_at).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}
                      </p>
                    </div>
                  </div>
                )
              })}
              <div ref={bottomRef} />
            </div>

            {/* Input */}
            <div className="px-6 py-4 border-t border-white/8">
              <div className="flex items-end gap-3">
                <textarea value={text} onChange={e => setText(e.target.value)} onKeyDown={onKey}
                  placeholder="Type a message… (Enter to send)"
                  rows={1}
                  className="flex-1 bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-orange-500/50 resize-none max-h-28 overflow-y-auto" />
                <button onClick={send} disabled={!text.trim() || sending}
                  className="w-10 h-10 rounded-full bg-orange-500 hover:bg-orange-400 disabled:opacity-30 flex items-center justify-center transition-colors shrink-0">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="white"><path d="M2 21L23 12L2 3V10L17 12L2 14V21Z"/></svg>
                </button>
              </div>
            </div>
          </>
        )}
      </div>
    </div>
  )
}
