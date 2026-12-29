import type { Cookies } from '@sveltejs/kit';
import { dev } from '$app/environment';

/**
 * Removes the auth cookies (session is over).
 */
export const clearAuthCookies = (cookies: Cookies) => {
    cookies.delete('jwt_token', { path: '/' });
    cookies.delete('refresh_token', { path: '/' });
};

/**
 * Copies the auth cookies of a backend response (login / refresh) into the SvelteKit cookie jar.
 */
export const applyBackendCookies = (response: Response, cookies: Cookies) => {
    const httpCookies = response.headers.getSetCookie();

    for (const cookie of httpCookies) {
        const [nameValue, ...attributes] = cookie.split(';');
        const separatorIndex = nameValue.indexOf('=');

        const name = nameValue.slice(0, separatorIndex).trim();
        const value = nameValue.slice(separatorIndex + 1).trim();

        const pathAttribute = attributes.find(a =>
            a.trim().toLowerCase().startsWith('path=')
        );

        const path = pathAttribute?.split('=')[1].trim() ?? '/';

        if(name !== 'refresh_token' && name !== 'jwt_token') {
            continue;
        }

        const options = {
            path: path,
            httpOnly: attributes.some(a => a.trim().toLowerCase() === 'httponly'),
            secure: !dev,
            sameSite: 'lax' as const,
            expires: undefined as Date | undefined
        };

        const expires = attributes.find(a => a.trim().toLowerCase().startsWith('expires='));

        if (expires) {
            options.expires = new Date(expires.trim().slice(8));
        }

        cookies.set(name, value, options);
    }
}
