<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import { createService, updateService } from '../../api/serviceApi.js';
import { centsToInput, inputToCents } from '../../utils/priceUtils.js';

const props = defineProps({
    open: { type: Boolean, required: true },
    // The service being edited; null adds a new one.
    service: { type: Object, default: null },
    // Existing category names, offered as suggestions.
    categories: { type: Array, required: true },
    isOnline: { type: Boolean, required: true },
});

const emit = defineEmits(['close', 'saved']);

const form = ref({});
const isSaving = ref(false);
const errorMessage = ref('');

function formFromService(service) {
    return {
        category: service?.category ?? '',
        name: service?.name ?? '',
        description: service?.description ?? '',
        price: centsToInput(service?.price_cents ?? null),
        price_type: service?.price_type ?? 'fixed',
        additionalPrice: centsToInput(service?.additional_unit_price_cents ?? null),
        hint_above_quantity: service?.hint_above_quantity ?? '',
        quantity_hint: service?.quantity_hint ?? '',
        parts_included: service?.parts_included ?? false,
        safety_relevance: service?.safety_relevance ?? null,
        credited_on_repair: service?.credited_on_repair ?? false,
        concerns_motor_or_battery: service?.concerns_motor_or_battery ?? false,
        remark: service?.remark ?? '',
    };
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            form.value = formFromService(props.service);
            errorMessage.value = '';
        }
    },
);

const isHourly = computed(() => form.value.price_type === 'hourly');
const canSave = computed(
    () => props.isOnline && !isSaving.value && form.value.category.trim() && form.value.name.trim() && form.value.price.trim() && form.value.safety_relevance,
);

async function save() {
    const priceCents = inputToCents(form.value.price);
    const hasAdditionalPrice = !isHourly.value && form.value.additionalPrice.trim() !== '';
    const additionalCents = hasAdditionalPrice ? inputToCents(form.value.additionalPrice) : null;
    if (priceCents === null || (hasAdditionalPrice && additionalCents === null)) {
        errorMessage.value = 'Bitte einen gültigen Preis eingeben, z. B. 12,50.';

        return;
    }

    const { price, additionalPrice, ...fields } = form.value;
    const payload = {
        ...fields,
        price_cents: priceCents,
        additional_unit_price_cents: additionalCents,
        hint_above_quantity: form.value.hint_above_quantity === '' ? null : form.value.hint_above_quantity,
        active: props.service?.active ?? true,
    };

    isSaving.value = true;
    errorMessage.value = '';
    try {
        emit('saved', props.service ? await updateService(props.service.id, payload) : await createService(payload));
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <BaseModal :open="open" :title="service ? 'Leistung bearbeiten' : 'Neue Leistung'" @close="emit('close')">
        <div class="form-group">
            <label for="service-name">Leistung</label>
            <input id="service-name" v-model="form.name" maxlength="80" />
        </div>
        <div class="form-group">
            <label for="service-category">Kategorie</label>
            <input id="service-category" v-model="form.category" maxlength="60" list="service-categories" />
            <datalist id="service-categories">
                <option v-for="category in categories" :key="category" :value="category"></option>
            </datalist>
        </div>
        <div class="form-group">
            <label for="service-description">Beschreibung (für Kunden)</label>
            <textarea id="service-description" v-model="form.description" rows="2" maxlength="255"></textarea>
        </div>
        <div class="field-row">
            <div class="form-group">
                <label for="service-price">Preis in € inkl. MwSt.</label>
                <input id="service-price" v-model="form.price" inputmode="decimal" placeholder="0,00" />
            </div>
            <div class="form-group">
                <label for="service-price-type">Preisart</label>
                <select id="service-price-type" v-model="form.price_type">
                    <option value="fixed">Festpreis</option>
                    <option value="from">ab</option>
                    <option value="hourly">pro Stunde</option>
                </select>
            </div>
        </div>
        <p v-if="isHourly" class="hint">Abrechnung pro angefangene 15 Minuten.</p>
        <div class="form-group">
            <label for="service-safety">Sicherheitsrelevant</label>
            <select id="service-safety" v-model="form.safety_relevance">
                <option :value="null" disabled>Bitte wählen…</option>
                <option value="yes">Ja</option>
                <option value="no">Nein</option>
                <option value="depends">Kommt drauf an (Mechaniker entscheidet)</option>
            </select>
        </div>
        <label class="check"><input v-model="form.parts_included" type="checkbox" /> Teile inklusive</label>
        <label class="check"><input v-model="form.credited_on_repair" type="checkbox" /> Wird bei Reparatur angerechnet</label>
        <label class="check"><input v-model="form.concerns_motor_or_battery" type="checkbox" /> Betrifft E-Bike-Motor oder Akku</label>
        <div class="form-group">
            <label for="service-remark">Bemerkung (nur intern)</label>
            <input id="service-remark" v-model="form.remark" maxlength="255" />
        </div>

        <details :open="Boolean(service?.additional_unit_price_cents || service?.quantity_hint)">
            <summary>Mehrere Stück (optional)</summary>
            <div class="form-group">
                <label for="service-additional">Preis für jede weitere Einheit in €</label>
                <input id="service-additional" v-model="form.additionalPrice" inputmode="decimal" :disabled="isHourly" placeholder="wie die erste" />
            </div>
            <div class="form-group">
                <label for="service-hint-above">Hinweis zeigen bei mehr als … Stück</label>
                <input id="service-hint-above" v-model="form.hint_above_quantity" type="number" min="1" max="99" />
            </div>
            <div class="form-group">
                <label for="service-hint">Hinweis für den Mechaniker</label>
                <input id="service-hint" v-model="form.quantity_hint" maxlength="255" />
            </div>
        </details>

        <p v-if="errorMessage" class="error" role="alert">{{ errorMessage }}</p>

        <template #buttons>
            <button type="button" class="btn-cancel" @click="emit('close')">Abbrechen</button>
            <button type="button" class="btn-save" :disabled="!canSave" @click="save">{{ isSaving ? 'Speichert…' : 'Speichern' }}</button>
        </template>
    </BaseModal>
</template>

<style scoped>
.field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: end;
    gap: 12px;
}

.field-row .form-group {
    min-width: 0;
}

.field-row input,
.field-row select {
    width: 100%;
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
    flex-shrink: 0;
}

details {
    display: flex;
    flex-direction: column;
}

details .form-group {
    margin-top: 12px;
}

summary {
    min-height: 48px;
    padding: 8px 0;
    font-weight: 700;
    cursor: pointer;
}

.hint {
    font-size: 18px;
    color: var(--muted);
}

.error {
    font-size: 20px;
    font-weight: 700;
    color: var(--danger);
}
</style>
