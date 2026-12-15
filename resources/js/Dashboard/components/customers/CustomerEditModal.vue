<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from '../modals/BaseModal.vue';
import CustomerFields from './CustomerFields.vue';
import { updateCustomer } from '../../api/customerApi.js';

const props = defineProps({
    // The customer being edited; null keeps the modal closed.
    customer: { type: Object, default: null },
    isOnline: { type: Boolean, required: true },
});

const emit = defineEmits(['close', 'saved']);

const form = ref({});
const isSaving = ref(false);
const errorMessage = ref('');

// Work on a copy, so cancelling leaves the customer untouched.
watch(
    () => props.customer,
    (customer) => {
        errorMessage.value = '';
        form.value = customer
            ? {
                  first_name: customer.first_name,
                  last_name: customer.last_name,
                  email: customer.email ?? '',
                  phone: customer.phone ?? '',
                  sms_opt_in: customer.sms_opt_in,
              }
            : {};
    },
    { immediate: true },
);

const canSave = computed(
    () =>
        props.isOnline &&
        !isSaving.value &&
        form.value.first_name?.trim() &&
        form.value.last_name?.trim() &&
        (form.value.email?.trim() || form.value.phone?.trim()),
);

async function save() {
    isSaving.value = true;
    errorMessage.value = '';
    try {
        emit('saved', await updateCustomer(props.customer.id, form.value));
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <BaseModal :open="customer !== null" title="Kunde bearbeiten" @close="emit('close')">
        <CustomerFields v-if="customer" v-model="form" id-prefix="edit-customer" />
        <p v-if="errorMessage" class="server-error" role="alert">{{ errorMessage }}</p>

        <template #buttons>
            <button type="button" class="btn-cancel" @click="emit('close')">Abbrechen</button>
            <button type="button" class="btn-save" :disabled="!canSave" @click="save">
                {{ isSaving ? 'Speichert…' : 'Speichern' }}
            </button>
        </template>
    </BaseModal>
</template>

<style scoped>
.server-error {
    font-size: 18px;
    font-weight: 700;
    color: var(--danger);
}
</style>
