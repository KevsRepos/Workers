import type { EndpointErrors } from "$lib/api/endpointErrors";
import { requestWorkers } from "$lib/api/requestWorkers";

/** The business errors saving an order preset (create or update) can end in. */
export type OrderPresetSaveErrors = EndpointErrors<"POST", "order-presets"> | EndpointErrors<"PUT", `order-presets/${string}`>;

export const getOrderPresets = () =>
    requestWorkers("order-presets");

export const createOrderPreset = (payload: { name: string; productIds: string[] }) =>
    requestWorkers("order-presets", "POST", payload);

export const updateOrderPreset = (id: string, payload: { name: string; productIds: string[] }) =>
    requestWorkers(`order-presets/${id}`, "PUT", payload);