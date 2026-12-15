import { computed, inject, onBeforeUnmount, onMounted, provide, ref } from 'vue';
import { useAction } from './useAction.js';
import { fetchProposalsToReview } from '../api/approvalApi.js';
import { isConnectionError } from '../api/http.js';
import { fetchCustomStatuses, fetchMechanics, fetchTickets } from '../api/ticketApi.js';
import { pad } from '../utils/ticketUtils.js';

const BOARD = Symbol('board');

// Re-check deadlines and reload the board, so all devices show the same.
const REFRESH_INTERVAL_MS = 10000;
const RETRY_DELAY_MS = 2000;
const FAILURES_UNTIL_OFFLINE = 2;

/**
 * What every screen of the dashboard shares: who is logged in, whether the server answers, and the
 * lists that refresh by themselves. WerkstattBoard calls provideBoard(); everything inside it useBoard().
 */
export const useBoard = () => inject(BOARD);

/** @param {object} user The logged-in user: { id, name, role, can: { create_tickets, … } } */
export function provideBoard(user) {
    // The shared tablet account: people pick their name, because the login does not say who they are.
    const isSharedAccount = user.role === 'workshop';
    const tickets = ref([]);
    // Staff who can be assigned to tickets and named on status changes.
    const mechanics = ref([]);
    // Sub-statuses inside the columns, inactive ones included (the settings screen needs them).
    const customStatuses = ref([]);
    // Extra work the owner still has to check; stays empty for everyone else.
    const proposalsToReview = ref([]);

    // Until the first answer; later refreshes happen silently.
    const isLoading = ref(true);
    // Its error is shown in the bar above the board.
    const loading = useAction('board.load');
    const now = ref(Date.now());
    // Online means the server answers; having Wi-Fi alone is not enough.
    const isOnline = ref(navigator.onLine);
    const lastSync = ref(null);
    const lastSyncLabel = computed(() =>
        lastSync.value ? `${pad(lastSync.value.getHours())}:${pad(lastSync.value.getMinutes())}` : '--:--',
    );

    // The ticket in the status dialog; null keeps it closed.
    const ticketForStatusChange = ref(null);
    // A new ticket suggests the mechanic of the previous one.
    const lastMechanicId = ref(null);

    let failedLoads = 0;
    let retryTimeout = null;
    let refreshInterval = null;
    // Newest load or local change; answers to older loads are ignored.
    let latestChange = 0;

    /** Does not use loading.run(): a lost connection is shown by the offline banner, not as an error. */
    async function loadTickets() {
        const thisLoad = ++latestChange;
        try {
            const loaded = await Promise.all([
                fetchTickets(),
                fetchMechanics(),
                fetchCustomStatuses(),
                user.can.review_extra_work ? fetchProposalsToReview() : [],
            ]);
            markOnline();
            if (thisLoad !== latestChange) {
                return;
            }
            [tickets.value, mechanics.value, customStatuses.value, proposalsToReview.value] = loaded;
            loading.clear();
            lastSync.value = new Date();
        } catch (error) {
            if (isConnectionError(error)) {
                countFailedLoad();
            } else {
                loading.showError(error);
            }
        } finally {
            isLoading.value = false;
        }
    }

    /** Puts the server's version of a ticket on the board (picked-up tickets leave the board). */
    function replaceTicket(updatedTicket) {
        latestChange++;
        const others = tickets.value.filter((ticket) => ticket.id !== updatedTicket.id);
        tickets.value = updatedTicket.status === 'abgeholt' ? others : [...others, updatedTicket];
        lastSync.value = new Date();
    }

    function askStatusChange(ticket) {
        if (isOnline.value && user.can.change_status) {
            ticketForStatusChange.value = ticket;
        }
    }

    function markOnline() {
        failedLoads = 0;
        clearTimeout(retryTimeout);
        isOnline.value = true;
    }

    function goOffline() {
        isOnline.value = false;
    }

    /** One failed load can be a hiccup: retry soon, and only then show the board as offline. */
    function countFailedLoad() {
        failedLoads++;
        if (failedLoads >= FAILURES_UNTIL_OFFLINE) {
            goOffline();
        } else {
            clearTimeout(retryTimeout);
            retryTimeout = setTimeout(loadTickets, RETRY_DELAY_MS);
        }
    }

    /** Skipped while the screen is off; coming back refreshes straight away. */
    function refresh() {
        if (document.hidden) {
            return;
        }
        now.value = Date.now();
        loadTickets();
    }

    onMounted(() => {
        window.addEventListener('online', refresh);
        window.addEventListener('offline', goOffline);
        document.addEventListener('visibilitychange', refresh);
        loadTickets();
        refreshInterval = setInterval(refresh, REFRESH_INTERVAL_MS);
    });

    onBeforeUnmount(() => {
        window.removeEventListener('online', refresh);
        window.removeEventListener('offline', goOffline);
        document.removeEventListener('visibilitychange', refresh);
        clearTimeout(retryTimeout);
        clearInterval(refreshInterval);
    });

    const board = {
        user,
        isSharedAccount,
        tickets,
        mechanics,
        customStatuses,
        proposalsToReview,
        isLoading,
        loading,
        now,
        isOnline,
        lastSyncLabel,
        ticketForStatusChange,
        lastMechanicId,
        loadTickets,
        replaceTicket,
        askStatusChange,
    };
    provide(BOARD, board);

    return board;
}
