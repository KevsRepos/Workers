<script lang="ts">
import { formatDate } from "$lib/functions/formatDate";
import type { DeliveryNote } from "$lib/modules/delivery-note/model/DeliveryNote";
import { productUnits } from "$lib/modules/product/model/Product";

const { deliveryNote }: { deliveryNote: DeliveryNote } = $props();
</script>

<div class="page">
    <div class="flex justify-between">
        <div class="font-bold">{deliveryNote.displayName}</div>
        <div>
            {#if deliveryNote.delivery}
                Lieferung - {formatDate(deliveryNote.deliveryDate)}
            {:else}
                Selbstabholung - {formatDate(deliveryNote.deliveryDate)}
            {/if}
        </div>
    </div>

    <address>
            {deliveryNote.shippingAddress?.street} {deliveryNote.shippingAddress?.houseNumber}<br />
            {deliveryNote.shippingAddress?.postalCode} {deliveryNote.shippingAddress?.city}
    </address>

    <div style="white-space: pre-line;">{deliveryNote.shortDescription}</div>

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
    @page {
        size: A4;
        margin: 20mm;
            .page {
                height: auto !important;
                min-height: 0 !important;
                margin-top: 0 !important;
            }
        padding: 0;
        height: auto !important;
    }

    .page {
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