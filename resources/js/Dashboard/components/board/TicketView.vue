<script setup>
import { computed, ref, watch } from 'vue';
import AgreedWork from './AgreedWork.vue';
import BikeEditModal from '../customers/BikeEditModal.vue';
import CustomerEditModal from '../customers/CustomerEditModal.vue';
import CustomerAnswerDot from './CustomerAnswerDot.vue';
import ErrorMessage from '../feedback/ErrorMessage.vue';
import ExtraWork from './ExtraWork.vue';
import MechanicSelect from './MechanicSelect.vue';
import StatusHistory from './StatusHistory.vue';
import StatusIcon from './StatusIcon.vue';
import TicketNotes from './TicketNotes.vue';
import { fetchBikeOptions } from '../../api/customerApi.js';
import { fetchTicket, updateTicket } from '../../api/ticketApi.js';
import { useAction } from '../../composables/useAction.js';
import { useBoard } from '../../composables/useBoard.js';
import { useForm } from '../../composables/useForm.js';
import { emptyTicketDetails } from '../../utils/forms.js';
import { STATUS_LABELS, formatDue, formatTimestamp, goToBoard, isOverdue } from '../../utils/ticketUtils.js';

/**
 * The ticket page: details, editing, the bike with its repair history, and internal notes.
 * Opened from the ticket number on a card (address "#/tickets/2026-0004").
 */
const props = defineProps({
    ticketNumber: { type: String, required: true },
    // Increased by the board after a status change or undo, so the page reloads.
    refreshKey: { type: Number, default: 0 },
    // Straight after creating a ticket for a bike that is here: ask for the agreed work.
    askForWork: { type: Boolean, default: false },
});

const { user, isOnline, now, askStatusChange, loadTickets } = useBoard();

const ticket = ref(null);
const { form, isDirty, fill } = useForm(emptyTicketDetails);
const loading = useAction('ticket.load');
const saving = useAction('ticket.save');
const openingBike = useAction('bike.options');
const isSaved = ref(false);
const bikeOptions = ref(null);
const isEditingBike = ref(false);
const isEditingCustomer = ref(false);
const isHistoryOpen = ref(false);
// Someone else changed this ticket while the form has unsaved input.
const isOutdated = ref(false);
// Counts loads and saves; background answers from before the newest one are ignored.
let latestChange = 0;

const canEdit = user.can.edit_tickets;
const isWaitingForParts = computed(() => ticket.value?.status === 'teile');
const overdue = computed(() => ticket.value && isOverdue(ticket.value, now.value));
// The customer's answer is the last thing that happened; afterwards the staff member shows again.
const isAnswerLatest = computed(
    () => Boolean(ticket.value?.customer_answer) && ticket.value.updated_at <= ticket.value.customer_answer.decided_at,
);
// Approved extra work clears the date; the customer sees that it is open until staff set a new one.
const isDateOpen = computed(
    () => !ticket.value?.due_at && Boolean(ticket.value?.approval_requests?.some((request) => request.status === 'approved')),
);
const canSave = computed(
    () =>
        canEdit &&
        isDirty.value &&
        !saving.isBusy &&
        isOnline.value &&
        form.value.subject.trim() !== '' &&
        form.value.mechanic_id !== null &&
        (isWaitingForParts.value || !ticket.value.due_at || Boolean(form.value.due_at)),
);

const detailsOf = (someTicket) => ({ ...someTicket, mechanic_id: someTicket.mechanic?.id });

function showTicket(newTicket) {
    ticket.value = newTicket;
    fill(detailsOf(newTicket));
    isOutdated.value = false;
    loading.clear();
}

function loadTicket() {
    const thisLoad = ++latestChange;

    return loading.run(async () => {
        const loadedTicket = await fetchTicket(props.ticketNumber);
        if (thisLoad === latestChange) {
            showTicket(loadedTicket);
        }
    });
}

watch(() => [props.ticketNumber, props.refreshKey], loadTicket, { immediate: true });

/** The parts of a ticket that matter to someone who is editing it. */
function editableState({ subject, description, due_at, mechanic, status, custom_status }) {
    return JSON.stringify([subject, description, due_at, mechanic?.id, status, custom_status?.id]);
}

const isEditing = () => saving.isBusy || isEditingBike.value || isEditingCustomer.value;

/** Picks up changes from other devices without ever overwriting unsaved input. */
async function refreshInBackground() {
    if (!ticket.value || isEditing()) {
        return;
    }
    const changeBefore = latestChange;
    let latest;
    try {
        latest = await fetchTicket(props.ticketNumber);
    } catch {
        return; // The board itself reports connection problems.
    }
    if (changeBefore !== latestChange || isEditing()) {
        return;
    }
    if (isDirty.value) {
        isOutdated.value = editableState(latest) !== editableState(ticket.value);
        // Everything outside the form is safe to update.
        const { items, has_agreed_work, is_diagnosis, agreed_cents, current_cents, notes, approval_requests, status_changes, customer_answer } = latest;
        ticket.value = { ...ticket.value, items, has_agreed_work, is_diagnosis, agreed_cents, current_cents, notes, approval_requests, status_changes, customer_answer };
    } else {
        showTicket(latest);
    }
}

// The board moves `now` forward on every refresh.
watch(now, refreshInBackground);

function save() {
    latestChange++;
    isSaved.value = false;
    const { due_at, ...details } = form.value;

    return saving.run(async () => {
        showTicket(
            await updateTicket(ticket.value.id, {
                ...details,
                subject: details.subject.trim(),
                description: details.description.trim() || null,
                ...(isWaitingForParts.value ? {} : { due_at: due_at || null }),
            }),
        );
        isSaved.value = true;
    });
}

/** Agreed or extra work changed, which can move the ticket; unsaved input in the form stays. */
function onWorkUpdated(updatedTicket) {
    latestChange++;
    if (isDirty.value) {
        ticket.value = updatedTicket;
    } else {
        showTicket(updatedTicket);
    }
    loadTickets();
}

const openBikeDetails = () =>
    openingBike.run(async () => {
        bikeOptions.value ??= await fetchBikeOptions();
        isEditingBike.value = true;
    });

function onBikeSaved(bike) {
    ticket.value = { ...ticket.value, bike };
    isEditingBike.value = false;
}

function onCustomerSaved(customer) {
    ticket.value = { ...ticket.value, customer };
    isEditingCustomer.value = false;
    loadTickets();
}
</script>

<template>
    <div class="ticket-view board-page">
        <div class="view-head">
            <button type="button" class="btn-back" @click="goToBoard">← Board</button>
            <template v-if="ticket">
                <h1 class="ticket-no">{{ ticket.number }}</h1>
                <span class="status-badge" :class="`status-${ticket.status}`">{{ STATUS_LABELS[ticket.status] }}<template v-if="ticket.custom_status"> · {{ ticket.custom_status.label }}</template></span>
                <span v-if="ticket.is_diagnosis" class="status-badge diagnosis">Diagnose</span>
                <span v-if="overdue" class="overdue-tag">Überfällig</span>
                <button
                    type="button"
                    class="btn-back btn-history"
                    :aria-expanded="isHistoryOpen"
                    @click="isHistoryOpen = !isHistoryOpen"
                >
                    Statushistorie {{ isHistoryOpen ? '▴' : '▾' }}
                </button>
                <!-- Same tab: the tablet runs in kiosk mode and has no tabs. -->
                <a class="btn-back btn-slip" :href="`/tickets/${ticket.number}/beleg`">Beleg drucken</a>
                <button
                    v-if="user.can.change_status && ticket.status !== 'abgeholt'"
                    type="button"
                    class="btn-status"
                    :disabled="!isOnline"
                    @click="askStatusChange(ticket)"
                >
                    <StatusIcon /> Status ändern
                </button>
            </template>
        </div>

        <StatusHistory v-if="ticket && isHistoryOpen" :changes="ticket.status_changes" />

        <div v-if="isOutdated" class="outdated" role="alert">
            <span>Dieses Ticket wurde inzwischen geändert. Neu laden verwirft deine Eingaben.</span>
            <button type="button" class="btn-back" :disabled="!isOnline" @click="loadTicket">Neu laden</button>
        </div>

        <p v-if="loading.isBusy && !ticket" class="view-message">Ticket wird geladen…</p>
        <ErrorMessage v-else-if="loading.error" :message="loading.error" />

        <div v-else-if="ticket" class="view-grid">
            <div class="view-column">
                <!-- Customer and bike -->
                <section class="panel">
                    <h2>Kunde</h2>
                    <div class="bike-line">
                        <span class="big">{{ ticket.customer.name }}</span>
                        <button v-if="user.can.manage_customers" type="button" class="btn-cancel btn-small" @click="isEditingCustomer = true">
                            Bearbeiten
                        </button>
                    </div>
                    <p v-if="ticket.customer.phone">
                        <a :href="`tel:${ticket.customer.phone}`">{{ ticket.customer.phone }}</a>
                    </p>
                    <p v-if="ticket.customer.email">{{ ticket.customer.email }}</p>
                    <p class="muted">{{ ticket.customer.sms_opt_in ? 'Bekommt SMS' : 'Möchte keine SMS' }}</p>

                    <h2>Fahrrad</h2>
                    <div class="bike-line">
                        <span class="color-dot" :style="{ background: ticket.bike.color_hex }" :title="ticket.bike.color"></span>
                        <span class="big">{{ ticket.bike.brand }} {{ ticket.bike.model ?? '' }}</span>
                        <span class="muted">{{ ticket.bike.type_label }}</span>
                        <button v-if="canEdit" type="button" class="btn-cancel btn-small" @click="openBikeDetails">
                            Details &amp; Historie
                        </button>
                    </div>
                    <p v-if="ticket.bike.motor_system" class="muted">
                        {{ ticket.bike.motor_system }}<template v-if="ticket.bike.battery_type"> · {{ ticket.bike.battery_type }}</template>
                    </p>
                    <ErrorMessage :message="openingBike.error" />
                </section>

                <!-- Ticket details -->
                <section class="panel">
                    <h2>Auftrag</h2>
                    <div class="form-group">
                        <label for="detail-subject">Aufgabe</label>
                        <input id="detail-subject" v-model="form.subject" type="text" maxlength="255" :disabled="!canEdit" />
                    </div>
                    <div class="form-group">
                        <label for="detail-description">Beschreibung</label>
                        <textarea id="detail-description" v-model="form.description" rows="4" maxlength="2000" :disabled="!canEdit"></textarea>
                    </div>
                    <div class="field-row">
                        <div v-if="!isWaitingForParts" class="form-group">
                            <label for="detail-due">Fertig bis</label>
                            <input id="detail-due" v-model="form.due_at" type="datetime-local" :disabled="!canEdit" />
                            <p v-if="isDateOpen" class="muted">Bitte neu setzen: Der Kunde sieht „Wird noch bekannt gegeben“.</p>
                        </div>
                        <div v-else class="form-group">
                            <span class="label">Fertig bis</span>
                            <p class="muted">
                                {{ formatDue(ticket) }}<template v-if="ticket.parts_eta"> – wird fest gesetzt, wenn die Teile da sind.</template>
                            </p>
                        </div>
                        <div class="form-group">
                            <label for="detail-mechanic">Mechaniker</label>
                            <MechanicSelect id="detail-mechanic" v-model="form.mechanic_id" placeholder="Mechaniker wählen…" :disabled="!canEdit" />
                        </div>
                    </div>

                    <ErrorMessage :message="saving.error" />
                    <div v-if="canEdit" class="save-row">
                        <span v-if="isSaved && !isDirty" class="saved">Gespeichert.</span>
                        <button type="button" class="btn-save" :disabled="!canSave" @click="save">
                            {{ saving.isBusy ? 'Speichert…' : 'Änderungen speichern' }}
                        </button>
                    </div>

                    <p class="muted changed-by">
                        <template v-if="isAnswerLatest">
                            Zuletzt bearbeitet von <strong>{{ ticket.customer.name }} (Kunde)</strong> · {{ formatTimestamp(ticket.customer_answer.decided_at) }}
                        </template>
                        <template v-else-if="ticket.updated_by">
                            Zuletzt bearbeitet von <strong>{{ ticket.updated_by.name }}</strong> · {{ formatTimestamp(ticket.updated_at) }}
                        </template>
                        <CustomerAnswerDot v-if="ticket.customer_answer" :status="ticket.customer_answer.status" class="answer-label" />
                        <template v-if="ticket.status_changed_by">
                            <br />Status zuletzt geändert von <strong>{{ ticket.status_changed_by.name }}</strong>
                        </template>
                    </p>
                </section>
            </div>

            <div class="view-column">
                <AgreedWork :key="ticket.id" :ticket="ticket" :start-open="askForWork" @updated="onWorkUpdated" />
                <ExtraWork :ticket="ticket" @updated="onWorkUpdated" />
                <TicketNotes :ticket-id="ticket.id" :notes="ticket.notes" />
            </div>
        </div>

        <CustomerEditModal v-if="isEditingCustomer" :customer="ticket.customer" @close="isEditingCustomer = false" @saved="onCustomerSaved" />
        <BikeEditModal
            v-if="isEditingBike"
            :bike="ticket.bike"
            :options="bikeOptions"
            @close="isEditingBike = false"
            @saved="onBikeSaved"
        />
    </div>
</template>

<style scoped>
.ticket-view {
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.view-head {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
}

.btn-back,
.btn-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    font-size: 22px;
    font-weight: 700;
    background: var(--white);
    border: 2px solid var(--dark);
    border-radius: 10px;
    cursor: pointer;
}

.btn-history {
    margin-left: auto;
}

.btn-slip {
    color: inherit;
    text-decoration: none;
}

.btn-status svg {
    width: 24px;
    height: 24px;
}

.btn-status:disabled {
    opacity: 0.4;
    cursor: default;
}

.ticket-no {
    font-size: 32px;
    font-weight: 800;
    color: var(--petrol);
    font-variant-numeric: tabular-nums;
}

.status-badge {
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 20px;
    font-weight: 800;
}

.diagnosis {
    border: 2px solid var(--dark);
}

.overdue-tag {
    background: var(--danger);
    color: var(--white);
    font-size: 18px;
    font-weight: 800;
    text-transform: uppercase;
    border-radius: 8px;
    padding: 4px 12px;
}

.outdated {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 12px 18px;
    background: var(--white);
    border: 3px solid var(--orange);
    border-radius: 14px;
    font-size: 22px;
    font-weight: 700;
}

.view-grid {
    display: grid;
    grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
    gap: 18px;
    align-items: start;
}

@media (max-width: 900px) {
    .view-grid {
        grid-template-columns: 1fr;
    }
}

.view-column {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.big {
    font-size: 24px;
    font-weight: 800;
}

.label {
    font-size: 18px;
    font-weight: 700;
    color: var(--muted);
}

.bike-line {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.color-dot {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 2px solid var(--dark);
    flex-shrink: 0;
}

.btn-small {
    flex: none;
    margin-left: auto;
    padding: 8px 14px;
    font-size: 18px;
}

.form-group input:disabled,
.form-group select:disabled,
.form-group textarea:disabled {
    background: var(--cream);
    opacity: 1;
}

.save-row {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 14px;
}

.save-row .btn-save {
    flex: none;
    padding: 12px 24px;
}

.saved {
    font-size: 18px;
    font-weight: 700;
    color: #2e7d5b;
}

.changed-by {
    font-size: 16px;
}

.answer-label {
    margin-left: 6px;
    vertical-align: middle;
}

.view-message {
    font-weight: 700;
}
</style>
