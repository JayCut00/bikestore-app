<script setup>
import { computed, ref, watch } from 'vue';
import BikeEditModal from '../customers/BikeEditModal.vue';
import CustomerEditModal from '../customers/CustomerEditModal.vue';
import StatusIcon from './StatusIcon.vue';
import AgreedWork from './AgreedWork.vue';
import ExtraWork from './ExtraWork.vue';
import TicketNotes from './TicketNotes.vue';
import { fetchBikeOptions } from '../../api/customerApi.js';
import { fetchTicket, updateTicket } from '../../api/ticketApi.js';
import { STATUS_LABELS, formatDue, formatEta, formatTimestamp, isOverdue } from '../../utils/ticketUtils.js';

/**
 * The ticket page: details, editing, the bike with its repair history, and internal notes.
 * Opened from the ticket number on a card (address "#/tickets/2026-0004").
 */
const props = defineProps({
    ticketNumber: { type: String, required: true },
    // Logged-in user: { id, name, can: { edit_tickets, change_status, add_notes } }
    user: { type: Object, required: true },
    mechanics: { type: Array, required: true },
    isOnline: { type: Boolean, required: true },
    now: { type: Number, required: true },
    // Increased by the board after a status change or undo, so the page reloads.
    refreshKey: { type: Number, default: 0 },
    // Straight after creating a ticket for a bike that is here: ask for the agreed work.
    askForWork: { type: Boolean, default: false },
});

const emit = defineEmits(['back', 'change-status', 'changed']);

const ticket = ref(null);
const isLoading = ref(true);
const loadError = ref('');
const form = ref(emptyForm());
const isSaving = ref(false);
const saveError = ref('');
const savedMessage = ref('');
const bikeOptions = ref(null);
const isEditingBike = ref(false);
const isEditingCustomer = ref(false);
// Someone else changed this ticket while the form has unsaved input.
const isOutdated = ref(false);
// Counts loads and saves; background answers from before the newest one are ignored.
let latestChange = 0;

function emptyForm() {
    return { subject: '', description: '', due: '', mechanicId: null };
}

function formFromTicket(loadedTicket) {
    return {
        subject: loadedTicket.subject,
        description: loadedTicket.description ?? '',
        due: loadedTicket.due_at ?? '',
        mechanicId: loadedTicket.mechanic?.id ?? null,
    };
}

const isWaitingForParts = computed(() => ticket.value?.status === 'teile');
const canEdit = computed(() => props.user.can.edit_tickets);
const isDirty = computed(() => ticket.value && JSON.stringify(form.value) !== JSON.stringify(formFromTicket(ticket.value)));
const canSave = computed(
    () =>
        canEdit.value &&
        isDirty.value &&
        !isSaving.value &&
        props.isOnline &&
        form.value.subject.trim() !== '' &&
        form.value.mechanicId !== null &&
        (isWaitingForParts.value || form.value.due !== ''),
);
const overdue = computed(() => ticket.value && isOverdue(ticket.value, props.now));

async function loadTicket() {
    const thisLoad = ++latestChange;
    isLoading.value = !ticket.value;
    loadError.value = '';
    try {
        const loadedTicket = await fetchTicket(props.ticketNumber);
        if (thisLoad !== latestChange) {
            return;
        }
        ticket.value = loadedTicket;
        form.value = formFromTicket(loadedTicket);
        isOutdated.value = false;
    } catch (error) {
        loadError.value = error.status === 404 ? `Ticket ${props.ticketNumber} gibt es nicht.` : error.message;
    } finally {
        isLoading.value = false;
    }
}

watch(() => [props.ticketNumber, props.refreshKey], loadTicket, { immediate: true });

/** The parts of a ticket that matter to someone who is editing it. */
function editableState(someTicket) {
    return JSON.stringify([formFromTicket(someTicket), someTicket.status, someTicket.custom_status?.id ?? null]);
}

/** Picks up changes from other devices without ever overwriting unsaved input. */
async function refreshInBackground() {
    if (!ticket.value || isSaving.value || isEditingBike.value || isEditingCustomer.value) {
        return;
    }
    const changeBefore = latestChange;
    let latest;
    try {
        latest = await fetchTicket(props.ticketNumber);
    } catch {
        return; // The board itself reports connection problems.
    }
    if (changeBefore !== latestChange || isSaving.value || isEditingBike.value || isEditingCustomer.value) {
        return;
    }
    if (isDirty.value) {
        isOutdated.value = editableState(latest) !== editableState(ticket.value);
        // Everything outside the form is safe to update.
        const { items, has_agreed_work, is_diagnosis, agreed_cents, current_cents, notes, approval_requests } = latest;
        ticket.value = { ...ticket.value, items, has_agreed_work, is_diagnosis, agreed_cents, current_cents, notes, approval_requests };
    } else {
        ticket.value = latest;
        form.value = formFromTicket(latest);
        isOutdated.value = false;
    }
}

// The board moves `now` forward on every refresh.
watch(() => props.now, refreshInBackground);

async function save() {
    latestChange++;
    isSaving.value = true;
    saveError.value = '';
    savedMessage.value = '';
    try {
        ticket.value = await updateTicket(ticket.value.id, {
            subject: form.value.subject.trim(),
            description: form.value.description.trim() || null,
            mechanic_id: form.value.mechanicId,
            ...(isWaitingForParts.value ? {} : { due_at: form.value.due }),
        });
        form.value = formFromTicket(ticket.value);
        isOutdated.value = false;
        savedMessage.value = 'Gespeichert.';
    } catch (error) {
        saveError.value = error.message;
    } finally {
        isSaving.value = false;
    }
}

/** Agreed or extra work changed, which can move the ticket; unsaved input in the form stays. */
function onWorkUpdated(updatedTicket) {
    latestChange++;
    const hasUnsavedInput = isDirty.value;
    ticket.value = updatedTicket;
    if (!hasUnsavedInput) {
        form.value = formFromTicket(updatedTicket);
    }
    emit('changed');
}

async function openBikeDetails() {
    saveError.value = '';
    try {
        bikeOptions.value ??= await fetchBikeOptions();
        isEditingBike.value = true;
    } catch (error) {
        saveError.value = error.message;
    }
}

function onBikeSaved(bike) {
    ticket.value = { ...ticket.value, bike };
    isEditingBike.value = false;
}

function onCustomerSaved(customer) {
    ticket.value = { ...ticket.value, customer };
    isEditingCustomer.value = false;
    emit('changed');
}
</script>

<template>
    <div class="ticket-view board-page">
        <div class="view-head">
            <button type="button" class="btn-back" @click="emit('back')">← Board</button>
            <template v-if="ticket">
                <h1 class="ticket-no">{{ ticket.number }}</h1>
                <span class="status-badge" :class="`status-${ticket.status}`">{{ STATUS_LABELS[ticket.status] }}<template v-if="ticket.custom_status"> · {{ ticket.custom_status.label }}</template></span>
                <span v-if="ticket.is_diagnosis" class="status-badge diagnosis">Diagnose</span>
                <span v-if="overdue" class="overdue-tag">Überfällig</span>
                <!-- Same tab: the tablet runs in kiosk mode and has no tabs. -->
                <a class="btn-back btn-slip" :href="`/tickets/${ticket.number}/beleg`">Beleg drucken</a>
                <button
                    v-if="user.can.change_status && ticket.status !== 'abgeholt'"
                    type="button"
                    class="btn-status"
                    :disabled="!isOnline"
                    @click="emit('change-status', ticket)"
                >
                    <StatusIcon /> Status ändern
                </button>
            </template>
        </div>

        <div v-if="isOutdated" class="outdated" role="alert">
            <span>Dieses Ticket wurde inzwischen geändert. Neu laden verwirft deine Eingaben.</span>
            <button type="button" class="btn-back" :disabled="!isOnline" @click="loadTicket">Neu laden</button>
        </div>

        <p v-if="isLoading" class="view-message">Ticket wird geladen…</p>
        <p v-else-if="loadError" class="view-message error" role="alert">{{ loadError }}</p>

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
                </section>

                <!-- Ticket details -->
                <section class="panel">
                    <h2>Auftrag</h2>
                    <div class="form-group">
                        <label for="detail-subject">Aufgabe</label>
                        <input id="detail-subject" v-model="form.subject" type="text" :disabled="!canEdit" />
                    </div>
                    <div class="form-group">
                        <label for="detail-description">Beschreibung</label>
                        <textarea id="detail-description" v-model="form.description" rows="4" :disabled="!canEdit"></textarea>
                    </div>
                    <div class="field-row">
                        <div v-if="!isWaitingForParts" class="form-group">
                            <label for="detail-due">Fertig bis</label>
                            <input id="detail-due" v-model="form.due" type="datetime-local" :disabled="!canEdit" />
                        </div>
                        <div v-else class="form-group">
                            <span class="label">Fertig bis</span>
                            <p class="muted">
                                {{ ticket.parts_eta ? `Teile ca. ${formatEta(ticket.parts_eta)}` : formatDue(ticket) }} –
                                wird gesetzt, wenn die Teile da sind.
                            </p>
                        </div>
                        <div class="form-group">
                            <label for="detail-mechanic">Mechaniker</label>
                            <select id="detail-mechanic" v-model="form.mechanicId" :disabled="!canEdit">
                                <option v-for="mechanic in mechanics" :key="mechanic.id" :value="mechanic.id">
                                    {{ mechanic.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <p v-if="saveError" class="error" role="alert">{{ saveError }}</p>
                    <div v-if="canEdit" class="save-row">
                        <span v-if="savedMessage && !isDirty" class="saved">{{ savedMessage }}</span>
                        <button type="button" class="btn-save" :disabled="!canSave" @click="save">
                            {{ isSaving ? 'Speichert…' : 'Änderungen speichern' }}
                        </button>
                    </div>

                    <p class="muted changed-by">
                        <template v-if="ticket.updated_by">
                            Zuletzt bearbeitet von <strong>{{ ticket.updated_by.name }}</strong> · {{ formatTimestamp(ticket.updated_at) }}
                        </template>
                        <template v-if="ticket.status_changed_by">
                            <br />Status zuletzt geändert von <strong>{{ ticket.status_changed_by.name }}</strong>
                        </template>
                    </p>
                </section>
            </div>

            <div class="view-column">
                <AgreedWork :key="ticket.id" :ticket="ticket" :user="user" :is-online="isOnline" :start-open="askForWork" @updated="onWorkUpdated" />
                <ExtraWork :ticket="ticket" :user="user" :mechanics="mechanics" :is-online="isOnline" @updated="onWorkUpdated" />
                <TicketNotes
                    :ticket-id="ticket.id"
                    :notes="ticket.notes"
                    :can-add="user.can.add_notes"
                    :is-online="isOnline"
                />
            </div>
        </div>

        <CustomerEditModal
            :customer="isEditingCustomer ? ticket.customer : null"
            :is-online="isOnline"
            @close="isEditingCustomer = false"
            @saved="onCustomerSaved"
        />
        <BikeEditModal
            v-if="bikeOptions"
            :bike="isEditingBike ? ticket.bike : null"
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

.btn-slip {
    margin-left: auto;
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

.muted,
.label {
    font-size: 18px;
    color: var(--muted);
}

.label {
    font-weight: 700;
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

.field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.field-row .form-group {
    min-width: 0;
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

.error {
    font-size: 18px;
    font-weight: 700;
    color: var(--danger);
}

.view-message {
    font-weight: 700;
}
</style>
