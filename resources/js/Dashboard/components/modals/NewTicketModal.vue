<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import BikeEditModal from '../customers/BikeEditModal.vue';
import BikeFields from '../customers/BikeFields.vue';
import CustomerFields from '../customers/CustomerFields.vue';
import CustomerSearch from '../customers/CustomerSearch.vue';
import { addBike, createCustomer, fetchBikeOptions } from '../../api/customerApi.js';
import { isoDue } from '../../utils/ticketUtils.js';

const props = defineProps({
    open: { type: Boolean, required: true },
    isOnline: { type: Boolean, required: true },
    // Staff who can be assigned as mechanic: [{ id, name }].
    mechanics: { type: Array, required: true },
    isSaving: { type: Boolean, default: false },
    // Message from the server (e.g. validation error) to show in the dialog.
    serverError: { type: String, default: '' },
});

const emit = defineEmits(['close', 'save']);

const NEW_BIKE = 'new';

const bikeOptions = ref(null);
// "search": pick an existing customer; "new": enter a phone or walk-in customer.
const customerMode = ref('search');
const selectedCustomer = ref(null);
const newCustomer = ref(emptyCustomer());
// A bike id, or NEW_BIKE to enter a bike for this customer.
const bikeChoice = ref(null);
const newBike = ref(emptyBike());
const bikeBeingEdited = ref(null);
const ticket = ref(emptyTicket());
const isCreatingCustomer = ref(false);
const localError = ref('');

function emptyCustomer() {
    return { first_name: '', last_name: '', email: '', phone: '', sms_opt_in: false };
}

function emptyBike() {
    return { brand: '', model: '', type: null, color: null };
}

function emptyTicket(mechanicId = null) {
    return { due: isoDue(1, '12:00'), task: '', mechanicId, isBikeHere: true };
}

const errorMessage = computed(() => localError.value || props.serverError);
const isBusy = computed(() => props.isSaving || isCreatingCustomer.value);
const customerBikes = computed(() => selectedCustomer.value?.bikes ?? []);
const isEnteringBike = computed(() => customerMode.value === 'new' || bikeChoice.value === NEW_BIKE);
const selectedBike = computed(() => customerBikes.value.find((bike) => bike.id === bikeChoice.value) ?? null);

const hasBikeBasics = computed(() => newBike.value.brand.trim() !== '' && newBike.value.type && newBike.value.color);
const hasCustomer = computed(() =>
    customerMode.value === 'new'
        ? newCustomer.value.first_name.trim() !== '' &&
          newCustomer.value.last_name.trim() !== '' &&
          (newCustomer.value.email.trim() !== '' || newCustomer.value.phone.trim() !== '')
        : selectedCustomer.value !== null,
);
const hasBike = computed(() => (isEnteringBike.value ? hasBikeBasics.value : selectedBike.value !== null));
const canSave = computed(
    () =>
        props.isOnline &&
        !isBusy.value &&
        hasCustomer.value &&
        hasBike.value &&
        ticket.value.mechanicId !== null &&
        ticket.value.task.trim() !== '',
);

// Start with a clean form each time the modal opens; keep the last chosen mechanic.
watch(
    () => props.open,
    async (isOpen) => {
        if (!isOpen) {
            return;
        }
        customerMode.value = 'search';
        selectedCustomer.value = null;
        newCustomer.value = emptyCustomer();
        bikeChoice.value = null;
        newBike.value = emptyBike();
        ticket.value = emptyTicket(ticket.value.mechanicId);
        localError.value = '';
        try {
            bikeOptions.value = await fetchBikeOptions();
        } catch (error) {
            localError.value = `Auswahllisten konnten nicht geladen werden: ${error.message}`;
        }
    },
);

function selectCustomer(customer) {
    selectedCustomer.value = customer;
    // Customers usually own one bike: pick it automatically. Without a bike, enter one.
    if (customer.bikes.length === 1) {
        bikeChoice.value = customer.bikes[0].id;
    } else {
        bikeChoice.value = customer.bikes.length ? null : NEW_BIKE;
    }
    newBike.value = emptyBike();
}

function startNewCustomer(searchTerm) {
    const [firstName = '', ...lastNames] = searchTerm.split(/\s+/).filter(Boolean);
    customerMode.value = 'new';
    newCustomer.value = { ...emptyCustomer(), first_name: firstName, last_name: lastNames.join(' ') };
    newBike.value = emptyBike();
}

function changeCustomer() {
    customerMode.value = 'search';
    selectedCustomer.value = null;
    bikeChoice.value = null;
}

function onBikeSaved(updatedBike) {
    selectedCustomer.value.bikes = customerBikes.value.map((bike) => (bike.id === updatedBike.id ? updatedBike : bike));
    bikeBeingEdited.value = null;
}

/**
 * Creates the new customer and/or bike first, then hands the ticket to the board.
 * After creating, the form switches to the saved customer, so a retry never creates them twice.
 */
async function save() {
    if (!canSave.value) {
        return;
    }
    isCreatingCustomer.value = true;
    localError.value = '';
    try {
        if (customerMode.value === 'new') {
            const created = await createCustomer({ ...newCustomer.value, bike: newBike.value });
            customerMode.value = 'search';
            selectCustomer(created);
        } else if (bikeChoice.value === NEW_BIKE) {
            const created = await addBike(selectedCustomer.value.id, newBike.value);
            selectedCustomer.value.bikes = [...customerBikes.value, created];
            bikeChoice.value = created.id;
        }
    } catch (error) {
        localError.value = error.message;

        return;
    } finally {
        isCreatingCustomer.value = false;
    }

    emit('save', {
        customer_id: selectedCustomer.value.id,
        bike_id: bikeChoice.value,
        subject: ticket.value.task.trim(),
        mechanic_id: ticket.value.mechanicId,
        due_at: ticket.value.due || isoDue(1, '12:00'),
    }, ticket.value.isBikeHere);
}
</script>

<template>
    <BaseModal :open="open" title="Neues Ticket" @close="emit('close')">
        <template v-if="bikeOptions">
            <!-- Customer -->
            <CustomerSearch
                v-if="customerMode === 'search' && !selectedCustomer"
                @select="selectCustomer"
                @create="startNewCustomer"
            />
            <div v-else-if="selectedCustomer" class="chosen">
                <div>
                    <span class="chosen-label">Kunde</span>
                    <span class="chosen-name">{{ selectedCustomer.name }}</span>
                </div>
                <button type="button" class="btn-link" @click="changeCustomer">ändern</button>
            </div>
            <template v-else>
                <div class="section-head">
                    <h3>Neuer Kunde</h3>
                    <button type="button" class="btn-link" @click="changeCustomer">zurück zur Suche</button>
                </div>
                <CustomerFields v-model="newCustomer" />
            </template>

            <!-- Bike -->
            <div v-if="selectedCustomer" class="form-group">
                <label for="in-bike">Fahrrad</label>
                <div class="bike-row">
                    <select id="in-bike" v-model="bikeChoice">
                        <option :value="null" disabled>Fahrrad wählen…</option>
                        <option v-for="bike in customerBikes" :key="bike.id" :value="bike.id">
                            {{ bike.brand }} {{ bike.model ?? '' }} ({{ bike.color }})
                        </option>
                        <option :value="NEW_BIKE">+ Anderes Fahrrad</option>
                    </select>
                    <button
                        v-if="selectedBike"
                        type="button"
                        class="btn-cancel btn-edit-bike"
                        @click="bikeBeingEdited = selectedBike"
                    >
                        Details
                    </button>
                </div>
            </div>
            <template v-if="isEnteringBike">
                <h3>Fahrrad</h3>
                <BikeFields v-model="newBike" :options="bikeOptions" id-prefix="new-bike" />
            </template>

            <!-- Ticket -->
            <div class="bike-here">
                <label><input v-model="ticket.isBikeHere" type="radio" name="bike-here" :value="true" /> Fahrrad ist hier</label>
                <label><input v-model="ticket.isBikeHere" type="radio" name="bike-here" :value="false" /> Fahrrad kommt noch (Anruf)</label>
                <p>{{ ticket.isBikeHere ? 'Im nächsten Schritt legst du Arbeiten und Preise fest.' : 'Arbeiten und Preise werden festgelegt, wenn das Fahrrad da ist.' }}</p>
            </div>
            <div class="form-group">
                <label for="in-tasks">Aufgabenbeschreibung</label>
                <input id="in-tasks" v-model="ticket.task" type="text" placeholder="Reifen, Wartung" />
            </div>
            <div class="form-group">
                <label for="in-due">Fertig bis</label>
                <input id="in-due" v-model="ticket.due" type="datetime-local" />
            </div>
            <div class="form-group">
                <label for="in-mech">Mechaniker</label>
                <select id="in-mech" v-model="ticket.mechanicId">
                    <option :value="null" disabled>Mechaniker wählen…</option>
                    <option v-for="mechanic in mechanics" :key="mechanic.id" :value="mechanic.id">
                        {{ mechanic.name }}
                    </option>
                </select>
            </div>

            <BikeEditModal
                :bike="bikeBeingEdited"
                :options="bikeOptions"
                @close="bikeBeingEdited = null"
                @saved="onBikeSaved"
            />
        </template>
        <p v-else-if="!errorMessage">Wird geladen…</p>

        <p v-if="errorMessage" class="server-error" role="alert">{{ errorMessage }}</p>

        <template #buttons>
            <button type="button" class="btn-cancel" @click="emit('close')">Abbrechen</button>
            <button type="button" class="btn-save" :disabled="!canSave" @click="save">
                {{ isBusy ? 'Speichert…' : 'Speichern' }}
            </button>
        </template>
    </BaseModal>
</template>

<style scoped>
h3 {
    font-size: 22px;
    color: var(--petrol);
}

.section-head,
.chosen {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.chosen {
    padding: 10px 14px;
    background: var(--white);
    border: 3px solid var(--dark);
    border-radius: 10px;
}

.chosen-label {
    display: block;
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--muted);
}

.chosen-name {
    font-size: 24px;
    font-weight: 800;
}

.btn-link {
    background: none;
    border: none;
    color: var(--petrol);
    font-size: 20px;
    font-weight: 700;
    text-decoration: underline;
    cursor: pointer;
}

.bike-here {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 24px;
    font-size: 20px;
}

.bike-here label {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 48px;
    font-weight: 700;
}

.bike-here input {
    width: 26px;
    height: 26px;
}

.bike-here p {
    font-size: 18px;
    color: var(--muted);
}

.bike-row {
    display: flex;
    gap: 10px;
}

.bike-row select {
    flex: 1;
    min-width: 0;
}

.btn-edit-bike {
    flex: none;
}

.server-error {
    font-size: 18px;
    font-weight: 700;
    color: var(--danger);
}
</style>
