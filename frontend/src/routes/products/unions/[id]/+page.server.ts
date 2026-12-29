import { requestWorkers } from "$lib/api/server/requestWorkers";
import { error } from "@sveltejs/kit";

export const load = async ({ params }) => {
    const { id } = params;

    const res = await requestWorkers(`product-unions/${id}`).handleResult({
        ProductUnionNotFound: () => error(404, 'Die Produkt-Einheit wurde nicht gefunden.')
    });

    return { productUnion: res };
};