<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import WorkItemPicker from './WorkItemPicker.vue';
import { proposeExtraWork } from '../../api/approvalApi.js';

/** Puts together extra work for the customer, with the reason and who proposes it. */
const props = defineProps({
    open: { type: Boolean, required: true },
    ticketId: { type: Number, required: true },
    mechanics: { type: Array, required: true },
    // The shared tablet account has to say who is proposing.
    needsName: { type: Boolean, required: true },
    isOnline: { type: Boolean, required: true },
});

const emit = defineEmits(['close', 'proposed']);

const selection = ref({ items: [], isValid: false });
const reason = ref('');
const proposedBy = ref(null);
const isSaving = ref(false);
const errorMessage = ref('');

watch(
    () => props.open,
    () => {
        selection.value = { items: [], isValid: false };
        reason.value = '';
        proposedBy.value = null;
        errorMessage.value = '';
    },
);

const canSave = computed(
    () => props.isOnline && !isSaving.value && reason.value.trim() && (!props.needsName || proposedBy.value) && selection.value.isValid,
);

async function save() {
    isSaving.value = true;
    errorMessage.value = '';
    try {
        const ticket = await proposeExtraWork(props.ticketId, {
            reason: reason.value.trim(),
            proposed_by: props.needsName ? proposedBy.value : null,
            items: selection.value.items,
        });
        emit('proposed', ticket);
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <BaseModal :open="open" title="Zusatzarbeit vorschlagen" wide @close="emit('close')">
        <WorkItemPicker is-extra-work @change="selection = $event">
            <div class="form-group">
                <label for="extra-reason">Begründung für den Kunden</label>
                <textarea id="extra-reason" v-model="reason" rows="3" maxlength="1000" placeholder="Was ist aufgefallen, warum ist es nötig?"></textarea>
            </div>
            <div v-if="needsName" class="form-group">
                <label for="extra-name">Wer schlägt das vor?</label>
                <select id="extra-name" v-model="proposedBy">
                    <option :value="null" disabled>Namen wählen…</option>
                    <option v-for="mechanic in mechanics" :key="mechanic.id" :value="mechanic.id">{{ mechanic.name }}</option>
                </select>
            </div>
        </WorkItemPicker>
        <p v-if="errorMessage" class="error" role="alert">{{ errorMessage }}</p>

        <template #buttons>
            <button type="button" class="btn-cancel" @click="emit('close')">Abbrechen</button>
            <button type="button" class="btn-save" :disabled="!canSave" @click="save">{{ isSaving ? 'Sendet…' : 'Senden' }}</button>
        </template>
    </BaseModal>
</template>

<style scoped>
.error {
    font-size: 20px;
    font-weight: 700;
    color: var(--danger);
}
</style>
