import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/admin/contact-messages.php`

type Msg = {
  id: number; name: string; email: string; subject: string
  message: string; status: 'unread' | 'read' | 'replied'; created_at: string
}
type Counts = { unread: number; read: number; replied: number }

const STATUS_STYLES: Record<string, string> = {
  unread:  'bg-amber-500/20 text-amber-400',
  read:    'bg-primary-500/20 text-primary-400',
  replied: 'bg-emerald-500/20 text-emerald-400',
}

export default function AdminContactMessagesPage() {
  const [messages,  setMessages]  = useState<Msg[]>([])
  const [counts,    setCounts]    = useState<Counts>({ unread: 0, read: 0, replied: 0 })
  const [loading,   setLoading]   = useState(true)
  const [search,    setSearch]    = useState('')
  const [filter,    setFilter]    = useState('')
  const [selected,  setSelected]  = useState<Msg | null>(null)
  const [flash,     setFlash]     = useState('')
  const [updating,  setUpdating]  = useState<number | null>(null)

  const showFlash = (msg: string) => { setFlash(msg); setTimeout(() => setFlash(''), 3000) }

  const load = async (q = '', s = '') => {
    setLoading(true)
    try {
      const p = new URLSearchParams()
      if (q) p.set('search', q)
      if (s) p.set('status', s)
      const r = await fetch(`${BASE}?${p}`, { credentials: 'include' })
      const d = await r.json()
      setMessages(d.messages ?? [])
      setCounts(d.counts ?? { unread: 0, read: 0, replied: 0 })
    } finally { setLoading(false) }
  }

  useEffect(() => { load() }, [])

  const updateStatus = async (id: number, status: string) => {
    setUpdating(id)
    try {
      await fetch(BASE, { method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, status }) })
      showFlash('Status updated')
      if (selected?.id === id) setSelected(x => x ? { ...x, status: status as Msg['status'] } : x)
      load(search, filter)
    } finally { setUpdating(null) }
  }

  const del = async (id: number) => {
    if (!confirm('Delete this message?')) return
    await fetch(`${BASE}?id=${id}`, { method: 'DELETE', credentials: 'include' })
    setSelected(null); showFlash('Message deleted'); load(search, filter)
  }

  const open = (m: Msg) => {
    setSelected(m)
    if (m.status === 'unread') updateStatus(m.id, 'read')
  }

  const KPI_TABS = [
    { key: 'unread',  label: 'Unread',  color: 'text-amber-400'   },
    { key: 'read',    label: 'Read',    color: 'text-primary-400' },
    { key: 'replied', label: 'Replied', color: 'text-emerald-400' },
  ]

  return (
    <div className="px-10 py-9">
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">Messages<span className="text-orange-400">.</span></h1>
      </div>

      {flash && (
        <div className="flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 bg-emerald-500/15 border border-emerald-500/20 text-emerald-400">
          <span>✓</span>{flash}
        </div>
      )}

      {/* KPI tabs */}
      <div className="grid grid-cols-3 gap-4 mb-6">
        {KPI_TABS.map(({ key, label, color }) => (
          <button
            key={key}
            onClick={() => { const v = filter === key ? '' : key; setFilter(v); load(search, v) }}
            className={`p-5 rounded-2xl border text-left transition-all ${filter === key ? 'border-orange-500/40 bg-orange-500/8' : 'border-white/8 bg-white/5 hover:bg-white/8'}`}
          >
            <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-2">{label}</p>
            <p className={`text-3xl font-black ${color}`}>{counts[key as keyof Counts]}</p>
          </button>
        ))}
      </div>

      {/* search */}
      <div className="flex gap-3 mb-6">
        <input
          value={search}
          onChange={e => { setSearch(e.target.value); load(e.target.value, filter) }}
          placeholder="Search by name, email, subject…"
          className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-80"
        />
        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${messages.length} messages`}
        </p>
      </div>

      {/* list */}
      {loading ? (
        <div className="space-y-3">{[0,1,2,3].map(i => <div key={i} className="h-20 bg-white/5 rounded-2xl animate-pulse" />)}</div>
      ) : messages.length === 0 ? (
        <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-24 text-center">
          <p className="text-4xl mb-4">📧</p>
          <p className="text-white/25 text-sm">No messages found</p>
        </div>
      ) : (
        <div className="space-y-2">
          {messages.map(m => (
            <div
              key={m.id}
              onClick={() => open(m)}
              className={`flex items-center gap-4 p-4 rounded-2xl border cursor-pointer transition-all hover:border-white/20 ${
                m.status === 'unread' ? 'border-amber-500/25 bg-amber-500/5' : 'border-white/8 bg-white/5'
              }`}
            >
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-black text-sm shrink-0">
                {m.name.slice(0, 2).toUpperCase()}
              </div>
              <div className="flex-1 min-w-0">
                <div className="flex items-center gap-2 mb-0.5">
                  <p className={`font-semibold text-sm ${m.status === 'unread' ? 'text-white' : 'text-white/70'}`}>{m.name}</p>
                  <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full ${STATUS_STYLES[m.status]}`}>{m.status}</span>
                </div>
                <p className="text-white/50 text-xs truncate">{m.subject}</p>
                <p className="text-white/25 text-[10px]">{m.email}</p>
              </div>
              <p className="text-white/25 text-[10px] shrink-0">
                {new Date(m.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}
              </p>
            </div>
          ))}
        </div>
      )}

      {/* detail modal */}
      {selected && (
        <div className="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl shadow-black/60">
            <div className="flex items-center justify-between px-6 py-5 border-b border-white/8">
              <div className="flex-1 min-w-0 mr-4">
                <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-0.5">Contact message</p>
                <h2 className="text-sm font-black text-white truncate">{selected.subject}</h2>
              </div>
              <button onClick={() => setSelected(null)} className="text-white/25 hover:text-white/70 text-lg transition-colors shrink-0">✕</button>
            </div>
            <div className="p-6 space-y-5">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-black text-sm shrink-0">
                  {selected.name.slice(0, 2).toUpperCase()}
                </div>
                <div>
                  <p className="font-semibold text-sm text-white/85">{selected.name}</p>
                  <p className="text-white/40 text-xs">{selected.email}</p>
                </div>
                <span className={`ml-auto text-[10px] font-bold px-2.5 py-1 rounded-full ${STATUS_STYLES[selected.status]}`}>{selected.status}</span>
              </div>

              <p className="text-white/20 text-[10px]">
                {new Date(selected.created_at).toLocaleString('en-US', { month: 'long', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })}
              </p>

              <div className="bg-white/5 border border-white/8 rounded-2xl p-5 text-sm text-white/70 whitespace-pre-wrap leading-relaxed">
                {selected.message}
              </div>

              <div className="flex items-center gap-2 flex-wrap pt-1 border-t border-white/8">
                <p className="text-[10px] font-bold uppercase tracking-widest text-white/20 mr-1">Mark as:</p>
                {(['unread', 'read', 'replied'] as const).map(s => (
                  <button
                    key={s}
                    onClick={() => updateStatus(selected.id, s)}
                    disabled={updating === selected.id}
                    className={`text-[10px] font-bold px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40 ${
                      selected.status === s ? 'bg-orange-500 text-white' : 'bg-white/8 hover:bg-white/15 text-white/50'
                    }`}
                  >
                    {s}
                  </button>
                ))}
                <button
                  onClick={() => del(selected.id)}
                  className="ml-auto text-[10px] font-bold text-red-400/50 hover:text-red-400 hover:bg-red-500/10 px-3 py-1.5 rounded-lg transition-colors"
                >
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
