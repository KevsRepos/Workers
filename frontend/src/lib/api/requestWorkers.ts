import { WorkersRequest } from '$lib/api/workersRequest';

// Only tells the proxy to hand declared errors back as a result, the handlers themselves run on the client
const sendWorkersRequest = async (endpoint: string, method: string, body: any, withErrors: boolean): Promise<any> => {
    const res = await fetch('/api/workers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ endpoint, method, body, withErrors })
    });

    const json = await res.json();

    if (withErrors && !res.ok) {
        throw new Error(json?.message ?? `Request failed with status ${res.status}`);
    }

    return json;
};

/**
 * The request is only sent once it is awaited or `handleResult` is called on it, see `WorkersRequest`.
 * The route (method + endpoint) is spelled out here only: the handlers `handleResult` requires are derived from it.
 * Every failure other than the declared business errors throws, there is no error page on the client.
 */
export const requestWorkers = <const E extends string, const M extends string = 'GET'>(
    endpoint: E,
    method: M = 'GET' as M,
    body: any = null
) => new WorkersRequest<M, E>((withErrors) => sendWorkersRequest(endpoint, method, body, withErrors));