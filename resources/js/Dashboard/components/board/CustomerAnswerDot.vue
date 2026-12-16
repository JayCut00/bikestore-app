<script setup>
/** The customer's answer to the last proposed extra work: a green or red dot with the words. */
defineProps({
    // 'approved' or 'declined'
    status: { type: String, required: true },
});
</script>

<template>
    <span class="answer" :class="status">
        <span class="dot"></span>
        <strong>{{ status === 'approved' ? 'Freigegeben' : 'Kunde hat abgelehnt' }}</strong>
    </span>
</template>

<style scoped>
.answer {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.approved {
    color: #2e7d5b;
}

.declined {
    color: var(--danger);
}

.dot {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: currentColor;
    flex-shrink: 0;
}
</style>
