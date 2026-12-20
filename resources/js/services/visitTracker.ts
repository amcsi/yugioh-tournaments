import { backendUrl } from "./backend";

/**
 * Records an anonymous page view. A plain string body keeps this a CORS
 * "simple request", so no preflight is needed.
 */
export function trackVisit(): void {
  if (backendUrl === null || typeof navigator.sendBeacon !== "function") {
    return;
  }

  try {
    navigator.sendBeacon(
      `${backendUrl}/api/visits`,
      JSON.stringify({
        path: window.location.pathname,
        referrer: document.referrer,
        screenWidth: window.screen.width,
      }),
    );
  } catch {
    // Analytics must never break the page.
  }
}
