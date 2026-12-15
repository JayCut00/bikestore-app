import { ApiError } from '../api/http.js';

/** Every error text of the dashboard. This part says what failed, REASONS says why. */
const ACTIONS = {
    'auth.login': 'Anmelden nicht möglich',
    'auth.password': 'Passwort konnte nicht geändert werden',
    'board.load': 'Tickets konnten nicht geladen werden',
    'ticket.load': 'Ticket konnte nicht geladen werden',
    'ticket.create': 'Ticket konnte nicht angelegt werden',
    'ticket.save': 'Änderungen konnten nicht gespeichert werden',
    'ticket.status': 'Status konnte nicht geändert werden',
    'ticket.undo': 'Rückgängig machen fehlgeschlagen',
    'note.save': 'Notiz konnte nicht gespeichert werden',
    'work.agree': 'Arbeiten konnten nicht festgelegt werden',
    'work.adjust': 'Preis konnte nicht angepasst werden',
    'proposal.send': 'Zusatzarbeit konnte nicht gesendet werden',
    'proposal.approve': 'Zusatzarbeit konnte nicht genehmigt werden',
    'proposal.reject': 'Zusatzarbeit konnte nicht abgelehnt werden',
    'proposal.withdraw': 'Vorschlag konnte nicht zurückgezogen werden',
    'customer.search': 'Kundensuche fehlgeschlagen',
    'customer.save': 'Kunde konnte nicht gespeichert werden',
    'bike.save': 'Fahrrad konnte nicht gespeichert werden',
    'bike.options': 'Auswahllisten für Fahrräder konnten nicht geladen werden',
    'bike.history': 'Reparaturhistorie konnte nicht geladen werden',
    'services.load': 'Preisliste konnte nicht geladen werden',
    'service.save': 'Leistung konnte nicht gespeichert werden',
    'substatus.save': 'Unterstatus konnte nicht gespeichert werden',
    'substatus.delete': 'Unterstatus konnte nicht gelöscht werden',
    'settings.load': 'Einstellungen konnten nicht geladen werden',
    'settings.save': 'Einstellungen konnten nicht gespeichert werden',
};

const REASONS = {
    offline: 'keine Verbindung. Bitte noch einmal versuchen.',
    session: 'Anmeldung abgelaufen. Bitte neu anmelden.',
    forbidden: 'dafür fehlt die Berechtigung.',
    missing: 'nicht mehr vorhanden.',
    busy: 'zu viele Anfragen. Bitte kurz warten.',
    server: 'Fehler auf dem Server. Bitte später noch einmal versuchen.',
    unknown: 'unerwarteter Fehler. Bitte die Seite neu laden.',
};

/** Where the usual "what: why" would be unclear. */
const SPECIFIC = {
    'ticket.load': { missing: 'Dieses Ticket gibt es nicht.' },
};

/** Problems found on the screen itself, before anything is sent. */
const HINTS = {
    price: 'Bitte einen gültigen Preis eingeben, z. B. 12,50.',
    newDue: 'Bitte neues Fertig-bis setzen (Teile sind da).',
    copyLink: 'Kopieren nicht möglich. Bitte den Link markieren und kopieren.',
};

const REASON_BY_STATUS = { 0: 'offline', 401: 'session', 403: 'forbidden', 404: 'missing', 419: 'session', 429: 'busy' };

function reasonOf(error) {
    if (!(error instanceof ApiError)) {
        return 'unknown';
    }

    return REASON_BY_STATUS[error.status] ?? (error.status >= 500 ? 'server' : 'unknown');
}

/** @param {string} action A key of ACTIONS, like "customer.save". */
export function errorMessage(error, action) {
    // The server explains what is wrong with the input, in words meant for staff.
    if (error instanceof ApiError && error.status === 422) {
        return error.message;
    }
    const reason = reasonOf(error);
    if (reason === 'unknown') {
        console.error(error);
    }

    return SPECIFIC[action]?.[reason] ?? `${ACTIONS[action]}: ${REASONS[reason]}`;
}

export const hintMessage = (hint) => HINTS[hint];
