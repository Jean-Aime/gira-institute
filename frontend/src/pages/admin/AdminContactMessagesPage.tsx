import { useEffect, useState } from 'react'

const BASE = '/gira-institute/backend/api/admin/contact-messages.php'

type Msg = {
  id: number; name: string; email: string; subject: string
  message: string; status: 'unread'|'read'|'replied'; created_at: string
}
type Counts = { unread: number; read: number; replied: number }

const STATUS_COLORS: Record<string, string> = {
  unread:  'bg-yellow-500/20 text-yellow-400',
  read:    'bg-blue-500/20 text-blue-400',
  replied: 'bg-emerald-500/20 text-emerald-400',
}

export default function AdminContactMessagesPage() {
  const [messages, setMessages] = useState<Msg[]>([])
  const [counts, setCounts]     = useState<Counts>({ unread:0, read:0, replied:0 })
  const [search, setSearch]     = useState('')
  const [filter, setFilter]     = useState('')
  const [selected, setSelected] = useState<Msg|null>(null)
  const [msg, setMsg]           = useState('')

  const load = async (q = '', s = '') => {
    const p = new URLSearchParams()
    if (q) p.set('search', q)
    if (s) p.set('status', s)
    const r = await fetch(`${BASE}?${p}`, { credentials:'include' })
    const d = await r.json()
    setMessages(d.messages ?? [])
    setCounts(d.counts ?? { unread:0, read:0, replied:0 })
  }

  useEffect(() => { load() }, [])

  const updateStatus = async (id: number, status: string) => {
    await fetch(BASE, { method:'POST', credentials:'include',
      headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id, status }) })
    setMsg('Status updated')
    if (selected?.id === id) setSelected(x => x ? {...x, status: status as Msg['status']} : x)
    load(search, filter)
  }

  const del = async (id: number) => {
    if (!confirm('Delete this message?')) return
    await fetch(`${BASE}?id=${id}`, { method:'DELETE', credentials:'include' })
    setSelected(null); setMsg('Deleted'); load(search, filter)
  }

  const open = (m: Msg) => {
    setSelected(m)
    if (m.status === 'unread') updateStatus(m.id, 'read')
  }

  return (
    <div className="p-6 text-white">
      <div className="mb-6">
        <h1 className="text-xl font-bold">Contact Messages</h1>
        <p className="text-white/40 text-sm">Messages submitted via the public contact form</p>
      </div>

      {msg && <div className="mb-4 px-4 py-2 bg-emerald-500/20 text-emerald-400 rounded-lg text-sm">{msg}</div>}

      {/* Stats */}
      <div className="grid grid-cols-3 gap-4 mb-6">
        {(['unread','read','replied'] as const).map(s => (
          <button key={s} onClick={() => { const v = filter===s?'':s; setFilter(v); load(search,v) }}
            className={`p-4 rounded-xl border text-left transition-colors ${filter===s ? 'border-orange-500/50 bg-orange-500/10' : 'border-white/10 bg-white/5 hover:bg-white/10'}`}>
            <p className="text-white/50 text-xs capitalize mb-1">{s}</p>
            <p className="text-2xl font-bold">{counts[s]}</p>
          </button>
        ))}
      </div>

      <input value={search} onChange={e => { setSearch(e.target.value); load(e.target.value, filter) }}
        placeholder="Search by name, email, subject…"
        className="w-full mb-4 bg-white/5 border border-white/10 rounded-lg px-4 py-2 text-sm text-white placeholder-white/30 focus:outline-none focus:border-orange-500/50"
      />

      <div className="space-y-2">
        {messages.map(m => (
          <div key={m.id}
            onClick={() => open(m)}
            className={`flex items-center gap-4 p-4 rounded-xl border cursor-pointer transition-colors hover:bg-white/10 ${m.status==='unread' ? 'border-yellow-500/30 bg-yellow-500/5' : 'border-white/10 bg-white/5'}`}>
            <div className="w-10 h-10 rounded-full bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-bold text-sm shrink-0">
              {m.name.slice(0,2).toUpperCase()}
            </div>
            <div className="flex-1 min-w-0">
              <div className="flex items-center gap-2 mb-0.5">
                <p className="font-semibold text-sm">{m.name}</p>
                <span className={`text-[10px] px-2 py-0.5 rounded-full font-medium ${STATUS_COLORS[m.status]}`}>{m.status}</span>
              </div>
              <p className="text-white/60 text-xs truncate">{m.subject}</p>
              <p className="text-white/30 text-xs">{m.email}</p>
            </div>
            <p className="text-white/30 text-xs shrink-0">{new Date(m.created_at).toLocaleDateString()}</p>
          </div>
        ))}
        {messages.length === 0 && (
          <div className="text-center py-16 text-white/30">
            <div className="text-4xl mb-3">📧</div>
            <p>No messages found</p>
          </div>
        )}
      </div>

      {/* Detail modal */}
      {selected && (
        <div className="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto">
            <div className="flex items-center justify-between p-6 border-b border-white/10">
              <h2 className="font-bold text-sm line-clamp-1">{selected.subject}</h2>
              <button onClick={() => setSelected(null)} className="text-white/40 hover:text-white text-xl shrink-0 ml-4">✕</button>
            </div>
            <div className="p-6 space-y-4">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-full bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-bold text-sm shrink-0">
                  {selected.name.slice(0,2).toUpperCase()}
                </div>
                <div>
                  <p className="font-semibold text-sm">{selected.name}</p>
                  <p className="text-white/50 text-xs">{selected.email}</p>
                </div>
                <span className={`ml-auto text-[10px] px-2 py-0.5 rounded-full font-medium ${STATUS_COLORS[selected.status]}`}>{selected.status}</span>
              </div>
              <p className="text-white/30 text-xs">{new Date(selected.created_at).toLocaleString()}</p>
              <div className="bg-white/5 rounded-xl p-4 text-sm text-white/80 whitespace-pre-wrap leading-relaxed">
                {selected.message}
              </div>
              <div className="flex gap-2 flex-wrap">
                {(['unread','read','replied'] as const).map(s => (
                  <button key={s} onClick={() => updateStatus(selected.id, s)}
                    className={`text-xs px-3 py-1.5 rounded-lg transition-colors ${selected.status===s ? 'bg-orange-500 text-white' : 'bg-white/10 hover:bg-white/20'}`}>
                    Mark {s}
                  </button>
                ))}
                <button onClick={() => del(selected.id)}
                  className="text-xs px-3 py-1.5 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-colors ml-auto">
                  Delete
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
