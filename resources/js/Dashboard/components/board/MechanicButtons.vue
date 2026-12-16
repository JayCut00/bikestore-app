<script setup>
import { useBoard } from '../../composables/useBoard.js';

/** Picks a staff member by id with one tap, like MechanicSelect; null while nobody is chosen. */
const mechanicId = defineModel({ type: Number, default: null });

const { mechanics } = useBoard();
</script>

<template>
    <div class="mechanic-buttons" role="group">
        <button
            v-for="mechanic in mechanics"
            :key="mechanic.id"
            type="button"
            class="mechanic-button"
            :class="{ selected: mechanic.id === mechanicId }"
            :aria-pressed="mechanic.id === mechanicId"
            @click="mechanicId = mechanic.id"
        >
            {{ mechanic.name }}
        </button>
    </div>
</template>

<style scoped>
.mechanic-buttons {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
    gap: 10px;
}

.mechanic-button {
    min-height: 56px;
    padding: 6px 10px;
    border: 3px solid var(--dark);
    border-radius: 12px;
    background: var(--white);
    color: var(--dark);
    font-size: 24px;
    font-weight: 700;
    overflow-wrap: anywhere;
    cursor: pointer;
}

.mechanic-button.selected {
    background: var(--petrol);
    color: var(--white);
    box-shadow: 0 0 0 3px var(--orange);
}
</style>
