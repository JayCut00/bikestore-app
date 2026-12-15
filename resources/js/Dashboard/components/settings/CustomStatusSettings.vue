<script setup>
import { computed, ref } from 'vue';
import { createCustomStatus, deleteCustomStatus, updateCustomStatus } from '../../api/ticketApi.js';
import { COLUMN_ORDER, STATUS_LABELS } from '../../utils/ticketUtils.js';

const props = defineProps({
    // All sub-statuses, inactive ones included: [{ id, label, status, sort, active, tickets_count }].
    customStatuses: { type: Array, required: true },
    isOnline: { type: Boolean, required: true },
});

// `changed` asks the board to reload the list after every save.
const emit = defineEmits(['back', 'changed']);

const newLabels = ref(Object.fromEntries(COLUMN_ORDER.map((status) => [status, ''])));
const editingId = ref(null);
const editLabel = ref('');
const errorMessage = ref('');
const isBusy = ref(false);

const byColumn = computed(() =>
    Object.fromEntries(
        COLUMN_ORDER.map((status) => [
            status,
            props.customStatuses.filter((customStatus) => customStatus.status === status).sort((a, b) => a.sort - b.sort || a.id - b.id),
        ]),
    ),
);

async function run(action) {
    if (!props.isOnline || isBusy.value) {
        return;
    }
    isBusy.value = true;
    errorMessage.value = '';
    try {
        await action();
        emit('changed');
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isBusy.value = false;
    }
}

function payloadOf(customStatus, changes = {}) {
    return { label: customStatus.label, status: customStatus.status, sort: customStatus.sort, active: customStatus.active, ...changes };
}

function add(status) {
    const label = newLabels.value[status].trim();
    if (!label) {
        return;
    }
    const sort = byColumn.value[status].reduce((highest, customStatus) => Math.max(highest, customStatus.sort + 1), 0);
    run(async () => {
        await createCustomStatus({ label, status, sort });
        newLabels.value[status] = '';
    });
}

function startRename(customStatus) {
    editingId.value = customStatus.id;
    editLabel.value = customStatus.label;
}

function saveRename(customStatus) {
    const label = editLabel.value.trim();
    if (!label) {
        return;
    }
    run(async () => {
        await updateCustomStatus(customStatus.id, payloadOf(customStatus, { label }));
        editingId.value = null;
    });
}

function toggleActive(customStatus) {
    run(() => updateCustomStatus(customStatus.id, payloadOf(customStatus, { active: !customStatus.active })));
}

function moveToColumn(customStatus, status) {
    run(() => updateCustomStatus(customStatus.id, payloadOf(customStatus, { status })));
}

/** Swaps the order with the neighbour above (-1) or below (+1). */
function moveInColumn(customStatus, direction) {
    const column = byColumn.value[customStatus.status];
    const index = column.indexOf(customStatus);
    const neighbour = column[index + direction];
    if (!neighbour) {
        return;
    }
    run(async () => {
        await updateCustomStatus(customStatus.id, payloadOf(customStatus, { sort: index + direction }));
        await updateCustomStatus(neighbour.id, payloadOf(neighbour, { sort: index }));
    });
}

function remove(customStatus) {
    if (window.confirm(`„${customStatus.label}“ löschen?`)) {
        run(() => deleteCustomStatus(customStatus.id));
    }
}
</script>

<template>
    <section class="settings board-page">
        <div class="settings-head">
            <button class="btn-back" @click="emit('back')">← Board</button>
            <h1>Unterstatus verwalten</h1>
        </div>
        <p class="hint">
            Unterstatus erscheinen innerhalb der festen Spalten, z. B. „Teile bestellt“ unter „Wartet auf Teile“.
            Ein Unterstatus, der noch von Tickets verwendet wird, kann nur deaktiviert werden.
        </p>
        <p v-if="errorMessage" class="server-error" role="alert">{{ errorMessage }}</p>

        <div class="columns">
            <div v-for="status in COLUMN_ORDER" :key="status" class="panel">
                <h2 :class="`status-${status}`" class="column-title">{{ STATUS_LABELS[status] }}</h2>

                <ul class="sub-list">
                    <li v-for="(customStatus, index) in byColumn[status]" :key="customStatus.id" :class="{ inactive: !customStatus.active }">
                        <template v-if="editingId === customStatus.id">
                            <input v-model="editLabel" maxlength="40" @keyup.enter="saveRename(customStatus)" />
                            <button class="btn-small" :disabled="isBusy" @click="saveRename(customStatus)">OK</button>
                            <button class="btn-small" @click="editingId = null">✕</button>
                        </template>
                        <template v-else>
                            <span class="label">{{ customStatus.label }}</span>
                            <span v-if="customStatus.tickets_count" class="count">{{ customStatus.tickets_count }} Tickets</span>
                            <div class="actions">
                                <button class="btn-small" :disabled="index === 0 || isBusy" title="Nach oben" @click="moveInColumn(customStatus, -1)">↑</button>
                                <button class="btn-small" :disabled="index === byColumn[status].length - 1 || isBusy" title="Nach unten" @click="moveInColumn(customStatus, 1)">↓</button>
                                <button class="btn-small" :disabled="isBusy" @click="startRename(customStatus)">Umbenennen</button>
                                <select
                                    v-if="!customStatus.tickets_count"
                                    class="move-select"
                                    :value="status"
                                    :disabled="isBusy"
                                    title="In andere Spalte verschieben"
                                    @change="moveToColumn(customStatus, $event.target.value)"
                                >
                                    <option v-for="column in COLUMN_ORDER" :key="column" :value="column">{{ STATUS_LABELS[column] }}</option>
                                </select>
                                <button class="btn-small" :disabled="isBusy" @click="toggleActive(customStatus)">
                                    {{ customStatus.active ? 'Deaktivieren' : 'Aktivieren' }}
                                </button>
                                <button v-if="!customStatus.tickets_count" class="btn-small danger" :disabled="isBusy" @click="remove(customStatus)">
                                    Löschen
                                </button>
                            </div>
                        </template>
                    </li>
                    <li v-if="!byColumn[status].length" class="empty">Kein Unterstatus</li>
                </ul>

                <form class="add-row" @submit.prevent="add(status)">
                    <input v-model="newLabels[status]" maxlength="40" placeholder="Neuer Unterstatus" />
                    <button class="btn-small" type="submit" :disabled="!newLabels[status].trim() || isBusy || !isOnline">+ Hinzufügen</button>
                </form>
            </div>
        </div>
    </section>
</template>

<style scoped>
.settings {
    padding: 20px;
}

.settings-head {
    display: flex;
    align-items: center;
    gap: 16px;
}

.settings-head h1 {
    font-size: 28px;
}

.btn-back,
.btn-small {
    border: 2px solid var(--dark);
    border-radius: 10px;
    background: var(--white);
    font-weight: 700;
    cursor: pointer;
}

.btn-back {
    padding: 10px 16px;
    font-size: 20px;
}

.btn-small {
    padding: 6px 10px;
    font-size: 16px;
}

.btn-small:disabled {
    opacity: 0.4;
    cursor: default;
}

.btn-small.danger {
    border-color: var(--danger);
    color: var(--danger);
}

.hint {
    margin: 12px 0 16px;
    font-size: 17px;
    color: #4a4a4a;
}

.server-error {
    font-size: 18px;
    font-weight: 700;
    color: var(--danger);
    margin-bottom: 12px;
}

.columns {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 16px;
}

.column-title {
    padding: 6px 12px;
    border-radius: 8px;
}

.sub-list {
    list-style: none;
    padding: 0;
    margin: 12px 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.sub-list li {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}

.sub-list li.inactive .label {
    text-decoration: line-through;
    opacity: 0.6;
}

.label {
    font-size: 19px;
    font-weight: 700;
}

.count {
    font-size: 15px;
    color: #4a4a4a;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-left: auto;
}

.move-select,
.sub-list input,
.add-row input {
    padding: 6px 8px;
    border: 2px solid var(--dark);
    border-radius: 10px;
    font-size: 16px;
}

.empty {
    color: #4a4a4a;
    font-style: italic;
}

.add-row {
    display: flex;
    gap: 8px;
}

.add-row input {
    flex: 1;
}
</style>
