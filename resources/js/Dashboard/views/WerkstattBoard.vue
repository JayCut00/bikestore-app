<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import '../styles/board.css';
import BoardColumn from '../components/board/BoardColumn.vue';
import BoardHeader from '../components/board/BoardHeader.vue';
import FilterBar from '../components/board/FilterBar.vue';
import TicketView from '../components/board/TicketView.vue';
import OfflineBanner from '../components/feedback/OfflineBanner.vue';
import UndoToast from '../components/feedback/UndoToast.vue';
import NewTicketModal from '../components/modals/NewTicketModal.vue';
import StatusChangeModal from '../components/modals/StatusChangeModal.vue';
import ApprovalReview from '../components/settings/ApprovalReview.vue';
import CustomStatusSettings from '../components/settings/CustomStatusSettings.vue';
import PriceListSettings from '../components/settings/PriceListSettings.vue';
import { provideBoard } from '../composables/useBoard.js';
import { useUndo } from '../composables/useUndo.js';
import { COLUMN_ORDER, ticketPageHash } from '../utils/ticketUtils.js';

const props = defineProps({
    // Logged-in user: { id, name, role, can: { create_tickets, change_status, … } }
    user: { type: Object, required: true },
});

defineEmits(['logout']);

const board = provideBoard(props.user);
const { tickets, isLoading, loading, isOnline, ticketForStatusChange, loadTickets, replaceTicket } = board;

// Bumped after status changes so an open ticket page reloads.
const ticketRefreshKey = ref(0);
const { lastChange, offerUndo, undo } = useUndo(board, () => ticketRefreshKey.value++);

const currentFilter = ref('alle');
const visibleColumns = computed(() => (currentFilter.value === 'alle' ? COLUMN_ORDER : [currentFilter.value]));
const isNewTicketOpen = ref(false);

// Owner-only pages, with the permission they need.
const SETTINGS_PAGES = {
    '#/pruefen': { component: ApprovalReview, permission: 'review_extra_work' },
    '#/einstellungen/unterstatus': { component: CustomStatusSettings, permission: 'manage_statuses' },
    '#/einstellungen/preisliste': { component: PriceListSettings, permission: 'manage_price_list' },
};

// Pages are opened via the address, so the browser back button works.
const openTicketNumber = ref(null);
const settingsPage = ref(null);
// Number of the ticket just created for a bike that is here; its page asks for the agreed work.
const askWorkForNumber = ref(null);

function readPageFromHash() {
    const hash = window.location.hash;
    const ticketMatch = hash.match(/^#\/tickets\/(.+)$/);
    openTicketNumber.value = ticketMatch ? decodeURIComponent(ticketMatch[1]) : null;
    settingsPage.value = props.user.can[SETTINGS_PAGES[hash]?.permission] ? hash : null;
    if (openTicketNumber.value !== askWorkForNumber.value) {
        askWorkForNumber.value = null;
    }
}

onMounted(() => {
    window.addEventListener('hashchange', readPageFromHash);
    readPageFromHash();
});

onBeforeUnmount(() => window.removeEventListener('hashchange', readPageFromHash));

function onTicketCreated(ticket, isBikeHere) {
    replaceTicket(ticket);
    isNewTicketOpen.value = false;
    if (isBikeHere) {
        askWorkForNumber.value = ticket.number;
        window.location.hash = ticketPageHash(ticket.number);
    }
}

function onStatusChanged(ticket) {
    replaceTicket(ticket);
    offerUndo(ticketForStatusChange.value, ticket);
    ticketForStatusChange.value = null;
    ticketRefreshKey.value++;
}
</script>

<template>
    <div class="board-app">
        <BoardHeader @new-ticket="isNewTicketOpen = true" @logout="$emit('logout')" />
        <OfflineBanner v-if="!isOnline" />
        <div v-else-if="loading.error" class="load-error" role="alert">
            <span>{{ loading.error }}</span>
            <button class="retry" @click="loadTickets">Erneut versuchen</button>
        </div>

        <TicketView
            v-if="openTicketNumber"
            :ticket-number="openTicketNumber"
            :refresh-key="ticketRefreshKey"
            :ask-for-work="askWorkForNumber === openTicketNumber"
        />
        <component :is="SETTINGS_PAGES[settingsPage].component" v-else-if="settingsPage" />
        <template v-else>
            <FilterBar v-model="currentFilter" :active-count="tickets.length" />
            <p v-if="isLoading" class="board-message">Tickets werden geladen…</p>
            <main v-else class="board">
                <BoardColumn v-for="status in visibleColumns" :key="status" :status="status" :is-filtered="currentFilter !== 'alle'" />
            </main>
        </template>

        <NewTicketModal v-if="isNewTicketOpen" @close="isNewTicketOpen = false" @saved="onTicketCreated" />
        <StatusChangeModal
            v-if="ticketForStatusChange"
            :ticket="ticketForStatusChange"
            @close="ticketForStatusChange = null"
            @saved="onStatusChanged"
        />
        <UndoToast v-if="lastChange" :message="lastChange.message" @undo="undo" />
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
