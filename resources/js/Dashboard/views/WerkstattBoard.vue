<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import '../styles/board.css';
import BoardColumn from '../components/board/BoardColumn.vue';
import BoardHeader from '../components/board/BoardHeader.vue';
import FilterBar from '../components/board/FilterBar.vue';
import NewTicketModal from '../components/modals/NewTicketModal.vue';
import OfflineBanner from '../components/feedback/OfflineBanner.vue';
import StatusChangeModal from '../components/modals/StatusChangeModal.vue';
import TicketView from '../components/board/TicketView.vue';
import ApprovalReview from '../components/settings/ApprovalReview.vue';
import CustomStatusSettings from '../components/settings/CustomStatusSettings.vue';
import PriceListSettings from '../components/settings/PriceListSettings.vue';
import UndoToast from '../components/feedback/UndoToast.vue';
import {
    changeTicketStatus,
    createTicket,
    fetchCustomStatuses,
    fetchMechanics,
    fetchTickets,
    restoreTicket,
} from '../api/ticketApi.js';
import { fetchProposalsToReview } from '../api/approvalApi.js';
import { isConnectionError } from '../api/http.js';
import { COLUMN_ORDER, STATUS_LABELS, byDue, pad, ticketPageHash } from '../utils/ticketUtils.js';

const props = defineProps({
    // Logged-in user: { id, name, role, can: { create_tickets, change_status } }
    user: { type: Object, required: true },
});

defineEmits(['logout']);

const tickets = ref([]);
// Staff who can be assigned to tickets and named on status changes.
const mechanics = ref([]);
// Sub-statuses inside the columns, inactive ones included (the settings screen needs them).
const customStatuses = ref([]);
// Extra work the owner still has to check; stays empty for everyone else.
const proposalsToReview = ref([]);
const isLoading = ref(true);
const loadError = ref('');

const currentFilter = ref('alle');
const isNewTicketOpen = ref(false);
const ticketForStatusChange = ref(null);
const isSaving = ref(false);
const saveError = ref('');

// Re-check deadlines and reload the board, so all devices show the same.
const REFRESH_INTERVAL_MS = 10000;
const RETRY_DELAY_MS = 2000;
const now = ref(Date.now());
let refreshInterval = null;

// Ticket page: opened via #/tickets/{number}, so the browser back button works.
const openTicketNumber = ref(null);
// Bumped after status changes so an open ticket page reloads.
const ticketRefreshKey = ref(0);
// Number of the ticket just created for a bike that is here; its page asks for the agreed work.
const askWorkForNumber = ref(null);

// Owner-only pages: extra work to check, sub-statuses and the price list.
const isReviewOpen = ref(false);
const isStatusSettingsOpen = ref(false);
const isPriceListOpen = ref(false);

function readTicketFromHash() {
    const match = window.location.hash.match(/^#\/tickets\/(.+)$/);
    openTicketNumber.value = match ? decodeURIComponent(match[1]) : null;
    isStatusSettingsOpen.value = window.location.hash === '#/einstellungen/unterstatus' && props.user.can.manage_statuses;
    isPriceListOpen.value = window.location.hash === '#/einstellungen/preisliste' && props.user.can.manage_price_list;
    isReviewOpen.value = window.location.hash === '#/pruefen' && props.user.can.review_extra_work;
}

/** Board shows its columns only when no ticket or settings page is open. */
const isBoardVisible = computed(() => !openTicketNumber.value && !isStatusSettingsOpen.value && !isPriceListOpen.value && !isReviewOpen.value);

function goToBoard() {
    askWorkForNumber.value = null;
    window.location.hash = '';
}

// Online means the server answers; having Wi-Fi alone is not enough.
const isOnline = ref(navigator.onLine);
const FAILURES_UNTIL_OFFLINE = 2;
let failedLoads = 0;
let retryTimeout = null;
// Newest load or local change; answers to older loads are ignored.
let latestChange = 0;
const lastSync = ref(null);
const lastSyncLabel = computed(() =>
    lastSync.value ? `${pad(lastSync.value.getHours())}:${pad(lastSync.value.getMinutes())}` : '--:--',
);

const visibleColumns = computed(() => (currentFilter.value === 'alle' ? COLUMN_ORDER : [currentFilter.value]));
const activeTicketCount = computed(() => tickets.value.filter((ticket) => ticket.status !== 'abgeholt').length);

function ticketsForStatus(status) {
    return tickets.value.filter((ticket) => ticket.status === status).sort(byDue);
}

function markSynced() {
    lastSync.value = new Date();
}

/** Puts the server's version of a ticket on the board (picked-up tickets leave the board). */
function replaceTicket(updatedTicket) {
    latestChange++;
    const others = tickets.value.filter((ticket) => ticket.id !== updatedTicket.id);
    tickets.value = updatedTicket.status === 'abgeholt' ? others : [...others, updatedTicket];
}

async function loadTickets() {
    const thisLoad = ++latestChange;
    try {
        const loaded = await Promise.all([
            fetchTickets(),
            fetchMechanics(),
            fetchCustomStatuses(),
            props.user.can.review_extra_work ? fetchProposalsToReview() : [],
        ]);
        markOnline();
        if (thisLoad !== latestChange) {
            return;
        }
        [tickets.value, mechanics.value, customStatuses.value, proposalsToReview.value] = loaded;
        loadError.value = '';
        markSynced();
    } catch (error) {
        if (isConnectionError(error)) {
            countFailedLoad();
        } else {
            loadError.value = `Tickets konnten nicht geladen werden: ${error.message}`;
        }
    } finally {
        isLoading.value = false;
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

function openNewTicket() {
    if (!isOnline.value || !props.user.can.create_tickets) {
        return;
    }
    saveError.value = '';
    isNewTicketOpen.value = true;
}

async function addTicket(newTicket, isBikeHere) {
    isSaving.value = true;
    saveError.value = '';
    try {
        const created = await createTicket(newTicket);
        replaceTicket(created);
        isNewTicketOpen.value = false;
        markSynced();
        if (isBikeHere) {
            askWorkForNumber.value = created.number;
            window.location.hash = ticketPageHash(created.number);
        }
    } catch (error) {
        saveError.value = error.message;
    } finally {
        isSaving.value = false;
    }
}

function askStatusChange(ticket) {
    if (isOnline.value && props.user.can.change_status) {
        saveError.value = '';
        ticketForStatusChange.value = ticket;
    }
}

// Undo bar after a status change.
const lastChange = ref(null);
let undoTimeout = null;

async function applyStatusChange(change) {
    const ticket = ticketForStatusChange.value;
    const previous = {
        status: ticket.status,
        custom_status_id: ticket.custom_status?.id ?? null,
        due_at: ticket.due_at,
        parts_days: ticket.parts_days,
        parts_eta: ticket.parts_eta,
        status_changed_by: ticket.status_changed_by?.id ?? null,
    };

    isSaving.value = true;
    saveError.value = '';
    try {
        replaceTicket(await changeTicketStatus(ticket.id, change));
        ticketForStatusChange.value = null;
        ticketRefreshKey.value++;
        markSynced();
        showUndoBar(ticket.id, previous, change.status);
    } catch (error) {
        saveError.value = error.message;
    } finally {
        isSaving.value = false;
    }
}

function showUndoBar(ticketId, previous, newStatus) {
    lastChange.value = { ticketId, previous, message: `Status geändert: ${STATUS_LABELS[newStatus]}` };
    clearTimeout(undoTimeout);
    undoTimeout = setTimeout(hideUndoBar, 10000);
}

function hideUndoBar() {
    clearTimeout(undoTimeout);
    lastChange.value = null;
}

async function undoStatusChange() {
    if (!lastChange.value || !isOnline.value) {
        return;
    }
    const { ticketId, previous } = lastChange.value;
    hideUndoBar();
    try {
        replaceTicket(await restoreTicket(ticketId, previous));
        ticketRefreshKey.value++;
        markSynced();
    } catch (error) {
        loadError.value = `Rückgängig fehlgeschlagen: ${error.message}`;
    }
}

onMounted(() => {
    window.addEventListener('online', refresh);
    window.addEventListener('offline', goOffline);
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('hashchange', readTicketFromHash);
    readTicketFromHash();
    loadTickets();
    refreshInterval = setInterval(refresh, REFRESH_INTERVAL_MS);
});

onBeforeUnmount(() => {
    window.removeEventListener('online', refresh);
    window.removeEventListener('offline', goOffline);
    document.removeEventListener('visibilitychange', refresh);
    clearTimeout(retryTimeout);
    window.removeEventListener('hashchange', readTicketFromHash);
    clearInterval(refreshInterval);
    clearTimeout(undoTimeout);
});
</script>

<template>
    <div class="board-app">
        <BoardHeader
            :last-sync-label="lastSyncLabel"
            :is-online="isOnline"
            :user-name="user.name"
            :can-create-tickets="user.can.create_tickets"
            :can-manage-statuses="user.can.manage_statuses"
            :can-manage-price-list="user.can.manage_price_list"
            :can-review-extra-work="user.can.review_extra_work"
            :review-count="proposalsToReview.length"
            @new-ticket="openNewTicket"
            @logout="$emit('logout')"
        />
        <OfflineBanner v-if="!isOnline" :last-sync-label="lastSyncLabel" />
        <div v-else-if="loadError" class="load-error" role="alert">
            <span>{{ loadError }}</span>
            <button class="retry" @click="loadTickets">Erneut versuchen</button>
        </div>
        <TicketView
            v-if="openTicketNumber"
            :ticket-number="openTicketNumber"
            :user="user"
            :mechanics="mechanics"
            :is-online="isOnline"
            :now="now"
            :refresh-key="ticketRefreshKey"
            :ask-for-work="askWorkForNumber === openTicketNumber"
            @back="goToBoard"
            @change-status="askStatusChange"
            @changed="loadTickets"
        />
        <CustomStatusSettings
            v-else-if="isStatusSettingsOpen"
            :custom-statuses="customStatuses"
            :is-online="isOnline"
            @back="goToBoard"
            @changed="loadTickets"
        />
        <ApprovalReview v-else-if="isReviewOpen" :proposals="proposalsToReview" :is-online="isOnline" @back="goToBoard" />
        <PriceListSettings v-else-if="isPriceListOpen" :is-online="isOnline" @back="goToBoard" />
        <FilterBar v-else v-model="currentFilter" :active-count="activeTicketCount" />

        <template v-if="isBoardVisible">
        <p v-if="isLoading" class="board-message">Tickets werden geladen…</p>
        <main v-else class="board">
            <BoardColumn
                v-for="status in visibleColumns"
                :key="status"
                :status="status"
                :tickets="ticketsForStatus(status)"
                :now="now"
                :is-online="isOnline"
                :can-change-status="user.can.change_status"
                :is-filtered="currentFilter !== 'alle'"
                @change-status="askStatusChange"
            />
        </main>
        </template>

        <NewTicketModal
            :open="isNewTicketOpen"
            :is-online="isOnline"
            :mechanics="mechanics"
            :is-saving="isSaving"
            :server-error="saveError"
            @close="isNewTicketOpen = false"
            @save="addTicket"
        />
        <StatusChangeModal
            :ticket="ticketForStatusChange"
            :mechanics="mechanics"
            :custom-statuses="customStatuses"
            :is-online="isOnline"
            :is-saving="isSaving"
            :server-error="saveError"
            @close="ticketForStatusChange = null"
            @confirm="applyStatusChange"
        />
        <UndoToast v-if="lastChange" :message="lastChange.message" :is-online="isOnline" @undo="undoStatusChange" />
    </div>
</template>

<style scoped>
.board {
    padding: 20px;
    display: flex;
    gap: 18px;
    flex: 1;
    min-height: 0;
}

/* Small screens (phone): columns keep a readable width and scroll sideways. */
@media (max-width: 900px) {
    .board {
        overflow-x: auto;
    }
}

.board-message {
    padding: 28px;
    font-weight: 700;
}

.load-error {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 16px;
    padding: 12px 20px;
    background: var(--danger);
    color: var(--white);
    font-size: 22px;
    font-weight: 700;
}

.retry {
    padding: 6px 14px;
    border: 2px solid var(--white);
    border-radius: 10px;
    background: transparent;
    color: var(--white);
    font-size: 20px;
    font-weight: 700;
    cursor: pointer;
}
</style>
