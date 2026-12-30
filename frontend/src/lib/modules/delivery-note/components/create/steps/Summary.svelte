<script lang="ts">
import { productUnits } from "$lib/modules/product/model/Product";
import type { DeliveryNoteForm, DeliveryNoteFormErrors } from "$lib/modules/delivery-note/state/DeliveryNoteForm.svelte";
import { Check, Pen, Plus, X } from "@lucide/svelte";

let { deliveryNoteForm, step = $bindable(), saveDeliveryNote, deliveryNoteIsValid, formatDate, errors = {} }: {
    deliveryNoteForm: DeliveryNoteForm;
    step: number;
    saveDeliveryNote: () => void;
    deliveryNoteIsValid: boolean;
    formatDate: (date: string) => string;
    errors?: DeliveryNoteFormErrors;
} = $props();
</script>

<div class="flex md:items-center justify-between md:flex-row flex-col">
    {#if !deliveryNoteForm.customer}
        <button class="text-2xl btn preset-outlined" onclick={() => step = 0}>Kunden setzen</button>
    {:else}
        <div class="flex items-center gap-2">
            <button onclick={() => step = 0}>
                <Pen />
            </button>
            <customer-name class="text-2xl font-bold">{deliveryNoteForm.customer.displayName}</customer-name>
        </div>
    {/if}

    <div class="flex items-center gap-2 md:justify-start justify-between">
        {#if deliveryNoteForm.delivery !==  null}
            <div class="flex items-center gap-2">
                <button onclick={() => step = 2}>
                    <Pen size="16"/>
                </button>
                <div class="">{deliveryNoteForm.delivery ? 'BRINGEN' : 'SELBSTABHOLER'}</div>
            </div>
        {:else}
            <button onclick={() => step = 2} class="btn preset-outlined ml-2">Lieferart setzen</button>
        {/if}

        {#if deliveryNoteForm.deliveryDate}
            {formatDate(deliveryNoteForm.deliveryDate)}
            {#if deliveryNoteForm.pickupDate}
                - {formatDate(deliveryNoteForm.pickupDate)}
            {/if}
        {:else}
            <button onclick={() => step = 2} class="btn preset-outlined ml-2">Lieferdatum setzen</button>
        {/if}
    </div>
</div>

{#if errors.customer}
    <p class="text-error-700-300 text-sm mt-1">{errors.customer}</p>
{/if}

{#if deliveryNoteForm.callBefore}
    <button onclick={() => step = 1} class="flex items-center gap-2 mt-4">
        <Check />
        Vorher anrufen
    </button>
{:else}
    <button onclick={() => step = 1} class="flex items-center gap-2 mt-4">
        <X />
        Nicht vorher anrufen (OPTIONAL)
    </button>
{/if}

<div class="mt-4 bg-surface-200-800 p-2 rounded">
    <div class="flex items-center gap-2">
        <button onclick={() => step = 1}>
            <Pen size="16" />
        </button>

        <strong>Beschreibung:</strong>(OPTIONAL)
    </div>

    {#if deliveryNoteForm.shortDescription}
        <pre>{deliveryNoteForm.shortDescription}</pre>
    {:else}
        <button onclick={() => step = 1} class="btn preset-outlined ml-2">Setzen</button>
    {/if}
</div>

<div class="mt-4 bg-surface-200-800 p-2 rounded">
    <div class="flex items-center gap-2">
        <button onclick={() => step = 1}>
            <Pen size="16" />
        </button>

        <strong>Private Beschreibung:</strong>(OPTIONAL)
    </div>

    {#if deliveryNoteForm.privateDescription}
        <pre>{deliveryNoteForm.privateDescription}</pre>
    {:else}
        <button onclick={() => step = 1} class="btn preset-outlined ml-2">Setzen</button>
    {/if}
</div>

<div class="mt-4 bg-surface-200-800 rounded p-2">
    {#if deliveryNoteForm.adultGuests}
        <div class="flex items-center gap-2">
            <button onclick={() => step = 1}>
                <Pen size="16"/>
            </button>
            {deliveryNoteForm.adultGuests} Erwachsene Gäste
        </div>
    {:else}
        <button onclick={() => step = 1} class="btn preset-outlined ml-2">Gäste setzen</button> (OPTIONAL)
    {/if}

    {#if deliveryNoteForm.childGuests}
        <div class="flex items-center gap-2">
            <button onclick={() => step = 2}>
                <Pen size="16"/>
            </button>
            {deliveryNoteForm.childGuests} Kinder
        </div>
    {/if}
</div>

{#if deliveryNoteForm.products.length === 0}
    <button class="flex items-center justify-center gap-2 mt-4 shadow-sm h-48 w-full  bg-surface-50-950 hover:shadow-md transition rounded text-xl" onclick={() => step = 3}>
        <Plus />
        ARTIKEL HINZUFÜGEN
    </button>
{:else}
    <div class="card bg-surface-200-800 table-wrap p-4 mt-4">
        <table class="table caption-bottom">
            <tbody class="[&>tr]:hover:preset-tonal-brand">
                {#each deliveryNoteForm.products as product, index}
                    <tr>
                        <td>{index+1}</td>
                        <td>{product.name}</td>
                        <td class="text-right">{product.quantity}</td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
{/if}

{#if errors.products}
    <p class="text-error-700-300 text-sm mt-1">{errors.products}</p>
{/if}

{#if errors.form}
    <p class="text-error-700-300 text-sm mt-4">{errors.form}</p>
{/if}

<button class="btn preset-filled-surface-950-50 w-full mt-4" disabled={!deliveryNoteIsValid} onclick={() => {saveDeliveryNote()}}>Speichern</button>