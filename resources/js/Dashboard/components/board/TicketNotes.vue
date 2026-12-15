<script setup>
import { ref, watch } from 'vue';
import ErrorMessage from '../feedback/ErrorMessage.vue';
import { addTicketNote } from '../../api/ticketApi.js';
import { useAction } from '../../composables/useAction.js';
import { useBoard } from '../../composables/useBoard.js';
import { formatTimestamp } from '../../utils/ticketUtils.js';

const props = defineProps({
    ticketId: { type: Number, required: true },
    // Notes from the ticket page, newest first: [{ id, body, author: { name }, created_at }]
    notes: { type: Array, required: true },
});

const { user, isOnline } = useBoard();
const noteList = ref([...props.notes]);
const draft = ref('');
const saving = useAction('note.save');

watch(
    () => props.notes,
    (notes) => {
        noteList.value = [...notes];
    },
);

function addNote() {
    if (!draft.value.trim() || saving.isBusy) {
        return;
    }
    saving.run(async () => {
        noteList.value = [await addTicketNote(props.ticketId, draft.value.trim()), ...noteList.value];
        draft.value = '';
    });
}
</script>

<template>
    <section class="panel notes">
        <h2>Interne Notizen</h2>
        <p class="notes-hint">Nur für die Werkstatt – der Kunde sieht diese Notizen nie.</p>

        <form v-if="user.can.add_notes" class="note-form" @submit.prevent="addNote">
            <label for="new-note" class="visually-hidden">Neue Notiz</label>
            <textarea id="new-note" v-model="draft" rows="3" maxlength="2000" placeholder="Notiz schreiben…"></textarea>
            <ErrorMessage :message="saving.error" />
            <button type="submit" class="btn-save" :disabled="!draft.trim() || saving.isBusy || !isOnline">
                {{ saving.isBusy ? 'Speichert…' : 'Notiz speichern' }}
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

.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
}
</style>
