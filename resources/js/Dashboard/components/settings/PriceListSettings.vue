<script setup>
import { computed, onMounted, ref } from 'vue';
import ServiceModal from '../modals/ServiceModal.vue';
import { fetchServices, updateService } from '../../api/serviceApi.js';
import { formatServicePrice } from '../../utils/priceUtils.js';

const props = defineProps({
    isOnline: { type: Boolean, required: true },
});

const emit = defineEmits(['back']);

const services = ref([]);
const isLoading = ref(true);
const errorMessage = ref('');
const searchTerm = ref('');
const isModalOpen = ref(false);
const editedService = ref(null);
// Id of the service being switched on or off.
const togglingId = ref(null);

// Categories keep the order of the price list.
const categories = computed(() => [...new Set(services.value.map((service) => service.category))]);

const groups = computed(() => {
    const term = searchTerm.value.trim().toLowerCase();
    const matches = services.value.filter((service) => `${service.name} ${service.description ?? ''}`.toLowerCase().includes(term));

    return categories.value
        .map((category) => ({ category, services: matches.filter((service) => service.category === category) }))
        .filter((group) => group.services.length);
});

async function load() {
    isLoading.value = true;
    errorMessage.value = '';
    try {
        services.value = await fetchServices();
    } catch (error) {
        errorMessage.value = `Preisliste konnte nicht geladen werden: ${error.message}`;
    } finally {
        isLoading.value = false;
    }
}

onMounted(load);

function openModal(service = null) {
    editedService.value = service;
    isModalOpen.value = true;
}

function putInList(saved) {
    const index = services.value.findIndex((service) => service.id === saved.id);
    if (index === -1) {
        services.value.push(saved);
    } else {
        services.value[index] = saved;
    }
}

function onSaved(saved) {
    putInList(saved);
    isModalOpen.value = false;
}

async function toggleActive(service) {
    togglingId.value = service.id;
    errorMessage.value = '';
    try {
        putInList(await updateService(service.id, { ...service, active: !service.active }));
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        togglingId.value = null;
    }
}
</script>

<template>
    <section class="price-list board-page">
        <div class="head">
            <button type="button" class="btn-plain" @click="emit('back')">← Board</button>
            <h1>Preisliste</h1>
            <input v-model="searchTerm" type="search" class="search" placeholder="Leistung suchen…" aria-label="Leistung suchen" />
            <button type="button" class="btn-add" :disabled="!isOnline" @click="openModal()">+ Neue Leistung</button>
        </div>
        <p class="hint">Arbeitspreise inkl. 19 % MwSt. Teile werden extra berechnet, außer bei „Teile inklusive“.</p>
        <div v-if="errorMessage" class="error" role="alert">
            {{ errorMessage }}
            <button v-if="!services.length" type="button" class="btn-plain" @click="load">Erneut versuchen</button>
        </div>
        <p v-if="isLoading">Preisliste wird geladen…</p>
        <p v-else-if="services.length && !groups.length">Keine Leistung gefunden.</p>

        <section v-for="group in groups" :key="group.category" class="panel">
            <h2>{{ group.category }}</h2>
            <ul>
                <li v-for="service in group.services" :key="service.id" :class="{ inactive: !service.active }">
                    <div class="info">
                        <p class="name">{{ service.name }}</p>
                        <p v-if="service.description" class="description">{{ service.description }}</p>
                        <p class="tags">
                            <span v-if="!service.active" class="tag">Inaktiv</span>
                            <span v-if="service.parts_included" class="tag">Teile inklusive</span>
                            <span v-if="service.safety_relevance !== 'no'" class="tag">Sicherheitsrelevant: {{ service.safety_relevance_label }}</span>
                            <span v-if="service.credited_on_repair" class="tag">Wird angerechnet</span>
                            <span v-if="service.concerns_motor_or_battery" class="tag">Motor/Akku</span>
                        </p>
                        <p v-if="service.remark" class="description">Intern: {{ service.remark }}</p>
                    </div>
                    <span class="price">{{ formatServicePrice(service) }}</span>
                    <div class="actions">
                        <button type="button" class="btn-plain" :disabled="!isOnline" @click="openModal(service)">Bearbeiten</button>
                        <button type="button" class="btn-plain" :disabled="!isOnline || togglingId !== null" @click="toggleActive(service)">
                            {{ service.active ? 'Deaktivieren' : 'Aktivieren' }}
                        </button>
                    </div>
                </li>
            </ul>
        </section>

        <ServiceModal
            :open="isModalOpen"
            :service="editedService"
            :categories="categories"
            :is-online="isOnline"
            @close="isModalOpen = false"
            @saved="onSaved"
        />
    </section>
</template>

<style scoped>
.price-list {
    padding: 20px;
}

.price-list > * + * {
    margin-top: 16px;
}

.head {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.head h1 {
    font-size: 32px;
    font-weight: 800;
    color: var(--petrol);
}

.search {
    flex: 1;
    min-width: 220px;
    min-height: 52px;
    padding: 8px 14px;
    font-size: 22px;
    background: var(--white);
    border: 2px solid var(--dark);
    border-radius: 10px;
}

.btn-plain,
.btn-add {
    min-height: 48px;
    padding: 8px 16px;
    font-size: 20px;
    font-weight: 700;
    border: 2px solid var(--dark);
    border-radius: 10px;
    background: var(--white);
    cursor: pointer;
}

.btn-add {
    border-color: var(--orange);
    background: var(--orange);
    color: var(--white);
}

.btn-plain:disabled,
.btn-add:disabled {
    opacity: 0.4;
    cursor: default;
}

.hint,
.description {
    font-size: 20px;
    color: var(--muted);
}

.error {
    font-size: 22px;
    font-weight: 700;
    color: var(--danger);
}

li {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto 330px;
    align-items: center;
    gap: 20px;
    padding: 12px 0;
    border-top: 2px solid var(--border);
}

li.inactive .info,
li.inactive .price {
    opacity: 0.55;
}

.name,
.price {
    font-weight: 800;
}

.price {
    text-align: right;
}

.tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.tag {
    margin-top: 4px;
    padding: 2px 10px;
    border: 2px solid var(--border);
    border-radius: 999px;
    font-size: 18px;
    font-weight: 700;
}

.actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

@media (max-width: 900px) {
    li {
        grid-template-columns: 1fr;
    }

    .price {
        text-align: left;
    }

    .actions {
        justify-content: flex-start;
    }
}
</style>
