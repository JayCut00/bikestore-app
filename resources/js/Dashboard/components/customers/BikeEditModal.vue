<script setup>
import BikeFields from './BikeFields.vue';
import BikeHistory from './BikeHistory.vue';
import FormModal from '../modals/FormModal.vue';
import { updateBike } from '../../api/customerApi.js';
import { useAction } from '../../composables/useAction.js';
import { useForm } from '../../composables/useForm.js';
import { emptyBike, isBikeComplete } from '../../utils/forms.js';

const props = defineProps({
    bike: { type: Object, required: true },
    // From GET /bike-options
    options: { type: Object, required: true },
});

const emit = defineEmits(['close', 'saved']);

const { form } = useForm(emptyBike, props.bike);
const saving = useAction('bike.save');

const save = () => saving.run(async () => emit('saved', await updateBike(props.bike.id, form.value)));
</script>

<template>
    <FormModal title="Fahrrad bearbeiten" :saving="saving" :can-save="isBikeComplete(form)" @close="emit('close')" @save="save">
        <BikeFields v-model="form" :options="options" complete id-prefix="edit-bike" />
        <BikeHistory :bike-id="bike.id" />
    </FormModal>
</template>
