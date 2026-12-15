import { request } from './http.js';

const BASE_URL = '/api/v1';

/** Customers (with bikes) matching name, email, phone or frame number; max 20. */
export const searchCustomers = (term) => request('GET', `${BASE_URL}/customers?search=${encodeURIComponent(term)}`);

/** @param {{first_name, last_name, email?, phone?, sms_opt_in?, bike?: {brand, type, color, model?}}} customer */
export const createCustomer = (customer) => request('POST', `${BASE_URL}/customers`, customer);

export const updateCustomer = (customerId, customer) => request('PUT', `${BASE_URL}/customers/${customerId}`, customer);

export const addBike = (customerId, bike) => request('POST', `${BASE_URL}/customers/${customerId}/bikes`, bike);

export const updateBike = (bikeId, bike) => request('PUT', `${BASE_URL}/bikes/${bikeId}`, bike);

/** All tickets of a bike, picked-up ones included, newest first. */
export const fetchBikeHistory = (bikeId) => request('GET', `${BASE_URL}/bikes/${bikeId}/tickets`);

let bikeOptionsPromise = null;

/** Types, colours, wheel sizes and motor suggestions; fetched once per page load. */
export function fetchBikeOptions() {
    bikeOptionsPromise ??= request('GET', `${BASE_URL}/bike-options`).catch((error) => {
        bikeOptionsPromise = null;
        throw error;
    });

    return bikeOptionsPromise;
}
