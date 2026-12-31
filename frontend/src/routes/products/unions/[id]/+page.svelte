<script lang="ts">
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import Main from "$lib/components/layout/Main.svelte";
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
    return updateProductUnion(data.productUnion.id, {
        name,
        productIds: selectedProducts.map(p => p.id)
    });
}

const onSuccess = () => {
    toaster.success({ title: 'Änderungen gespeichert', description: 'Die Einheit wurde aktualisiert.' });
}
</script>

<PageHeadline>Einheit bearbeiten</PageHeadline>

<Main>
    <ProductUnionForm
        bind:name
        bind:selectedProducts
        onSave={handleSave}
        {onSuccess}
    />
</Main>
