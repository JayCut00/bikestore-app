<script setup>
import { computed } from 'vue';
import { STATUS_LABELS, formatTimestamp } from '../../utils/ticketUtils.js';

/** Every status the ticket has had, undone ones included, newest first. Time and name are missing for some older changes. */
const props = defineProps({
    // Oldest first: [{ id, status, changed_at, undone_at, changed_by: ?{ name } }]
    changes: { type: Array, required: true },
});

const newestFirst = computed(() => [...props.changes].reverse());

const metaOf = (change) => [formatTimestamp(change.changed_at), change.changed_by?.name].filter(Boolean).join(' · ');
</script>

<template>
    <section class="panel">
        <h2>Statushistorie</h2>
        <p v-if="changes.length === 0" class="muted">Noch keine Statusänderungen.</p>
        <ol v-else class="change-list">
            <li v-for="change in newestFirst" :key="change.id" class="change" :class="{ undone: change.undone_at }">
                <span class="change-status" :class="`status-${change.status}`">{{ STATUS_LABELS[change.status] }}</span>
                <span class="change-meta">{{ metaOf(change) }}</span>
                <span v-if="change.undone_at" class="undone-label">Rückgängig gemacht</span>
            </li>
        </ol>
    </section>
</template>

<style scoped>
.change-list {
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.change {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px 14px;
}

.change-status {
    min-width: 250px;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 20px;
    font-weight: 800;
    text-align: center;
}

.undone .change-status {
    border: 2px dashed var(--dark);
    background: var(--white);
    color: var(--dark);
    text-decoration: line-through;
}

.undone .change-meta {
    color: var(--muted);
}

.undone-label {
    padding: 3px 10px;
    border: 2px solid var(--dark);
    border-radius: 999px;
    font-size: 18px;
    font-weight: 700;
}

.change-meta {
    font-size: 20px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}
</style>
