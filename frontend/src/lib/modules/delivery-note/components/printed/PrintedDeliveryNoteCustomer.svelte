<script lang="ts">
import { formatDate, formatWeekdayLong } from "$lib/functions/formatDate";
import type { DeliveryNote } from "$lib/modules/delivery-note/model/DeliveryNote";
import { company } from '$lib/config/company.js';
import { productUnits } from "$lib/modules/product/model/Product";

// `logoElement` lets the parent wait for the logo to be decoded before printing.
let { deliveryNote, logoUrl, logoElement = $bindable() }: {
    deliveryNote: DeliveryNote;
    logoUrl: string;
    logoElement?: HTMLImageElement;
} = $props();
</script>

<div class="page">
    <div class="flex justify-between" style="margin-bottom: 0.8cm;">
        <div class="left-side">
            <div class="text-sm border-b-2 w-fit" style="margin-bottom: 0.5cm;">{company.name} — {company.address} — {company.postalCode} {company.city}</div>
            <div class="font-bold">{deliveryNote.displayName}</div>
            <address>
                {deliveryNote.shippingAddress?.street} {deliveryNote.shippingAddress?.houseNumber}<br />
                {deliveryNote.shippingAddress?.postalCode} {deliveryNote.shippingAddress?.city}
            </address>
            <div style="white-space: pre-line;">{deliveryNote.shortDescription}</div>
        </div>

        <div class="right-side flex flex-col items-end">
            <img class="logo" src={logoUrl} alt="Logo" bind:this={logoElement} />

            <div class="text-sm text-right" style="margin-bottom: 0.5cm;">
                {company.name || ''}<br />
                {company.address || ''}<br />
                {company.postalCode || ''} {company.city || ''}
            </div>

            <div class="text-sm flex flex-col items-end">
                {#if company.telephone}
                    <div>Tel.: {company.telephone}<br /></div>
                {/if}
                {#if company.fax}
                    <div>Fax: {company.fax}<br /></div>
                {/if}
                {#if company.email}
                    <div>E-Mail: {company.email}</div>
                {/if}
            </div>
        </div>
    </div>

    <h1 class="text-2xl font-bold mb-4">Lieferschein</h1>

    <div>
        {#if deliveryNote.delivery}
            Zum liefern am {formatWeekdayLong(deliveryNote.deliveryDate)}, den {formatDate(deliveryNote.deliveryDate)}
        {:else}
            Zum abholen am {formatWeekdayLong(deliveryNote.deliveryDate)}, den {formatDate(deliveryNote.deliveryDate)}
        {/if}
    </div>

    <table class="table">
        <thead>
            <tr class="font-bold">
                <th class="font-bold">Menge</th>
                <th class="font-bold">Artikel</th>
            </tr>
        </thead>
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

    <p class="text-sm text-center mt-10 w-full">Alle gelieferten Waren bleiben bis zur Bezahlung Eigentum des Lieferanten.</p>
</div>

<style>
@media print {
    /* Named page so the margin doesn't leak into other print layouts (@page is always global) */
    @page customer {
        size: A4;
        margin: 20mm;
    }
    .page {
        page: customer;
        height: auto;
        min-height: 0;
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
    .logo {
        width: 4cm;
        height: auto;
        margin-bottom: .8cm;
    }
    tbody {
        font-size: 0.8em;
    }
    :global(nav) {
        display: none;
    }
}
</style>