import { requestWorkers } from "$lib/api/server/requestWorkers.js";
import { error } from "@sveltejs/kit";

export const load = async ({ params }) => {
    const { id } = params;

    const res = await requestWorkers(`products/${id}`).handleResult({
        ProductNotFound: () => error(404, 'Der Artikel wurde nicht gefunden.')
    });

    const depositRes = await requestWorkers('deposits');

    return { product: res, deposits: depositRes };
};