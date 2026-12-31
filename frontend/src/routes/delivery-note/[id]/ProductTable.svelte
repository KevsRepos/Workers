<script lang="ts">
import type { DeliveryNote, DeliveryNoteProduct, ReturnUnion } from "$lib/modules/delivery-note/model/DeliveryNote";
import { invalidate } from "$app/navigation";
import { updateDeliveryNoteProductQuantities } from "$lib/modules/delivery-note/api";
import { productUnits } from "$lib/modules/product/model/Product";
import { toaster } from "$lib/state/toaster";
import { Pen } from "@lucide/svelte";
import { tick } from "svelte";
import Button from "$lib/components/forms/Button.svelte";

let { deliveryNote, returnUnions }: {
    deliveryNote: DeliveryNote;
    returnUnions: ReturnUnion[];
} = $props();

let productQuantities = $state<Array<{ id: string; quantity: number | null; productId: string }>>([]);
let productQuantitiesInitialized = $state(false);

let indicateLoading = $state(false);

$effect(() => {
    if (productQuantitiesInitialized) {
        return;
    }

    productQuantities = deliveryNote.deliveryNoteProducts.map((dnp: DeliveryNoteProduct) => ({
        id: dnp.id,
        quantity: dnp.quantity,
        productId: dnp.product.id,
    }));

    productQuantitiesInitialized = true;
});

let quantityInputs = $state<Array<HTMLInputElement>>([]);

let quantityEditMode = $state(false);

const toggleQuantityEditMode = async () => {
    quantityEditMode = !quantityEditMode;

    if(quantityEditMode) {
        await tick();

        quantityInputs[0]?.focus();
    }
};

const jumpToNext = (event: KeyboardEvent) => {
    if(event.key !== 'Enter') return;

    const input = event.target as HTMLInputElement;

    if(parseInt(input.dataset.index!) === quantityInputs.length - 1) {
        saveQuantities();

        return;
    }

    quantityInputs[parseInt((event.target as HTMLInputElement).dataset.index!) + 1]?.focus();
}

// Indexes of the quantity inputs the backend rejected, only marked by an error border
let invalidQuantityIndexes = $state<number[]>([]);

const saveQuantities = async () => {
    indicateLoading = true;

    invalidQuantityIndexes = [];

    await updateDeliveryNoteProductQuantities(deliveryNote.id, productQuantities).handleResult({
        // Quantities may be empty, but not 0 or negative
        DeliveryNoteProductQuantityNotPositive: () => {
            invalidQuantityIndexes = productQuantities
                .map((product, index) => (product.quantity !== null && product.quantity <= 0 ? index : -1))
                .filter((index) => index !== -1);

            toaster.error({
                title: 'Speichern nicht möglich',
                description: 'Negative Zahlen sind nicht erlaubt, bitte prüfe die Eingaben.'
            });
        },
        DeliveryNoteNotFound: () => toaster.error({
            title: 'Lieferschein nicht gefunden',
            description: 'Dieser Lieferschein existiert nicht mehr.'
        }),
        DeliveryNoteProductNotFound: () => toaster.error({
            title: 'Artikel nicht gefunden',
            description: 'Einer der Artikel existiert nicht mehr. Bitte lade die Seite neu.'
        }),
        DeliveryNoteProductIdBlank: () => toaster.error({
            title: 'Artikel ungültig',
            description: 'Einer der Artikel ist ungültig. Bitte lade die Seite neu.'
        }),
        InvalidDeliveryNoteProductIds: () => toaster.error({
            title: 'Artikel ungültig',
            description: 'Es ist ein Fehler aufgetreten. Bitte lade die Seite neu.'
        }),
        RequestValidationFailed: () => toaster.error({
            title: 'Fehler',
            description: 'Die Mengen konnten nicht gespeichert werden. Bitte überprüfe die Eingaben.'
        }),
    }, () => {
        quantityEditMode = false;

        indicateLoading = false;

        invalidate('delivery-note:return-unions');

        toaster.success({
            title: 'Gespeichert',
            description: 'Die neuen Mengenangaben wurden übernommen.'
        });
    });
};

const keypressHandler = (evt: KeyboardEvent) => {
    if(evt.key === 'Enter' && !quantityEditMode) {
        toggleQuantityEditMode();
    }

    if(evt.key === 'Escape' && quantityEditMode) {
        quantityEditMode = false;
    }
};
</script>

<svelte:window onkeydown={keypressHandler} />

<table class="mt-4 table text-lg">
    <thead>
        <tr>
            <th onclick={toggleQuantityEditMode} class={{'cursor-pointer w-min flex items-center gap-2': true}}>
                <Pen size="16" />
                Menge
            </th>
            <th>Artikel</th>
            {#if deliveryNote.status >= 4}
                <th class="text-center!">Zurück</th>
                <th class="text-center!">Gesamt</th>
            {/if}
        </tr>
    </thead>
    <tbody class="[&>tr>td]:border-l [&>tr>td]:border-r [&>tr>td]:border-surface-200-800 border-b border-surface-200-800">
        {#if deliveryNote.status >= 4}
            {#each returnUnions as union}
                <tr>
                    <td>
                        {union.name}
                        {#if union.isUnion}
                            <span class="text-surface-500 text-sm">(Zusammengefasste Einheit)</span>
                        {/if}
                    </td>
                    <td class="text-center!">{#if union.quantity}{union.quantity} {productUnits.get(union.unit)}{/if}</td>
                    <td class="text-center!">
                        {#if union.returnNoteEntry?.returnedFull}
                            {union.returnNoteEntry.returnedFull} {productUnits.get(union.unit)}
                        {/if}
                        {#if union.returnNoteEntry?.returnedFullBottles}
                            <br />{union.returnNoteEntry.returnedFullBottles} Fl.
                        {/if}
                    </td>
                    <td class="text-right!">
                        {#if union.returnNoteEntry?.returnedTotal}
                            {#if union.deposit}
                                {union.returnNoteEntry.returnedTotal} * {(((union.deposit.crateAmount || 0) + (union.deposit.singleAmount * (union.quantityInCrate || 0))) / 100).toFixed(2)}€
                            {:else}
                                {union.returnNoteEntry.returnedTotal} {productUnits.get(union.unit)}
                            {/if}
                        {/if}
                        {#if union.returnNoteEntry?.returnedTotalBottles}
                            {#if union.deposit}
                                <br />{union.returnNoteEntry.returnedTotalBottles} * {(union.deposit.singleAmount / 100).toFixed(2)}€
                            {:else}
                                <br />{union.returnNoteEntry.returnedTotalBottles} Fl.
                            {/if}
                        {/if}
                    </td>
                </tr>
            {/each}
        {:else}
            {#each deliveryNote.deliveryNoteProducts as item, index}
                <tr>
                    <td class="w-[10%]">
                        {#if !quantityEditMode}
                            {#if item.quantity}
                                {item.quantity} {productUnits.get(item.product.unit)}
                            {:else}
                                <span class="badge preset-tonal-warning">Keine Menge</span>
                            {/if}
                        {:else}
                            <input bind:this={quantityInputs[index]} bind:value={productQuantities[index].quantity} min="1" data-index={index} type="number" class="input {invalidQuantityIndexes.includes(index) ? 'border border-error-700-300' : ''}" placeholder="Menge" onkeydown={jumpToNext} />
                        {/if}
                    </td>
                    <td class="grow">{item.product.name}</td>
                </tr>
            {/each}
        {/if}
    </tbody>
</table>

{#if quantityEditMode}
    <Button bind:busy={indicateLoading} class="mt-2 ms-2 lg:ms-0" onclick={saveQuantities}>Menge speichern</Button>
{/if}