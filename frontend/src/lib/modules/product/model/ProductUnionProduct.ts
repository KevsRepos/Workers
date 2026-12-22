import type { Product } from './Product';

export interface ProductUnionProduct {
    id: string;
    product: Product;
    createdAt: string;
    updatedAt: string | null;
}
