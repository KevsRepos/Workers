import { getRequestEvent } from '$app/server';
import { endpointErrorsFor } from '$lib/api/endpointErrors';
import { WorkersRequest } from '$lib/api/workersRequest';
import { error } from '@sveltejs/kit';

/**
 * Sends the request to the backend, only meant for `requestWorkers` and the client proxy (`/api/workers`).
 * Without `withErrors` the parsed body is returned as is.
 * With `withErrors` the business errors of the backend route (generated from the backend) are returned as an
 * `ApiResult`; every other failure throws `error()` and ends up on the error page.
 */
export async function sendWorkersRequest(
    fetch: typeof globalThis.fetch,
    endpoint: string,
    method: string,
    body: any,
    withErrors: boolean
): Promise<any> {
    endpoint = endpoint.replace(/^\/+/, '');

    const res = await fetch(`/workers/${endpoint}`, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: body ? JSON.stringify(body) : null
    });

    const json = await res.json().catch(() => null);

    if (!res.ok) {
        const codes: unknown = json?.errors;
        const declared = withErrors ? endpointErrorsFor(method, endpoint) : null;

        // Only declared errors are handed to the caller; anything else (also a mix) ends up on the error page
        if (
            declared &&
            Array.isArray(codes) &&
            codes.length > 0 &&
            codes.every((code) => declared.includes(code))
        ) {
            return { ok: false, errors: codes.map((code) => ({ code })) };
        }

        error(res.status, 'Ein Fehler ist aufgetreten.');
    }

    if (json === null) {
        throw new Error('Failed to parse response');
    }

    return withErrors ? { ok: true, data: json } : json;
}

/**
 * The request is only sent once it is awaited or `handleErrors` is called on it, see `WorkersRequest`.
 * The route (method + endpoint) is spelled out here only: the handlers `handleErrors` requires are derived from it.
 */
export const requestWorkers = <const E extends string, const M extends string = 'GET'>(
    endpoint: E,
    method: M = 'GET' as M,
    body: any = null
) => {
    const { fetch } = getRequestEvent();

    return new WorkersRequest<M, E>((withErrors) => sendWorkersRequest(fetch, endpoint, method, body, withErrors));
};
