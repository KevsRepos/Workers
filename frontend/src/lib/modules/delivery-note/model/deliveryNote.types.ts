interface DeliveryNoteProductDto {
    id?: string;
    productId: string;
    quantity: number | null;
    name: string;
    unit: number;
}

export type { DeliveryNoteProductDto };
