<script setup>
/** An error next to the thing that failed; the text comes from useAction(). Shows nothing while empty. */
defineProps({
    message: { type: String, required: true },
});
</script>

<template>
    <div v-if="message" class="error-message" role="alert">{{ message }} <slot /></div>
</template>

<style scoped>
.error-message {
    font-size: 20px;
    font-weight: 700;
    color: var(--danger);
}
</style>
