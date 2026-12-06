<script lang="ts">
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import ProductUnionForm from "$lib/modules/product-union/components/ProductUnionForm.svelte";
import { updateProductUnion } from "$lib/modules/product-union/api";
import { untrack } from "svelte";

let { data } = $props();

let name = $derived(data.productUnion.name);
// Seeded once: the form mutates the array in place, so it must stay a deep $state and cannot be $derived.
let selectedProducts = $state<{ id: string; name: string }[]>(
    untrack(() => data.productUnion.products.map((p: any) => ({ id: p.product.id, name: p.product.name })))
);

let saving = $state(false);
let error = $state('');
let success = $state('');

async function handleSave() {
    saving = true;
    error = '';
    success = '';

    try {
        await updateProductUnion(data.productUnion.id, {
            name,
            productIds: selectedProducts.map(p => p.id)
        });
        success = 'Gespeichert';
    } catch (e: any) {
        error = e.message || 'Fehler beim Speichern';
    } finally {
        saving = false;
    }
}
</script>

<PageHeadline>Einheit bearbeiten</PageHeadline>

<ProductUnionForm
    bind:name
    bind:selectedProducts
    onSave={handleSave}
    {saving}
    {error}
    {success}
/>
