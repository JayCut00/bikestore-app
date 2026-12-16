import { onAppVersion } from '../api/http.js';

/** Nobody touched the screen for this long: the tablet is not in use. */
const IDLE_TIME_MS = 60000;
const ACTIVITY_EVENTS = ['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchmove'];

let lastActivity = Date.now();
let isReloading = false;
// Fields someone changed, with the value they had before; leaving a page removes its fields.
const changedFields = new Map();
let focusedField = null;

const valueOf = (field) => (field.type === 'checkbox' ? field.checked : field.value);

function hasUnsavedInput() {
    for (const [field, originalValue] of changedFields) {
        if (!field.isConnected || valueOf(field) === originalValue) {
            changedFields.delete(field);
        }
    }

    return changedFields.size > 0;
}

/** Reloading must never interrupt someone or throw away what they typed. */
function isSafeToReload() {
    return Date.now() - lastActivity >= IDLE_TIME_MS && !document.querySelector('[role="dialog"]') && !hasUnsavedInput();
}

/** During an update the page itself can fail; reloading then would leave the tablet on an error page. */
async function isPageReady(version) {
    try {
        const response = await fetch('/', { cache: 'no-store', credentials: 'same-origin' });

        return response.ok && (await response.text()).includes(`content="${version}"`);
    } catch {
        return false;
    }
}

async function reloadWhenOutdated(pageVersion, liveVersion) {
    if (liveVersion === pageVersion || isReloading || !isSafeToReload()) {
        return;
    }
    isReloading = true;
    if ((await isPageReady(liveVersion)) && isSafeToReload()) {
        window.location.reload();
    } else {
        isReloading = false;
    }
}

/**
 * Reloads the page after an update, once the tablet is not being used. The board asks the API for
 * news every few seconds, so each answer is a new chance. Off without a build (Vite dev server).
 */
export function startVersionCheck() {
    const pageVersion = document.querySelector('meta[name="app-version"]')?.content;
    if (!pageVersion) {
        return;
    }

    ACTIVITY_EVENTS.forEach((event) =>
        document.addEventListener(event, () => (lastActivity = Date.now()), { capture: true, passive: true }),
    );
    document.addEventListener('focusin', ({ target }) => (focusedField = { target, value: valueOf(target) }));
    document.addEventListener('input', ({ target }) => {
        lastActivity = Date.now();
        if (!changedFields.has(target)) {
            changedFields.set(target, focusedField?.target === target ? focusedField.value : undefined);
        }
    });

    onAppVersion((liveVersion) => reloadWhenOutdated(pageVersion, liveVersion));
}
