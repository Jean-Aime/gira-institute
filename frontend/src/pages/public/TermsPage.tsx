const SECTIONS = [
  {
    title: '1. Agreement to these terms',
    content: `These Terms of Service govern your use of the Global Institute of Research & Advisory (GIRA) website and everything you access through it: online courses, training and advisory services, publications, and products sold from our store. By creating an account, enrolling, or placing an order you accept these terms. If you do not accept them, do not use the site.`,
  },
  {
    title: '2. Accounts',
    intro: 'You are responsible for your account:',
    items: [
      { def: 'Provide accurate registration details and keep them up to date' },
      { def: 'Keep your password confidential — it is the only way we verify that it is you' },
      { def: 'Tell us immediately at info@gira-institute.com if you believe your account has been used by someone else' },
      { def: 'One person may not share a single account or an enrolment with another person' },
    ],
  },
  {
    title: '3. Payments',
    intro: 'We accept Mobile Money (MTN MoMo, Airtel Money) and Bank Transfer. Card payment is not available.',
    items: [
      { term: 'How payment works', def: 'Every checkout page shows the transfer details, you pay from your own phone or banking app, then send the transaction ID or receipt to us on WhatsApp so our team can confirm it.' },
      { term: 'When you are charged', def: 'Prices are shown in Rwandan francs and the final total is always calculated on our server, not by your browser.' },
      { term: 'Confirmation', def: 'Access to a course, delivery of a product, or activation of a service begins after our team verifies your payment — normally within the window stated on the page.' },
      { term: 'Invoices', def: 'An invoice for every purchase is available under My Orders once the order exists.' },
    ],
  },
  {
    title: '4. Courses, products and services',
    items: [
      { term: 'Courses', def: 'Enrolment grants you personal, non-transferable access to the course you paid for, including its lessons and quizzes, plus a certificate of completion when you finish it.' },
      { term: 'Products', def: 'Stock is reserved when you place the order. We will contact you to arrange delivery to the shipping address you gave us.' },
      { term: 'Services', def: 'A service request is confirmed once our team reviews it and agrees the scope, price and deadline with you.' },
      { term: 'Availability', def: 'Course and product availability, and any deadline shown on a page, may change; we will tell you about a material change to an order you have already placed.' },
    ],
  },
  {
    title: '5. Refunds',
    content: `Course purchases carry the 30-day money-back guarantee advertised at checkout. To request a refund, write to info@gira-institute.com with your order number within 30 days of purchase. Product and service refunds are handled case by case once we have talked with you about what went wrong.`,
  },
  {
    title: '6. Acceptable use',
    intro: 'You agree not to:',
    items: [
      { def: 'Share your login, or access a course you have not paid for' },
      { def: 'Download, copy, record or redistribute course material, publications or certificates for resale' },
      { def: 'Post abusive, unlawful, or misleading content through chat, contact forms, or service requests' },
      { def: 'Attempt to disrupt, probe, or gain unauthorised access to the site or its data' },
      { def: 'Place orders you do not intend to pay for, or make false payment claims' },
    ],
  },
  {
    title: '7. Intellectual property',
    content: `All courses, publications, research outputs, branding and site content belong to GIRA or to the partner who licensed it to us. Certificates confirm your own completion only; they are personal and may be verified with us, but may not be sold or transferred.`,
  },
  {
    title: '8. Our responsibility',
    content: `We keep the site accurate and available, but content is provided for general guidance. Where a course or publication gives professional advice, it does not replace an engagement with our advisory team. To the extent the law allows, GIRA is not liable for indirect or consequential loss arising from your use of the site, and our liability for any single order is limited to the amount you paid for it.`,
  },
  {
    title: '9. Changes to these terms',
    content: `We may update these terms as the site and our services change. The effective date below tells you when the current version took effect; material changes to an order already placed will be raised with you directly.`,
  },
  {
    title: '10. Governing law',
    content: `These terms are governed by the laws of the Republic of Rwanda. Any dispute that we cannot resolve informally will go to the competent courts of Rwanda.`,
  },
]

export default function TermsPage() {
  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_80%_60%_at_50%_-10%,_var(--tw-gradient-stops))] from-indigo-900/50 via-primary-950/30 to-transparent" />
        <div className="absolute bottom-0 inset-x-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
        <div className="relative z-10 max-w-3xl mx-auto px-6 text-center">
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30 mb-5">Legal</p>
          <h1 className="text-[clamp(2.5rem,6vw,4.5rem)] font-black text-white leading-[1.05] tracking-tight mb-5">
            Terms of Service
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
              {SECTIONS.map(sec => (
                <div key={sec.title} className="p-8">
                  <h2 className="font-black text-gray-900 text-base mb-4 text-primary-600">{sec.title}</h2>
                  {'content' in sec && sec.content && (
                    <p className="text-gray-500 text-sm leading-relaxed">{sec.content}</p>
                  )}
                  {'intro' in sec && sec.intro && (
                    <p className="text-gray-500 text-sm mb-3">{sec.intro}</p>
                  )}
                  {'items' in sec && sec.items && (
                    <ul className="space-y-2">
                      {sec.items.map((item, i) => (
                        <li key={i} className="flex items-start gap-2 text-sm text-gray-500">
                          <span className="text-primary-400 mt-0.5 shrink-0">•</span>
                          <span>
                            {'term' in item && item.term
                              ? <><span className="font-bold text-gray-700">{item.term}:</span> {item.def}</>
                              : item.def
                            }
                          </span>
                        </li>
                      ))}
                    </ul>
                  )}
                </div>
              ))}

              {/* Contact */}
              <div className="p-8 bg-[#f5f4f0]">
                <h3 className="font-black text-gray-900 text-sm mb-3">Questions about these terms</h3>
                <p className="text-gray-500 text-sm mb-2">Contact us before you buy or enrol if anything here is unclear:</p>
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
