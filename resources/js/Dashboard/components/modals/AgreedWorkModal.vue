<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import WorkItemPicker from './WorkItemPicker.vue';
import { agreeWork } from '../../api/ticketApi.js';

/** Writes down the work agreed with the customer at drop-off. This happens once per ticket. */
const props = defineProps({
    open: { type: Boolean, required: true },
    ticketId: { type: Number, required: true },
    // Labour outside the price list is up to the owner.
    allowCustomLabour: { type: Boolean, required: true },
    isOnline: { type: Boolean, required: true },
});

const emit = defineEmits(['close', 'agreed']);

const selection = ref({ items: [], isValid: false });
const isSaving = ref(false);
const errorMessage = ref('');

watch(
    () => props.open,
    () => {
        selection.value = { items: [], isValid: false };
        errorMessage.value = '';
    },
);

const canSave = computed(() => props.isOnline && !isSaving.value && selection.value.isValid);

async function save() {
    isSaving.value = true;
    errorMessage.value = '';
    try {
        emit('agreed', await agreeWork(props.ticketId, selection.value.items));
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <BaseModal :open="open" title="Vereinbarte Arbeiten festlegen" wide @close="emit('close')">
        <p class="hint">Noch unklar, was gemacht werden muss? Dann „Diagnose“ wählen.</p>
        <WorkItemPicker :allow-custom-labour="allowCustomLabour" @change="selection = $event">
            <p class="hint">Nach dem Speichern wird es nur mit Zustimmung des Kunden teurer. Günstiger machen oder streichen kann nur Jonas.</p>
        </WorkItemPicker>
        <p v-if="errorMessage" class="error" role="alert">{{ errorMessage }}</p>

        <template #buttons>
            <button type="button" class="btn-cancel" @click="emit('close')">Abbrechen</button>
            <button type="button" class="btn-save" :disabled="!canSave" @click="save">{{ isSaving ? 'Speichert…' : 'Festlegen' }}</button>
        </template>
    </BaseModal>
</template>

<style scoped>
.hint {
    font-size: 20px;
    color: var(--muted);
}

.error {
    font-size: 20px;
    font-weight: 700;
    color: var(--danger);
}
</style>
