import { endSession } from "$lib/api/server/endSession";
import { requestWorkers } from "$lib/api/server/requestWorkers";

export const load = async ({ params, cookies }) => {
    const { year, month } = params;

    const res = await requestWorkers(`time-sheets/${year}/${month}`).handleResult({
        AccountNotFound: () => endSession(cookies)
    });

    return { timeSheet: res, year: Number(year), month: Number(month) };
};