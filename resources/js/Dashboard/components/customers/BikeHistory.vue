<script setup>
import { ref, watch } from 'vue';
import ErrorMessage from '../feedback/ErrorMessage.vue';
import { fetchBikeHistory } from '../../api/customerApi.js';
import { useAction } from '../../composables/useAction.js';
import { STATUS_LABELS, formatDate } from '../../utils/ticketUtils.js';

const props = defineProps({
    bikeId: { type: Number, required: true },
});

const tickets = ref([]);
const loading = useAction('bike.history');

watch(
    () => props.bikeId,
    (bikeId) =>
        loading.run(async () => {
            tickets.value = await fetchBikeHistory(bikeId);
        }),
    { immediate: true },
);
</script>

<template>
    <section class="history">
        <h3>Reparaturhistorie</h3>
        <p v-if="loading.isBusy" class="muted">Wird geladen…</p>
        <ErrorMessage v-else-if="loading.error" :message="loading.error" />
        <p v-else-if="tickets.length === 0" class="muted">Noch keine Reparaturen.</p>
        <ol v-else class="history-list">
            <li v-for="ticket in tickets" :key="ticket.id" class="history-item">
                <span class="history-number">{{ ticket.number }}</span>
                <span class="history-subject">{{ ticket.subject }}</span>
                <span class="history-meta">
                    {{ formatDate(ticket.created_at) }} · {{ ticket.mechanic?.name }} · {{ STATUS_LABELS[ticket.status] }}
                </span>
            </li>
        </ol>
    </section>
</template>

<style scoped>
.history {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

h3 {
    font-size: 22px;
    color: var(--petrol);
}

.history-list {
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 260px;
    overflow-y: auto;
}

.history-item {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 2px 12px;
    padding: 8px 12px;
    background: var(--white);
    border: 2px solid var(--border);
    border-radius: 10px;
}

.history-number {
    font-size: 18px;
    font-weight: 800;
    color: var(--petrol);
    font-variant-numeric: tabular-nums;
}

.history-subject {
    font-size: 18px;
    font-weight: 700;
}

.history-meta {
    grid-column: 1 / -1;
    font-size: 16px;
    color: var(--muted);
}
</style>
