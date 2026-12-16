<script lang="ts">
import { formatDate } from "$lib/functions/formatDate";
import type { DeliveryNote } from "$lib/modules/delivery-note/model/DeliveryNote";
import { productUnits } from "$lib/modules/product/model/Product";

const { deliveryNote }: { deliveryNote: DeliveryNote } = $props();

$inspect(deliveryNote);
</script>

<div class="page">
    <div class="flex justify-between">
        <div class="font-bold">{deliveryNote.displayName}</div>
        <div>
            {#if deliveryNote.delivery}
                Bringen {formatDate(deliveryNote.deliveryDate)}
            {:else}
                Selbstabholer {formatDate(deliveryNote.deliveryDate)}
            {/if}
            {#if deliveryNote.pickupDate}
                -{formatDate(deliveryNote.pickupDate)}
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

        <guest-count>
            {#if deliveryNote.adultGuests}
                <div>Gäste: {deliveryNote.adultGuests}</div>
            {/if}
            {#if deliveryNote.childGuests}
                <div>Kinder: {deliveryNote.childGuests}</div>
            {/if}
        </guest-count>
    </description-fields>

    <table class="table">
        <tbody>
            {#each deliveryNote.deliveryNoteProducts as product}
                <tr class="border-gray-950">
                    <td class="w-[10%]">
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