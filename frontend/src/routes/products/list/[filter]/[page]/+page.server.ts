import { requestWorkers } from "$lib/api/server/requestWorkers";

export const load = async ({ params }) => {
    const { page, filter } = params;

    const res = await requestWorkers(`products/list/${filter}/${page}`);

    return { products: res, filter };
};