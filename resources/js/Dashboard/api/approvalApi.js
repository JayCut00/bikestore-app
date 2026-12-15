import { request } from './http.js';

const BASE_URL = '/api/v1';

/** Proposals the owner still has to check (owner only). */
export const fetchProposalsToReview = () => request('GET', `${BASE_URL}/approval-requests`);

// These three return the updated ticket page.

/** @param {{reason: string, proposed_by?: number, items: object[]}} proposal */
export const proposeExtraWork = (ticketId, proposal) => request('POST', `${BASE_URL}/tickets/${ticketId}/approval-requests`, proposal);

export const reviewProposal = (id, approved, note = null) => request('POST', `${BASE_URL}/approval-requests/${id}/review`, { approved, note });

export const withdrawProposal = (id) => request('POST', `${BASE_URL}/approval-requests/${id}/withdraw`);

export const fetchApprovalSettings = () => request('GET', `${BASE_URL}/approval-settings`);

export const updateApprovalSettings = (settings) => request('PUT', `${BASE_URL}/approval-settings`, settings);
