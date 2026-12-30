import type { Customer } from "$lib/modules/customer/model/types";
import type { DeliveryNoteProductDto } from "$lib/modules/delivery-note/model/deliveryNote.types";

export class DeliveryNoteForm {
    id: string|null = $state(null);
    customer: Customer | null = $state(null);
    deliveryDate: string = $state('');
    delivery = $state<boolean|null>();
    pickupDate: string | null = $state(null);
    products: DeliveryNoteProductDto[] = $state([]);
    shortDescription: string = $state('');
    privateDescription: string = $state('');
    assignment: string = $state('');
    shippingAddressId: string|null = $state(null);
    billingAddressId: string|null = $state(null);
    adultGuests: number|null = $state(null);
    childGuests: number|null = $state(null);
    callBefore: boolean = $state(false);
}

/** Field and form errors of the delivery note form, keyed by the input they belong to; set from the backend's business errors. */
export interface DeliveryNoteFormErrors {
    form?: string;
    customer?: string;
    deliveryDate?: string;
    products?: string;
    shortDescription?: string;
    privateDescription?: string;
    adultGuests?: string;
    childGuests?: string;
}

// export const deliveryNoteForm = new DeliveryNoteForm();
export type { Address, Customer } from "$lib/modules/customer/model/types";
export type { DeliveryNoteProductDto } from "$lib/modules/delivery-note/model/deliveryNote.types";
