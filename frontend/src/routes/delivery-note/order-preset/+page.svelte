<script lang="ts">
import ItemList from "$lib/components/layout/ItemList.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import Main from "$lib/components/layout/Main.svelte";
import TopNavigation from "$lib/components/navigation/TopNavigation.svelte";
import type { OrderPreset } from "$lib/modules/order-preset/model/OrderPreset";
import { StickyNotePlus } from "@lucide/svelte";
import { Navigation } from "@skeletonlabs/skeleton-svelte";

let { data } = $props();

let items = $derived((data.orderPresets as OrderPreset[]).map((orderPreset: OrderPreset) => {
    return {
        id: orderPreset.id!,
        href: `/delivery-note/order-preset/${orderPreset.id}`,
        label: orderPreset.name,
        orderPreset
    }
}))
</script>

<TopNavigation>
    <Navigation.TriggerAnchor href="/delivery-note/order-preset/create">
        <StickyNotePlus />
        <Navigation.TriggerText>Erstellen</Navigation.TriggerText>
    </Navigation.TriggerAnchor>
</TopNavigation>

<PageHeadline>Bestellvorlagen</PageHeadline>

<Main width="full">
    <div class="px-4 pb-2 font-bold">{data.orderPresets.length} Bestellvorlagen gesamt</div>

    {#if data.orderPresets.length === 0}
        <p class="px-4 py-2">Es gibt noch keine Bestellvorlagen.</p>
    {:else}
        <ItemList items={items}>
            {#snippet children({ orderPreset })}
                <div class="flex flex-col py-2">
                    {orderPreset.name}
                </div>
            {/snippet}
        </ItemList>
    {/if}
</Main>