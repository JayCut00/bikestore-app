<script setup>
const props = defineProps({
    open: { type: Boolean, required: true },
    title: { type: String, required: true },
    closeOnBackdrop: { type: Boolean, default: false },
    wide: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

function onBackdropClick() {
    if (props.closeOnBackdrop) {
        emit('close');
    }
}
</script>

<template>
    <div v-if="open" class="modal-backdrop" @click.self="onBackdropClick">
        <div class="modal" :class="{ wide }" role="dialog" aria-modal="true">
            <h2>{{ title }}</h2>
            <slot />
            <div class="modal-buttons">
                <slot name="buttons" />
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
