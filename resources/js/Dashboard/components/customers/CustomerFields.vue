<script setup>
/** Contact details for a new customer. Email or phone is required (without email the customer gets SMS). */
const customer = defineModel({ type: Object, required: true });
</script>

<template>
    <div class="field-row">
        <div class="form-group">
            <label for="new-first-name">Vorname</label>
            <input id="new-first-name" v-model="customer.first_name" type="text" autocomplete="off" />
        </div>
        <div class="form-group">
            <label for="new-last-name">Nachname</label>
            <input id="new-last-name" v-model="customer.last_name" type="text" autocomplete="off" />
        </div>
    </div>
    <div class="field-row">
        <div class="form-group">
            <label for="new-phone">Telefon</label>
            <input id="new-phone" v-model="customer.phone" type="tel" autocomplete="off" />
        </div>
        <div class="form-group">
            <label for="new-email">E-Mail</label>
            <input id="new-email" v-model="customer.email" type="email" autocomplete="off" />
        </div>
    </div>
    <p class="field-hint">E-Mail oder Telefon angeben. Ohne E-Mail informieren wir per SMS.</p>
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
</style>
