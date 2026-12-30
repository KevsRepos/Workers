import type { EndpointErrors } from "$lib/api/endpointErrors";
import { requestWorkers } from "$lib/api/requestWorkers";

export interface ProductUnionInput {
    name: string;
    productIds: string[];
}

/** The business errors saving a product union (create or update) can end in. */
export type ProductUnionSaveErrors = EndpointErrors<"POST", "product-unions"> | EndpointErrors<"PUT", `product-unions/${string}`>;

export const createProductUnion = (payload: ProductUnionInput) =>
    requestWorkers("product-unions", "POST", payload);

export const updateProductUnion = (id: string, payload: ProductUnionInput) =>
    requestWorkers(`product-unions/${id}`, "PUT", payload);
