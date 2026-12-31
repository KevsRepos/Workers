<script lang="ts">
import { goto } from "$app/navigation";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import Main from "$lib/components/layout/Main.svelte";
import ProductUnionForm from "$lib/modules/product-union/components/ProductUnionForm.svelte";
import { createProductUnion } from "$lib/modules/product-union/api";
import type { SaveProductUnionSuccessData } from "$lib/modules/product/model/ProductUnion";
import { toaster } from "$lib/state/toaster";

let name = $state('');
let selectedProducts = $state<{ id: string; name: string }[]>([]);

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSave = () => {
    return createProductUnion({
        name,
        productIds: selectedProducts.map(p => p.id)
    });
}

const onSuccess = (data: SaveProductUnionSuccessData) => {
    toaster.success({
        title: 'Gespeichert',
        description: 'Die Einheit wurde gespeichert und kann verwendet werden.'
    });

    goto(`/products/unions/${data.id}`);
}
</script>

<PageHeadline>Gebinde erstellen</PageHeadline>

<Main>
    <ProductUnionForm
        bind:name
        bind:selectedProducts
        onSave={handleSave}
        {onSuccess}
    />
</Main>
