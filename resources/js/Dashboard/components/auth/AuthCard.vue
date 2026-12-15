<script setup>
import '../../styles/board.css';
import ErrorMessage from '../feedback/ErrorMessage.vue';

/** The card for logging in and choosing a password: brand, fields (slot), the error and one button. */
defineProps({
    // From useAction().
    submitting: { type: Object, required: true },
    submitLabel: { type: String, required: true },
    busyLabel: { type: String, required: true },
});

defineEmits(['submit']);
</script>

<template>
    <div class="board-app auth-page">
        <form class="auth-card" @submit.prevent="$emit('submit')">
            <div class="brand">
                <span class="brand-icon"></span>
                <h1>Kettenblatt</h1>
            </div>

            <slot />

            <ErrorMessage :message="submitting.error" />

            <button class="btn-save" type="submit" :disabled="submitting.isBusy">
                {{ submitting.isBusy ? busyLabel : submitLabel }}
            </button>
            <slot name="footer" />
        </form>
    </div>
</template>

<style scoped>
.auth-page {
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.auth-card {
    width: 100%;
    max-width: 480px;
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 28px;
    background: var(--white);
    border: 4px solid var(--petrol);
    border-radius: 18px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 14px;
    color: var(--petrol);
}

.brand h1 {
    font-size: 28px;
    font-weight: 800;
}

.brand-icon {
    width: 38px;
    height: 38px;
    border: 4px dashed var(--orange);
    border-radius: 50%;
}
</style>
