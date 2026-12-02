import { json, type RequestHandler } from '@sveltejs/kit';
import { PUBLIC_BACKEND_URL } from '$env/static/public';
import { applyBackendCookies } from '$lib/api/server/backendCookies';

export const POST: RequestHandler = async ({ request, cookies, fetch }) => {
    const { username, password } = await request.json();

    const response = await fetch(`${PUBLIC_BACKEND_URL.replace(/\/+$/, '')}/login`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ username, password })
    });

    if (!response.ok) {
        return json({ error: await response.text() }, { status: 401 });
    }

    applyBackendCookies(response, cookies);

    return json({ success: true });
};
