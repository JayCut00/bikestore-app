<script setup>
import '../styles/board.css';

/** Shown while the server does not answer when the app starts; App.vue keeps trying. */
</script>

<template>
    <div class="board-app connection-page" role="status">
        <img class="brand-logo" :src="'/icons/kettenblatt-logo.png'" alt="Kettenblatt" width="1200" height="320" />
        <p class="connection-title">Server nicht erreichbar</p>
        <p>Bitte kurz warten. Die Verbindung wird automatisch erneut versucht.</p>
    </div>
</template>

<style scoped>
.connection-page {
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 20px;
    text-align: center;
}

.brand-logo {
    width: 100%;
    max-width: 420px;
    height: auto;
}

.connection-title {
    font-size: 28px;
    font-weight: 800;
    color: var(--petrol);
}
</style>