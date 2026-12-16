// Column order on the board.
// Approval comes before ordering parts. This is the usual flow, not a fixed route:
// a ticket may move from any status to any other.
export const COLUMN_ORDER = ['angenommen', 'in_arbeit', 'freigabe', 'teile', 'fertig'];

// Choices in the status popup. "abgeholt" hides the ticket from the board but keeps it in the database.
// "freigabe" is missing: only sending extra work to the customer sets it.
export const SELECTABLE_STATUSES = ['angenommen', 'in_arbeit', 'teile', 'fertig', 'abgeholt'];

export const STATUS_LABELS = {
    angenommen: 'Angenommen',
    in_arbeit: 'In Arbeit',
    teile: 'Wartet auf Teile',
    freigabe: 'Wartet auf Freigabe',
    fertig: 'Fertig',
    abgeholt: 'Abgeholt',
};

export const pad = (n) => String(n).padStart(2, '0');

/** Formats a Date as a local "YYYY-MM-DDTHH:mm" value (datetime-local input format). */
export function toLocalInputValue(date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/** Builds a local due date relative to today, e.g. isoDue(1, "09:00") = tomorrow 09:00. */
export function isoDue(dayOffset, time) {
    const date = new Date();
    date.setDate(date.getDate() + dayOffset);
    const [hours, minutes] = time.split(':');
    date.setHours(+hours, +minutes, 0, 0);

    return toLocalInputValue(date);
}

/** Expected parts arrival as "YYYY-MM-DD", `days` from today. */
export function partsEtaFromDays(days) {
    const date = new Date();
    date.setDate(date.getDate() + days);

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

// Days the workshop is open, 0 = Sunday. Keep in step with "workdays" in config/shop.php.
const WORKDAYS = [2, 3, 4, 5, 6];

/** The first workday after the parts arrive as "YYYY-MM-DD"; late parts count as arriving today. */
export function readyAfterParts(partsEta) {
    const today = partsEtaFromDays(0);
    const date = new Date(`${partsEta > today ? partsEta : today}T00:00`);
    do {
        date.setDate(date.getDate() + 1);
    } while (!WORKDAYS.includes(date.getDay()));

    return toLocalInputValue(date).slice(0, 10);
}

/** "2026-12-14T15:30" -> "14.12.2026" */
export function formatDate(isoDateTime) {
    const date = new Date(isoDateTime);

    return `${pad(date.getDate())}.${pad(date.getMonth() + 1)}.${date.getFullYear()}`;
}

/** "2026-12-14T15:30" -> "14.12.2026, 15:30" (for notes and "zuletzt bearbeitet"). */
export function formatTimestamp(isoDateTime) {
    if (!isoDateTime) {
        return '';
    }
    const date = new Date(isoDateTime);

    return `${formatDate(isoDateTime)}, ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/** The hash address of a ticket page, e.g. "#/tickets/2026-0004". */
export const ticketPageHash = (ticketNumber) => `#/tickets/${ticketNumber}`;

/** Leaves the open page; the board itself has no hash. */
export function goToBoard() {
    window.location.hash = '';
}

export function formatEta(iso) {
    const date = new Date(`${iso}T00:00`);
    const weekday = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'][date.getDay()];

    return `${weekday} ${pad(date.getDate())}.${pad(date.getMonth() + 1)}.`;
}

export function dueDate(ticket) {
    if (!ticket.due_at) {
        return null;
    }
    const date = new Date(ticket.due_at);

    return isNaN(date.getTime()) ? null : date;
}

export function formatDue(ticket) {
    if (ticket.status === 'freigabe') {
        return 'Freigabe ausstehend';
    }
    if (ticket.status === 'teile') {
        if (!ticket.parts_eta) {
            return 'Wird gesetzt, wenn Teile da sind';
        }
        const isLate = ticket.parts_eta < partsEtaFromDays(0);

        return `Teile ca. ${formatEta(ticket.parts_eta)} · ${isLate ? 'Fertig-bis folgt' : `Fertig ca. ${formatEta(readyAfterParts(ticket.parts_eta))}`}`;
    }
    const date = dueDate(ticket);
    if (!date) {
        return 'Kein Termin';
    }
    const time = `${pad(date.getHours())}:${pad(date.getMinutes())}`;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const day = new Date(date);
    day.setHours(0, 0, 0, 0);
    const diff = Math.round((day - today) / 86400000);

    if (diff === 0) {
        return `Heute, ${time}`;
    }
    if (diff === 1) {
        return `Morgen, ${time}`;
    }
    if (diff === -1) {
        return `Gestern, ${time}`;
    }

    return `${pad(date.getDate())}.${pad(date.getMonth() + 1)}., ${time}`;
}

/** Sorts by promised time; tickets without a date go last. */
export function byDue(a, b) {
    const dateA = dueDate(a);
    const dateB = dueDate(b);

    return (dateA ? dateA.getTime() : Infinity) - (dateB ? dateB.getTime() : Infinity);
}

export function isOverdue(ticket, now = Date.now()) {
    // Done, picked up, or waiting for parts/approval (no promised date shown): never overdue.
    if (['fertig', 'abgeholt', 'teile', 'freigabe'].includes(ticket.status)) {
        return false;
    }
    const due = dueDate(ticket);

    return due !== null && now > due.getTime();
}

export function brandOf(ticket) {
    return ticket.bike.brand;
}
