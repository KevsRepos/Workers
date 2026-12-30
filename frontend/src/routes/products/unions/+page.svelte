<script lang="ts">
import ItemList from "$lib/components/layout/ItemList.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import Main from "$lib/components/layout/Main.svelte";
import TopNavigation from "$lib/components/navigation/TopNavigation.svelte";
import type { ProductUnion } from "$lib/modules/product/model/ProductUnion.js";
import { CirclePlus, Pen } from "@lucide/svelte";
import { Navigation } from "@skeletonlabs/skeleton-svelte";

let { data } = $props();

let items = $derived((data.productUnions as ProductUnion[]).map((union: ProductUnion) => {
    return {
        id: union.id,
        href: `/products/unions/${union.id}`,
        label: union.name,
        union
    }
}))
</script>

<TopNavigation>
    <Navigation.TriggerAnchor href="/products/unions/create">
        <CirclePlus />
        <Navigation.TriggerText>Anlegen</Navigation.TriggerText>
    </Navigation.TriggerAnchor>
</TopNavigation>

<PageHeadline>Einheiten</PageHeadline>

<Main width="full">
    <div class="px-4 pb-2 font-bold">{data.productUnions.length} Einheiten gesamt</div>

    <ItemList items={items}>
        {#snippet children({ union })}
            <div class="flex flex-col py-2">
                <div class="font-bold">{union.name}</div>
            </div>
        {/snippet}
    </ItemList>
</Main>
