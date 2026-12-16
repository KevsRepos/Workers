import type { Product } from "$lib/modules/product/model/Product";
import type { Deposit } from "$lib/modules/product/model/Deposit";
import type { Customer } from "$lib/modules/customer/model/types";

interface Address {
    street: string;
    houseNumber: string;
    postalCode: string;
    city: string;
}

export interface DeliveryNote {
    id: string;
    deliveryDate: string; // ISO date string
    delivery: boolean;
    displayName: string;
    shippingAddress?: Address;
    billingAddress?: Address;
    deliveryNoteProducts: DeliveryNoteProduct[];
    status: number,
    shortDescription?: string | null;
    privateDescription?: string | null;
    assignment?: string | null;
    adultGuests?: number | null;
    childGuests?: number | null;
    callBefore?: boolean | null;
    pickupDate?: string | null;
}

export interface DeliveryNoteProduct {
    id: string;
    quantity: number | null;
    product: Product;
    returnNoteEntry: ReturnNoteEntry | null;
}

export interface ReturnNoteEntry {
    id: string;
    returnedTotal: number | null;
    returnedTotalBottles: number | null;
    returnedFull: number | null;
    returnedFullBottles: number | null;
}

export interface ReturnUnion {
    name: string;
    isUnion: boolean;
    quantity: number;
    unit: number;
    rentable: boolean;
    quantityInCrate: number | null;
    deposit: Deposit | null;
    deliveryNoteProductIds: string[];
    returnNoteEntry: ReturnNoteEntry | null;
}