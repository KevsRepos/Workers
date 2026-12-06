<script lang="ts">
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import ProductForm from "$lib/modules/product/components/ProductForm.svelte";
import { updateProduct } from "$lib/modules/product/api";
import type { Product } from "$lib/modules/product/model/Product";
import type { Deposit } from "$lib/modules/product/model/Deposit.d.ts";

let { data }: { data: { product: Product; deposits: Deposit[] } } = $props();

let name = $derived(data.product.name);
let salesPrice = $derived(data.product.salesPrice ?? '');
let sellable = $derived(data.product.sellable);
let rentable = $derived(data.product.rentable);
let hasCrate = $derived(data.product.quantityInCrate !== null);
let quantityInCrate = $derived(data.product.quantityInCrate ?? 1);
let depositId = $derived(data.product.deposit?.id ?? '');
let productUnit = $derived(data.product.unit);

let saving = $state(false);
let error = $state('');
let success = $state('');

async function handleSave() {
    saving = true;
    error = '';
    success = '';

    try {
        await updateProduct(data.product.id, {
            name,
            salesPrice: salesPrice !== '' ? Number(salesPrice) : null,
            sellable,
            rentable,
            depositId: depositId || null,
            quantityInCrate: hasCrate ? Number(quantityInCrate) : null,
            unit: Number(productUnit)
        });
        success = 'Gespeichert';
    } catch (e: any) {
        error = e.message || 'Fehler beim Speichern';
    } finally {
        saving = false;
    }
}
</script>

<PageHeadline>Artikel bearbeiten</PageHeadline>

<ProductForm
    bind:name
    bind:salesPrice
    bind:sellable
    bind:rentable
    bind:hasCrate
    bind:quantityInCrate
    bind:depositId
    deposits={data.deposits}
    bind:productUnit
    onSave={handleSave}
    {saving}
    {error}
    {success}
/>


