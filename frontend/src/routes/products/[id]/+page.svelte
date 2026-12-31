<script lang="ts">
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import Main from "$lib/components/layout/Main.svelte";
import { toaster } from "$lib/state/toaster";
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

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSave = () => {
    return updateProduct(data.product.id, {
        name,
        salesPrice: salesPrice !== '' ? Number(salesPrice) : null,
        sellable,
        rentable,
        depositId: depositId || null,
        quantityInCrate: hasCrate ? Number(quantityInCrate) : null,
        unit: Number(productUnit)
    });
}

const onSuccess = () => {
    toaster.success({
        title: 'Änderungen gespeichert',
        description: 'Der Artikel wurde aktualisiert.'
    });
}
</script>

<PageHeadline>Artikel bearbeiten</PageHeadline>

<Main>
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
        {onSuccess}
    />
</Main>


