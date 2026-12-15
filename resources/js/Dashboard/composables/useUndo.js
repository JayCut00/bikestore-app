import { onBeforeUnmount, ref } from 'vue';
import { restoreTicket } from '../api/ticketApi.js';
import { STATUS_LABELS } from '../utils/ticketUtils.js';

const UNDO_TIME_MS = 10000;

/**
 * The undo bar after a status change.
 *
 * @param {object} board From provideBoard().
 * @param {() => void} onRestored
 */
export function useUndo({ isOnline, loading, replaceTicket }, onRestored) {
    // { ticketId, previous, message }; null hides the bar.
    const lastChange = ref(null);
    let hideTimeout = null;

    function hide() {
        clearTimeout(hideTimeout);
        lastChange.value = null;
    }

    /** Takes the ticket as it was and as the server returned it after the change. */
    function offerUndo(before, after) {
        hide();
        lastChange.value = {
            ticketId: before.id,
            previous: {
                status: before.status,
                custom_status_id: before.custom_status?.id ?? null,
                due_at: before.due_at,
                parts_days: before.parts_days,
                parts_eta: before.parts_eta,
                status_changed_by: before.status_changed_by?.id ?? null,
            },
            message: `Status geändert: ${STATUS_LABELS[after.status]}`,
        };
        hideTimeout = setTimeout(hide, UNDO_TIME_MS);
    }

    async function undo() {
        if (!lastChange.value || !isOnline.value) {
            return;
        }
        const { ticketId, previous } = lastChange.value;
        hide();
        await loading.run(async () => {
            replaceTicket(await restoreTicket(ticketId, previous));
            onRestored();
        }, 'ticket.undo');
    }

    onBeforeUnmount(hide);

    return { lastChange, offerUndo, undo };
}
