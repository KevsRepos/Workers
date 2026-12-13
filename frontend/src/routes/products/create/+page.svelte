<script lang="ts">
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import ProductForm from "$lib/modules/product/components/ProductForm.svelte";
import { createProduct } from "$lib/modules/product/api";
import type { Deposit } from "$lib/modules/product/model/Deposit.d.ts";

let { data }: { data: { deposits: Deposit[] } } = $props();

let name = $state('');
let salesPrice: number | string = $state('');
let sellable = $state(true);
let rentable = $state(false);
let hasCrate = $state(false);
let quantityInCrate = $state(1);
let depositId = $state('');
let productUnit = $state(0);

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSave = () => {
    return createProduct({
        name,
        salesPrice: salesPrice !== '' ? Number(salesPrice) : null,
        sellable,
        rentable,
        depositId: depositId || null,
        quantityInCrate: hasCrate ? Number(quantityInCrate) : null,
        unit: Number(productUnit)
    });
}
</script>

<PageHeadline>Artikel erstellen</PageHeadline>

<ProductForm
    bind:name
    bind:salesPrice
    bind:sellable
    bind:rentable
    bind:hasCrate
    bind:quantityInCrate
    bind:depositId
    bind:productUnit
    deposits={data.deposits}
    onSave={handleSave}
/>
