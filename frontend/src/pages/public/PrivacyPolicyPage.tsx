const SECTIONS = [
  {
    title: '1. Purpose',
    content: `Global Institute of Research & Advisory (GIRA) respects the privacy and confidentiality of our clients, partners, research participants, and website visitors. This Privacy Policy explains how we collect, use, store, and safeguard your personal information in compliance with Rwanda's Data Protection Law No. 058/2021 of 13/10/2021 and international best practices.`,
  },
  {
    title: '2. Definitions',
    items: [
      { term: 'Personal Data', def: 'Any information that identifies you directly or indirectly (e.g., name, email, phone number, ID number).' },
      { term: 'Processing',    def: 'Any action performed on personal data (collection, storage, analysis, deletion).' },
      { term: 'Data Subject',  def: 'An individual whose personal data is processed.' },
      { term: 'Cookies',       def: 'Small text files placed on your device to enhance browsing experience.' },
    ],
  },
  {
    title: '3. Data We Collect',
    items: [
      { def: 'Contact Information (name, email, phone number, address)' },
      { def: 'Professional Information (organization, role, project details)' },
      { def: 'Research Data (survey responses, interview recordings, observational notes)' },
      { def: 'Website Usage Data (IP address, browser type, pages visited, cookies)' },
    ],
  },
  {
    title: '4. How We Use Your Data',
    items: [
      { def: 'To deliver research, advisory, and training services' },
      { def: 'To respond to inquiries and provide support' },
      { def: 'To process payments and issue invoices' },
      { def: 'To improve website performance and user experience' },
      { def: 'To comply with legal and contractual obligations' },
    ],
  },
  {
    title: '5. Data Security',
    content: 'We employ robust security measures, including encrypted storage, restricted access, and secure password protocols, to protect your data.',
  },
  {
    title: '6. Your Rights',
    intro: 'You have the right to:',
    items: [
      { def: 'Access your personal data' },
      { def: 'Request correction of inaccurate data' },
      { def: 'Request deletion of your data' },
      { def: 'Withdraw consent for processing' },
      { def: 'Request data portability' },
    ],
  },
  {
    title: '7. Cookies Policy',
    intro: 'We use cookies to improve user experience. Types include:',
    items: [
      { term: 'Essential',   def: 'Required for website functionality' },
      { term: 'Analytical',  def: 'Track site usage for improvements' },
      { term: 'Functional',  def: 'Remember user preferences' },
    ],
  },
]

export default function PrivacyPolicyPage() {
  return (
    <>
      {/* Hero */}
      <section className="relative bg-gray-950 overflow-hidden pt-32 pb-24">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_80%_60%_at_50%_-10%,_var(--tw-gradient-stops))] from-indigo-900/50 via-primary-950/30 to-transparent" />
        <div className="absolute bottom-0 inset-x-0 h-24 bg-gradient-to-t from-[#f5f4f0] to-transparent" />
        <div className="relative z-10 max-w-3xl mx-auto px-6 text-center">
          <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30 mb-5">Legal</p>
          <h1 className="text-[clamp(2.5rem,6vw,4.5rem)] font-black text-white leading-[1.05] tracking-tight mb-5">
            Privacy Policy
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
                <h3 className="font-black text-gray-900 text-sm mb-3">Contact Us</h3>
                <p className="text-gray-500 text-sm mb-2">For privacy-related inquiries, please contact:</p>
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
