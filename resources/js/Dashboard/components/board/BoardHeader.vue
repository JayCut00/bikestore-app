<script setup>
import { useBoard } from '../../composables/useBoard.js';

defineEmits(['new-ticket', 'logout']);

const { user, isOnline, lastSyncLabel, proposalsToReview } = useBoard();
</script>

<template>
    <header class="board-header">
        <div class="brand">
            <span class="brand-icon"></span>
            <span>Kettenblatt</span>
        </div>
        <div class="header-actions">
            <span class="last-sync">Stand {{ lastSyncLabel }}</span>
            <a v-if="user.can.review_extra_work" class="btn-logout" :class="{ 'has-work': proposalsToReview.length }" href="#/pruefen">
                Zu prüfen ({{ proposalsToReview.length }})
            </a>
            <a v-if="user.can.manage_price_list" class="btn-logout" href="#/einstellungen/preisliste">Preisliste</a>
            <a v-if="user.can.manage_statuses" class="btn-logout" href="#/einstellungen/unterstatus">Unterstatus</a>
            <button class="btn-logout" :title="`Angemeldet als ${user.name}`" @click="$emit('logout')">
                {{ user.name }} · Abmelden
            </button>
            <button v-if="user.can.create_tickets" class="btn-new" :disabled="!isOnline" @click="$emit('new-ticket')">
                + Neu
            </button>
        </div>
    </header>
</template>

<style scoped>
.board-header {
    background-color: var(--petrol);
    color: var(--white);
    padding: 20px 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    border-bottom: 5px solid var(--orange);
}

.brand {
    display: flex;
    align-items: center;
    gap: 14px;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: 0.5px;
}

.brand-icon {
    width: 38px;
    height: 38px;
    border: 4px dashed var(--orange);
    border-radius: 50%;
    flex-shrink: 0;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 14px;
}

.last-sync {
    font-size: 18px;
    font-weight: 600;
    opacity: 0.85;
    white-space: nowrap;
}

.btn-logout {
    background: transparent;
    color: var(--white);
    border: 2px solid rgba(255, 255, 255, 0.5);
    border-radius: 10px;
    padding: 10px 14px;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    text-decoration: none;
}

.btn-logout.has-work {
    background: var(--white);
    color: var(--petrol);
}

.btn-new {
    background-color: var(--orange);
    color: var(--white);
    border: none;
    border-radius: 12px;
    padding: 14px 24px;
    font-size: 24px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 3px 0 rgba(0, 0, 0, 0.2);
}

.btn-new:active {
    transform: translateY(2px);
}

.btn-new:disabled {
    opacity: 0.4;
    cursor: default;
}
</style>
