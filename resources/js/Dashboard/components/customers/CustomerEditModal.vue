<script setup>
import CustomerFields from './CustomerFields.vue';
import FormModal from '../modals/FormModal.vue';
import { updateCustomer } from '../../api/customerApi.js';
import { useAction } from '../../composables/useAction.js';
import { useForm } from '../../composables/useForm.js';
import { emptyCustomer, isCustomerComplete } from '../../utils/forms.js';

const props = defineProps({
    customer: { type: Object, required: true },
});

const emit = defineEmits(['close', 'saved']);

const { form } = useForm(emptyCustomer, props.customer);
const saving = useAction('customer.save');

const save = () => saving.run(async () => emit('saved', await updateCustomer(props.customer.id, form.value)));
</script>

<template>
    <FormModal title="Kunde bearbeiten" :saving="saving" :can-save="isCustomerComplete(form)" @close="emit('close')" @save="save">
        <CustomerFields v-model="form" id-prefix="edit-customer" />
    </FormModal>
</template>
