<script setup>
import { ref } from 'vue';
import AgreedWorkModal from '../modals/AgreedWorkModal.vue';
import { adjustWork } from '../../api/ticketApi.js';
import { centsToInput, formatCents, inputToCents } from '../../utils/priceUtils.js';

/** Agreed work on the ticket page. Only the owner lowers prices or drops lines; the agreed price stays visible. */
const props = defineProps({
    // Ticket page data, with items, has_agreed_work, agreed_cents and current_cents.
    ticket: { type: Object, required: true },
    user: { type: Object, required: true },
    isOnline: { type: Boolean, required: true },
    // Opens the dialog straight away, after a new ticket for a bike that is here.
    startOpen: { type: Boolean, default: false },
});

const emit = defineEmits(['updated']);

const isModalOpen = ref(props.startOpen && !props.ticket.has_agreed_work);
const editedItemId = ref(null);
const price = ref('');
const isBusy = ref(false);
const errorMessage = ref('');

function startEditing(item) {
    editedItemId.value = item.id;
    price.value = centsToInput(item.price_cents);
    errorMessage.value = '';
}

async function adjust(item, priceCents, removed) {
    if (priceCents === null) {
        errorMessage.value = 'Bitte einen gültigen Preis eingeben.';

        return;
    }
    isBusy.value = true;
    errorMessage.value = '';
    try {
        emit('updated', await adjustWork(item.id, priceCents, removed));
        editedItemId.value = null;
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isBusy.value = false;
    }
}

function onAgreed(ticket) {
    isModalOpen.value = false;
    emit('updated', ticket);
}
</script>

<template>
    <section class="panel">
        <h2>Vereinbarte Arbeiten</h2>

        <template v-if="!ticket.has_agreed_work">
            <p class="reasons">Noch keine Arbeiten und Preise vereinbart.</p>
            <button
                v-if="user.can.edit_tickets && ticket.status !== 'abgeholt'"
                type="button"
                class="btn-save btn-agree"
                :disabled="!isOnline"
                @click="isModalOpen = true"
            >
                Arbeiten festlegen
            </button>
        </template>

        <template v-if="ticket.items.length">
            <ul>
                <li v-for="item in ticket.items" :key="item.id">
                    <div class="line">
                        <span :class="{ dropped: item.removed }">{{ item.label }}<small v-if="item.is_extra">Zusatzarbeit, vom Kunden freigegeben</small></span>
                        <span class="price">
                            <s v-if="item.is_reduced">{{ formatCents(item.agreed_price_cents) }}</s>
                            {{ item.removed ? 'entfällt' : formatCents(item.price_cents) }}
                        </span>
                        <button
                            v-if="user.can.adjust_agreed_work && !item.is_credit && ticket.status !== 'abgeholt' && editedItemId !== item.id"
                            type="button"
                            class="btn-cancel"
                            :disabled="!isOnline"
                            @click="startEditing(item)"
                        >
                            Anpassen
                        </button>
                    </div>
                    <div v-if="editedItemId === item.id" class="edit">
                        <label :for="`item-price-${item.id}`">Neuer Preis (höchstens {{ formatCents(item.agreed_price_cents) }})</label>
                        <input :id="`item-price-${item.id}`" v-model="price" inputmode="decimal" />
                        <div class="buttons">
                            <button type="button" class="btn-cancel" @click="editedItemId = null">Abbrechen</button>
                            <button v-if="!item.removed" type="button" class="btn-cancel" :disabled="isBusy || !isOnline" @click="adjust(item, item.price_cents, true)">Streichen</button>
                            <button type="button" class="btn-save" :disabled="isBusy || !isOnline" @click="adjust(item, inputToCents(price), false)">Speichern</button>
                        </div>
                    </div>
                </li>
            </ul>
            <p class="total"><span>Summe</span><span>{{ formatCents(ticket.current_cents) }}</span></p>
            <p v-if="ticket.current_cents !== ticket.agreed_cents" class="muted">Ursprünglich vereinbart: {{ formatCents(ticket.agreed_cents) }}</p>
        </template>
        <p v-if="errorMessage" class="error" role="alert">{{ errorMessage }}</p>

        <AgreedWorkModal
            :open="isModalOpen"
            :ticket-id="ticket.id"
            :allow-custom-labour="user.can.adjust_agreed_work"
            :is-online="isOnline"
            @close="isModalOpen = false"
            @agreed="onAgreed"
        />
    </section>
</template>

<style scoped>
.btn-agree {
    flex: none;
}

li {
    padding: 8px 0;
    font-size: 20px;
}

li + li {
    border-top: 1px dashed var(--border);
}

.line {
    display: flex;
    align-items: center;
    gap: 12px;
}

.line > span:first-child {
    flex: 1;
    min-width: 0;
}

.line .btn-cancel {
    flex: none;
    min-height: 48px;
    padding: 6px 12px;
    font-size: 18px;
}

.dropped {
    text-decoration: line-through;
}

small {
    display: block;
    font-size: 17px;
    color: var(--muted);
}

.price {
    white-space: nowrap;
    font-weight: 700;
}

.price s {
    margin-right: 6px;
    font-weight: 600;
    color: var(--muted);
}

.edit {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 8px;
}

.edit label {
    font-size: 18px;
    font-weight: 700;
}

.edit input {
    min-height: 50px;
    padding: 6px 12px;
    font-size: 22px;
    background: var(--white);
    border: 2px solid var(--dark);
    border-radius: 10px;
}

.buttons {
    display: flex;
    gap: 10px;
}

.buttons button {
    padding: 12px;
    font-size: 20px;
}

.total {
    display: flex;
    justify-content: space-between;
    padding-top: 8px;
    border-top: 3px solid var(--dark);
    font-size: 22px;
    font-weight: 800;
}

.muted {
    font-size: 18px;
    color: var(--muted);
}

.reasons {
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
</style>
