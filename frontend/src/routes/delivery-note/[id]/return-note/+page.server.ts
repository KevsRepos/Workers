import { requestWorkers } from '$lib/api/server/requestWorkers';
import { error } from '@sveltejs/kit';

export const load = async ({ params, }) => {
    const res = await requestWorkers(`delivery-note/${params.id}`).handleResult({
        DeliveryNoteNotFound: () => error(404, 'Der Lieferschein wurde nicht gefunden.')
    });

    return { deliveryNote: res.deliveryNote, returnUnions: res.returnUnions };
}