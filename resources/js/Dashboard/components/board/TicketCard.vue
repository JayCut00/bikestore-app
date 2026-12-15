<script setup>
import { computed } from 'vue';
import StatusIcon from './StatusIcon.vue';
import { brandOf, formatDue, isOverdue, ticketPageHash } from '../../utils/ticketUtils.js';

const props = defineProps({
    ticket: { type: Object, required: true },
    now: { type: Number, required: true },
    isOnline: { type: Boolean, required: true },
    canChangeStatus: { type: Boolean, default: false },
});

defineEmits(['change-status']);

const isCollapsed = computed(() => props.ticket.status === 'fertig');
// `now` is a dependency so overdue state refreshes every minute.
const overdue = computed(() => isOverdue(props.ticket, props.now));
const dueLabel = computed(() => (props.now, formatDue(props.ticket)));
</script>

<template>
    <div class="card" :class="{ 'card-collapsed': isCollapsed, 'card-overdue': overdue && !isCollapsed }">
        <div v-if="overdue && !isCollapsed" class="overdue-tag">Überfällig</div>

        <div class="card-head">
            <a class="ticket-no" :href="ticketPageHash(ticket.number)" title="Ticket öffnen">{{ ticket.number }}</a>
            <button
                v-if="canChangeStatus"
                class="card-edit"
                :disabled="!isOnline"
                aria-label="Status ändern"
                @click="$emit('change-status', ticket)"
            >
                <StatusIcon />
            </button>
        </div>

        <div class="bike-title">
            <span class="color-dot" :style="{ background: ticket.bike.color_hex }" :title="ticket.bike.color"></span>
            <span>{{ brandOf(ticket) }} · <span class="customer">{{ ticket.customer.short_name }}</span></span>
        </div>

        <div v-if="ticket.custom_status" class="sub-status">{{ ticket.custom_status.label }}</div>
        <div v-if="ticket.is_diagnosis && !isCollapsed" class="sub-status">Diagnose</div>
        <div v-if="ticket.status === 'angenommen' && !ticket.has_agreed_work" class="sub-status">Arbeiten fehlen</div>

        <template v-if="!isCollapsed">
            <div v-if="ticket.subject" class="task">{{ ticket.subject }}</div>

            <div class="meta-grid">
                <div class="meta-item">
                    <span class="meta-value">{{ dueLabel }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Mechaniker</span>
                    <span class="meta-value">{{ ticket.mechanic?.name }}</span>
                </div>
            </div>
        </template>
    </div>
</template>

<style scoped>
.sub-status {
    align-self: flex-start;
    padding: 3px 10px;
    border: 2px solid var(--dark);
    border-radius: 999px;
    font-size: 20px;
    font-weight: 700;
}

.card {
    background: var(--white);
    border: 3px solid var(--dark);
    border-radius: 14px;
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
}

.card-overdue {
    border: 6px solid var(--danger);
}

.card-collapsed {
    padding: 10px 14px;
}

.card-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    min-height: 48px;
}

.ticket-no {
    text-decoration: underline;
    text-underline-offset: 4px;
    font-size: 26px;
    font-weight: 800;
    letter-spacing: 0.5px;
    color: var(--petrol);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.bike-title {
    font-size: 24px;
    font-weight: 800;
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.customer {
    font-weight: 600;
    color: var(--muted);
}

.color-dot {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: 2px solid var(--dark);
    flex-shrink: 0;
}

.task {
    font-size: 28px;
    line-height: 1.2;
    overflow-wrap: break-word;
    font-weight: 700;
    background: var(--cream);
    border-radius: 8px;
    padding: 8px 10px;
}

.card-edit {
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--border);
    border-radius: 10px;
    background: var(--white);
    color: var(--dark);
    cursor: pointer;
    transition: transform 0.1s, background 0.15s;
}

.card-edit:active {
    transform: scale(0.95);
    background: var(--cream);
}

.card-edit:disabled {
    opacity: 0.4;
    cursor: default;
}

.card-edit svg {
    width: 24px;
    height: 24px;
}

.overdue-tag {
    align-self: flex-start;
    background: var(--danger);
    color: var(--white);
    font-size: 20px;
    font-weight: 800;
    line-height: 1.2;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-radius: 8px;
    padding: 4px 12px;
}

.meta-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 8px;
}

.meta-item {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 2px;
    min-width: 0;
    min-height: 64px;
    background: var(--cream);
    border: 3px solid var(--dark);
    border-radius: 10px;
    padding: 6px 8px;
}

.meta-label {
    font-size: 18px;
    font-weight: 700;
    line-height: 1.1;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: var(--muted);
}

.meta-value {
    font-size: 28px;
    font-weight: 800;
    line-height: 1.15;
    overflow-wrap: break-word;
}
</style>
