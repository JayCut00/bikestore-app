<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import ErrorMessage from '../feedback/ErrorMessage.vue';
import { searchCustomers } from '../../api/customerApi.js';
import { useAction } from '../../composables/useAction.js';

const emit = defineEmits(['select', 'create']);

const SEARCH_DELAY_MS = 250;

const term = ref('');
const results = ref([]);
const hasSearched = ref(false);
const searching = useAction('customer.search');
let searchTimeout = null;

// Search once typing pauses, so we don't hit the server on every key.
watch(term, (value) => {
    clearTimeout(searchTimeout);
    if (value.trim().length < 2) {
        results.value = [];
        hasSearched.value = false;

        return;
    }
    searchTimeout = setTimeout(() => runSearch(value.trim()), SEARCH_DELAY_MS);
});

const runSearch = (searchTerm) =>
    searching.run(async () => {
        const found = await searchCustomers(searchTerm);
        // Ignore answers to an older search the user has already typed past.
        if (searchTerm === term.value.trim()) {
            results.value = found;
            hasSearched.value = true;
        }
    });

function contactLine(customer) {
    return [customer.phone, customer.email].filter(Boolean).join(' · ');
}

onBeforeUnmount(() => clearTimeout(searchTimeout));
</script>

<template>
    <div class="customer-search">
        <div class="form-group">
            <label for="customer-search">Kunde suchen</label>
            <input
                id="customer-search"
                v-model="term"
                type="search"
                placeholder="Name, Telefon, E-Mail oder Rahmennummer"
                autocomplete="off"
            />
        </div>

        <ErrorMessage :message="searching.error" />
        <p v-if="searching.isBusy" class="muted">Suche…</p>

        <ul v-if="results.length" class="results">
            <li v-for="customer in results" :key="customer.id">
                <button type="button" class="result" @click="emit('select', customer)">
                    <span class="result-name">{{ customer.name }}</span>
                    <span class="result-meta">{{ contactLine(customer) }}</span>
                    <span class="result-meta">{{ customer.bikes.map((bike) => bike.brand).join(', ') || 'Kein Fahrrad' }}</span>
                </button>
            </li>
        </ul>
        <p v-else-if="hasSearched && !searching.isBusy && !searching.error" class="muted">Kein Kunde gefunden.</p>

        <button type="button" class="btn-cancel new-customer" @click="emit('create', term.trim())">+ Neuer Kunde</button>
    </div>
</template>

<style scoped>
.customer-search {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.results {
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 320px;
    overflow-y: auto;
}

.result {
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 2px;
    padding: 10px 14px;
    background: var(--white);
    border: 2px solid var(--border);
    border-radius: 10px;
    text-align: left;
    cursor: pointer;
}

.result:active {
    background: var(--cream);
}

.result-name {
    font-size: 22px;
    font-weight: 800;
}

.result-meta {
    font-size: 16px;
    color: var(--muted);
}

.new-customer {
    flex: none;
}
</style>
