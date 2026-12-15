import { ensureCsrfCookie, request } from './http.js';

/** @returns the logged-in user ({ id, name, role, must_change_password, can }) */
export async function login({ email, password, remember }) {
    await ensureCsrfCookie();

    return request('POST', '/login', { email, password, remember });
}

/** Replaces the password someone was given; returns the user like login(). */
export const changePassword = ({ password, password_confirmation }) => request('PUT', '/password', { password, password_confirmation });

export const logout = () => request('POST', '/logout');

/** The logged-in user, or throws an ApiError with status 401 when nobody is logged in. */
export const fetchCurrentUser = () => request('GET', '/api/v1/me');
