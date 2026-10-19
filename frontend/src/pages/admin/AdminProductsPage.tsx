import { BACKEND_ROOT } from '@/api/config'
import { useEffect, useState, useCallback, useRef } from 'react'
import {
  fetchAdminProducts, createAdminProduct, updateAdminProduct, toggleAdminProduct,
  type AdminProduct, type AdminProductsData,
} from '@/api/admin'

const BACKEND = BACKEND_ROOT

const STATUS_TABS = [
  { label: 'All',      value: ''  },
  { label: 'Active',   value: '1' },
  { label: 'Inactive', value: '0' },
]

function Field({
  label, value, onChange, type = 'text', placeholder = '', textarea = false, required = false,
}: {
  label: string; value: string | number; onChange: (v: string) => void
  type?: string; placeholder?: string; textarea?: boolean; required?: boolean
}) {
  const cls = 'w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/80 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 focus:border-orange-500/40 transition-all'
  return (
    <div>
      <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-2">{label}</label>
      {textarea
        ? <textarea value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} rows={3} className={cls} />
        : <input type={type} value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} required={required} className={cls} />
      }
    </div>
  )
}

interface ProductForm {
  name: string; description: string; price: string
  category: string; stock_quantity: string; is_active: number
}

const EMPTY_FORM: ProductForm = {
  name: '', description: '', price: '', category: '', stock_quantity: '0', is_active: 1,
}

function ProductModal({
  title, initial, onSave, onClose, saving,
}: {
  title: string
  initial: ProductForm
  onSave: (form: ProductForm, image: File | null) => Promise<void>
  onClose: () => void
  saving: boolean
}) {
  const [form,    setForm]    = useState<ProductForm>(initial)
  const [image,   setImage]   = useState<File | null>(null)
  const [preview, setPreview] = useState<string | null>(null)
  const fileRef = useRef<HTMLInputElement>(null)

  const set = (k: keyof ProductForm) => (v: string) => setForm(f => ({ ...f, [k]: v }))

  const handleFile = (e: React.ChangeEvent<HTMLInputElement>) => {
    const f = e.target.files?.[0] ?? null
    setImage(f)
    if (f) setPreview(URL.createObjectURL(f))
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
      <div className="bg-[#0f1117] border border-white/10 rounded-3xl w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl">
        <div className="flex items-center justify-between px-8 py-6 border-b border-white/8">
          <h2 className="text-white font-black text-lg">{title}</h2>
          <button onClick={onClose} className="text-white/30 hover:text-white/70 text-xl transition-colors">✕</button>
        </div>

        <form onSubmit={async e => { e.preventDefault(); await onSave(form, image) }} className="px-8 py-6 space-y-5">
          {/* image upload */}
          <div>
            <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-2">Product Image</label>
            <div
              onClick={() => fileRef.current?.click()}
              className="relative h-36 rounded-2xl border-2 border-dashed border-white/10 hover:border-orange-500/40 cursor-pointer overflow-hidden transition-colors flex items-center justify-center bg-white/3"
            >
              {preview
                ? <img src={preview} className="w-full h-full object-cover" alt="preview" />
                : <div className="text-center">
                    <p className="text-white/20 text-2xl mb-1">📦</p>
                    <p className="text-white/20 text-xs">Click to upload image</p>
                  </div>
              }
            </div>
            <input ref={fileRef} type="file" accept="image/*" onChange={handleFile} className="hidden" />
          </div>

          <div className="grid grid-cols-2 gap-4">
            <div className="col-span-2">
              <Field label="Product name" value={form.name} onChange={set('name')} placeholder="e.g. Research Report 2024" required />
            </div>
            <Field label="Category" value={form.category} onChange={set('category')} placeholder="e.g. Reports, Books" />
            <Field label="Price (RWF)" value={form.price} onChange={set('price')} type="number" placeholder="0" required />
            <Field label="Stock quantity" value={form.stock_quantity} onChange={set('stock_quantity')} type="number" placeholder="0" />
            <div>
              <label className="block text-[10px] font-bold uppercase tracking-[0.15em] text-white/30 mb-2">Status</label>
              <div className="flex bg-white/5 border border-white/10 rounded-xl p-1 gap-1">
                {([['Active', 1], ['Inactive', 0]] as [string, number][]).map(([lbl, val]) => (
                  <button
                    key={lbl}
                    type="button"
                    onClick={() => setForm(f => ({ ...f, is_active: val }))}
                    className={`flex-1 py-2 rounded-lg text-xs font-bold transition-all ${
                      form.is_active === val ? 'bg-white/15 text-white' : 'text-white/30 hover:text-white/60'
                    }`}
                  >{lbl}</button>
                ))}
              </div>
            </div>
          </div>

          <Field label="Description" value={form.description} onChange={set('description')} placeholder="Product description…" textarea />

          <div className="flex gap-3 pt-2">
            <button
              type="submit"
              disabled={saving}
              className="flex-1 bg-orange-500 hover:bg-orange-400 disabled:bg-orange-900 text-white font-bold py-3 rounded-xl text-sm transition-all"
            >
              {saving
                ? <span className="flex items-center justify-center gap-2"><span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />Saving…</span>
                : 'Save product'
              }
            </button>
            <button type="button" onClick={onClose} className="px-6 py-3 rounded-xl bg-white/5 hover:bg-white/10 text-white/50 text-sm font-bold transition-all">
              Cancel
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}

function ProductCard({
  product, onEdit, onToggle, toggling,
}: {
  product: AdminProduct
  onEdit: (p: AdminProduct) => void
  onToggle: (p: AdminProduct) => void
  toggling: boolean
}) {
  const img = product.image_url ? `${BACKEND}/${product.image_url.replace(/^\//, '')}` : null

  return (
    <div className={`bg-white/5 border rounded-2xl overflow-hidden transition-all hover:border-white/20 ${
      product.is_active ? 'border-white/8' : 'border-white/4 opacity-60'
    }`}>
      <div className="relative h-44 bg-white/3 overflow-hidden">
        {img
          ? <img src={img} alt={product.name} className="w-full h-full object-cover" />
          : <div className="w-full h-full flex items-center justify-center text-white/10 text-5xl font-black select-none">
              {product.name[0]}
            </div>
        }
        <span className={`absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-full ${
          product.is_active ? 'bg-emerald-500/20 text-emerald-400' : 'bg-white/10 text-white/30'
        }`}>
          {product.is_active ? 'Active' : 'Inactive'}
        </span>
        {product.category && (
          <span className="absolute top-3 left-3 text-[10px] font-bold px-2.5 py-1 rounded-full bg-black/50 text-white/60 backdrop-blur-sm">
            {product.category}
          </span>
        )}
      </div>

      <div className="p-5">
        <h3 className="text-white/90 font-bold text-sm leading-snug mb-1 line-clamp-2">{product.name}</h3>
        {product.description && (
          <p className="text-white/30 text-xs leading-relaxed line-clamp-2 mb-3">{product.description}</p>
        )}
        <div className="flex items-center justify-between mb-4">
          <span className="text-orange-400 font-black text-lg">RWF {product.price.toLocaleString()}</span>
          <span className={`text-xs font-bold ${product.stock_quantity === 0 ? 'text-red-400' : 'text-white/40'}`}>
            {product.stock_quantity === 0 ? 'Out of stock' : `${product.stock_quantity} in stock`}
          </span>
        </div>
        <div className="flex gap-2">
          <button
            onClick={() => onEdit(product)}
            className="flex-1 bg-white/8 hover:bg-white/15 text-white/70 text-xs font-bold py-2.5 rounded-xl transition-all"
          >
            ✎ Edit
          </button>
          <button
            onClick={() => onToggle(product)}
            disabled={toggling}
            className={`flex-1 text-xs font-bold py-2.5 rounded-xl transition-all ${
              product.is_active
                ? 'bg-red-500/10 hover:bg-red-500/20 text-red-400'
                : 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400'
            }`}
          >
            {toggling ? '…' : product.is_active ? 'Deactivate' : 'Activate'}
          </button>
        </div>
      </div>
    </div>
  )
}

export default function AdminProductsPage() {
  const [data,      setData]      = useState<AdminProductsData | null>(null)
  const [loading,   setLoading]   = useState(true)
  const [search,    setSearch]    = useState('')
  const [query,     setQuery]     = useState('')
  const [catFilter, setCatFilter] = useState('')
  const [status,    setStatus]    = useState('')
  const [page,      setPage]      = useState(1)
  const [saving,    setSaving]    = useState(false)
  const [toggling,  setToggling]  = useState<number | null>(null)
  const [flash,     setFlash]     = useState<{ type: 'ok' | 'err'; text: string } | null>(null)
  const [modal,     setModal]     = useState<'create' | AdminProduct | null>(null)
  const debounce = useRef<ReturnType<typeof setTimeout> | null>(null)

  const load = useCallback(() => {
    setLoading(true)
    fetchAdminProducts({ search: query, category: catFilter, status, page })
      .then(setData).catch(() => {}).finally(() => setLoading(false))
  }, [query, catFilter, status, page])

  useEffect(() => { load() }, [load])

  const showFlash = (type: 'ok' | 'err', text: string) => {
    setFlash({ type, text })
    setTimeout(() => setFlash(null), 3500)
  }

  const handleSearch = (val: string) => {
    setSearch(val)
    if (debounce.current) clearTimeout(debounce.current)
    debounce.current = setTimeout(() => { setQuery(val); setPage(1) }, 350)
  }

  const handleCreate = async (form: ProductForm, image: File | null) => {
    setSaving(true)
    try {
      const fd = new FormData()
      Object.entries(form).forEach(([k, v]) => fd.append(k, String(v)))
      if (image) fd.append('image', image)
      await createAdminProduct(fd)
      setModal(null); load()
      showFlash('ok', 'Product created successfully')
    } catch (e) {
      showFlash('err', e instanceof Error ? e.message : 'Failed')
    } finally { setSaving(false) }
  }

  const handleEdit = async (form: ProductForm, _image: File | null) => {
    if (!modal || modal === 'create') return
    setSaving(true)
    try {
      await updateAdminProduct((modal as AdminProduct).id, {
        name:           form.name,
        description:    form.description,
        price:          parseFloat(form.price),
        category:       form.category,
        stock_quantity: parseInt(form.stock_quantity),
        is_active:      form.is_active,
      })
      setModal(null); load()
      showFlash('ok', 'Product updated successfully')
    } catch (e) {
      showFlash('err', e instanceof Error ? e.message : 'Failed')
    } finally { setSaving(false) }
  }

  const handleToggle = async (product: AdminProduct) => {
    setToggling(product.id)
    try { await toggleAdminProduct(product.id); load() }
    finally { setToggling(null) }
  }

  const s = data?.summary

  return (
    <div className="px-10 py-9">

      {/* header */}
      <div className="flex items-center justify-between mb-8">
        <div>
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-white/25 mb-1">Admin Portal</p>
          <h1 className="text-3xl font-black text-white tracking-tight">
            Products<span className="text-orange-400">.</span>
          </h1>
        </div>
        <button
          onClick={() => setModal('create')}
          className="flex items-center gap-2 bg-orange-500 hover:bg-orange-400 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors"
        >
          + New product
        </button>
      </div>

      {/* flash */}
      {flash && (
        <div className={`flex items-center gap-3 px-5 py-3.5 rounded-2xl text-sm font-medium mb-6 ${
          flash.type === 'ok'
            ? 'bg-emerald-500/15 border border-emerald-500/30 text-emerald-400'
            : 'bg-red-500/15 border border-red-500/30 text-red-400'
        }`}>
          <span>{flash.type === 'ok' ? '✓' : '⚠'}</span>{flash.text}
        </div>
      )}

      {/* KPI bar */}
      {s && (
        <div className="grid grid-cols-2 xl:grid-cols-5 gap-4 mb-8">
          {[
            { label: 'Total products',  value: s.total,                                              color: 'text-white/70'    },
            { label: 'Active',          value: s.active,                                             color: 'text-emerald-400' },
            { label: 'Inactive',        value: s.inactive,                                           color: 'text-white/30'    },
            { label: 'Total stock',     value: Number(s.total_stock).toLocaleString(),               color: 'text-orange-400'  },
            { label: 'Inventory value', value: `RWF ${Number(s.inventory_value).toLocaleString()}`,  color: 'text-teal-400'    },
          ].map(({ label, value, color }) => (
            <div key={label} className="bg-white/5 border border-white/8 rounded-2xl px-5 py-4">
              <p className="text-[10px] font-bold uppercase tracking-widest text-white/25 mb-1">{label}</p>
              <p className={`text-2xl font-black ${color}`}>{value}</p>
            </div>
          ))}
        </div>
      )}

      {/* filters */}
      <div className="flex flex-wrap gap-3 mb-6">
        <input
          value={search}
          onChange={e => handleSearch(e.target.value)}
          placeholder="Search products…"
          className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/70 placeholder-white/20 focus:outline-none focus:ring-2 focus:ring-orange-500/40 w-56"
        />

        {(data?.categories ?? []).length > 0 && (
          <select
            value={catFilter}
            onChange={e => { setCatFilter(e.target.value); setPage(1) }}
            className="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white/60 focus:outline-none focus:ring-2 focus:ring-orange-500/40"
          >
            <option value="">All categories</option>
            {data!.categories.map(c => <option key={c} value={c}>{c}</option>)}
          </select>
        )}

        <div className="flex bg-white/5 border border-white/10 rounded-xl p-1 gap-1">
          {STATUS_TABS.map(t => (
            <button
              key={t.value}
              onClick={() => { setStatus(t.value); setPage(1) }}
              className={`px-4 py-2 rounded-lg text-xs font-bold transition-all ${
                status === t.value ? 'bg-white/15 text-white' : 'text-white/30 hover:text-white/60'
              }`}
            >
              {t.label}
            </button>
          ))}
        </div>

        <p className="ml-auto self-center text-[10px] font-bold uppercase tracking-widest text-white/20">
          {loading ? 'Loading…' : `${data?.total ?? 0} products`}
        </p>
      </div>

      {/* grid */}
      {loading ? (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
          {Array.from({ length: 8 }).map((_, i) => (
            <div key={i} className="bg-white/5 rounded-2xl overflow-hidden animate-pulse">
              <div className="h-44 bg-white/5" />
              <div className="p-5 space-y-3">
                <div className="h-4 bg-white/5 rounded-lg w-3/4" />
                <div className="h-3 bg-white/5 rounded-lg w-full" />
                <div className="h-8 bg-white/5 rounded-xl mt-4" />
              </div>
            </div>
          ))}
        </div>
      ) : !data || data.products.length === 0 ? (
        <div className="bg-white/5 border border-white/8 rounded-3xl p-20 text-center">
          <p className="text-4xl mb-4">📦</p>
          <h3 className="text-white/50 font-bold mb-2">No products found</h3>
          <p className="text-white/25 text-sm mb-6">
            {search || catFilter || status ? 'Try adjusting your filters' : 'Add your first product to get started'}
          </p>
          {!search && !catFilter && !status && (
            <button
              onClick={() => setModal('create')}
              className="bg-orange-500 hover:bg-orange-400 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-colors"
            >
              + Add product
            </button>
          )}
        </div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
          {data.products.map(p => (
            <ProductCard
              key={p.id}
              product={p}
              onEdit={setModal}
              onToggle={handleToggle}
              toggling={toggling === p.id}
            />
          ))}
        </div>
      )}

      {/* pagination */}
      {(data?.pages ?? 1) > 1 && (
        <div className="flex items-center justify-center gap-2 mt-8">
          <button
            onClick={() => setPage(p => Math.max(1, p - 1))}
            disabled={page === 1}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all"
          >← Prev</button>
          <span className="text-white/25 text-xs font-bold px-3">{page} / {data!.pages}</span>
          <button
            onClick={() => setPage(p => Math.min(data!.pages, p + 1))}
            disabled={page === data!.pages}
            className="px-4 py-2 rounded-xl bg-white/5 text-white/40 hover:bg-white/10 hover:text-white/70 text-xs font-bold disabled:opacity-30 transition-all"
          >Next →</button>
        </div>
      )}

      {/* modals */}
      {modal === 'create' && (
        <ProductModal
          title="New product"
          initial={EMPTY_FORM}
          onSave={handleCreate}
          onClose={() => setModal(null)}
          saving={saving}
        />
      )}
      {modal !== null && modal !== 'create' && (
        <ProductModal
          title="Edit product"
          initial={{
            name:           (modal as AdminProduct).name,
            description:    (modal as AdminProduct).description ?? '',
            price:          String((modal as AdminProduct).price),
            category:       (modal as AdminProduct).category ?? '',
            stock_quantity: String((modal as AdminProduct).stock_quantity),
            is_active:      (modal as AdminProduct).is_active,
          }}
          onSave={handleEdit}
          onClose={() => setModal(null)}
          saving={saving}
        />
      )}
    </div>
  )
}
