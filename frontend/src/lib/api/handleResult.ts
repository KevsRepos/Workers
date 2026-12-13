import type { ApiError, ApiResult } from '$lib/api/types';
import type { BusinessException } from '$lib/exceptions/generated/endpointErrors';

/** One handler per error code; the handler of a code only receives errors of that code. */
export type ErrorHandlers<C extends BusinessException, R = unknown> = { [K in C]: (error: ApiError<K>) => R };

/**
 * Unwraps a result: returns the data, or calls the handler of every error that occurred
 * (in the order the backend reported them) and returns the result of the last handler.
 * There has to be a handler for every declared error, otherwise this does not compile.
 * A handler that throws (`error()`, `redirect()`) stops the processing and keeps its error case out of the return type.
 * `onSuccess` is called with the data of a successful result, so a caller can tell success from handled errors.
 */
export const handleResult = <T, C extends BusinessException, R>(
    result: ApiResult<T, C>,
    handlers: ErrorHandlers<C, R>,
    onSuccess?: (data: T) => void
): T | R => {
    if (result.ok) {
        onSuccess?.(result.data);

        return result.data;
    }

    let handled!: R;

    for (const error of result.errors) {
        handled = (handlers[error.code] as (error: ApiError<C>) => R)(error);
    }

    return handled;
};
