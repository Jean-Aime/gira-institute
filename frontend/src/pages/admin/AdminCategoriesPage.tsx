import { useEffect, useState } from 'react'
import {
  fetchAdminCategories, createCategory, updateCategory, toggleCategory,
  type AdminCategory,
} from '@/api/admin'

const EMPTY = { name: '', description: '', display_order: 0 }

export default function AdminCategoriesPage() {
  const [cats, setCats]       = useState<AdminCategory[]>([])
  const [loading, setLoading] = useState(true)
  const [form, setForm]       = useState(EMPTY)
  const [editId, setEditId]   = useState<number | null>(null)
  const [saving, setSaving]   = useState(false)
  const [flash, setFlash]     = useState('')
  const [toggling, setToggling] = useState<number | null>(null)

  function showFlash(msg: string) {
    setFlash(msg)
    setTimeout(() => setFlash(''), 2500)
  }

  function load() {
    fetchAdminCategories()
      .then(d => setCats(d.categories))
      .finally(() => setLoading(false))
  }

  useEffect(() => { load() }, [])

  function startEdit(c: AdminCategory) {
    setEditId(c.id)
    setForm({ name: c.name, description: c.description ?? '', display_order: c.display_order })
  }

  function cancelEdit() {
    setEditId(null)
    setForm(EMPTY)
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault()
    if (!form.name.trim()) return
    setSaving(true)
    try {
      if (editId) {
        await updateCategory({ id: editId, ...form })
        setCats(prev => prev.map(c => c.id === editId ? { ...c, ...form } : c))
        showFlash('Category updated.')
        cancelEdit()
      } else {
        const { id } = await createCategory(form)
        setCats(prev => [...prev, {
          id, ...form, is_active: 1, course_count: 0,
          description: form.description || null,
        }])
        showFlash('Category created.')
        setForm(EMPTY)
      }
    } finally {
      setSaving(false)
    }
  }

  async function handleToggle(id: number) {
    setToggling(id)
    try {
      const res = await toggleCategory(id)
      setCats(prev => prev.map(c => c.id === id ? { ...c, is_active: res.is_active } : c))
    } finally {
      setToggling(null)
    }
  }

  return (
    <div className="px-10 py-9">
      {/* header */}
      <div className="mb-8">
        <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
        <h1 className="text-3xl font-black text-white tracking-tight">
          Categories<span className="text-orange-400">.</span>
        </h1>
      </div>

      {flash && (
        <div className="mb-6 px-4 py-3 bg-emerald-500/15 border border-emerald-500/30 rounded-xl text-emerald-400 text-xs font-bold">
          {flash}
        </div>
      )}

      <div className="grid grid-cols-1 xl:grid-cols-[380px_1fr] gap-6">

        {/* ── form panel ── */}
        <div className="bg-white/5 border border-white/8 rounded-2xl p-6">
          <p className="text-[10px] font-bold uppercase tracking-widest text-white/30 mb-5">
            {editId ? 'Edit category' : 'New category'}
          </p>
          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-widest text-white/30 mb-1.5">
                Name *
              </label>
              <input
                value={form.name}
                onChange={e => setForm(f => ({ ...f, name: e.target.value }))}
                required
                className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-white/20 focus:outline-none focus:border-orange-500/50"
                placeholder="e.g. Data Science"
              />
            </div>
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-widest text-white/30 mb-1.5">
                Description
              </label>
              <textarea
                value={form.description}
                onChange={e => setForm(f => ({ ...f, description: e.target.value }))}
                rows={3}
                className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-white/20 focus:outline-none focus:border-orange-500/50 resize-none"
                placeholder="Short description…"
              />
            </div>
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-widest text-white/30 mb-1.5">
                Display order
              </label>
              <input
                type="number"
                min={0}
                value={form.display_order}
                onChange={e => setForm(f => ({ ...f, display_order: Number(e.target.value) }))}
                className="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-orange-500/50"
              />
            </div>
            <div className="flex gap-3 pt-1">
              <button
                type="submit"
                disabled={saving}
                className="flex-1 bg-orange-500 hover:bg-orange-400 disabled:opacity-40 text-white text-xs font-bold py-2.5 rounded-xl transition-colors"
              >
                {saving ? 'Saving…' : editId ? 'Update category' : 'Create category'}
              </button>
              {editId && (
                <button
                  type="button"
                  onClick={cancelEdit}
                  className="px-4 py-2.5 bg-white/5 hover:bg-white/10 text-white/40 text-xs font-bold rounded-xl transition-colors"
                >
                  Cancel
                </button>
              )}
            </div>
          </form>
        </div>

        {/* ── list panel ── */}
        <div className="bg-white/5 border border-white/8 rounded-2xl overflow-hidden">
          <div className="px-6 py-5 border-b border-white/5 flex items-center justify-between">
            <p className="text-[10px] font-bold uppercase tracking-widest text-white/30">
              All categories
            </p>
            <span className="text-white/20 text-xs">{cats.length} total</span>
          </div>

          {loading ? (
            <div className="p-6 space-y-3">
              {[0,1,2,3].map(i => <div key={i} className="h-16 bg-white/5 rounded-xl animate-pulse" />)}
            </div>
          ) : cats.length === 0 ? (
            <div className="px-6 py-16 text-center text-white/20 text-sm">No categories yet</div>
          ) : (
            <div className="divide-y divide-white/5">
              {cats.map(c => (
                <div key={c.id} className="flex items-center gap-4 px-6 py-4 hover:bg-white/3 transition-colors">
                  {/* order badge */}
                  <div className="w-7 h-7 rounded-lg bg-white/5 flex items-center justify-center text-white/30 text-[10px] font-black shrink-0">
                    {c.display_order}
                  </div>

                  {/* info */}
                  <div className="flex-1 min-w-0">
                    <div className="flex items-center gap-2 mb-0.5">
                      <span className="text-white/80 text-sm font-semibold truncate">{c.name}</span>
                      <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0 ${
                        c.is_active
                          ? 'bg-emerald-500/20 text-emerald-400'
                          : 'bg-white/10 text-white/25'
                      }`}>
                        {c.is_active ? 'Active' : 'Inactive'}
                      </span>
                    </div>
                    <p className="text-white/25 text-xs truncate">
                      {c.description || <span className="italic">No description</span>}
                      {' · '}
                      <span className="text-white/40 font-bold">{c.course_count}</span> courses
                    </p>
                  </div>

                  {/* actions */}
                  <div className="flex items-center gap-2 shrink-0">
                    <button
                      onClick={() => startEdit(c)}
                      className="text-[10px] font-bold px-3 py-1.5 bg-white/5 hover:bg-white/10 text-white/40 hover:text-white/70 rounded-lg transition-colors"
                    >
                      Edit
                    </button>
                    <button
                      onClick={() => handleToggle(c.id)}
                      disabled={toggling === c.id}
                      className={`text-[10px] font-bold px-3 py-1.5 rounded-lg transition-colors disabled:opacity-40 ${
                        c.is_active
                          ? 'bg-white/5 hover:bg-red-500/20 text-white/30 hover:text-red-400'
                          : 'bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-400'
                      }`}
                    >
                      {toggling === c.id ? '…' : c.is_active ? 'Deactivate' : 'Activate'}
                    </button>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
