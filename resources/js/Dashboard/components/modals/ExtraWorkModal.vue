<script setup>
import { computed } from 'vue';
import FormModal from './FormModal.vue';
import MechanicSelect from '../board/MechanicSelect.vue';
import WorkItemPicker from './WorkItemPicker.vue';
import { proposeExtraWork } from '../../api/approvalApi.js';
import { useAction } from '../../composables/useAction.js';
import { useBoard } from '../../composables/useBoard.js';
import { useForm } from '../../composables/useForm.js';
import { emptyProposal } from '../../utils/forms.js';

/** Puts together extra work for the customer, with the reason and who proposes it. */
const props = defineProps({
    ticketId: { type: Number, required: true },
});

const emit = defineEmits(['close', 'saved']);

const { isSharedAccount } = useBoard();
const { form } = useForm(emptyProposal);
const saving = useAction('proposal.send');

const canSave = computed(
    () => form.value.work.isValid && form.value.reason.trim() !== '' && (!isSharedAccount || form.value.proposed_by !== null),
);

const save = () =>
    saving.run(async () => {
        const { reason, proposed_by, work } = form.value;
        emit('saved', await proposeExtraWork(props.ticketId, { reason: reason.trim(), proposed_by, items: work.items }));
    });
</script>

<template>
    <FormModal
        title="Zusatzarbeit vorschlagen"
        wide
        save-label="Senden"
        busy-label="Sendet…"
        :saving="saving"
        :can-save="canSave"
        @close="emit('close')"
        @save="save"
    >
        <WorkItemPicker v-model="form.work" is-extra-work>
            <div class="form-group">
                <label for="extra-reason">Begründung für den Kunden</label>
                <textarea id="extra-reason" v-model="form.reason" rows="3" maxlength="1000" placeholder="Was ist aufgefallen, warum ist es nötig?"></textarea>
            </div>
            <div v-if="isSharedAccount" class="form-group">
                <label for="extra-name">Wer schlägt das vor?</label>
                <MechanicSelect id="extra-name" v-model="form.proposed_by" />
            </div>
        </WorkItemPicker>
    </FormModal>
</template>
