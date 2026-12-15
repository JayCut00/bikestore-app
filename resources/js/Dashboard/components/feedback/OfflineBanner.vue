<script setup>
import { useBoard } from '../../composables/useBoard.js';

const { lastSyncLabel } = useBoard();
</script>

<template>
    <div class="offline-banner" role="alert">
        <span>Keine Verbindung – Änderungen werden nicht gespeichert.</span>
        <span class="offline-time">Letzte Aktualisierung: {{ lastSyncLabel }}</span>
    </div>
</template>

<style scoped>
.offline-banner {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 16px;
    padding: 12px 20px;
    background: var(--danger);
    color: var(--white);
    font-size: 22px;
    font-weight: 700;
}

.offline-time {
    font-weight: 600;
    opacity: 0.9;
}
</style>
