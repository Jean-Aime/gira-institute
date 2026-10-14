import { useEffect, useState, useCallback } from 'react'
import { Link } from 'react-router-dom'

const BASE    = '/gira-institute/backend/api/public'
const BACKEND = '/gira-institute/backend'

interface Product {
  id: number; name: string; description: string | null
  price: number; image_url: string | null; category: string | null; stock_quantity: number
}
interface CartItem { product: Product; qty: number }

function useCart() {
  const [cart, setCart] = useState<CartItem[]>(() => {
    try { return JSON.parse(localStorage.getItem('gira_cart') ?? '[]') } catch { return [] }
  })
  const save = (c: CartItem[]) => { setCart(c); localStorage.setItem('gira_cart', JSON.stringify(c)) }
  const add  = (product: Product, qty: number) => {
    const next = [...cart]
    const idx  = next.findIndex(i => i.product.id === product.id)
    if (idx >= 0) next[idx].qty += qty; else next.push({ product, qty })
    save(next)
  }
  const remove = (id: number) => save(cart.filter(i => i.product.id !== id))
  const total  = cart.reduce((s, i) => s + i.product.price * i.qty, 0)
  const count  = cart.reduce((s, i) => s + i.qty, 0)
  return { cart, add, remove, total, count }
}

export default function ProductsPage() {
  const [products,    setProducts]    = useState<Product[]>([])
  const [categories,  setCategories]  = useState<string[]>([])
  const [loading,     setLoading]     = useState(true)
  const [search,      setSearch]      = useState('')
  const [activeTab,   setActiveTab]   = useState('all')
  const [quantities,  setQuantities]  = useState<Record<number, number>>({})
  const [added,       setAdded]       = useState<Record<number, boolean>>({})
  const [cartOpen,    setCartOpen]    = useState(false)
  const { cart, add, remove, total, count } = useCart()

  useEffect(() => {
    fetch(`${BASE}/products.php`)
      .then(r => r.json())
      .then(d => { setProducts(d.products); setCategories(d.categories) })
      .catch(() => {})
      .finally(() => setLoading(false))
  }, [])

  const getQty = (id: number) => quantities[id] ?? 1
  const setQty = (id: number, v: number, max: number) =>
    setQuantities(q => ({ ...q, [id]: Math.max(1, Math.min(v, max)) }))

  const handleAdd = useCallback((product: Product) => {
    add(product, getQty(product.id))
    setAdded(a => ({ ...a, [product.id]: true }))
    setTimeout(() => setAdded(a => ({ ...a, [product.id]: false })), 2000)
  }, [add, quantities])

  const filtered = products.filter(p => {
    const matchCat    = activeTab === 'all' || p.category === activeTab
    const matchSearch = !search || p.name.toLowerCase().includes(search.toLowerCase()) ||
                        (p.description ?? '').toLowerCase().includes(search.toLowerCase())
    return matchCat && matchSearch
  })

  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(245,158,11,0.15),_transparent_60%)]" />
        <div className="relative z-10 max-w-4xl mx-auto px-6 text-center">
          <p className="text-[10px] font-black uppercase tracking-[0.2em] text-white/25 mb-6">GIRA Store</p>
          <h1 className="text-[clamp(3rem,7vw,5.5rem)] font-black text-white leading-[0.95] tracking-tight mb-8">
            Premium <span className="text-transparent bg-clip-text bg-gradient-to-r from-amber-400 to-orange-400">Products</span>
          </h1>
          <p className="text-white/45 text-lg">Discover premium products for research, education, and professional development</p>
        </div>
        <div className="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
      </section>

      {/* Search + filter */}
      <section className="bg-white border-b border-gray-200/60 sticky top-16 z-30">
        <div className="max-w-7xl mx-auto px-6 py-3 flex flex-col sm:flex-row items-start sm:items-center gap-3">
          <div className="flex gap-1.5 flex-wrap">
            <button onClick={() => setActiveTab('all')}
              className={`px-4 py-2 rounded-xl text-xs font-black transition-all ${activeTab === 'all' ? 'bg-gray-900 text-white shadow-sm' : 'bg-white text-gray-500 hover:bg-gray-100 border border-gray-200'}`}>
              All Products
            </button>
            {categories.map(c => (
              <button key={c} onClick={() => setActiveTab(c)}
                className={`px-4 py-2 rounded-xl text-xs font-black transition-all ${activeTab === c ? 'bg-gray-900 text-white shadow-sm' : 'bg-white text-gray-500 hover:bg-gray-100 border border-gray-200'}`}>
                {c}
              </button>
            ))}
          </div>
          <div className="relative sm:ml-auto w-full sm:w-64">
            <span className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-xs">🔍</span>
            <input type="text" value={search} onChange={e => setSearch(e.target.value)} placeholder="Search products…"
              className="w-full bg-gray-50 border border-gray-200 rounded-xl pl-8 pr-4 py-2 text-xs focus:outline-none focus:border-primary-400 focus:ring-2 focus:ring-primary-100 transition-all" />
          </div>
        </div>
      </section>

      {/* Products grid */}
      <section className="bg-[#f5f4f0] min-h-screen py-12">
        <div className="max-w-7xl mx-auto px-6">
          <p className="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400 mb-6">
            {loading ? 'Loading…' : `${filtered.length} product${filtered.length !== 1 ? 's' : ''}`}
          </p>

          {loading ? (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
              {[0,1,2,3,4,5,6,7].map(i => (
                <div key={i} className="bg-white rounded-2xl overflow-hidden animate-pulse">
                  <div className="h-48 bg-gray-100" />
                  <div className="p-5 space-y-2">
                    <div className="h-4 bg-gray-100 rounded w-3/4" />
                    <div className="h-3 bg-gray-50 rounded w-full" />
                    <div className="h-8 bg-gray-100 rounded-xl mt-3" />
                  </div>
                </div>
              ))}
            </div>
          ) : filtered.length === 0 ? (
            <div className="bg-white rounded-3xl p-16 text-center border border-gray-100">
              <p className="text-4xl mb-3">🛍</p>
              <h3 className="font-bold text-gray-700 mb-2">No products found</h3>
              <p className="text-gray-400 text-sm mb-6">
                {search || activeTab !== 'all' ? 'Try adjusting your filters.' : "We're working on adding amazing products. Check back soon!"}
              </p>
              <Link to="/contact" className="bg-gray-900 text-white font-bold px-6 py-2.5 rounded-xl text-sm hover:bg-gray-800 transition-colors">Contact Us</Link>
            </div>
          ) : (
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
              {filtered.map(product => {
                const img = product.image_url
                  ? (product.image_url.startsWith('http') ? product.image_url : `${BACKEND}/${product.image_url.replace(/^\//, '')}`)
                  : null
                const inStock = product.stock_quantity > 0
                return (
                  <div key={product.id} className="bg-white rounded-3xl overflow-hidden border border-gray-100 hover:border-gray-900 hover:shadow-2xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col">
                    {/* Image */}
                    <div className="relative h-48 bg-gray-100 overflow-hidden">
                      {img
                        ? <img src={img} alt={product.name} className="w-full h-full object-cover" />
                        : <div className="w-full h-full bg-gradient-to-br from-gray-900 to-amber-900 flex items-center justify-center text-white/10 text-5xl font-black select-none">📦</div>
                      }
                      {product.category && (
                        <span className="absolute top-3 left-3 bg-white/90 backdrop-blur-sm text-gray-700 text-[10px] font-bold px-2.5 py-1 rounded-full">
                          {product.category}
                        </span>
                      )}
                      <span className={`absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-full ${inStock ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-500'}`}>
                        {inStock ? `✓ In Stock (${product.stock_quantity})` : '✗ Out of Stock'}
                      </span>
                    </div>

                    {/* Content */}
                    <div className="p-5 flex flex-col flex-1">
                      <h3 className="font-bold text-gray-900 text-sm leading-snug mb-2">{product.name}</h3>
                      {product.description && (
                        <p className="text-gray-400 text-xs leading-relaxed mb-3 line-clamp-2 flex-1">
                          {product.description}
                        </p>
                      )}
                      <div className="mt-auto">
                        <div className="flex items-center justify-between mb-3">
                          <span className="font-black text-gray-900 text-base">RWF {product.price.toLocaleString()}</span>
                        </div>
                        {inStock ? (
                          <div className="space-y-2">
                            {/* Qty selector */}
                            <div className="flex items-center gap-2">
                              <div className="flex items-center border border-gray-200 rounded-xl overflow-hidden">
                                <button onClick={() => setQty(product.id, getQty(product.id) - 1, product.stock_quantity)}
                                  className="w-8 h-8 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors font-bold">−</button>
                                <span className="w-8 text-center text-sm font-bold text-gray-900">{getQty(product.id)}</span>
                                <button onClick={() => setQty(product.id, getQty(product.id) + 1, product.stock_quantity)}
                                  className="w-8 h-8 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors font-bold">+</button>
                              </div>
                              <button
                                onClick={() => handleAdd(product)}
                                className={`flex-1 text-xs font-bold py-2 rounded-xl transition-all ${added[product.id] ? 'bg-emerald-500 text-white' : 'bg-gray-900 hover:bg-gray-800 text-white'}`}>
                                {added[product.id] ? '✓ Added!' : '🛒 Add to Cart'}
                              </button>
                            </div>
                          </div>
                        ) : (
                          <button disabled className="w-full bg-gray-100 text-gray-300 text-xs font-bold py-2.5 rounded-xl cursor-not-allowed">
                            Out of Stock
                          </button>
                        )}
                      </div>
                    </div>
                  </div>
                )
              })}
            </div>
          )}
        </div>
      </section>

      {/* Floating Cart */}
      {count > 0 && (
        <div className="fixed bottom-6 right-6 z-50">
          {cartOpen && (
            <div className="absolute bottom-16 right-0 w-80 bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden mb-2">
              <div className="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h4 className="font-black text-gray-900 text-sm">Shopping Cart</h4>
                <button onClick={() => setCartOpen(false)} className="text-gray-400 hover:text-gray-600 text-lg leading-none">×</button>
              </div>
              <div className="max-h-64 overflow-y-auto divide-y divide-gray-50">
                {cart.map(item => (
                  <div key={item.product.id} className="flex items-center gap-3 px-5 py-3">
                    <div className="w-10 h-10 rounded-lg bg-gray-100 overflow-hidden shrink-0">
                      {item.product.image_url
                        ? <img src={item.product.image_url.startsWith('http') ? item.product.image_url : `${BACKEND}/${item.product.image_url.replace(/^\//, '')}`} alt={item.product.name} className="w-full h-full object-cover" />
                        : <div className="w-full h-full flex items-center justify-center text-gray-300 text-lg">📦</div>
                      }
                    </div>
                    <div className="flex-1 min-w-0">
                      <p className="text-xs font-bold text-gray-900 truncate">{item.product.name}</p>
                      <p className="text-[10px] text-gray-400">RWF {item.product.price.toLocaleString()} × {item.qty}</p>
                    </div>
                    <button onClick={() => remove(item.product.id)} className="text-gray-300 hover:text-red-400 transition-colors text-sm">×</button>
                  </div>
                ))}
              </div>
              <div className="px-5 py-4 border-t border-gray-100">
                <div className="flex items-center justify-between mb-3">
                  <span className="text-xs font-bold text-gray-500 uppercase tracking-wider">Total</span>
                  <span className="font-black text-gray-900">RWF {total.toLocaleString()}</span>
                </div>
                <Link to="/contact" className="block w-full text-center bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold py-2.5 rounded-xl transition-colors">
                  Proceed to Checkout
                </Link>
              </div>
            </div>
          )}
          <button onClick={() => setCartOpen(o => !o)}
            className="w-14 h-14 bg-gray-900 hover:bg-gray-800 text-white rounded-2xl shadow-xl flex items-center justify-center transition-all relative">
            <span className="text-xl">🛒</span>
            <span className="absolute -top-1.5 -right-1.5 w-5 h-5 bg-primary-500 text-white text-[10px] font-black rounded-full flex items-center justify-center">
              {count}
            </span>
          </button>
        </div>
      )}
    </>
  )
}
