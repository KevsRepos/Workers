import type { ProductUnion } from './ProductUnion';
import type { ProductUnionProduct } from './ProductUnionProduct';

export interface ProductUnionDetail extends ProductUnion {
    products: ProductUnionProduct[];
}
