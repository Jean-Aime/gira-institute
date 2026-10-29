import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { analyticsConfigured, readConsent, setConsent, type ConsentValue } from '@/utils/analytics'

/**
 * Opt-in banner for the only third-party script the app loads (PostHog).
 *
 * It only appears when a project key is configured and the visitor has not
 * answered yet, and it records the answer under the same `gira_cookie_consent`
 * key the legacy PHP banner uses, so one decision covers the whole site.
 */
export default function CookieConsent() {
  const [visible, setVisible] = useState(false)

  useEffect(() => {
    setVisible(analyticsConfigured() && readConsent() === null)
  }, [])

  if (!visible) return null

  const decide = (value: ConsentValue) => {
    setConsent(value)
    setVisible(false)
  }

  return (
    <div
      role="dialog"
      aria-label="Analytics consent"
      className="fixed inset-x-0 bottom-0 z-[60] px-4 pb-4 sm:px-6 sm:pb-6"
    >
      <div className="mx-auto max-w-3xl bg-gray-950 border border-white/10 rounded-2xl shadow-2xl shadow-black/50 px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center gap-4">
        <p className="flex-1 text-white/50 text-xs leading-relaxed">
          We would like to use PostHog analytics to understand which courses and lessons people
          actually use, so we can improve them. Nothing is collected unless you accept — declining
          leaves the site fully usable.{' '}
          <Link to="/cookies" className="text-white/70 underline hover:text-white transition-colors">
            Cookie policy
          </Link>
        </p>
        <div className="flex items-center gap-2 shrink-0">
          <button
            onClick={() => decide('declined')}
            className="px-4 py-2 rounded-xl text-xs font-bold text-white/50 hover:text-white hover:bg-white/8 transition-all"
          >
            Decline
          </button>
          <button
            onClick={() => decide('accepted')}
            className="px-4 py-2 rounded-xl text-xs font-bold bg-primary-500 hover:bg-primary-400 text-white transition-colors"
          >
            Accept analytics
          </button>
        </div>
      </div>
    </div>
  )
}
