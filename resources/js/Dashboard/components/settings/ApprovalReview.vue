<script setup>
import { computed, onMounted, ref } from 'vue';
import { fetchApprovalSettings, updateApprovalSettings } from '../../api/approvalApi.js';
import { centsToInput, formatCents, inputToCents } from '../../utils/priceUtils.js';
import { brandOf, ticketPageHash } from '../../utils/ticketUtils.js';

/** Owner only: extra work waiting for his check, the rules that decide what he gets to see, and the parts delay SMS. */
const props = defineProps({
    proposals: { type: Array, required: true },
    isOnline: { type: Boolean, required: true },
});

const emit = defineEmits(['back']);

const form = ref(null);
const isSaving = ref(false);
const errorMessage = ref('');
const savedMessage = ref('');

function showSettings(settings) {
    form.value = { ...settings, partLimit: centsToInput(settings.part_limit_cents), totalLimit: centsToInput(settings.total_limit_cents) };
}

onMounted(async () => {
    try {
        showSettings(await fetchApprovalSettings());
    } catch (error) {
        errorMessage.value = error.message;
    }
});

const limits = computed(() => ({ part: inputToCents(form.value.partLimit), total: inputToCents(form.value.totalLimit) }));

async function save() {
    isSaving.value = true;
    errorMessage.value = '';
    savedMessage.value = '';
    try {
        showSettings(
            await updateApprovalSettings({
                part_limit_cents: limits.value.part,
                total_limit_cents: limits.value.total,
                review_apprentice: form.value.review_apprentice,
                review_motor_or_battery: form.value.review_motor_or_battery,
                sms_parts_delay: form.value.sms_parts_delay,
            }),
        );
        savedMessage.value = 'Gespeichert. Regeln gelten für neue Vorschläge.';
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <section class="review board-page">
        <div class="head">
            <button type="button" class="btn-back" @click="emit('back')">← Board</button>
            <h1>Zusatzarbeiten prüfen</h1>
        </div>

        <section class="panel">
            <p v-if="!proposals.length">Nichts zu prüfen.</p>
            <a v-for="proposal in proposals" :key="proposal.id" class="proposal" :href="ticketPageHash(proposal.ticket.number)">
                <span class="number">{{ proposal.ticket.number }}</span>
                <span class="info">
                    {{ brandOf(proposal.ticket) }} · {{ proposal.ticket.customer.short_name }}
                    <small>{{ proposal.proposed_by }}: {{ proposal.review_reasons.join(', ') }}</small>
                </span>
                <strong>{{ formatCents(proposal.total_cents) }}</strong>
            </a>
        </section>

        <section v-if="form" class="panel">
            <h2>Wann möchte ich vorher prüfen?</h2>
            <div class="limits">
                <div class="form-group">
                    <label for="limit-part">Einzelnes Ersatzteil über (€)</label>
                    <input id="limit-part" v-model="form.partLimit" inputmode="decimal" />
                </div>
                <div class="form-group">
                    <label for="limit-total">Zusatzarbeiten pro Ticket über (€)</label>
                    <input id="limit-total" v-model="form.totalLimit" inputmode="decimal" />
                </div>
            </div>
            <label class="check"><input v-model="form.review_apprentice" type="checkbox" /> Von Azubi erfasst</label>
            <label class="check"><input v-model="form.review_motor_or_battery" type="checkbox" /> E-Bike-Motor oder Akku</label>
            <p class="muted">Arbeiten, die nicht in der Preisliste stehen, kommen immer zuerst zu dir.</p>
            <h2>SMS an Kunden</h2>
            <label class="check"><input v-model="form.sms_parts_delay" type="checkbox" /> Bescheid geben, wenn Teile länger als 3 Tage dauern</label>
            <div class="save-row">
                <span v-if="savedMessage">{{ savedMessage }}</span>
                <button type="button" class="btn-save" :disabled="!isOnline || isSaving || limits.part === null || limits.total === null" @click="save">
                    {{ isSaving ? 'Speichert…' : 'Speichern' }}
                </button>
            </div>
        </section>
        <p v-if="errorMessage" class="error" role="alert">{{ errorMessage }}</p>
    </section>
</template>

<style scoped>
.review {
    padding: 20px;
}

.review > * + * {
    margin-top: 18px;
}

.head {
    display: flex;
    align-items: center;
    gap: 16px;
}

.head h1 {
    font-size: 32px;
    font-weight: 800;
    color: var(--petrol);
}

.btn-back {
    min-height: 48px;
    padding: 8px 16px;
    font-size: 20px;
    font-weight: 700;
    border: 2px solid var(--dark);
    border-radius: 10px;
    background: var(--white);
    cursor: pointer;
}

.proposal {
    display: flex;
    align-items: center;
    gap: 20px;
    min-height: 64px;
    color: inherit;
    text-decoration: none;
}

.proposal + .proposal {
    padding-top: 12px;
    border-top: 2px solid var(--border);
}

.number {
    font-weight: 800;
    color: var(--petrol);
    text-decoration: underline;
}

.info {
    flex: 1;
    min-width: 0;
}

.info small {
    display: block;
    font-size: 18px;
    color: var(--muted);
}

.limits {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 16px;
}

.check {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 48px;
    font-weight: 700;
}

.check input {
    width: 28px;
    height: 28px;
}

.muted {
    font-size: 18px;
    color: var(--muted);
}

.save-row {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 16px;
    font-size: 20px;
    font-weight: 700;
}

.save-row .btn-save {
    flex: none;
    padding: 12px 24px;
}

.error {
    font-size: 20px;
    font-weight: 700;
    color: var(--danger);
}
</style>
