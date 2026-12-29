<script lang="ts">
import { formatDate, formatWeekdayLong } from "$lib/functions/formatDate";
import type { DeliveryNote } from "$lib/modules/delivery-note/model/DeliveryNote";
import { productUnits } from "$lib/modules/product/model/Product";

const { deliveryNote }: { deliveryNote: DeliveryNote } = $props();

const buyables = $derived(deliveryNote.deliveryNoteProducts.filter((item) => {
    return !item.product.rentable;
}));

let rentables = $derived(deliveryNote.deliveryNoteProducts.filter((item) => {
    return item.product.rentable;
}));
</script>

<div class="page">
    <div class="flex justify-between">
        <div class="font-bold">{deliveryNote.displayName}</div>
        <div>
            {#if deliveryNote.delivery}
                Bringen {formatWeekdayLong(deliveryNote.deliveryDate)}, den {formatDate(deliveryNote.deliveryDate)}
            {:else}
                Selbstabholer {formatWeekdayLong(deliveryNote.deliveryDate)}, den {formatDate(deliveryNote.deliveryDate)}
            {/if}
            {#if deliveryNote.pickupDate}
                - zurück am {formatWeekdayLong(deliveryNote.pickupDate)}, den {formatDate(deliveryNote.pickupDate)}
            {/if}
        </div>
    </div>

    <address>
            {deliveryNote.shippingAddress?.street} {deliveryNote.shippingAddress?.houseNumber}<br />
            {deliveryNote.shippingAddress?.postalCode} {deliveryNote.shippingAddress?.city}
    </address>

    <description-fields class="flex justify-between">
        <info-descriptions>
            {#if deliveryNote.shortDescription}
                <div style="white-space: pre-line;">{deliveryNote.shortDescription}</div>
            {/if}
            {#if deliveryNote.privateDescription}
                <div style="white-space: pre-line;">{deliveryNote.privateDescription}</div>
            {/if}
        </info-descriptions>

        <right-stuff>
            <div>{deliveryNote.callBefore ? 'Vorher anrufen' : ''}</div>    
            <guest-count>
                {#if deliveryNote.adultGuests}
                    <div>Gäste: {deliveryNote.adultGuests}</div>
                {/if}
                {#if deliveryNote.childGuests}
                    <div>Kinder: {deliveryNote.childGuests}</div>
                {/if}
            </guest-count>
        </right-stuff>
    </description-fields>

    <div class="flex justify-between items-start gap-2">
        <table class="table">
            <tbody>
                {#each buyables as product}
                    <tr class="border-gray-950">
                        <td class="w-[8ch]">
                            {#if product.quantity}
                                {product.quantity} {productUnits.get(product.product.unit)}
                            {/if}
                        </td>
                        <td>{product.product.name}</td>
                    </tr>
                {/each}
            </tbody>
        </table>
        <table class="table">
            <tbody>
                {#each rentables as product}
                    <tr class="border-gray-950">
                        <td class="w-[8ch]">
                            {#if product.quantity}
                                {product.quantity} {productUnits.get(product.product.unit)}
                            {/if}
                        </td>
                        <td>{product.product.name}</td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</div>

<style>
@media print {
    /* Named page so the margin doesn't leak into other print layouts (@page is always global) */
    @page internal {
        size: A4;
        margin: 5mm;
    }

    .page {
        page: internal;
        height: auto !important;
        min-height: 0 !important;
        margin-top: 0 !important;
    }
    :global(header) {
        display: none;
    }
    :global([data-scope="navigation"]) {
        display: none;
    }
    tr {
        border-bottom: 0.06cm rgb(48, 48, 48) solid;
    }
    tbody td {
        padding-block: 0.1cm;
    }
}
</style>