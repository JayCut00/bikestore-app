<script setup>
import { computed, onMounted, ref } from 'vue';
import ErrorMessage from '../feedback/ErrorMessage.vue';
import { fetchApprovalSettings, updateApprovalSettings } from '../../api/approvalApi.js';
import { useAction } from '../../composables/useAction.js';
import { useBoard } from '../../composables/useBoard.js';
import { useForm } from '../../composables/useForm.js';
import { emptyApprovalSettings } from '../../utils/forms.js';
import { centsToInput, formatCents, inputToCents } from '../../utils/priceUtils.js';
import { brandOf, goToBoard, ticketPageHash } from '../../utils/ticketUtils.js';

/** Owner only: extra work waiting for his check, the rules that decide what he gets to see, and the parts delay SMS. */
const { isOnline, proposalsToReview } = useBoard();
const { form, isDirty, fill } = useForm(emptyApprovalSettings);
const settings = useAction('settings.save');
const isLoaded = ref(false);
const isSaved = ref(false);

const limits = computed(() => ({ part: inputToCents(form.value.partLimit), total: inputToCents(form.value.totalLimit) }));

const showSettings = (saved) =>
    fill({ ...saved, partLimit: centsToInput(saved.part_limit_cents), totalLimit: centsToInput(saved.total_limit_cents) });

onMounted(() =>
    settings.run(async () => {
        showSettings(await fetchApprovalSettings());
        isLoaded.value = true;
    }, 'settings.load'),
);

function save() {
    const { partLimit, totalLimit, ...switches } = form.value;
    isSaved.value = false;
    settings.run(async () => {
        showSettings(await updateApprovalSettings({ ...switches, part_limit_cents: limits.value.part, total_limit_cents: limits.value.total }));
        isSaved.value = true;
    });
}
</script>

<template>
    <section class="review board-page">
        <div class="head">
            <button type="button" class="btn-back" @click="goToBoard">← Board</button>
            <h1>Zusatzarbeiten prüfen</h1>
        </div>

        <section class="panel">
            <p v-if="!proposalsToReview.length">Nichts zu prüfen.</p>
            <a v-for="proposal in proposalsToReview" :key="proposal.id" class="proposal" :href="ticketPageHash(proposal.ticket.number)">
                <span class="number">{{ proposal.ticket.number }}</span>
                <span class="info">
                    {{ brandOf(proposal.ticket) }} · {{ proposal.ticket.customer.short_name }}
                    <small>{{ proposal.proposed_by }}: {{ proposal.review_reasons.join(', ') }}</small>
                </span>
                <strong>{{ formatCents(proposal.total_cents) }}</strong>
            </a>
        </section>

        <section v-if="isLoaded" class="panel">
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
                <span v-if="isSaved && !isDirty">Gespeichert. Regeln gelten für neue Vorschläge.</span>
                <button type="button" class="btn-save" :disabled="!isOnline || settings.isBusy || limits.part === null || limits.total === null" @click="save">
                    {{ settings.isBusy ? 'Speichert…' : 'Speichern' }}
                </button>
            </div>
        </section>
        <ErrorMessage :message="settings.error" />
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
</style>
