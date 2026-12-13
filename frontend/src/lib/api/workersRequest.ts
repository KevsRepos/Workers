import type { EndpointErrors } from '$lib/api/endpointErrors';
import { handleResult, type ErrorHandlers } from '$lib/api/handleResult';
import type { BusinessException } from '$lib/exceptions/generated/endpointErrors';

/**
 * A request to a backend route that has not been sent yet. Method `M` and endpoint `E` are only there for the type
 * of `handleResult`: the handlers it requires are derived from the route, so the route is spelled out once, where
 * the request is created, and api wrapper functions can simply return the request.
 *
 * - `await request` sends it as is: the parsed body, every error ends up on the error page / throws.
 * - `request.handleResult(handlers, onSuccess?)` sends it and passes the business errors the route declares to the handlers.
 */
export class WorkersRequest<M extends string, E extends string> implements PromiseLike<any> {
    constructor(private readonly send: (withErrors: boolean) => Promise<any>) {}

    then<R1 = any, R2 = never>(
        onfulfilled?: ((value: any) => R1 | PromiseLike<R1>) | null,
        onrejected?: ((reason: unknown) => R2 | PromiseLike<R2>) | null
    ): Promise<R1 | R2> {
        return this.send(false).then(onfulfilled, onrejected);
    }

    catch(onrejected?: ((reason: unknown) => unknown) | null): Promise<any> {
        return this.then(undefined, onrejected);
    }

    finally(onfinally?: (() => void) | null): Promise<any> {
        return this.then().finally(onfinally);
    }

    async handleResult(handlers: ErrorHandlers<EndpointErrors<M, E>>, onSuccess?: (data: any) => void): Promise<any> {
        return handleResult(await this.send(true), handlers as ErrorHandlers<BusinessException>, onSuccess);
    }
}
