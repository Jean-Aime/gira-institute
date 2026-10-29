/**
 * Product analytics (PostHog) for the React app.
 *
 * Everything analytics-related goes through this module so pages never talk to
 * the SDK directly:
 *
 * 1. Consent first. The SDK is only downloaded and initialised once the
 *    visitor accepts analytics; the decision is stored under
 *    `gira_cookie_consent`, the same key the legacy PHP banner
 *    (backend/assets/js/cookies.js) writes, so one answer covers the whole
 *    site. Until then nothing is loaded and no event is sent.
 * 2. Identity. `identifyUser` attaches the signed-in student/admin/manager to
 *    their events (AuthContext calls it when the session resolves); a logout
 *    or withdrawn consent clears the identity again, so anonymous and
 *    identified activity never bleed into each other.
 * 3. Events. `captureEvent` is a no-op when analytics is off, unconfigured or
 *    blocked, so a broken/blocked SDK can never affect the visitor.
 *
 * Configuration (build time, see .env.example):
 *   VITE_POSTHOG_KEY   project API key — analytics stays off while this empty
 *   VITE_POSTHOG_HOST  ingestion host (defaults to PostHog US cloud)
 */

import type { PostHog } from 'posthog-js'

/** Consent values shared with the legacy PHP cookie banner. */
export type ConsentValue = 'accepted' | 'declined'

const CONSENT_KEY = 'gira_cookie_consent'

const API_KEY = (import.meta.env.VITE_POSTHOG_KEY ?? '').trim()
const API_HOST = (import.meta.env.VITE_POSTHOG_HOST ?? '').trim() || 'https://us.i.posthog.com'

export type AnalyticsUser = {
  id: number
  email: string
  role: string
}

type EventProperties = Record<string, string | number | boolean | null | undefined>

/** Loaded PostHog instance; null until the visitor accepts analytics. */
let posthog: PostHog | null = null
let loading = false
let identifiedId: string | null = null
/** The user seen before consent, identified as soon as analytics starts. */
let pendingUser: AnalyticsUser | null = null

/** True when a PostHog project key was provided at build time. */
export function analyticsConfigured(): boolean {
  return API_KEY !== ''
}

/** The stored decision, or null when the visitor has not answered yet. */
export function readConsent(): ConsentValue | null {
  try {
    const stored = localStorage.getItem(CONSENT_KEY)
    return stored === 'accepted' || stored === 'declined' ? stored : null
  } catch {
    return null
  }
}

function enabled(): boolean {
  return posthog !== null && readConsent() === 'accepted'
}

/**
 * Load and start the SDK if the visitor has already accepted analytics.
 * The import is dynamic so visitors who never opt in do not download it.
 */
export function initAnalytics(): void {
  if (posthog || loading || !API_KEY || readConsent() !== 'accepted') return

  loading = true
  import('posthog-js')
    .then(({ default: sdk }) => {
      sdk.init(API_KEY, {
        api_host: API_HOST,
        // The SPA reports its own navigation, see PageTracker in App.tsx.
        capture_pageview: false,
        capture_pageleave: true,
        // Only the events we name ourselves; no automatic field/click capture.
        autocapture: false,
        // No person profile for visitors who never sign in.
        person_profiles: 'identified_only',
        disable_session_recording: true,
      })
      // A previous "decline" is persisted by the SDK; honour the new answer.
      sdk.opt_in_capturing()
      posthog = sdk
      if (pendingUser) identifyUser(pendingUser)
    })
    .catch(() => {
      // Chunk blocked or offline: analytics stays off, the app is unaffected.
    })
    .finally(() => {
      loading = false
    })
}

/** Store the visitor's decision and start or stop collection accordingly. */
export function setConsent(value: ConsentValue): void {
  try {
    localStorage.setItem(CONSENT_KEY, value)
  } catch {
    // Storage blocked: the session-level decision still applies below.
  }

  if (value === 'accepted') {
    if (posthog) posthog.opt_in_capturing()
    initAnalytics()
  } else if (posthog) {
    posthog.opt_out_capturing()
    posthog.reset()
    identifiedId = null
  }
}

/**
 * One navigation, one `$pageview`. Call it from a router effect; the path is
 * recorded relative to the app so dashboards can group screens.
 */
export function capturePageView(path: string): void {
  captureEvent('$pageview', { $pathname: path })
}

/** Record a product event, e.g. a lesson completed or an enrolment sent. */
export function captureEvent(event: string, properties: EventProperties = {}): void {
  if (!enabled() || !posthog) return
  try {
    posthog.capture(event, properties)
  } catch {
    // Analytics must never break a page.
  }
}

/** Attach the signed-in account so funnels and retention count real people. */
export function identifyUser(user: AnalyticsUser): void {
  pendingUser = user
  if (!enabled() || !posthog) return

  const distinctId = `user_${user.id}`
  if (identifiedId === distinctId) return

  try {
    posthog.identify(distinctId, { email: user.email, role: user.role })
    identifiedId = distinctId
  } catch {
    // Keep the pending user; the next call retries.
  }
}

/** Forget the current person (logout, session expired, consent withdrawn). */
export function resetAnalytics(): void {
  pendingUser = null
  identifiedId = null
  if (!posthog) return
  try {
    posthog.reset()
  } catch {
    // Nothing to reset.
  }
}
