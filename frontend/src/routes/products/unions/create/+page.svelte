<script lang="ts">
import { goto } from "$app/navigation";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import ProductUnionForm from "$lib/modules/product-union/components/ProductUnionForm.svelte";
import { createProductUnion } from "$lib/modules/product-union/api";
import { toaster } from "$lib/state/toaster";

let name = $state('');
let selectedProducts = $state<{ id: string; name: string }[]>([]);

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSave = () => {
    const request = createProductUnion({
        name,
        productIds: selectedProducts.map(p => p.id)
    });

    return {
        handleResult: (handlers: Parameters<typeof request.handleResult>[0]) => {
            return request.handleResult(handlers, (json) => {
                goto(`/products/unions/${json.data.id}`);

                toaster.success({
                    title: 'Gespeichert',
                    description: 'Die Einheit wurde gespeichert und kann verwendet werden.'
                })
            });
        }
    };
}
</script>

<PageHeadline>Gebinde erstellen</PageHeadline>

<ProductUnionForm
    bind:name
    bind:selectedProducts
    onSave={handleSave}
/>
