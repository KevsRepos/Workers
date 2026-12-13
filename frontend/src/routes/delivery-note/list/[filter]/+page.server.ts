import { requestWorkers } from "$lib/api/server/requestWorkers.js";

export const load = async ({ params }) => {
    const { filter } = params;

    const res = await requestWorkers(`delivery-notes/${filter}`, 'GET');

    return { deliveryNotes: res, filter };
};