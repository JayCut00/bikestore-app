import { request } from './http.js';

const BASE_URL = '/api/v1';

export const fetchTickets = () => request('GET', `${BASE_URL}/tickets`);

/** Staff who can be assigned to a ticket or named on a status change. */
export const fetchMechanics = () => request('GET', `${BASE_URL}/mechanics`);

/** @param {{customer_id: number, bike_id: number, subject: string, mechanic_id: number, due_at: string}} ticket */
export const createTicket = (ticket) => request('POST', `${BASE_URL}/tickets`, ticket);

/** @param {{status: string, changed_by: ?number, due_at?: string, parts_days?: number}} change */
export const changeTicketStatus = (ticketId, change) => request('POST', `${BASE_URL}/tickets/${ticketId}/status`, change);

/** Restores the previous status state (undo). */
export const restoreTicket = (ticketId, state) => request('POST', `${BASE_URL}/tickets/${ticketId}/restore`, state);

/** Ticket page: ticket with customer, bike, who edited it and internal notes. */
export const fetchTicket = (ticketNumber) => request('GET', `${BASE_URL}/tickets/${encodeURIComponent(ticketNumber)}`);

/** @param {{subject: string, description?: string, mechanic_id: number, due_at?: string}} details */
export const updateTicket = (ticketId, details) => request('PUT', `${BASE_URL}/tickets/${ticketId}`, details);

// Both return the updated ticket page.

/** Work agreed with the customer at drop-off; can be set once per ticket. */
export const agreeWork = (ticketId, items) => request('POST', `${BASE_URL}/tickets/${ticketId}/items`, { items });

/** Owner only: lower the price of agreed work or drop the line. */
export const adjustWork = (itemId, priceCents, removed) => request('PUT', `${BASE_URL}/ticket-items/${itemId}`, { price_cents: priceCents, removed });

export const addTicketNote = (ticketId, body) => request('POST', `${BASE_URL}/tickets/${ticketId}/notes`, { body });

/** Sub-statuses inside the board columns (inactive ones included). */
export const fetchCustomStatuses = () => request('GET', `${BASE_URL}/custom-statuses`);

/** @param {{label: string, status: string, sort?: number, active?: boolean}} customStatus */
export const createCustomStatus = (customStatus) => request('POST', `${BASE_URL}/custom-statuses`, customStatus);

export const updateCustomStatus = (id, customStatus) => request('PUT', `${BASE_URL}/custom-statuses/${id}`, customStatus);

export const deleteCustomStatus = (id) => request('DELETE', `${BASE_URL}/custom-statuses/${id}`);
