<script setup>
import { useBoard } from '../../composables/useBoard.js';

defineProps({
    message: { type: String, required: true },
});

defineEmits(['undo']);

const { isOnline } = useBoard();
</script>

<template>
    <div class="toast" role="status" aria-live="polite">
        <span class="toast-text">{{ message }}</span>
        <button class="toast-undo" :disabled="!isOnline" @click="$emit('undo')">Rückgängig</button>
    </div>
</template>

<style scoped>
.toast {
    position: fixed;
    left: 20px;
    right: 20px;
    bottom: 20px;
    z-index: 200;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    max-width: 720px;
    margin: 0 auto;
    padding: 12px 16px;
    background: var(--dark);
    color: var(--white);
    border-radius: 14px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
}

.toast-text {
    font-size: 22px;
    font-weight: 700;
}

.toast-undo {
    flex-shrink: 0;
    min-height: 56px;
    padding: 8px 20px;
    font-size: 22px;
    font-weight: 800;
    border: none;
    border-radius: 10px;
    background: var(--orange);
    color: var(--dark);
    cursor: pointer;
}

.toast-undo:active {
    transform: scale(0.97);
}

.toast-undo:disabled {
    opacity: 0.4;
    cursor: default;
}
</style>
