<script setup>
import { computed } from 'vue';
import { COLUMN_ORDER, STATUS_LABELS } from '../../utils/ticketUtils.js';

const props = defineProps({
    activeCount: { type: Number, required: true },
});

const currentFilter = defineModel({ type: String, default: 'alle' });

const filters = computed(() => [
    { value: 'alle', label: `Alle (${props.activeCount})` },
    ...COLUMN_ORDER.map((status) => ({ value: status, label: STATUS_LABELS[status] })),
]);
</script>

<template>
    <div class="filter-bar">
        <button
            v-for="filter in filters"
            :key="filter.value"
            class="filter-btn"
            :class="{ active: currentFilter === filter.value }"
            @click="currentFilter = filter.value"
        >
            {{ filter.label }}
        </button>
    </div>
</template>

<style scoped>
.filter-bar {
    display: flex;
    gap: 10px;
    padding: 16px 28px;
    background: #eae5d9;
    border-bottom: 2px solid var(--border);
    overflow-x: auto;
}

.filter-btn {
    background: var(--white);
    color: var(--dark);
    border: 2px solid var(--border);
    border-radius: 10px;
    padding: 10px 18px;
    font-size: 24px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.filter-btn.active {
    background: var(--dark);
    color: var(--white);
    border-color: var(--dark);
}
</style>
