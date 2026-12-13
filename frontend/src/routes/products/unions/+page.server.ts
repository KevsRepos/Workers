import { requestWorkers } from "$lib/api/server/requestWorkers.js";

export const load = async () => {
    const res = await requestWorkers('product-unions');

    return { productUnions: res };
};
