// The `kirby-stats` snippet passes the endpoint URL, so the script also works
// when Kirby runs in a subfolder. Without it, the script uses `/kirby-stats`.
const script = document.currentScript as HTMLScriptElement | null
const endpoint = new URL(
  script?.dataset.endpoint ?? '/kirby-stats',
  location.href,
).href.replace(/\/$/, '')

// Page paths are relative to the site URL, which is the endpoint's parent.
const basePath = new URL(endpoint).pathname.replace(/\/kirby-stats$/, '')

const currentPath = () => {
  const path = location.pathname
  const isInBase =
    basePath !== '' && (path === basePath || path.startsWith(`${basePath}/`))
  return (isInBase ? path.slice(basePath.length) : path).replace(/^\//, '')
}

const events = ['click', 'scroll', 'keydown', 'mousemove', 'touchstart']
const eventOptions: AddEventListenerOptions = { once: true, passive: true }

const removeEventListeners = () =>
  events.forEach((e) => document.removeEventListener(e, track, eventOptions))

// Where the visit came from: a campaign tag, the referring host or an empty
// string for a direct visit. Coming from the site itself has no source. Only
// the host of a referrer is sent, never its path or query.
const entrySource = (): string | undefined => {
  const params = new URLSearchParams(location.search)
  const tag = params.get('utm_source') ?? params.get('ref')
  if (tag) return tag
  if (!document.referrer) return ''
  try {
    const referrer = new URL(document.referrer)
    return referrer.host === location.host ? undefined : referrer.hostname
  } catch {
    return ''
  }
}

// Each page view calls both endpoints. A history change that keeps the path,
// like a new query or hash, isn't a new page view. The source travels in a
// header, because the browser caches each endpoint URL to recognize visits.
const track = () => {
  removeEventListeners()
  const path = currentPath()
  if (path === trackedPath) return
  trackedPath = path
  const headers: Record<string, string> =
    source === undefined
      ? {}
      : { 'Kirby-Stats-Source': encodeURIComponent(source) }
  // Later page views come from the site itself.
  source = undefined
  fetch(`${endpoint}/page/${path}`, { keepalive: true, headers })
  fetch(`${endpoint}/site`, { keepalive: true })
}

// Wait for the first interaction, which most bots never send, and don't count
// reloads.
const isReload = window.performance
  .getEntriesByType('navigation')
  .some((entry) => (entry as PerformanceNavigationTiming).type === 'reload')

// After a reload, the current page counts as tracked already, and its source
// with it.
let trackedPath: string | null = isReload ? currentPath() : null
let source = isReload ? undefined : entrySource()

if (!isReload) {
  events.forEach((e) => document.addEventListener(e, track, eventOptions))
}

// Count client-side navigation, forward and back.
type PushState = typeof window.history.pushState
window.history.pushState = new Proxy(window.history.pushState, {
  apply(
    target: PushState,
    thisArg: History,
    args: Parameters<PushState>,
  ): ReturnType<PushState> {
    const result = target.apply(thisArg, args)
    track()
    return result
  },
})
window.addEventListener('popstate', track)
