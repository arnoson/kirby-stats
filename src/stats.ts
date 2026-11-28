const currentPath = () => location.pathname.replace(/^\//, '')

const events = ['click', 'scroll', 'keydown', 'mousemove', 'touchstart']
const eventOptions: AddEventListenerOptions = { once: true, passive: true }

const removeEventListeners = () =>
  events.forEach((e) => document.removeEventListener(e, track, eventOptions))

// Each page view calls both endpoints. A history change that keeps the path,
// like a new query or hash, isn't a new page view.
const track = () => {
  removeEventListeners()
  const path = currentPath()
  if (path === trackedPath) return
  trackedPath = path
  fetch(`/kirby-stats/page/${path}`, { keepalive: true })
  fetch(`/kirby-stats/site`, { keepalive: true })
}

// Wait for the first interaction, which most bots never send, and don't count
// reloads.
const isReload = window.performance
  .getEntriesByType('navigation')
  .some((entry) => (entry as PerformanceNavigationTiming).type === 'reload')

// After a reload, the current page counts as tracked already.
let trackedPath: string | null = isReload ? currentPath() : null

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
