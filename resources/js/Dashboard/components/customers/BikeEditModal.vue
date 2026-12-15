<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from '../modals/BaseModal.vue';
import BikeFields from './BikeFields.vue';
import BikeHistory from './BikeHistory.vue';
import { updateBike } from '../../api/customerApi.js';

const props = defineProps({
    // The bike being edited; null keeps the modal closed.
    bike: { type: Object, default: null },
    options: { type: Object, required: true },
});

const emit = defineEmits(['close', 'saved']);

const form = ref({});
const isSaving = ref(false);
const errorMessage = ref('');

const BIKE_FIELDS = ['brand', 'model', 'type', 'color', 'frame_size', 'wheel_size', 'frame_number', 'motor_system', 'battery_type', 'notes'];

// Work on a copy, so cancelling leaves the bike untouched.
watch(
    () => props.bike,
    (bike) => {
        errorMessage.value = '';
        form.value = bike ? Object.fromEntries(BIKE_FIELDS.map((field) => [field, bike[field] ?? null])) : {};
    },
    { immediate: true },
);

const canSave = computed(() => !isSaving.value && form.value.brand?.trim() && form.value.type && form.value.color);

async function save() {
    isSaving.value = true;
    errorMessage.value = '';
    try {
        emit('saved', await updateBike(props.bike.id, { ...form.value, frame_size: form.value.frame_size || null }));
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <BaseModal :open="bike !== null" title="Fahrrad bearbeiten" @close="emit('close')">
        <template v-if="bike">
            <BikeFields v-model="form" :options="options" complete id-prefix="edit-bike" />
            <p v-if="errorMessage" class="server-error" role="alert">{{ errorMessage }}</p>
            <BikeHistory :bike-id="bike.id" />
        </template>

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
