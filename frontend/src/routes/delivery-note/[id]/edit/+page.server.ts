import { requestWorkers } from '$lib/api/server/requestWorkers';
import { error } from '@sveltejs/kit';

export const load = async ({ params }) => {
    const { id } = params;

    const res = await requestWorkers(`delivery-note/${id}`).handleResult({
        DeliveryNoteNotFound: () => error(404, 'Dieser Lieferschein kann derzeit nicht bearbeitet werden.')
    });

    return res;
}