import { useEffect, useState } from 'react'

const BASE = '/gira-institute/backend/api/admin/managers.php'

const ALL_PERMS = [
  { key:'manage_services',     label:'🛠 Services'     },
  { key:'manage_courses',      label:'📚 Courses'      },
  { key:'manage_categories',   label:'📁 Categories'   },
  { key:'manage_videos',       label:'🎥 Videos'       },
  { key:'manage_banners',      label:'🖼 Banners'      },
  { key:'manage_orders',       label:'💰 Orders'       },
  { key:'manage_publications', label:'📰 Publications' },
]

type Manager = {
  id: number; full_name: string; email: string
  permissions: string; manager_since: string; created_at: string
}

type Form = { full_name:string; email:string; password:string; permissions:string[] }
const emptyForm = (): Form => ({ full_name:'', email:'', password:'', permissions:[] })

export default function AdminManagersPage() {
  const [managers, setManagers] = useState<Manager[]>([])
  const [modal, setModal]       = useState<'add'|'perms'|null>(null)
  const [form, setForm]         = useState<Form>(emptyForm())
  const [editTarget, setEditTarget] = useState<Manager|null>(null)
  const [saving, setSaving]     = useState(false)
  const [msg, setMsg]           = useState('')

  const load = async () => {
    const r = await fetch(BASE, { credentials:'include' })
    const d = await r.json()
    setManagers(d.managers ?? [])
  }

  useEffect(() => { load() }, [])

  const openAdd = () => { setForm(emptyForm()); setModal('add') }

  const openPerms = (m: Manager) => {
    let perms: string[] = []
    try { perms = JSON.parse(m.permissions || '[]') } catch {}
    setForm({ ...emptyForm(), permissions: perms })
    setEditTarget(m)
    setModal('perms')
  }

  const togglePerm = (key: string) =>
    setForm(f => ({
      ...f,
      permissions: f.permissions.includes(key)
        ? f.permissions.filter(p => p !== key)
        : [...f.permissions, key]
    }))

  const save = async () => {
    setSaving(true)
    try {
      if (modal === 'add') {
        const r = await fetch(BASE, { method:'POST', credentials:'include',
          headers:{'Content-Type':'application/json'}, body: JSON.stringify(form) })
        const d = await r.json()
        if (d.error) { setMsg('Error: ' + d.error); return }
      } else if (modal === 'perms' && editTarget) {
        await fetch(BASE, { method:'PUT', credentials:'include',
          headers:{'Content-Type':'application/json'},
          body: JSON.stringify({ user_id: editTarget.id, permissions: form.permissions }) })
      }
      setModal(null); setMsg('Saved!'); load()
    } finally { setSaving(false) }
  }

  const del = async (id: number) => {
    if (!confirm('Remove this manager? Their account will revert to student.')) return
    await fetch(`${BASE}?id=${id}`, { method:'DELETE', credentials:'include' })
    setMsg('Manager removed'); load()
  }

  const parsePerms = (raw: string): string[] => {
    try { return JSON.parse(raw || '[]') } catch { return [] }
  }

  return (
    <div className="p-6 text-white">
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-xl font-bold">Managers</h1>
          <p className="text-white/40 text-sm">Manage system managers and their permissions</p>
        </div>
        <button onClick={openAdd} className="px-4 py-2 bg-orange-500 hover:bg-orange-600 rounded-lg text-sm font-medium transition-colors">
          + Add Manager
        </button>
      </div>

      {msg && <div className="mb-4 px-4 py-2 bg-emerald-500/20 text-emerald-400 rounded-lg text-sm">{msg}</div>}

      <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        {managers.map(m => {
          const perms = parsePerms(m.permissions)
          return (
            <div key={m.id} className="bg-white/5 border border-white/10 rounded-xl p-5">
              <div className="flex items-center gap-3 mb-4">
                <div className="w-11 h-11 rounded-full bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-bold shrink-0">
                  {m.full_name.slice(0,2).toUpperCase()}
                </div>
                <div className="min-w-0">
                  <p className="font-semibold text-sm truncate">{m.full_name}</p>
                  <p className="text-white/50 text-xs truncate">{m.email}</p>
                </div>
              </div>
              <div className="mb-4">
                <p className="text-xs text-white/40 uppercase tracking-wider mb-2">Permissions</p>
                {perms.length === 0
                  ? <p className="text-white/30 text-xs">No permissions assigned</p>
                  : <div className="flex flex-wrap gap-1.5">
                      {perms.map(p => {
                        const label = ALL_PERMS.find(x => x.key === p)?.label ?? p
                        return <span key={p} className="text-[10px] px-2 py-0.5 bg-teal-500/20 text-teal-400 rounded-full">{label}</span>
                      })}
                    </div>
                }
              </div>
              <div className="flex gap-2">
                <button onClick={() => openPerms(m)} className="flex-1 text-xs py-1.5 bg-white/10 hover:bg-white/20 rounded-lg transition-colors">
                  Edit Permissions
                </button>
                <button onClick={() => del(m.id)} className="text-xs px-3 py-1.5 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-colors">
                  Remove
                </button>
              </div>
            </div>
          )
        })}
        {managers.length === 0 && (
          <div className="col-span-3 text-center py-16 text-white/30">
            <div className="text-4xl mb-3">👤</div>
            <p>No managers yet</p>
          </div>
        )}
      </div>

      {modal && (
        <div className="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
            <div className="flex items-center justify-between p-6 border-b border-white/10">
              <h2 className="font-bold">{modal === 'add' ? 'Add Manager' : `Edit Permissions — ${editTarget?.full_name}`}</h2>
              <button onClick={() => setModal(null)} className="text-white/40 hover:text-white text-xl">✕</button>
            </div>
            <div className="p-6 space-y-4">
              {modal === 'add' && (
                <>
                  {(['full_name','email','password'] as const).map(k => (
                    <div key={k}>
                      <label className="block text-xs text-white/50 mb-1 capitalize">{k.replace('_',' ')}</label>
                      <input type={k==='password'?'password':'text'} value={form[k]} onChange={e => setForm(f=>({...f,[k]:e.target.value}))}
                        className="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-orange-500/50" />
                    </div>
                  ))}
                </>
              )}
              <div>
                <label className="block text-xs text-white/50 mb-3 uppercase tracking-wider">Permissions</label>
                <div className="grid grid-cols-2 gap-2">
                  {ALL_PERMS.map(p => (
                    <label key={p.key} className={`flex items-center gap-2 p-3 rounded-lg border cursor-pointer transition-colors ${form.permissions.includes(p.key) ? 'border-orange-500/50 bg-orange-500/10' : 'border-white/10 bg-white/5 hover:bg-white/10'}`}>
                      <input type="checkbox" checked={form.permissions.includes(p.key)} onChange={() => togglePerm(p.key)} className="accent-orange-500" />
                      <span className="text-sm">{p.label}</span>
                    </label>
                  ))}
                </div>
              </div>
            </div>
            <div className="flex justify-end gap-3 p-6 border-t border-white/10">
              <button onClick={() => setModal(null)} className="px-4 py-2 text-sm text-white/50 hover:text-white transition-colors">Cancel</button>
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
