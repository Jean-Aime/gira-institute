import { API_ROOT, BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useRef } from 'react'

const BASE    = `${API_ROOT}/admin/team.php`
const BACKEND = BACKEND_ROOT

type Member = {
  id: number; name: string; position: string; bio: string
  email: string; phone: string; linkedin_url: string
  image_url: string; display_order: number
  is_active: number; is_future: number
}

const empty = (): Partial<Member> => ({
  name: '', position: '', bio: '', email: '', phone: '',
  linkedin_url: '', display_order: 0, is_active: 1, is_future: 0,
})

function Field({ label, value, onChange, placeholder = '', type = 'text', textarea = false }: {
  label: string; value: string; onChange: (v: string) => void
  placeholder?: string; type?: string; textarea?: boolean
}) {
  const cls = 'w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40'
  return (
    <div>
      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">{label}</label>
      {textarea
        ? <textarea value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} rows={3} className={`${cls} resize-none`} />
        : <input type={type} value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} className={cls} />
      }
    </div>
  )
}

function Toggle({ label, checked, onChange }: { label: string; checked: boolean; onChange: (v: boolean) => void }) {
  return (
    <label className="flex items-center gap-3 cursor-pointer group">
      <div onClick={() => onChange(!checked)} className={`w-10 h-5 rounded-full transition-all relative ${checked ? 'bg-orange-500' : 'bg-white/15'}`}>
        <div className={`absolute top-0.5 w-4 h-4 rounded-full bg-white shadow transition-all ${checked ? 'left-5' : 'left-0.5'}`} />
      </div>
      <span className="text-sm text-white/60 group-hover:text-white/80 transition-colors">{label}</span>
    </label>
  )
}

function MemberCard({ m, onEdit, onDelete }: { m: Member; onEdit: () => void; onDelete: () => void }) {
  return (
    <div className="group flex items-center gap-4 p-4 bg-white/5 border border-white/8 rounded-2xl hover:border-white/15 transition-colors">
      {m.image_url
        ? <img src={`${BACKEND}/${m.image_url.replace(/^\//, '')}`} alt={m.name} className="w-12 h-12 rounded-xl object-cover shrink-0" />
        : <div className="w-12 h-12 rounded-xl bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-black text-sm shrink-0">
            {m.name.slice(0, 2).toUpperCase()}
          </div>
      }
      <div className="flex-1 min-w-0">
        <p className="text-white/85 font-semibold text-sm truncate">{m.name}</p>
        <p className="text-white/40 text-xs truncate">{m.position}</p>
        {m.email && <p className="text-white/25 text-[10px] truncate">{m.email}</p>}
      </div>
      <div className="flex items-center gap-2 shrink-0">
        <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full ${m.is_active ? 'bg-emerald-500/20 text-emerald-400' : 'bg-white/8 text-white/25'}`}>
          {m.is_active ? 'Active' : 'Inactive'}
        </span>
        <button onClick={onEdit} className="text-[10px] font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-3 py-1.5 rounded-lg transition-colors">
          Edit
        </button>
        <button onClick={onDelete} className="text-[10px] font-bold text-red-400/50 hover:text-red-400 hover:bg-red-500/10 px-3 py-1.5 rounded-lg transition-colors">
          Del
        </button>
      </div>
    </div>
  )
}

export default function AdminTeamPage() {
  const [members, setMembers] = useState<Member[]>([])
  const [loading, setLoading] = useState(true)
  const [modal,   setModal]   = useState(false)
  const [editing, setEditing] = useState<Partial<Member>>(empty())
  const [saving,  setSaving]  = useState(false)
  const [flash,   setFlash]   = useState<{ type: 'ok' | 'err'; text: string } | null>(null)
  const fileRef = useRef<HTMLInputElement>(null)

  const showFlash = (type: 'ok' | 'err', text: string) => {
    setFlash({ type, text }); setTimeout(() => setFlash(null), 3000)
  }

  const load = async () => {
    setLoading(true)
    try {
      const r = await fetch(BASE, { credentials: 'include' })
      const d = await r.json()
      setMembers(d.members ?? [])
    } finally { setLoading(false) }
  }

  useEffect(() => { load() }, [])

  const openAdd  = () => { setEditing(empty()); setModal(true) }
  const openEdit = (m: Member) => { setEditing({ ...m }); setModal(true) }

  const save = async () => {
    if (!editing.name?.trim()) return
    setSaving(true)
    try {
      if (editing.id) {
        await fetch(BASE, { method: 'PUT', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(editing) })
      } else {
        const fd = new FormData()
        Object.entries(editing).forEach(([k, v]) => fd.append(k, String(v ?? '')))
        if (fileRef.current?.files?.[0]) fd.append('profile_image', fileRef.current.files[0])
        await fetch(BASE, { method: 'POST', credentials: 'include', body: fd })
      }
      setModal(false); showFlash('ok', editing.id ? 'Member updated' : 'Member added'); load()
    } catch { showFlash('err', 'Save failed') }
    finally { setSaving(false) }
  }

  const del = async (id: number) => {
    if (!confirm('Delete this team member?')) return
    await fetch(`${BASE}?id=${id}`, { method: 'DELETE', credentials: 'include' })
    showFlash('ok', 'Member deleted'); load()
  }

  const current = members.filter(m => !m.is_future)
  const future  = members.filter(m =>  m.is_future)

  return (
    <div className="px-10 py-9">
      <div className="flex items-end justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">Team<span className="text-orange-400">.</span></h1>
        </div>
        <button onClick={openAdd} className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors">
          + Add member
        </button>
      </div>

      {flash && (
        <div className={`flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 ${flash.type === 'ok' ? 'bg-emerald-500/15 border border-emerald-500/20 text-emerald-400' : 'bg-red-500/15 border border-red-500/20 text-red-400'}`}>
          <span>{flash.type === 'ok' ? '✓' : '⚠'}</span>{flash.text}
        </div>
      )}

      {loading ? (
        <div className="space-y-3">{[0,1,2,3].map(i => <div key={i} className="h-20 bg-white/5 rounded-2xl animate-pulse" />)}</div>
      ) : members.length === 0 ? (
        <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-24 text-center">
          <p className="text-4xl mb-4">👥</p>
          <p className="text-white/25 text-sm mb-6">No team members yet</p>
          <button onClick={openAdd} className="text-xs font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-5 py-2.5 rounded-xl transition-colors">
            + Add first member
          </button>
        </div>
      ) : (
        <div className="space-y-8">
          {current.length > 0 && (
            <div>
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-4">Current team — {current.length}</p>
              <div className="space-y-2">{current.map(m => <MemberCard key={m.id} m={m} onEdit={() => openEdit(m)} onDelete={() => del(m.id)} />)}</div>
            </div>
          )}
          {future.length > 0 && (
            <div>
              <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-4">Future team — {future.length}</p>
              <div className="space-y-2">{future.map(m => <MemberCard key={m.id} m={m} onEdit={() => openEdit(m)} onDelete={() => del(m.id)} />)}</div>
            </div>
          )}
        </div>
      )}

      {modal && (
        <div className="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl shadow-black/60">
            <div className="flex items-center justify-between px-6 py-5 border-b border-white/8 sticky top-0 bg-gray-900 z-10">
              <div>
                <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-0.5">Admin Portal</p>
                <h2 className="text-base font-black text-white">{editing.id ? 'Edit' : 'New'} Team Member</h2>
              </div>
              <button onClick={() => setModal(false)} className="text-white/25 hover:text-white/70 text-lg transition-colors">✕</button>
            </div>
            <div className="p-6 space-y-4">
              <div className="grid grid-cols-2 gap-4">
                <Field label="Name *"    value={editing.name     ?? ''} onChange={v => setEditing(x => ({ ...x, name: v }))}     placeholder="Full name" />
                <Field label="Position"  value={editing.position ?? ''} onChange={v => setEditing(x => ({ ...x, position: v }))} placeholder="e.g. Lead Researcher" />
                <Field label="Email"     value={editing.email    ?? ''} onChange={v => setEditing(x => ({ ...x, email: v }))}    placeholder="email@gira.rw" />
                <Field label="Phone"     value={editing.phone    ?? ''} onChange={v => setEditing(x => ({ ...x, phone: v }))}    placeholder="+250 7XX XXX XXX" />
              </div>
              <Field label="LinkedIn URL" value={editing.linkedin_url ?? ''} onChange={v => setEditing(x => ({ ...x, linkedin_url: v }))} placeholder="https://linkedin.com/in/…" />
              <Field label="Bio" value={editing.bio ?? ''} onChange={v => setEditing(x => ({ ...x, bio: v }))} placeholder="Short biography…" textarea />
              <div>
                <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">Display order</label>
                <input type="number" value={editing.display_order ?? 0} onChange={e => setEditing(x => ({ ...x, display_order: +e.target.value }))}
                  className="w-28 bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
              </div>
              {!editing.id && (
                <div>
                  <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">Profile photo</label>
                  <input ref={fileRef} type="file" accept="image/*"
                    className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/50 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-orange-500/20 file:text-orange-400 hover:file:bg-orange-500/30 transition-all" />
                </div>
              )}
              <div className="flex gap-6 pt-1">
                <Toggle label="Active"        checked={!!editing.is_active} onChange={v => setEditing(x => ({ ...x, is_active: v ? 1 : 0 }))} />
                <Toggle label="Future member" checked={!!editing.is_future} onChange={v => setEditing(x => ({ ...x, is_future: v ? 1 : 0 }))} />
              </div>
            </div>
            <div className="flex justify-end gap-3 px-6 py-5 border-t border-white/8">
              <button onClick={() => setModal(false)} className="px-5 py-2.5 text-sm text-white/40 hover:text-white/70 transition-colors">Cancel</button>
              <button onClick={save} disabled={saving || !editing.name?.trim()}
                className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 disabled:bg-orange-900 disabled:cursor-not-allowed text-white text-sm font-bold px-6 py-2.5 rounded-xl transition-colors">
                {saving && <span className="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
                {saving ? 'Saving…' : editing.id ? 'Save changes' : 'Add member'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
