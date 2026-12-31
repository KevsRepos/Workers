export interface ProductUnion {
    id: string;
    name: string;
    createdAt: string;
    updatedAt: string | null;
}

export interface SaveProductUnionSuccessData {
    id: string;
}
