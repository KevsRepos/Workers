<script lang="ts">
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import ProductUnionForm from "$lib/modules/product-union/components/ProductUnionForm.svelte";
import { updateProductUnion } from "$lib/modules/product-union/api";
import { toaster } from "$lib/state/toaster";
import { untrack } from "svelte";

let { data } = $props();

let name = $derived(data.productUnion.name);
// Seeded once: the form mutates the array in place, so it must stay a deep $state and cannot be $derived.
let selectedProducts = $state<{ id: string; name: string }[]>(
    untrack(() => data.productUnion.products.map((p: any) => ({ id: p.product.id, name: p.product.name })))
);

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSave = () => {
    const request = updateProductUnion(data.productUnion.id, {
        name,
        productIds: selectedProducts.map(p => p.id)
    });

    return {
        handleResult: (handlers: Parameters<typeof request.handleResult>[0]) => {
            return request.handleResult(handlers, () => {
                return toaster.success({ title: 'Gespeichert', description: 'Die Einheit wurde gespeichert.' });
            });
        }
    };
}
</script>

<PageHeadline>Einheit bearbeiten</PageHeadline>

<ProductUnionForm
    bind:name
    bind:selectedProducts
    onSave={handleSave}
/>
