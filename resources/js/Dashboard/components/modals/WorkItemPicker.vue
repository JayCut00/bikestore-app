<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { fetchServices } from '../../api/serviceApi.js';
import { centsToInput, formatCents, formatServicePrice, inputToCents } from '../../utils/priceUtils.js';

/**
 * Picks work from the price list, parts and custom labour. Used for the work agreed at drop-off
 * and for extra work; the parent renders it fresh each time its dialog opens.
 */
const props = defineProps({
    // Extra work also asks about safety and can credit a diagnosis.
    isExtraWork: { type: Boolean, default: false },
    allowCustomLabour: { type: Boolean, default: true },
});

// { items: payload for the server, isValid }
const emit = defineEmits(['change']);

const services = ref([]);
const searchTerm = ref('');
const items = ref([]);
const creditIds = ref([]);
const loadError = ref('');
let nextKey = 0;

onMounted(async () => {
    try {
        services.value = (await fetchServices()).filter((service) => service.active);
    } catch (error) {
        loadError.value = `Preisliste konnte nicht geladen werden: ${error.message}`;
    }
});

const creditServices = computed(() => services.value.filter((service) => service.credited_on_repair));

const groups = computed(() => {
    const term = searchTerm.value.trim().toLowerCase();
    const matches = services.value.filter((service) => `${service.name} ${service.category}`.toLowerCase().includes(term));

    return [...new Set(matches.map((service) => service.category))].map((category) => ({
        category,
        services: matches.filter((service) => service.category === category),
    }));
});

function addService(service) {
    items.value.push({
        key: nextKey++,
        type: 'service',
        service,
        quantity: 1,
        price: service.price_type === 'from' ? centsToInput(service.price_cents) : '',
        safety: service.safety_relevance === 'depends' ? (props.isExtraWork ? null : false) : service.safety_relevance === 'yes',
    });
}

function addOwnItem(type) {
    items.value.push({ key: nextKey++, type, name: '', quantity: 1, price: '', safety: false, motor: false });
}

/** The same calculation as Service::priceForQuantity; the server has the final say. */
function listPrice(service, quantity) {
    if (service.price_type === 'hourly') {
        return Math.round((service.price_cents * quantity) / 4);
    }

    return service.price_cents + (quantity - 1) * (service.additional_unit_price_cents ?? service.price_cents);
}

/** Line total in cents, or null while the price is missing or below the minimum. */
function lineTotal(item) {
    const quantity = Number(item.quantity);
    if (!Number.isInteger(quantity) || quantity < 1 || quantity > 99) {
        return null;
    }
    if (item.type === 'service' && item.service.price_type !== 'from') {
        return listPrice(item.service, quantity);
    }
    const cents = inputToCents(item.price);
    if (item.type === 'service') {
        return cents !== null && cents >= listPrice(item.service, quantity) ? cents : null;
    }
    if (!cents) {
        return null;
    }

    return item.type === 'part' ? cents * quantity : cents;
}

const isTruingTwice = computed(() => {
    const names = items.value.filter((item) => item.type === 'service').map((item) => item.service.name);

    return names.some((name) => /speiche wechseln/i.test(name)) && names.some((name) => /laufrad zentrieren/i.test(name));
});

const total = computed(
    () =>
        items.value.reduce((sum, item) => sum + (lineTotal(item) ?? 0), 0) -
        creditServices.value.filter((service) => creditIds.value.includes(service.id)).reduce((sum, service) => sum + service.price_cents, 0),
);

const isValid = computed(
    () =>
        items.value.length > 0 &&
        items.value.every((item) => lineTotal(item) !== null && item.safety !== null && (item.type === 'service' || item.name.trim())),
);

function payloadFor(item) {
    if (item.type === 'service') {
        return {
            type: 'service',
            service_id: item.service.id,
            quantity: item.quantity,
            price_cents: item.service.price_type === 'from' ? inputToCents(item.price) : null,
            safety_critical: item.safety,
        };
    }

    return {
        type: item.type,
        name: item.name.trim(),
        quantity: item.quantity,
        price_cents: inputToCents(item.price),
        safety_critical: item.safety,
        concerns_motor_or_battery: item.motor,
    };
}

watch(
    [items, creditIds],
    () =>
        emit('change', {
            items: isValid.value ? [...items.value.map(payloadFor), ...creditIds.value.map((id) => ({ type: 'credit', service_id: id }))] : [],
            isValid: isValid.value,
        }),
    { deep: true },
);
</script>

<template>
    <div class="layout">
        <div class="column">
            <div class="form-group">
                <label for="extra-search">Leistung aus der Preisliste</label>
                <input id="extra-search" v-model="searchTerm" type="search" placeholder="Suchen…" />
            </div>
            <div class="service-list">
                <template v-for="group in groups" :key="group.category">
                    <p class="category">{{ group.category }}</p>
                    <button v-for="service in group.services" :key="service.id" type="button" class="service" @click="addService(service)">
                        <span>+ {{ service.name }}</span>
                        <span class="service-price">{{ formatServicePrice(service) }}</span>
                    </button>
                </template>
            </div>
            <div class="own-items">
                <button type="button" class="btn-cancel" @click="addOwnItem('part')">+ Ersatzteil</button>
                <button v-if="allowCustomLabour" type="button" class="btn-cancel" @click="addOwnItem('custom_labour')">+ Eigene Arbeit</button>
            </div>
        </div>

        <div class="column">
            <p v-if="!items.length" class="muted">Noch nichts ausgewählt.</p>
            <div v-for="(item, index) in items" :key="item.key" class="item">
                <div class="item-head">
                    <strong v-if="item.type === 'service'">{{ item.service.name }}</strong>
                    <strong v-else>{{ item.type === 'part' ? 'Ersatzteil' : 'Eigene Arbeit' }}</strong>
                    <span>{{ lineTotal(item) === null ? '–' : formatCents(lineTotal(item)) }}</span>
                    <button type="button" class="btn-remove" aria-label="Entfernen" @click="items.splice(index, 1)">✕</button>
                </div>
                <div class="item-fields">
                    <label v-if="item.type !== 'service'" class="wide">
                        Bezeichnung
                        <input v-model="item.name" maxlength="80" />
                    </label>
                    <label v-if="item.type !== 'custom_labour'">
                        {{ item.type === 'service' && item.service.price_type === 'hourly' ? 'Viertelstunden' : 'Anzahl' }}
                        <input v-model.number="item.quantity" type="number" min="1" max="99" />
                    </label>
                    <label v-if="item.type !== 'service' || item.service.price_type === 'from'">
                        {{ item.type === 'part' ? 'Preis pro Stück (€)' : 'Preis gesamt (€)' }}
                        <input v-model="item.price" inputmode="decimal" placeholder="0,00" />
                    </label>
                </div>
                <p v-if="item.type === 'service' && item.service.price_type === 'from' && lineTotal(item) === null" class="warning">
                    Mindestens {{ formatCents(listPrice(item.service, Number(item.quantity) || 1)) }}
                </p>
                <p v-if="item.service?.quantity_hint && item.quantity > item.service.hint_above_quantity" class="warning">
                    {{ item.service.quantity_hint }}
                </p>
                <div v-if="isExtraWork && item.service?.safety_relevance === 'depends'" class="choice">
                    <span>Hier sicherheitsrelevant?</span>
                    <label><input v-model="item.safety" type="radio" :name="`safety-${item.key}`" :value="true" /> Ja</label>
                    <label><input v-model="item.safety" type="radio" :name="`safety-${item.key}`" :value="false" /> Nein</label>
                </div>
                <p v-if="item.service?.remark" class="muted">Intern: {{ item.service.remark }}</p>
                <div v-if="isExtraWork && item.type !== 'service'" class="choice">
                    <label><input v-model="item.safety" type="checkbox" /> Sicherheitsrelevant</label>
                    <label><input v-model="item.motor" type="checkbox" /> E-Bike-Motor/Akku</label>
                </div>
            </div>
            <p v-if="isTruingTwice" class="warning">Zentrieren ist bei „Speiche wechseln“ schon enthalten.</p>

            <div v-if="isExtraWork && creditServices.length" class="choice">
                <label v-for="service in creditServices" :key="service.id">
                    <input v-model="creditIds" type="checkbox" :value="service.id" />
                    {{ service.name }} anrechnen (−{{ formatCents(service.price_cents) }})
                </label>
            </div>

            <p class="total"><span>Summe inkl. MwSt.</span><span>{{ formatCents(total) }}</span></p>

            <slot />
        </div>
    </div>
    <p v-if="loadError" class="error" role="alert">{{ loadError }}</p>
</template>

<style scoped>
.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr);
    gap: 24px;
}

.column {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
}

.service-list {
    max-height: 52vh;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.category {
    margin-top: 8px;
    font-size: 18px;
    font-weight: 700;
    color: var(--petrol);
}

.service {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    min-height: 52px;
    flex-shrink: 0;
    padding: 8px 12px;
    font-size: 20px;
    font-weight: 700;
    text-align: left;
    background: var(--white);
    border: 2px solid var(--border);
    border-radius: 10px;
    cursor: pointer;
}

.service-price {
    font-size: 18px;
    font-weight: 600;
    text-align: right;
    color: var(--muted);
}

.own-items {
    display: flex;
    gap: 10px;
}

.own-items .btn-cancel {
    padding: 10px;
    font-size: 20px;
}

.item {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 12px;
    background: var(--white);
    border: 2px solid var(--dark);
    border-radius: 12px;
}

.item-head {
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 800;
}

.item-head strong {
    flex: 1;
    min-width: 0;
}

.btn-remove {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    border: 2px solid var(--border);
    border-radius: 10px;
    background: var(--white);
    cursor: pointer;
}

.item-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.item-fields label {
    display: flex;
    flex-direction: column;
    min-width: 0;
    font-size: 18px;
    font-weight: 700;
}

.item-fields .wide {
    grid-column: 1 / -1;
}

.item-fields input {
    width: 100%;
    min-height: 50px;
    padding: 6px 12px;
    font-size: 22px;
    background: var(--white);
    border: 2px solid var(--dark);
    border-radius: 10px;
}

.choice {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 20px;
    font-size: 20px;
    font-weight: 700;
}

.choice label {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 48px;
}

.choice input {
    width: 26px;
    height: 26px;
}

.total {
    display: flex;
    justify-content: space-between;
    padding-top: 10px;
    border-top: 3px solid var(--dark);
    font-size: 26px;
    font-weight: 800;
}

.muted {
    font-size: 18px;
    color: var(--muted);
}

.warning {
    padding-left: 10px;
    border-left: 4px solid var(--orange);
    font-size: 20px;
    font-weight: 700;
}

.error {
    font-size: 20px;
    font-weight: 700;
    color: var(--danger);
}

@media (max-width: 900px) {
    .layout {
        grid-template-columns: 1fr;
    }
}
</style>
