<script setup>
import { computed, ref } from 'vue';
import FormModal from './FormModal.vue';
import MechanicButtons from '../board/MechanicButtons.vue';
import { changeTicketStatus } from '../../api/ticketApi.js';
import { useAction } from '../../composables/useAction.js';
import { useBoard } from '../../composables/useBoard.js';
import { useForm } from '../../composables/useForm.js';
import { emptyStatusChange } from '../../utils/forms.js';
import { SELECTABLE_STATUSES, STATUS_LABELS, brandOf, formatEta, partsEtaFromDays, readyAfterParts } from '../../utils/ticketUtils.js';

const props = defineProps({
    ticket: { type: Object, required: true },
});

const emit = defineEmits(['close', 'saved']);

const { customStatuses, isSharedAccount } = useBoard();
const { form } = useForm(emptyStatusChange);
const saving = useAction('ticket.status');
const dueInput = ref(null);
const partsDaysInput = ref(null);

// Only switching the sub-status inside the same column leaves dates and parts info alone.
const changesColumn = computed(() => form.value.status !== null && form.value.status !== props.ticket.status);

const isOrderingParts = computed(() => changesColumn.value && form.value.status === 'teile');

// Parts arrived / moving back into work: a new due date is required.
const needsNewDue = computed(() => props.ticket.status === 'teile' && ['in_arbeit', 'angenommen'].includes(form.value.status));

// "freigabe" is set by sending extra work; it only shows while the ticket is in it, for its sub-statuses.
const statusOptions = computed(() =>
    props.ticket.status === 'freigabe' ? ['freigabe', ...SELECTABLE_STATUSES] : SELECTABLE_STATUSES,
);

const validPartsDays = computed(() => {
    const days = parseInt(form.value.parts_days, 10);

    return days >= 1 && days <= 60 ? days : null;
});

const expectedEta = computed(() => partsEtaFromDays(validPartsDays.value));

const promptNote = computed(() => {
    if (needsNewDue.value) {
        return 'Teile sind da: bitte neues Fertig-bis setzen, damit der Kundenlink wieder ein Datum zeigt.';
    }

    return validPartsDays.value
        ? `Teile kommen voraussichtlich ${formatEta(expectedEta.value)}. Der Kunde sieht „Fertig bis ${formatEta(readyAfterParts(expectedEta.value))}“ (ein Werktag danach). Das feste Fertig-bis setzen Sie, sobald die Teile da sind.`
        : 'Bitte Lieferzeit in Tagen eingeben (1–60).';
});

function subStatusesFor(status) {
    return customStatuses.value.filter((customStatus) => customStatus.active && customStatus.status === status);
}

function isCurrent(status, customStatusId) {
    return status === props.ticket.status && customStatusId === (props.ticket.custom_status?.id ?? null);
}

function isSelected(status, customStatusId) {
    return status === form.value.status && customStatusId === form.value.custom_status_id;
}

function selectStatus(status, customStatusId = null) {
    saving.clear();
    Object.assign(form.value, { status, custom_status_id: customStatusId, parts_days: props.ticket.parts_days || 3 });
    form.value.due_at = needsNewDue.value ? `${readyAfterParts(props.ticket.parts_eta ?? '')}T12:00` : '';
}

function save() {
    if (isOrderingParts.value && !validPartsDays.value) {
        partsDaysInput.value?.focus();

        return;
    }
    if (needsNewDue.value && !form.value.due_at) {
        saving.showHint('newDue');
        dueInput.value?.focus();

        return;
    }
    const change = {
        ...form.value,
        due_at: form.value.due_at || null,
        parts_days: isOrderingParts.value ? validPartsDays.value : null,
    };
    saving.run(async () => emit('saved', await changeTicketStatus(props.ticket.id, change)));
}
</script>

<template>
    <FormModal
        title="Status ändern"
        close-on-backdrop
        save-label="Ändern"
        :saving="saving"
        :can-save="form.status !== null && (!isSharedAccount || form.changed_by !== null)"
        @close="emit('close')"
        @save="save"
    >
        <p class="ticket-summary">{{ ticket.number }} · {{ brandOf(ticket) }} · {{ ticket.customer.short_name }}</p>

        <div v-if="isSharedAccount" class="form-group">
            <span id="changed-by-label" class="changed-by-label">Wer ändert den Status?</span>
            <MechanicButtons v-model="form.changed_by" aria-labelledby="changed-by-label" />
        </div>

        <div class="status-options">
            <div v-for="status in statusOptions" :key="status" class="status-group">
                <button
                    type="button"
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
                        type="button"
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
                <input id="in-due-change" ref="dueInput" v-model="form.due_at" type="datetime-local" />
            </template>
            <template v-else>
                <label for="in-parts-days">Lieferzeit Teile (Tage)</label>
                <input id="in-parts-days" ref="partsDaysInput" v-model="form.parts_days" type="number" min="1" max="60" step="1" inputmode="numeric" />
            </template>
            <p class="due-prompt-note">{{ promptNote }}</p>
        </div>
    </FormModal>
</template>

<style scoped>
.ticket-summary {
    font-size: 24px;
    font-weight: 700;
}

.changed-by-label {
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

.due-prompt-note {
    font-size: 16px;
    color: #4a4a4a;
    margin-top: 6px;
}
</style>
