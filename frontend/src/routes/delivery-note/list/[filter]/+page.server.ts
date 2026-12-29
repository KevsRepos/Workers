import { requestWorkers } from "$lib/api/server/requestWorkers.js";
import { error } from "@sveltejs/kit";

export const load = async ({ params }) => {
    const { filter } = params;

    const res = await requestWorkers(`delivery-notes/${filter}`, 'GET').handleResult({
        InvalidDeliveryNoteStatus: () => error(404, 'Diese Ansicht existiert nicht.')
    });

    return { deliveryNotes: res, filter };
};