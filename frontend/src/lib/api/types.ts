import type { BusinessException } from '$lib/exceptions/generated/endpointErrors';

export interface ApiError<C extends BusinessException> {
    code: C;
}

/**
 * Result of a request that declares the business errors it can produce; `requestWorkers` unwraps it with
 * `handleResult` for the handlers it is given.
 * A failed request carries every error the backend reported (e.g. all violated constraints).
 * `handleResult` requires a handler for every declared error.
 */
export type ApiResult<T, C extends BusinessException> =
    | { ok: true; data: T }
    | { ok: false; errors: ApiError<C>[] };
