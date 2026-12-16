/** Error thrown when a request fails; status 0 means no answer. `errors` holds Laravel validation errors (422). */
export class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

/** Reads give up after this long, so a hanging connection is noticed as "offline". */
const READ_TIMEOUT_MS = 8000;

/** True when the server could not be reached or is down, as opposed to it rejecting the request. */
export function isConnectionError(error) {
    return error instanceof ApiError && (error.status === 0 || error.status >= 500);
}

let handleSessionExpired = () => {};

/** Called when the server says we're no longer logged in (401), or keeps refusing the CSRF token (419). */
export function onSessionExpired(callback) {
    handleSessionExpired = callback;
}

let handleAppVersion = () => {};

/** Called with the frontend version that is live on the server, after every API answer that has one. */
export function onAppVersion(callback) {
    handleAppVersion = callback;
}

function xsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : null;
}

async function send(path, options = {}) {
    try {
        return await fetch(path, { credentials: 'same-origin', ...options });
    } catch {
        throw new ApiError('No answer from the server', 0);
    }
}

/** Sets the XSRF-TOKEN cookie Laravel needs before logging in (Sanctum SPA auth). */
export async function ensureCsrfCookie() {
    await send('/sanctum/csrf-cookie');
}

function sendJson(method, path, body) {
    const headers = { Accept: 'application/json', 'Content-Type': 'application/json' };
    const token = xsrfToken();
    if (token) {
        headers['X-XSRF-TOKEN'] = token;
    }

    return send(path, {
        method,
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
        signal: method === 'GET' ? AbortSignal.timeout(READ_TIMEOUT_MS) : undefined,
    });
}

/** Sends a JSON request with the session cookie and CSRF token; returns the response's `data`. */
export async function request(method, path, body = undefined) {
    let response = await sendJson(method, path, body);
    if (response.status === 419) {
        // Refused before anything was done, so it is safe to repeat. "Angemeldet bleiben" may still be valid.
        await ensureCsrfCookie();
        response = await sendJson(method, path, body);
    }
    const payload = await response.json().catch(() => ({}));

    const appVersion = response.headers.get('X-App-Version');
    if (appVersion) {
        handleAppVersion(appVersion);
    }

    if (response.status === 401 || response.status === 419) {
        handleSessionExpired();
    }
    if (!response.ok) {
        const firstError = Object.values(payload.errors ?? {})[0]?.[0];
        throw new ApiError(firstError || payload.message || `Fehler ${response.status}`, response.status, payload.errors);
    }

    return payload.data;
}
