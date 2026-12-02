import type { Handle } from "@sveltejs/kit";
import { PUBLIC_BACKEND_URL } from '$env/static/public';
import { applyBackendCookies } from '$lib/api/server/backendCookies';

const isTokenExpired = (token: string): boolean => {
    try {
        const payload = JSON.parse(atob(token.split('.')[1]));

        return !payload.exp || payload.exp <= Math.floor(Date.now() / 1000);
    } catch {
        return true;
    }
}

export const handle: Handle = async ({ event, resolve }) => {
    const { cookies } = event;
    const token = cookies.get('jwt_token');
    const refreshToken = cookies.get('refresh_token');

    // The access token is short lived: renew it as soon as the user does something
    // and a refresh token exists. This also slides the refresh token expiry.
    // Relative event.fetch calls run through this hook again, so only the absolute backend url is used here.
    if ((!token || isTokenExpired(token)) && refreshToken && !event.url.pathname.startsWith('/api/auth/') && !event.url.pathname.startsWith('/workers/')) {
        try {
            const res = await event.fetch(`${PUBLIC_BACKEND_URL.replace(/\/+$/, '')}/refresh-token`, {
                method: 'GET',
                headers: { cookie: `refresh_token=${refreshToken}` }
            });

            if (res.ok) {
                applyBackendCookies(res, cookies);
            } else if (res.status === 401) {
                // Backend rejected the refresh token (unknown or expired) -> session is over
                cookies.delete('jwt_token', { path: '/' });
                cookies.delete('refresh_token', { path: '/' });
            }
        } catch (error) {
            // Backend not reachable: keep the cookies, the next action retries
            console.log(error);
        }
    }

    event.locals.loggedIn = !!cookies.get('jwt_token') || !!cookies.get('refresh_token');

    return await resolve(event);
}
