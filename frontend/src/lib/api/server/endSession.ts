import { clearAuthCookies } from '$lib/api/server/backendCookies';
import { redirect, type Cookies } from '@sveltejs/kit';

/**
 * Ends the session on the server: removes the auth cookies and redirects to the start page,
 * the layout shows the login as soon as no cookies are left. Meant as a `handleResult` handler,
 * e.g. for `AccountNotFound` (the account behind the session is gone).
 */
export const endSession = (cookies: Cookies): never => {
    clearAuthCookies(cookies);

    redirect(303, '/');
};
