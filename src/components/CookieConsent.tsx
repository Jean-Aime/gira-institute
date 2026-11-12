import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ShieldCheck } from 'lucide-react';
import { api } from '../lib/api';

type ConsentChoice = 'accepted' | 'declined';

const STORAGE_KEY = 'gira-cookie-consent';
const COOKIE_NAME = 'gira_cookie_consent';
const COOKIE_MAX_AGE = 60 * 60 * 24 * 365;
const OPEN_EVENT = 'gira:cookie-consent-open';

interface StoredConsent {
  choice: ConsentChoice;
  savedAt: string;
}

function isChoice(value: unknown): value is ConsentChoice {
  return value === 'accepted' || value === 'declined';
}

function readCookieChoice(): ConsentChoice | null {
  if (typeof document === 'undefined') return null;
  const match = document.cookie.match(new RegExp(`(?:^|; )${COOKIE_NAME}=([^;]*)`));
  const value = match ? decodeURIComponent(match[1]) : null;
  return isChoice(value) ? value : null;
}

export function getCookieConsent(): ConsentChoice | null {
  if (typeof window === 'undefined') return null;
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const parsed = JSON.parse(raw) as Partial<StoredConsent> | null;
      if (isChoice(parsed?.choice)) return parsed.choice;
    }
  } catch {
    // localStorage can be unavailable in privacy modes; fall back to the cookie.
  }
  return readCookieChoice();
}

export function hasAnalyticsConsent(): boolean {
  return getCookieConsent() === 'accepted';
}

function persistConsent(choice: ConsentChoice) {
  const savedAt = new Date().toISOString();
  try {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify({ choice, savedAt } satisfies StoredConsent));
  } catch {
    // The cookie below still preserves the choice when storage is blocked.
  }
  const secure = window.location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `${COOKIE_NAME}=${choice}; Max-Age=${COOKIE_MAX_AGE}; Path=/; SameSite=Lax${secure}`;
}

export function openCookieConsent() {
  window.dispatchEvent(new Event(OPEN_EVENT));
}

/**
 * A small, non-blocking consent notice. It deliberately avoids a page overlay
 * and focus trap so visitors can keep using the site while deciding.
 */
export function CookieConsent() {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    if (!getCookieConsent()) setVisible(true);
    const open = () => setVisible(true);
    window.addEventListener(OPEN_EVENT, open);
    return () => window.removeEventListener(OPEN_EVENT, open);
  }, []);

  const choose = (choice: ConsentChoice) => {
    persistConsent(choice);
    setVisible(false);
    if (choice === 'accepted') {
      api.post('/analytics/pageview', { path: window.location.pathname + window.location.search }).catch(() => undefined);
    }
  };

  if (!visible) return null;

  return (
    <aside
      role="region"
      aria-label="Cookie preferences"
      className="cookie-rise fixed bottom-4 left-4 right-4 z-[80] max-w-sm border border-ink/15 bg-paper-light p-4 text-ink shadow-[0_18px_50px_-18px_rgba(10,24,38,0.45)] sm:right-auto sm:w-[22rem]"
    >
      <div className="flex items-start gap-2.5">
        <span className="flex h-8 w-8 shrink-0 items-center justify-center border border-ink/10 bg-paper text-brass-600" aria-hidden="true">
          <ShieldCheck className="h-4 w-4" strokeWidth={1.5} />
        </span>
        <div className="min-w-0">
          <p className="font-mono text-[9px] font-semibold uppercase tracking-[0.16em] text-brass-600">Cookies</p>
          <p className="mt-1 text-xs leading-relaxed text-ink/65">
            Essential cookies keep the site working. Optional analytics help us improve it.
          </p>
        </div>
      </div>

      <div className="mt-3 flex gap-2">
        <button
          type="button"
          onClick={() => choose('accepted')}
          className="flex-1 bg-ink px-3 py-2 text-xs font-semibold text-paper transition hover:bg-brass-400 hover:text-ink"
        >
          Accept
        </button>
        <button
          type="button"
          onClick={() => choose('declined')}
          className="flex-1 border border-ink/20 px-3 py-2 text-xs font-semibold text-ink transition hover:border-ink/60 hover:bg-paper"
        >
          Decline
        </button>
      </div>

      <div className="mt-2.5 flex items-center justify-between gap-2">
        <Link
          to="/cookies"
          target="_blank"
          rel="noopener noreferrer"
          className="text-[10px] font-medium text-brass-700 underline underline-offset-4 transition hover:text-ink"
        >
          Cookie policy
        </Link>
        <button
          type="button"
          onClick={() => setVisible(false)}
          className="text-[10px] font-medium text-ink/45 transition hover:text-ink"
        >
          Later
        </button>
      </div>
    </aside>
  );
}
