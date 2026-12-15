<script setup>
import FormModal from './FormModal.vue';
import WorkItemPicker from './WorkItemPicker.vue';
import { agreeWork } from '../../api/ticketApi.js';
import { useAction } from '../../composables/useAction.js';
import { useBoard } from '../../composables/useBoard.js';
import { useForm } from '../../composables/useForm.js';
import { emptyWork } from '../../utils/forms.js';

/** Writes down the work agreed with the customer at drop-off. This happens once per ticket. */
const props = defineProps({
    ticketId: { type: Number, required: true },
});

const emit = defineEmits(['close', 'saved']);

const { user } = useBoard();
const { form: work } = useForm(emptyWork);
const saving = useAction('work.agree');

const save = () => saving.run(async () => emit('saved', await agreeWork(props.ticketId, work.value.items)));
</script>

<template>
    <FormModal
        title="Vereinbarte Arbeiten festlegen"
        wide
        save-label="Festlegen"
        :saving="saving"
        :can-save="work.isValid"
        @close="emit('close')"
        @save="save"
    >
        <p class="hint">Noch unklar, was gemacht werden muss? Dann „Diagnose“ wählen.</p>
        <!-- Labour outside the price list is up to the owner. -->
        <WorkItemPicker v-model="work" :allow-custom-labour="user.can.adjust_agreed_work">
            <p class="hint">Nach dem Speichern wird es nur mit Zustimmung des Kunden teurer. Günstiger machen oder streichen kann nur Jonas.</p>
        </WorkItemPicker>
    </FormModal>
</template>

<style scoped>
.hint {
    font-size: 20px;
    color: var(--muted);
}
</style>
