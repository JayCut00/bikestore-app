import { request } from './http.js';

const BASE_URL = '/api/v1/services';

/** The whole price list, inactive services included; prices are in cents incl. VAT. */
export const fetchServices = () => request('GET', BASE_URL);

export const createService = (service) => request('POST', BASE_URL, service);

/** Always sends the whole service, not only the changed fields. */
export const updateService = (id, service) => request('PUT', `${BASE_URL}/${id}`, service);
