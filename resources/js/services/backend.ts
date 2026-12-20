const configured = import.meta.env.VITE_BACKEND_URL;

/**
 * Base URL of the Laravel API, or null when no backend is configured.
 * "/" means same-origin: on Netlify, /api/* is proxied to the API (see netlify.toml),
 * so requests stay first-party.
 */
export const backendUrl: string | null =
  typeof configured === "string" && configured !== "" ? configured.replace(/\/$/, "") : null;
