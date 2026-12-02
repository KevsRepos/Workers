import { getRequestEvent } from '$app/server';

export const requestWorkers = async (endpoint: string, method: string = 'GET', body: any = null) => {
    const { fetch } = getRequestEvent();

    try {
        endpoint = endpoint.replace(/^\/+/, '');

        const res = await fetch(`/workers/${endpoint}`, {
            method,
            headers: { 'Content-Type': 'application/json' },
            body: body ? JSON.stringify(body) : null
        });

        if(!res.ok) {
            throw new Error(await res.text());
        }
        
        const json = await res.json();

        return json;
    } catch(error) {
        console.log(error);
        return { error: `API request failed: ${error}` };
    }
}