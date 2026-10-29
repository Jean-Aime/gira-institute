const COOKIE_TYPES = [
  {
    term: 'Session cookie (PHPSESSID)',
    def: 'Keeps you signed in while you browse. Set when you log in or register, marked HttpOnly so scripts on the page cannot read it, and SameSite=Lax so it is not sent with cross-site form posts. Deleted when you sign out or close your browser.',
  },
  {
    term: 'gira_cart (local storage)',
    def: 'Not a cookie, but a browser storage entry: it holds the items you added to your cart so the cart survives a page reload. It never leaves your device — totals are recalculated on our server at checkout — and it is cleared when your order is placed.',
  },
  {
    term: 'PostHog analytics (only if you accept)',
    def: 'When you press “Accept analytics” on the consent banner we load PostHog, which sets a cookie and local storage entries with a random visitor id. It records the pages you open, the courses you view, enrolments you submit and lessons you complete, so we can see which material is used and improve it. If you decline, or never answer, PostHog is not loaded at all and no analytics data leaves your browser.',
  },
]

const OTHER_TECH = [
  {
    term: 'Offline app cache (service worker)',
    def: 'Our interface stores its own files in your browser cache so the site opens quickly and still renders if the connection drops. It contains no personal data and can be removed by clearing your browser data.',
  },
  {
    term: 'Embedded video players',
    def: 'Course and lesson videos may be played from YouTube or Vimeo inside our pages. Those players are served by their providers and can set their own cookies once a video is played; their policies apply from that point.',
  },
  {
    term: 'Links to social networks',
    def: 'Our footer links to LinkedIn, X, Facebook, YouTube, Instagram and TikTok. We only navigate you there — nothing is loaded from those sites until you click, so they set no cookies on their visit to you here.',
  },
]

export default function CookiesPage() {
  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_80%_60%_at_50%_-10%,_var(--tw-gradient-stops))] from-indigo-900/50 via-primary-950/30 to-transparent" />
        <div className="absolute bottom-0 inset-x-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
        <div className="relative z-10 max-w-3xl mx-auto px-6 text-center">
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30 mb-5">Legal</p>
          <h1 className="text-[clamp(2.5rem,6vw,4.5rem)] font-black text-white leading-[1.05] tracking-tight mb-5">
            Cookies Policy
          </h1>
          <p className="text-white/40 text-base mb-4">Global Institute of Research &amp; Advisory (GIRA)</p>
          <div className="flex flex-wrap items-center justify-center gap-4 text-white/30 text-xs mb-5">
            <span>📍 Near Mount Kigali University, Kicukiro, Kigali, Rwanda</span>
            <span>📞 +250 788 663 754</span>
            <span>🌐 gira-institute.com</span>
          </div>
          <div className="inline-block bg-white/8 border border-white/10 rounded-full px-4 py-1.5 text-white/40 text-xs">
            Effective Date: 03 August 2025
          </div>
        </div>
      </section>

      {/* Content */}
      <section className="bg-[#f5f4f0] py-14">
        <div className="max-w-3xl mx-auto px-6">
          <div className="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
            <div className="divide-y divide-gray-50">

              <div className="p-8">
                <h2 className="font-black text-gray-900 text-base mb-4 text-primary-600">1. What we mean by cookies</h2>
                <p className="text-gray-500 text-sm leading-relaxed">
                  Cookies are small text files a website asks your browser to keep. They are how a site remembers
                  you between pages. This page lists everything GIRA stores in your browser, what it is for, and
                  how long it lives. We keep the list deliberately short.
                </p>
              </div>

              <div className="p-8">
                <h2 className="font-black text-gray-900 text-base mb-4 text-primary-600">2. Cookies and storage we set</h2>
                <ul className="space-y-4">
                  {COOKIE_TYPES.map(item => (
                    <li key={item.term} className="flex items-start gap-2 text-sm text-gray-500">
                      <span className="text-primary-400 mt-0.5 shrink-0">•</span>
                      <span><span className="font-bold text-gray-700">{item.term}:</span> {item.def}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="p-8">
                <h2 className="font-black text-gray-900 text-base mb-4 text-primary-600">3. Other browser technologies in use</h2>
                <ul className="space-y-4">
                  {OTHER_TECH.map(item => (
                    <li key={item.term} className="flex items-start gap-2 text-sm text-gray-500">
                      <span className="text-primary-400 mt-0.5 shrink-0">•</span>
                      <span><span className="font-bold text-gray-700">{item.term}:</span> {item.def}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="p-8">
                <h2 className="font-black text-gray-900 text-base mb-4 text-primary-600">4. What we do not do</h2>
                <ul className="space-y-2">
                  {[
                    'No advertising or retargeting cookies — we do not buy, sell, or profile you for ads.',
                    'No third-party analytics beyond PostHog, and only after you accept it in the consent banner.',
                    'No analytics, sales or profile data is collected before you answer the banner — declining leaves every feature of the site working.',
                    'No selling or sharing of anything stored in your browser with anyone outside GIRA and its analytics processor.',
                  ].map(t => (
                    <li key={t} className="flex items-start gap-2 text-sm text-gray-500">
                      <span className="text-primary-400 mt-0.5 shrink-0">•</span>
                      <span>{t}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="p-8">
                <h2 className="font-black text-gray-900 text-base mb-4 text-primary-600">5. Your choices</h2>
                <p className="text-gray-500 text-sm leading-relaxed">
                  You can block or delete cookies and local storage from your browser settings at any time.
                  Removing the session cookie signs you out; removing <span className="font-mono text-gray-700">gira_cart</span>{' '}
                  empties your cart. You can browse, read, and view courses without either of them. Blocking all
                  storage entirely will keep you signed out whenever you move between pages. To change your
                  analytics choice, clear the <span className="font-mono text-gray-700">gira_cookie_consent</span>{' '}
                  entry — the banner then asks again on your next visit.
                </p>
              </div>

              {/* Contact */}
              <div className="p-8 bg-[#f5f4f0]">
                <h3 className="font-black text-gray-900 text-sm mb-3">Questions about this policy</h3>
                <p className="text-gray-500 text-sm mb-2">Ask us anything about how your browser data is handled:</p>
                <div className="space-y-1 text-sm text-gray-600">
                  <p><span className="font-bold text-gray-700">Email:</span> <a href="mailto:info@gira-institute.com" className="text-primary-600 hover:underline">info@gira-institute.com</a></p>
                  <p><span className="font-bold text-gray-700">Phone:</span> <a href="tel:+250788663754" className="text-primary-600 hover:underline">+250 788 663 754</a></p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  )
}
