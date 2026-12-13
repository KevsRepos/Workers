import { requestWorkers } from '$lib/api/server/requestWorkers';
import { error } from '@sveltejs/kit';

export const load = async ({ params, depends }) => {

    const data = await requestWorkers(`delivery-notes/${params.id}/return-unions`).handleResult({
        DeliveryNoteNotFound: () => error(404, 'Der Lieferschein wurde nicht gefunden.')
    });

    depends('delivery-note:return-unions');

    return { deliveryNote: data.deliveryNote, returnUnions: data.returnUnions };
}