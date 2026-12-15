<script setup>
import { ref, watch } from 'vue';
import { addTicketNote } from '../../api/ticketApi.js';
import { formatTimestamp } from '../../utils/ticketUtils.js';

const props = defineProps({
    ticketId: { type: Number, required: true },
    // Notes from the ticket page, newest first: [{ id, body, author: { name }, created_at }]
    notes: { type: Array, required: true },
    canAdd: { type: Boolean, default: false },
    isOnline: { type: Boolean, required: true },
});

const noteList = ref([...props.notes]);
const draft = ref('');
const isSaving = ref(false);
const errorMessage = ref('');

watch(
    () => props.notes,
    (notes) => {
        noteList.value = [...notes];
    },
);

async function addNote() {
    if (!draft.value.trim() || isSaving.value) {
        return;
    }
    isSaving.value = true;
    errorMessage.value = '';
    try {
        noteList.value = [await addTicketNote(props.ticketId, draft.value.trim()), ...noteList.value];
        draft.value = '';
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <section class="panel notes">
        <h2>Interne Notizen</h2>
        <p class="notes-hint">Nur für die Werkstatt – der Kunde sieht diese Notizen nie.</p>

        <form v-if="canAdd" class="note-form" @submit.prevent="addNote">
            <label for="new-note" class="visually-hidden">Neue Notiz</label>
            <textarea id="new-note" v-model="draft" rows="3" placeholder="Notiz schreiben…"></textarea>
            <p v-if="errorMessage" class="note-error" role="alert">{{ errorMessage }}</p>
            <button type="submit" class="btn-save" :disabled="!draft.trim() || isSaving || !isOnline">
                {{ isSaving ? 'Speichert…' : 'Notiz speichern' }}
            </button>
        </form>

        <p v-if="noteList.length === 0" class="notes-hint">Noch keine Notizen.</p>
        <ol v-else class="note-list">
            <li v-for="note in noteList" :key="note.id" class="note">
                <p class="note-body">{{ note.body }}</p>
                <p class="note-meta">{{ note.author?.name }} · {{ formatTimestamp(note.created_at) }}</p>
            </li>
        </ol>
    </section>
</template>

<style scoped>
.note-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.note-form textarea {
    font-size: 22px;
    padding: 12px 14px;
    border: 2px solid var(--dark);
    border-radius: 10px;
    resize: vertical;
}

.note-form .btn-save {
    flex: none;
    align-self: flex-end;
    padding: 12px 24px;
}

.note-list {
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.note {
    padding: 10px 14px;
    background: var(--cream);
    border-left: 5px solid var(--petrol);
    border-radius: 8px;
}

.note-body {
    font-size: 22px;
    white-space: pre-wrap;
}

.note-meta,
.notes-hint {
    font-size: 16px;
    color: var(--muted);
}

.note-error {
    font-size: 18px;
    font-weight: 700;
    color: var(--danger);
}

.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
}
</style>
