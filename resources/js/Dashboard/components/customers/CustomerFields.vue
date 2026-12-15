<script setup>
/** Name, contact details and the SMS choice. Email or phone is required. */
const customer = defineModel({ type: Object, required: true });

defineProps({
    idPrefix: { type: String, default: 'new' },
});
</script>

<template>
    <div class="field-row">
        <div class="form-group">
            <label :for="`${idPrefix}-first-name`">Vorname</label>
            <input :id="`${idPrefix}-first-name`" v-model="customer.first_name" type="text" autocomplete="off" />
        </div>
        <div class="form-group">
            <label :for="`${idPrefix}-last-name`">Nachname</label>
            <input :id="`${idPrefix}-last-name`" v-model="customer.last_name" type="text" autocomplete="off" />
        </div>
    </div>
    <div class="field-row">
        <div class="form-group">
            <label :for="`${idPrefix}-phone`">Telefon</label>
            <input :id="`${idPrefix}-phone`" v-model="customer.phone" type="tel" autocomplete="off" />
        </div>
        <div class="form-group">
            <label :for="`${idPrefix}-email`">E-Mail</label>
            <input :id="`${idPrefix}-email`" v-model="customer.email" type="email" autocomplete="off" />
        </div>
    </div>
    <p class="field-hint">E-Mail oder Telefon angeben. Mit E-Mail bekommt der Kunde Nachrichten per E-Mail.</p>
    <label class="sms-choice">
        <input v-model="customer.sms_opt_in" type="checkbox" />
        <span>Kunde möchte SMS bekommen<small>Nur bei Zusatzarbeiten, wenn das Fahrrad fertig ist und wenn Teile länger dauern. Handynummer nötig.</small></span>
    </label>
</template>

<style scoped>
.field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.field-row .form-group {
    min-width: 0;
}

.field-row input {
    width: 100%;
}

.field-hint {
    font-size: 16px;
    color: var(--muted);
}

.sms-choice {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    min-height: 48px;
    font-size: 20px;
    font-weight: 700;
}

.sms-choice input {
    flex: none;
    width: 28px;
    height: 28px;
}

.sms-choice small {
    display: block;
    font-size: 16px;
    font-weight: 400;
    color: var(--muted);
}
</style>
