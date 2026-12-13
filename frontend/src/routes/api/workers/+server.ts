
import { sendWorkersRequest } from '$lib/api/server/requestWorkers';
import { json } from '@sveltejs/kit';

export const POST = async ({ request, fetch }) => {
    const { endpoint, method, body, withErrors } = await request.json();

    const result = await sendWorkersRequest(fetch, endpoint, method ?? 'GET', body ?? null, withErrors === true);

    return json(result);
};