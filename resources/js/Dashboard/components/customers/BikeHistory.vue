<script setup>
import { ref, watch } from 'vue';
import { fetchBikeHistory } from '../../api/customerApi.js';
import { STATUS_LABELS } from '../../utils/ticketUtils.js';

const props = defineProps({
    bikeId: { type: Number, required: true },
});

const tickets = ref([]);
const isLoading = ref(true);
const errorMessage = ref('');

watch(
    () => props.bikeId,
    async (bikeId) => {
        isLoading.value = true;
        errorMessage.value = '';
        try {
            tickets.value = await fetchBikeHistory(bikeId);
        } catch (error) {
            errorMessage.value = error.message;
        } finally {
            isLoading.value = false;
        }
    },
    { immediate: true },
);

function formatDate(isoDateTime) {
    if (!isoDateTime) {
        return '–';
    }
    const [date] = isoDateTime.split('T');
    const [year, month, day] = date.split('-');

    return `${day}.${month}.${year}`;
}
</script>

<template>
    <section class="history">
        <h3>Reparaturhistorie</h3>
        <p v-if="isLoading" class="history-hint">Wird geladen…</p>
        <p v-else-if="errorMessage" class="history-hint error">{{ errorMessage }}</p>
        <p v-else-if="tickets.length === 0" class="history-hint">Noch keine Reparaturen.</p>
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

.history-hint {
    font-size: 18px;
    color: var(--muted);
}

.history-hint.error {
    color: var(--danger);
}
</style>
