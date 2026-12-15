<script setup>
import { computed } from 'vue';
import TicketCard from './TicketCard.vue';
import { STATUS_LABELS, isOverdue } from '../../utils/ticketUtils.js';

const props = defineProps({
    status: { type: String, required: true },
    tickets: { type: Array, required: true },
    now: { type: Number, required: true },
    isOnline: { type: Boolean, required: true },
    canChangeStatus: { type: Boolean, default: false },
    // When a single status is filtered, cards sit side by side in a grid.
    isFiltered: { type: Boolean, default: false },
});

defineEmits(['change-status']);

const overdueCount = computed(() => props.tickets.filter((ticket) => isOverdue(ticket, props.now)).length);
const overdueLabel = computed(() => `${overdueCount.value} überfällig`);
</script>

<template>
    <section class="column">
        <h2 class="column-head" :class="`status-${status}`">
            <span class="column-title">{{ STATUS_LABELS[status] }}</span>
            <span class="column-badges">
                <span class="column-count">{{ tickets.length }}</span>
                <span v-if="overdueCount" class="column-overdue" :aria-label="overdueLabel">{{ overdueLabel }}</span>
            </span>
        </h2>
        <div class="column-cards" :class="{ 'column-cards-grid': isFiltered }">
            <TicketCard
                v-for="ticket in tickets"
                :key="ticket.id"
                :ticket="ticket"
                :now="now"
                :is-online="isOnline"
                :can-change-status="canChangeStatus"
                @change-status="$emit('change-status', $event)"
            />
        </div>
    </section>
</template>

<style scoped>
.column {
    flex: 1 1 0;
    min-width: 0;
    min-height: 0;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.column-head {
    font-size: 24px;
    font-weight: 800;
    gap: 8px;
    padding: 12px 16px;
    border-radius: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-shrink: 0;
    min-height: 86px;
}

.column-title {
    min-width: 0;
}

.column-badges {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 4px;
    flex-shrink: 0;
}

.column-count {
    background: rgba(255, 255, 255, 0.25);
    border-radius: 999px;
    padding: 2px 12px;
}

.column-overdue {
    background: var(--danger);
    color: var(--white);
    border-radius: 999px;
    padding: 2px 10px;
    font-size: 20px;
    font-weight: 800;
    line-height: 1.2;
    white-space: nowrap;
}

/* Cards scroll inside their own column, so the column heads always stay visible. */
.column-cards {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-width: none;
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-bottom: 12px;
}

.column-cards > * {
    flex-shrink: 0;
}

.column-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 360px));
    align-items: start;
    align-content: start;
}

@media (max-width: 900px) {
    .column {
        min-width: 240px;
    }
}
</style>
