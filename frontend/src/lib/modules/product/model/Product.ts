import type { Deposit } from './Deposit';

export interface Product {
    id: string;
    name: string;
    salesPrice: number | null;
    deposit: Deposit | null;
    sellable: boolean;
    rentable: boolean;
    quantityInCrate: number | null;
    unit: number;
    createdAt: string;
    updatedAt: string | null;
}


export const productUnits = new Map([
    [0, ''],
    [1, 'Stk.'],
    [2, 'K.'],
    [3, 'Fl.'],
    [4, 'Pkt.'],
]);

export interface SaveProductSuccessData {
    id: string;
}
