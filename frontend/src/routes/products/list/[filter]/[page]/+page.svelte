<script lang="ts">
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import Main from "$lib/components/layout/Main.svelte";
import Pagination from "$lib/components/navigation/Pagination.svelte";
import { Boxes, CirclePlus, Pen } from "@lucide/svelte";
import { Navigation } from "@skeletonlabs/skeleton-svelte";
import { centToEuro } from "$lib/functions/helpers";
import { goto } from "$app/navigation";
import TopNavigation from "$lib/components/navigation/TopNavigation.svelte";
import ItemList from "$lib/components/layout/ItemList.svelte";
import type { Product } from "$lib/modules/product/model/Product";

let { data } = $props();

const filterOptions = [
    { value: 'all', label: 'Alle' },
    { value: 'with-deposit', label: 'Mit Pfand' },
    { value: 'without-deposit', label: 'Ohne Pfand' },
    { value: 'sellable', label: 'Verkäuflich' },
    { value: 'rentable', label: 'Leihartikel' },
];

let filter = $derived(data.filter);

const onFilterChange = () => {
    goto(`/products/list/${filter}/1`);
}

let items = $derived((data.products.data as Product[]).map((productData) => {
    return {
        id: productData.id,
        href: `/products/${productData.id}`,
        label: productData.name,
        product: productData
    }
}))
</script>

<TopNavigation>
    <Navigation.TriggerAnchor href="/products/create">
        <CirclePlus />
        <Navigation.TriggerText>Anlegen</Navigation.TriggerText>
    </Navigation.TriggerAnchor>
    <Navigation.TriggerAnchor href="/products/unions">
        <Boxes />
        <Navigation.TriggerText>Einheiten</Navigation.TriggerText>
    </Navigation.TriggerAnchor>
    <Navigation.TriggerAnchor>
        <select bind:value={filter} onchange={onFilterChange}>
            {#each filterOptions as opt}
                <option value={opt.value}>{opt.label}</option>
            {/each}
        </select>
    </Navigation.TriggerAnchor>
</TopNavigation>

<PageHeadline>Artikel</PageHeadline>

<Main width="full">
    <div class="px-4 pb-2 font-bold">{data.products.total} Artikel gesamt</div>

    <ItemList items={items}>
        {#snippet children({ product })}
            <div class="flex flex-col py-2">
                <div class="font-bold pb-4">{product.name}</div>
                <div>
                    {#if product.sellable}
                        Verkäuflich
                    {:else if product.rentable}
                        Leihartikel
                    {/if}
                </div>
                <div>
                    {#if product.quantityInCrate}
                        {product.quantityInCrate} Stk. in Kiste
                    {:else}
                        Einzelartikel
                    {/if}
                </div>
                <div>
                    {#if product.deposit}
                        {#if product.deposit.crateAmount}
                            {centToEuro(product.deposit.singleAmount)}€ * {centToEuro(product.deposit.crateAmount)}€ Pfand
                        {:else}
                            {centToEuro(product.deposit.singleAmount)}€
                        {/if}
                    {:else}
                        Kein Pfand
                    {/if}
                </div>
            </div>
        {/snippet}
    </ItemList>

    <div class="mt-4 flex justify-center">
        <Pagination data={data.products} href={`/products/list/${filter}`} />
    </div>
</Main>