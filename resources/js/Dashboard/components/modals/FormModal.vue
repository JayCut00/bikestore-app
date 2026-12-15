<script setup>
import ErrorMessage from '../feedback/ErrorMessage.vue';
import { useBoard } from '../../composables/useBoard.js';

/**
 * A dialog with a form: title, fields (slot), the error and both buttons. Parents show it with
 * v-if, so it starts fresh every time it opens.
 */
const props = defineProps({
    title: { type: String, required: true },
    // From useAction(): blocks saving while busy and holds the error.
    saving: { type: Object, required: true },
    // Whether the form is filled in. Being offline blocks saving in any case.
    canSave: { type: Boolean, required: true },
    saveLabel: { type: String, default: 'Speichern' },
    busyLabel: { type: String, default: 'Speichert…' },
    closeOnBackdrop: { type: Boolean, default: false },
    wide: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'save']);

const { isOnline } = useBoard();

function onBackdropClick() {
    if (props.closeOnBackdrop) {
        emit('close');
    }
}
</script>

<template>
    <div class="modal-backdrop" @click.self="onBackdropClick">
        <div class="modal" :class="{ wide }" role="dialog" aria-modal="true">
            <h2>{{ title }}</h2>
            <slot />
            <ErrorMessage :message="saving.error" />
            <div class="modal-buttons">
                <button type="button" class="btn-cancel" @click="emit('close')">Abbrechen</button>
                <button type="button" class="btn-save" :disabled="!isOnline || saving.isBusy || !canSave" @click="emit('save')">
                    {{ saving.isBusy ? busyLabel : saveLabel }}
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.modal-backdrop {
    display: flex;
    position: fixed;
    inset: 0;
    background: rgba(43, 43, 43, 0.7);
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 100;
}

.modal {
    background: var(--cream);
    border: 4px solid var(--petrol);
    border-radius: 18px;
    padding: 28px;
    width: 100%;
    max-width: 560px;
    max-height: 100%;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.modal.wide {
    max-width: 1240px;
}

.modal h2 {
    font-size: 24px;
    color: var(--petrol);
}
</style>
