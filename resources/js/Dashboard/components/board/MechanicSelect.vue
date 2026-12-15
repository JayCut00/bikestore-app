<script setup>
import { useBoard } from '../../composables/useBoard.js';

/** Picks a staff member by id; null while nobody is chosen. */
const mechanicId = defineModel({ type: Number, default: null });

defineProps({
    placeholder: { type: String, default: 'Namen wählen…' },
});

const { mechanics } = useBoard();
</script>

<template>
    <select v-model="mechanicId">
        <option :value="null" disabled>{{ placeholder }}</option>
        <option v-for="mechanic in mechanics" :key="mechanic.id" :value="mechanic.id">{{ mechanic.name }}</option>
    </select>
</template>
