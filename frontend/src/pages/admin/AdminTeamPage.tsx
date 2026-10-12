import { useEffect, useState, useRef } from 'react'

const BASE = '/gira-institute/backend/api/admin/team.php'

type Member = {
  id: number; name: string; position: string; bio: string
  email: string; phone: string; linkedin_url: string
  image_url: string; display_order: number
  is_active: number; is_future: number
}

const empty = (): Partial<Member> => ({
  name:'', position:'', bio:'', email:'', phone:'', linkedin_url:'', display_order:0, is_active:1, is_future:0
})

export default function AdminTeamPage() {
  const [members, setMembers] = useState<Member[]>([])
  const [modal, setModal]     = useState(false)
  const [editing, setEditing] = useState<Partial<Member>>(empty())
  const [saving, setSaving]   = useState(false)
  const [msg, setMsg]         = useState('')
  const fileRef               = useRef<HTMLInputElement>(null)

  const load = async () => {
    const r = await fetch(BASE, { credentials:'include' })
    const d = await r.json()
    setMembers(d.members ?? [])
  }

  useEffect(() => { load() }, [])

  const openAdd  = () => { setEditing(empty()); setModal(true) }
  const openEdit = (m: Member) => { setEditing({...m}); setModal(true) }

  const save = async () => {
    setSaving(true)
    try {
      if (editing.id) {
        await fetch(BASE, { method:'PUT', credentials:'include',
          headers:{'Content-Type':'application/json'}, body: JSON.stringify(editing) })
      } else {
        const fd = new FormData()
        Object.entries(editing).forEach(([k,v]) => fd.append(k, String(v ?? '')))
        if (fileRef.current?.files?.[0]) fd.append('profile_image', fileRef.current.files[0])
        await fetch(BASE, { method:'POST', credentials:'include', body: fd })
      }
      setModal(false); setMsg('Saved!'); load()
    } finally { setSaving(false) }
  }

  const del = async (id: number) => {
    if (!confirm('Delete this team member?')) return
    await fetch(`${BASE}?id=${id}`, { method:'DELETE', credentials:'include' })
    setMsg('Deleted'); load()
  }

  const Card = ({ m }: { m: Member }) => (
    <div className="flex items-center gap-4 p-4 bg-white/5 border border-white/10 rounded-xl">
      {m.image_url
        ? <img src={`/gira-institute/backend/${m.image_url}`} alt="" className="w-12 h-12 rounded-full object-cover shrink-0" />
        : <div className="w-12 h-12 rounded-full bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-bold text-sm shrink-0">
            {m.name.slice(0,2).toUpperCase()}
          </div>
      }
      <div className="flex-1 min-w-0">
        <p className="font-semibold text-sm truncate">{m.name}</p>
        <p className="text-white/50 text-xs truncate">{m.position}</p>
        {m.email && <p className="text-white/30 text-xs truncate">{m.email}</p>}
      </div>
      <div className="flex items-center gap-2 shrink-0">
        <span className={`text-[10px] px-2 py-0.5 rounded-full ${m.is_active ? 'bg-emerald-500/20 text-emerald-400' : 'bg-red-500/20 text-red-400'}`}>
          {m.is_active ? 'Active' : 'Inactive'}
        </span>
        <button onClick={() => openEdit(m)} className="text-xs px-3 py-1 bg-white/10 hover:bg-white/20 rounded-lg transition-colors">Edit</button>
        <button onClick={() => del(m.id)} className="text-xs px-3 py-1 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-colors">Del</button>
      </div>
    </div>
  )

  const current = members.filter(m => !m.is_future)
  const future  = members.filter(m =>  m.is_future)

  return (
    <div className="p-6 text-white">
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-xl font-bold">Team Members</h1>
          <p className="text-white/40 text-sm">Manage current and future team</p>
        </div>
        <button onClick={openAdd} className="px-4 py-2 bg-orange-500 hover:bg-orange-600 rounded-lg text-sm font-medium transition-colors">
          + Add Member
        </button>
      </div>

      {msg && <div className="mb-4 px-4 py-2 bg-emerald-500/20 text-emerald-400 rounded-lg text-sm">{msg}</div>}

      {current.length > 0 && (
        <div className="mb-6">
          <p className="text-xs font-semibold text-white/40 uppercase tracking-wider mb-3">Current Team ({current.length})</p>
          <div className="space-y-2">{current.map(m => <Card key={m.id} m={m} />)}</div>
        </div>
      )}
      {future.length > 0 && (
        <div>
          <p className="text-xs font-semibold text-white/40 uppercase tracking-wider mb-3">Future Team ({future.length})</p>
          <div className="space-y-2">{future.map(m => <Card key={m.id} m={m} />)}</div>
        </div>
      )}
      {members.length === 0 && (
        <div className="text-center py-16 text-white/30">
          <div className="text-4xl mb-3">👥</div>
          <p>No team members yet</p>
        </div>
      )}

      {modal && (
        <div className="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto">
            <div className="flex items-center justify-between p-6 border-b border-white/10">
              <h2 className="font-bold">{editing.id ? 'Edit' : 'Add'} Team Member</h2>
              <button onClick={() => setModal(false)} className="text-white/40 hover:text-white text-xl">✕</button>
            </div>
            <div className="p-6 space-y-4">
              <div className="grid grid-cols-2 gap-4">
                {(['name','position','email','phone'] as (keyof Member)[]).map(k => (
                  <div key={k}>
                    <label className="block text-xs text-white/50 mb-1 capitalize">{k}</label>
                    <input value={(editing[k] as string) ?? ''} onChange={e => setEditing(x=>({...x,[k]:e.target.value}))}
                      className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
                  </div>
                ))}
              </div>
              <div>
                <label className="block text-xs text-white/50 mb-1">LinkedIn URL</label>
                <input value={editing.linkedin_url??''} onChange={e => setEditing(x=>({...x,linkedin_url:e.target.value}))}
                  className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
              </div>
              <div>
                <label className="block text-xs text-white/50 mb-1">Bio</label>
                <textarea value={editing.bio??''} onChange={e => setEditing(x=>({...x,bio:e.target.value}))} rows={3}
                  className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50 resize-none" />
              </div>
              <div>
                <label className="block text-xs text-white/50 mb-1">Display Order</label>
                <input type="number" value={editing.display_order??0} onChange={e => setEditing(x=>({...x,display_order:+e.target.value}))}
                  className="w-32 bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
              </div>
              {!editing.id && (
                <div>
                  <label className="block text-xs text-white/50 mb-1">Profile Photo</label>
                  <input ref={fileRef} type="file" accept="image/*"
                    className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm text-white/60" />
                </div>
              )}
              <div className="flex gap-6">
                <label className="flex items-center gap-2 text-sm cursor-pointer">
                  <input type="checkbox" checked={!!editing.is_active} onChange={e => setEditing(x=>({...x,is_active:e.target.checked?1:0}))} className="accent-orange-500" />
                  Active
                </label>
                <label className="flex items-center gap-2 text-sm cursor-pointer">
                  <input type="checkbox" checked={!!editing.is_future} onChange={e => setEditing(x=>({...x,is_future:e.target.checked?1:0}))} className="accent-orange-500" />
                  Future member
                </label>
              </div>
            </div>
            <div className="flex justify-end gap-3 p-6 border-t border-white/10">
              <button onClick={() => setModal(false)} className="px-4 py-2 text-sm text-white/50 hover:text-white transition-colors">Cancel</button>
              <button onClick={save} disabled={saving} className="px-5 py-2 bg-orange-500 hover:bg-orange-600 disabled:opacity-50 rounded-lg text-sm font-medium transition-colors">
                {saving ? 'Saving…' : 'Save'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
