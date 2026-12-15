<script setup>
import { computed, onMounted, ref } from 'vue';
import BikeEditModal from '../customers/BikeEditModal.vue';
import BikeFields from '../customers/BikeFields.vue';
import CustomerFields from '../customers/CustomerFields.vue';
import CustomerSearch from '../customers/CustomerSearch.vue';
import FormModal from './FormModal.vue';
import MechanicSelect from '../board/MechanicSelect.vue';
import { addBike, createCustomer, fetchBikeOptions } from '../../api/customerApi.js';
import { createTicket } from '../../api/ticketApi.js';
import { useAction } from '../../composables/useAction.js';
import { useBoard } from '../../composables/useBoard.js';
import { useForm } from '../../composables/useForm.js';
import { emptyBike, emptyCustomer, emptyTicket, isBikeComplete, isCustomerComplete } from '../../utils/forms.js';

// `saved` passes the new ticket and whether the bike is here already.
const emit = defineEmits(['close', 'saved']);

const NEW_BIKE = 'new';

const { lastMechanicId } = useBoard();
const { form: newCustomer, fill: fillCustomer } = useForm(emptyCustomer);
const { form: newBike, fill: fillBike } = useForm(emptyBike);
const { form: ticket } = useForm(emptyTicket, { mechanic_id: lastMechanicId.value });
const saving = useAction('ticket.create');

const bikeOptions = ref(null);
// "search": pick an existing customer; "new": enter a phone or walk-in customer.
const customerMode = ref('search');
const selectedCustomer = ref(null);
// A bike id, or NEW_BIKE to enter a bike for this customer.
const bikeChoice = ref(null);
const bikeBeingEdited = ref(null);

const customerBikes = computed(() => selectedCustomer.value?.bikes ?? []);
const isEnteringBike = computed(() => customerMode.value === 'new' || bikeChoice.value === NEW_BIKE);
const selectedBike = computed(() => customerBikes.value.find((bike) => bike.id === bikeChoice.value) ?? null);

const hasCustomer = computed(() =>
    customerMode.value === 'new' ? isCustomerComplete(newCustomer.value) : selectedCustomer.value !== null,
);
const hasBike = computed(() => (isEnteringBike.value ? isBikeComplete(newBike.value) : selectedBike.value !== null));
const canSave = computed(
    () => hasCustomer.value && hasBike.value && ticket.value.mechanic_id !== null && ticket.value.subject.trim() !== '',
);

onMounted(() =>
    saving.run(async () => {
        bikeOptions.value = await fetchBikeOptions();
    }, 'bike.options'),
);

function selectCustomer(customer) {
    selectedCustomer.value = customer;
    // Customers usually own one bike: pick it automatically. Without a bike, enter one.
    if (customer.bikes.length === 1) {
        bikeChoice.value = customer.bikes[0].id;
    } else {
        bikeChoice.value = customer.bikes.length ? null : NEW_BIKE;
    }
    fillBike();
}

function startNewCustomer(searchTerm) {
    const [firstName = '', ...lastNames] = searchTerm.split(/\s+/).filter(Boolean);
    customerMode.value = 'new';
    fillCustomer({ first_name: firstName, last_name: lastNames.join(' ') });
    fillBike();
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

async function saveNewCustomer() {
    const created = await createCustomer({ ...newCustomer.value, bike: newBike.value });
    customerMode.value = 'search';
    selectCustomer(created);
}

async function saveNewBike() {
    const created = await addBike(selectedCustomer.value.id, newBike.value);
    selectedCustomer.value.bikes = [...customerBikes.value, created];
    bikeChoice.value = created.id;
}

async function saveTicket() {
    const { isBikeHere, ...fields } = ticket.value;
    const created = await createTicket({
        ...fields,
        subject: fields.subject.trim(),
        due_at: fields.due_at || emptyTicket().due_at,
        customer_id: selectedCustomer.value.id,
        bike_id: bikeChoice.value,
    });
    lastMechanicId.value = fields.mechanic_id;
    emit('saved', created, isBikeHere);
}

/**
 * Saves the new customer or bike first. The form then switches to the saved one, so trying again
 * after an error never creates them twice.
 */
async function save() {
    if (customerMode.value === 'new' && !(await saving.run(saveNewCustomer, 'customer.save'))) {
        return;
    }
    if (bikeChoice.value === NEW_BIKE && !(await saving.run(saveNewBike, 'bike.save'))) {
        return;
    }
    await saving.run(saveTicket);
}
</script>

<template>
    <FormModal title="Neues Ticket" :saving="saving" :can-save="canSave" @close="emit('close')" @save="save">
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
                <input id="in-tasks" v-model="ticket.subject" type="text" maxlength="255" placeholder="Reifen, Wartung" />
            </div>
            <div class="form-group">
                <label for="in-due">Fertig bis</label>
                <input id="in-due" v-model="ticket.due_at" type="datetime-local" />
            </div>
            <div class="form-group">
                <label for="in-mech">Mechaniker</label>
                <MechanicSelect id="in-mech" v-model="ticket.mechanic_id" placeholder="Mechaniker wählen…" />
            </div>

            <BikeEditModal
                v-if="bikeBeingEdited"
                :bike="bikeBeingEdited"
                :options="bikeOptions"
                @close="bikeBeingEdited = null"
                @saved="onBikeSaved"
            />
        </template>
        <p v-else-if="!saving.error">Wird geladen…</p>
    </FormModal>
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
</style>
