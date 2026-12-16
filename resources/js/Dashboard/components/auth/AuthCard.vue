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
            <h1><img class="brand-logo" :src="'/icons/kettenblatt-logo.png'" alt="Kettenblatt" width="1200" height="320" /></h1>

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

.brand-logo {
    display: block;
    width: 100%;
    height: auto;
}
</style>
