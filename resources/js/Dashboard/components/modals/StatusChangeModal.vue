<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import {
    SELECTABLE_STATUSES,
    STATUS_LABELS,
    brandOf,
    formatEta,
    partsEtaFromDays,
    toLocalInputValue,
} from '../../utils/ticketUtils.js';

const props = defineProps({
    // The ticket being changed; null keeps the modal closed.
    ticket: { type: Object, default: null },
    // Staff who can be named as having changed the status: [{ id, name }].
    mechanics: { type: Array, required: true },
    // Sub-statuses: [{ id, label, status, active }]; only active ones are offered.
    customStatuses: { type: Array, default: () => [] },
    isOnline: { type: Boolean, required: true },
    isSaving: { type: Boolean, default: false },
    // Message from the server (e.g. validation error) to show in the dialog.
    serverError: { type: String, default: '' },
});

const emit = defineEmits(['close', 'confirm']);

const selectedStatus = ref(null);
const selectedCustomStatusId = ref(null);
const newDue = ref('');
const partsDays = ref(3);
const changedBy = ref(null);
const validationMessage = ref('');
const dueInput = ref(null);
const partsDaysInput = ref(null);

// Only switching the sub-status inside the same column leaves dates and parts info alone.
const changesColumn = computed(() => selectedStatus.value !== null && selectedStatus.value !== props.ticket?.status);

const isOrderingParts = computed(() => changesColumn.value && selectedStatus.value === 'teile');

function subStatusesFor(status) {
    return props.customStatuses.filter((customStatus) => customStatus.active && customStatus.status === status);
}

function isCurrent(status, customStatusId) {
    return status === props.ticket.status && customStatusId === (props.ticket.custom_status?.id ?? null);
}

function isSelected(status, customStatusId) {
    return status === selectedStatus.value && customStatusId === selectedCustomStatusId.value;
}

// Parts arrived / moving back into work: a new due date is required.
const needsNewDue = computed(
    () => props.ticket?.status === 'teile' && ['in_arbeit', 'angenommen'].includes(selectedStatus.value),
);

// "freigabe" is set by sending extra work; it only shows while the ticket is in it, for its sub-statuses.
const statusOptions = computed(() =>
    props.ticket?.status === 'freigabe' ? ['freigabe', ...SELECTABLE_STATUSES] : SELECTABLE_STATUSES,
);

const validPartsDays = computed(() => {
    const days = parseInt(partsDays.value, 10);

    return days >= 1 && days <= 60 ? days : null;
});

const promptNote = computed(() => {
    if (validationMessage.value) {
        return validationMessage.value;
    }
    if (isOrderingParts.value) {
        return validPartsDays.value
            ? `Teile kommen voraussichtlich ${formatEta(partsEtaFromDays(validPartsDays.value))}. Fertig-bis wird entfernt und neu gesetzt, sobald die Teile da sind. Der Kunde sieht dieses Datum auf seiner Seite.`
            : 'Bitte Lieferzeit in Tagen eingeben (1–60).';
    }
    if (needsNewDue.value) {
        return 'Teile sind da: bitte neues Fertig-bis setzen, damit der Kundenlink wieder ein Datum zeigt.';
    }

    return '';
});

function defaultDueValue() {
    const date = new Date();
    date.setDate(date.getDate() + 2);
    date.setHours(9, 0, 0, 0);

    return toLocalInputValue(date);
}

watch(
    () => props.ticket,
    () => {
        selectedStatus.value = null;
        selectedCustomStatusId.value = null;
        validationMessage.value = '';
        // Nobody is pre-selected: whoever changes the status must pick their own name.
        changedBy.value = null;
    },
);

function selectStatus(status, customStatusId = null) {
    selectedStatus.value = status;
    selectedCustomStatusId.value = customStatusId;
    validationMessage.value = '';
    newDue.value = needsNewDue.value ? defaultDueValue() : '';
    partsDays.value = props.ticket.parts_days || 3;
}

async function confirm() {
    if (!props.isOnline || !selectedStatus.value) {
        return;
    }
    if (isOrderingParts.value && !validPartsDays.value) {
        await nextTick();
        partsDaysInput.value?.focus();

        return;
    }
    if (needsNewDue.value && !newDue.value) {
        validationMessage.value = 'Bitte neues Fertig-bis setzen (Teile sind da).';
        dueInput.value?.focus();

        return;
    }
    if (changedBy.value === null) {
        return;
    }
    emit('confirm', {
        status: selectedStatus.value,
        custom_status_id: selectedCustomStatusId.value,
        changed_by: changedBy.value,
        due_at: newDue.value || null,
        parts_days: isOrderingParts.value ? validPartsDays.value : null,
    });
}
</script>

<template>
    <BaseModal :open="ticket !== null" title="Status ändern" close-on-backdrop @close="emit('close')">
        <template v-if="ticket">
            <p class="ticket-summary">{{ ticket.number }} · {{ brandOf(ticket) }} · {{ ticket.customer.short_name }}</p>

            <div class="form-group">
                <label for="in-changed-by">Wer ändert den Status?</label>
                <select id="in-changed-by" v-model="changedBy">
                    <option :value="null" disabled>Namen wählen…</option>
                    <option v-for="mechanic in mechanics" :key="mechanic.id" :value="mechanic.id">
                        {{ mechanic.name }}
                    </option>
                </select>
            </div>

            <div class="status-options">
                <div v-for="status in statusOptions" :key="status" class="status-group">
                    <button
                        class="status-option"
                        :class="[`status-${status}`, { selected: isSelected(status, null) }]"
                        :disabled="isCurrent(status, null)"
                        @click="selectStatus(status)"
                    >
                        {{ STATUS_LABELS[status] }}
                    </button>
                    <div v-if="subStatusesFor(status).length" class="sub-options">
                        <button
                            v-for="customStatus in subStatusesFor(status)"
                            :key="customStatus.id"
                            class="sub-option"
                            :class="[`status-${status}`, { selected: isSelected(status, customStatus.id) }]"
                            :disabled="isCurrent(status, customStatus.id)"
                            @click="selectStatus(status, customStatus.id)"
                        >
                            {{ customStatus.label }}
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="isOrderingParts || needsNewDue" class="form-group due-prompt">
                <template v-if="needsNewDue">
                    <label for="in-due-change">Neues Fertig bis</label>
                    <input id="in-due-change" ref="dueInput" v-model="newDue" type="datetime-local" />
                </template>
                <template v-else>
                    <label for="in-parts-days">Lieferzeit Teile (Tage)</label>
                    <input
                        id="in-parts-days"
                        ref="partsDaysInput"
                        v-model="partsDays"
                        type="number"
                        min="1"
                        max="60"
                        step="1"
                        inputmode="numeric"
                    />
                </template>
                <p class="due-prompt-note">{{ promptNote }}</p>
            </div>

            <p v-if="serverError" class="server-error" role="alert">{{ serverError }}</p>
        </template>

        <template #buttons>
            <button class="btn-cancel" @click="emit('close')">Abbrechen</button>
            <button class="btn-save" :disabled="selectedStatus === null || changedBy === null || !isOnline || isSaving" @click="confirm">
                {{ isSaving ? 'Speichert…' : 'Ändern' }}
            </button>
        </template>
    </BaseModal>
</template>

<style scoped>
.ticket-summary {
    font-size: 24px;
    font-weight: 700;
}

.status-options {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.status-option {
    min-height: 56px;
    border: 3px solid transparent;
    border-radius: 12px;
    font-size: 24px;
    font-weight: 800;
    cursor: pointer;
}

.status-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.sub-options {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    padding-left: 24px;
}

.sub-option {
    min-height: 44px;
    padding: 0 14px;
    border: 3px solid transparent;
    border-radius: 999px;
    font-size: 19px;
    font-weight: 700;
    cursor: pointer;
}

.status-option.selected,
.sub-option.selected {
    border-color: var(--dark);
    box-shadow: 0 0 0 3px var(--orange);
}

.sub-option:disabled,
.status-option:disabled {
    opacity: 0.4;
    cursor: default;
}

.due-prompt {
    margin-top: 8px;
}

.server-error {
    font-size: 18px;
    font-weight: 700;
    color: var(--danger);
}

.due-prompt-note {
    font-size: 16px;
    color: #4a4a4a;
    margin-top: 6px;
}
</style>
