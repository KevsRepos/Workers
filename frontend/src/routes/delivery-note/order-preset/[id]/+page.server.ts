import { requestWorkers } from '$lib/api/server/requestWorkers';
import { error } from '@sveltejs/kit';

export const load = async ({ params }) => {
    const res = await requestWorkers(`order-presets/${params.id}`).handleResult({
        OrderPresetNotFound: () => error(404, 'Die Bestellvorlage wurde nicht gefunden.')
    });

    return { orderPreset: res };
}