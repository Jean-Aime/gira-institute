import { API_ROOT } from '@/api/config'
import { useEffect, useState } from 'react'

const BASE = `${API_ROOT}/admin/managers.php`

const ALL_PERMS = [
  { key: 'manage_services',     label: 'Services'     },
  { key: 'manage_courses',      label: 'Courses'      },
  { key: 'manage_categories',   label: 'Categories'   },
  { key: 'manage_videos',       label: 'Videos'       },
  { key: 'manage_banners',      label: 'Banners'      },
  { key: 'manage_orders',       label: 'Orders'       },
  { key: 'manage_publications', label: 'Publications' },
]

type Manager = {
  id: number; full_name: string; email: string
  permissions: string; manager_since: string; created_at: string
}
type Form = { full_name: string; email: string; password: string; permissions: string[] }

const emptyForm = (): Form => ({ full_name: '', email: '', password: '', permissions: [] })

function parsePerms(raw: string): string[] {
  try { return JSON.parse(raw || '[]') } catch { return [] }
}

export default function AdminManagersPage() {
  const [managers,    setManagers]    = useState<Manager[]>([])
  const [loading,     setLoading]     = useState(true)
  const [modal,       setModal]       = useState<'add' | 'perms' | null>(null)
  const [form,        setForm]        = useState<Form>(emptyForm())
  const [editTarget,  setEditTarget]  = useState<Manager | null>(null)
  const [saving,      setSaving]      = useState(false)
  const [flash,       setFlash]       = useState<{ type: 'ok' | 'err'; text: string } | null>(null)

  const showFlash = (type: 'ok' | 'err', text: string) => {
    setFlash({ type, text }); setTimeout(() => setFlash(null), 3000)
  }

  const load = async () => {
    setLoading(true)
    try {
      const r = await fetch(BASE, { credentials: 'include' })
      const d = await r.json()
      setManagers(d.managers ?? [])
    } finally { setLoading(false) }
  }

  useEffect(() => { load() }, [])

  const openAdd = () => { setForm(emptyForm()); setModal('add') }

  const openPerms = (m: Manager) => {
    setForm({ ...emptyForm(), permissions: parsePerms(m.permissions) })
    setEditTarget(m)
    setModal('perms')
  }

  const togglePerm = (key: string) =>
    setForm(f => ({
      ...f,
      permissions: f.permissions.includes(key)
        ? f.permissions.filter(p => p !== key)
        : [...f.permissions, key],
    }))

  const save = async () => {
    setSaving(true)
    try {
      if (modal === 'add') {
        const r = await fetch(BASE, { method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(form) })
        const d = await r.json()
        if (d.error) { showFlash('err', d.error); return }
      } else if (modal === 'perms' && editTarget) {
        await fetch(BASE, { method: 'PUT', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ user_id: editTarget.id, permissions: form.permissions }) })
      }
      setModal(null)
      showFlash('ok', modal === 'add' ? 'Manager added' : 'Permissions updated')
      load()
    } catch { showFlash('err', 'Save failed') }
    finally { setSaving(false) }
  }

  const del = async (id: number) => {
    if (!confirm('Remove this manager? Their account will revert to student.')) return
    await fetch(`${BASE}?id=${id}`, { method: 'DELETE', credentials: 'include' })
    showFlash('ok', 'Manager removed'); load()
  }

  return (
    <div className="px-10 py-9">
      <div className="flex items-end justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">Managers<span className="text-orange-400">.</span></h1>
        </div>
        <button onClick={openAdd} className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors">
          + Add manager
        </button>
      </div>

      {flash && (
        <div className={`flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 ${flash.type === 'ok' ? 'bg-emerald-500/15 border border-emerald-500/20 text-emerald-400' : 'bg-red-500/15 border border-red-500/20 text-red-400'}`}>
          <span>{flash.type === 'ok' ? '✓' : '⚠'}</span>{flash.text}
        </div>
      )}

      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {[0,1,2].map(i => <div key={i} className="h-48 bg-white/5 rounded-2xl animate-pulse" />)}
        </div>
      ) : managers.length === 0 ? (
        <div className="bg-white/5 border border-dashed border-white/10 rounded-2xl py-24 text-center">
          <p className="text-4xl mb-4">👤</p>
          <p className="text-white/25 text-sm mb-6">No managers yet</p>
          <button onClick={openAdd} className="text-xs font-bold text-orange-400 hover:text-orange-300 bg-orange-500/10 hover:bg-orange-500/20 px-5 py-2.5 rounded-xl transition-colors">
            + Add first manager
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {managers.map(m => {
            const perms = parsePerms(m.permissions)
            return (
              <div key={m.id} className="bg-white/5 border border-white/8 rounded-2xl p-5 hover:border-white/15 transition-colors">
                <div className="flex items-center gap-3 mb-5">
                  <div className="w-11 h-11 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 flex items-center justify-center text-white font-black text-sm shrink-0">
                    {m.full_name.slice(0, 2).toUpperCase()}
                  </div>
                  <div className="min-w-0">
                    <p className="text-white/85 font-semibold text-sm truncate">{m.full_name}</p>
                    <p className="text-white/35 text-xs truncate">{m.email}</p>
                  </div>
                </div>

                <div className="mb-5">
                  <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-2">Permissions</p>
                  {perms.length === 0 ? (
                    <p className="text-white/20 text-xs italic">No permissions assigned</p>
                  ) : (
                    <div className="flex flex-wrap gap-1.5">
                      {perms.map(p => {
                        const label = ALL_PERMS.find(x => x.key === p)?.label ?? p
                        return (
                          <span key={p} className="text-[10px] font-bold px-2.5 py-1 bg-teal-500/15 text-teal-400 rounded-full">
                            {label}
                          </span>
                        )
                      })}
                    </div>
                  )}
                </div>

                <p className="text-[10px] text-white/20 mb-4">
                  Manager since {new Date(m.manager_since || m.created_at).toLocaleDateString('en-US', { month: 'short', year: 'numeric' })}
                </p>

                <div className="flex gap-2">
                  <button onClick={() => openPerms(m)} className="flex-1 text-[10px] font-bold py-2 rounded-lg bg-white/8 hover:bg-white/15 text-white/50 hover:text-white transition-all">
                    Edit permissions
                  </button>
                  <button onClick={() => del(m.id)} className="text-[10px] font-bold px-3 py-2 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-400/60 hover:text-red-400 transition-all">
                    Remove
                  </button>
                </div>
              </div>
            )
          })}
        </div>
      )}

      {modal && (
        <div className="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-gray-900 border border-white/10 rounded-2xl w-full max-w-lg shadow-2xl shadow-black/60">
            <div className="flex items-center justify-between px-6 py-5 border-b border-white/8">
              <div>
                <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-0.5">Admin Portal</p>
                <h2 className="text-base font-black text-white">
                  {modal === 'add' ? 'Add Manager' : `Permissions — ${editTarget?.full_name}`}
                </h2>
              </div>
              <button onClick={() => setModal(null)} className="text-white/25 hover:text-white/70 text-lg transition-colors">✕</button>
            </div>

            <div className="p-6 space-y-4">
              {modal === 'add' && (
                <>
                  {([
                    ['Full name', 'full_name', 'text',     'e.g. Jean Aime'],
                    ['Email',     'email',     'email',    'manager@gira.rw'],
                    ['Password',  'password',  'password', 'Min. 6 characters'],
                  ] as [string, keyof Form, string, string][]).map(([label, key, type, ph]) => (
                    <div key={key}>
                      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-1.5">{label}</label>
                      <input
                        type={type}
                        value={form[key] as string}
                        onChange={e => setForm(f => ({ ...f, [key]: e.target.value }))}
                        placeholder={ph}
                        className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40"
                      />
                    </div>
                  ))}
                </>
              )}

              <div>
                <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-3">Permissions</label>
                <div className="grid grid-cols-2 gap-2">
                  {ALL_PERMS.map(p => (
                    <button
                      key={p.key}
                      onClick={() => togglePerm(p.key)}
                      className={`flex items-center gap-2.5 p-3 rounded-xl border text-left transition-all ${
                        form.permissions.includes(p.key)
                          ? 'border-teal-500/40 bg-teal-500/10 text-teal-400'
                          : 'border-white/8 bg-white/5 hover:bg-white/10 text-white/40'
                      }`}
                    >
                      <div className={`w-4 h-4 rounded flex items-center justify-center shrink-0 border transition-all ${
                        form.permissions.includes(p.key) ? 'bg-teal-500 border-teal-500' : 'border-white/20'
                      }`}>
                        {form.permissions.includes(p.key) && <span className="text-white text-[10px] font-black">✓</span>}
                      </div>
                      <span className="text-xs font-semibold">{p.label}</span>
                    </button>
                  ))}
                </div>
              </div>
            </div>

            <div className="flex justify-end gap-3 px-6 py-5 border-t border-white/8">
              <button onClick={() => setModal(null)} className="px-5 py-2.5 text-sm text-white/40 hover:text-white/70 transition-colors">Cancel</button>
              <button
                onClick={save}
                disabled={saving || (modal === 'add' && (!form.full_name.trim() || !form.email.trim() || !form.password.trim()))}
                className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 disabled:bg-orange-900 disabled:cursor-not-allowed text-white text-sm font-bold px-6 py-2.5 rounded-xl transition-colors"
              >
                {saving && <span className="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
                {saving ? 'Saving…' : modal === 'add' ? 'Add manager' : 'Save permissions'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
