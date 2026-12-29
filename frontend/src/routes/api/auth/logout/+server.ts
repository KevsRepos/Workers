import { json, type RequestHandler } from '@sveltejs/kit';
import { clearAuthCookies } from '$lib/api/server/backendCookies';

export const POST: RequestHandler = async ({ cookies, locals, fetch }) => {
    const response = await fetch(`/workers/logout`, {
        method: 'GET',
    });

    if (!response.ok) {
        //logging
    }

    clearAuthCookies(cookies);

    locals.loggedIn = false;
    
    return json({ success: true });
};
