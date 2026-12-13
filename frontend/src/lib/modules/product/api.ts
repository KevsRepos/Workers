import type { EndpointErrors } from "$lib/api/endpointErrors";
import { requestWorkers } from "$lib/api/requestWorkers";

export interface ProductInput {
    name: string;
    salesPrice: number | null;
    sellable: boolean;
    rentable: boolean;
    depositId: string | null;
    quantityInCrate: number | null;
    unit: number;
}

/** The business errors saving a product (create or update) can end in. */
export type ProductSaveErrors = EndpointErrors<"POST", "products"> | EndpointErrors<"PUT", `products/${string}`>;

export const searchProducts = (query: string) =>
    requestWorkers(`products/search?productName=${encodeURIComponent(query)}`, "GET");

export const createProduct = (payload: ProductInput) =>
    requestWorkers("products", "POST", payload);

export const updateProduct = (id: string, payload: ProductInput) =>
    requestWorkers(`products/${id}`, "PUT", payload);
