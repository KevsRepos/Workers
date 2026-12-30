<script lang="ts">
import { goto } from "$app/navigation";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { createReturnNote } from "$lib/modules/delivery-note/api";
import { ChevronRight } from "@lucide/svelte";
import type { ReturnUnion } from "$lib/modules/delivery-note/model/DeliveryNote";
import { toaster } from "$lib/state/toaster";

const { data } = $props();

const deliveryNote = $derived(data.deliveryNote);
const returnUnions: ReturnUnion[] = $derived(data.returnUnions);

let unionReturnData = $state<Array<{
    returnedTotal: number | null;
    returnedTotalBottles: number | null;
    returnedFull: number | null;
    returnedFullBottles: number | null;
}>>([]);
let unionReturnDataInitialized = $state(false);

$effect(() => {
    if (unionReturnDataInitialized) {
        return;
    }

    unionReturnData = returnUnions.map(() => ({
        returnedTotal: null,
        returnedTotalBottles: null,
        returnedFull: null,
        returnedFullBottles: null,
    }));

    unionReturnDataInitialized = true;
});

const saveReturnNote = async () => {
    if ([...document.querySelectorAll<HTMLInputElement>('input[required]')].some((input) => input.value === '')) {
        toaster.warning({
            title: 'Fehler',
            description: 'Bitte fülle alle Felder aus.'
        });

        return;
    }

    const payload = {
        deliveryNoteId: deliveryNote.id,
        returnNoteEntries: returnUnions.map((union, i) => ({
            deliveryNoteProductIds: union.deliveryNoteProductIds,
            returnedTotal: unionReturnData[i].returnedTotal,
            returnedTotalBottles: unionReturnData[i].returnedTotalBottles,
            returnedFull: unionReturnData[i].returnedFull,
            returnedFullBottles: unionReturnData[i].returnedFullBottles,
        }))
    };

    // The blank / mismatch / does-not-belong cases are programming errors, the user can only reload
    const reloadHint = () => toaster.error({
        title: 'Fehler',
        description: 'Die Rückschrift konnte nicht gespeichert werden. Bitte lade die Seite neu.'
    });

    await createReturnNote(deliveryNote.id, payload).handleResult({
        DeliveryNoteNotFound: () => toaster.error({
            title: 'Lieferschein nicht gefunden',
            description: 'Dieser Lieferschein existiert nicht mehr.'
        }),
        DeliveryNoteIdMismatch: reloadHint,
        DeliveryNoteProductDoesNotBelongToDeliveryNote: reloadHint,
        InvalidDeliveryNoteProductIds: reloadHint,
        ReturnNoteDeliveryNoteBlank: reloadHint,
        ReturnNoteEntriesBlank: reloadHint,
        ReturnNoteEntryProductsBlank: reloadHint,
        RequestValidationFailed: () => toaster.error({
            title: 'Fehler',
            description: 'Bitte überprüfe die Eingaben.'
        }),
    }, () => goto(`/delivery-note/${deliveryNote.id}`));
}
</script>

<PageHeadline>Rückschrift erstellen</PageHeadline>

<main class="lg:max-w-200 mx-auto">
    <div class="flex flex-col gap-2">
        {#each returnUnions as union, i}

            <div class="flex justify-between px-2">
                <div>
                    {union.name}
                    {#if union.isUnion}
                        <span class="text-surface-500 text-sm">(Zusammengefasste Einheit)</span>
                    {/if}
                </div>
                <div>{union.quantity}</div>
            </div>

            {#if union.rentable}
                <div class="mb-2 px-2 border-b border-surface-200-800 pb-2">
                    <input
                        required
                        class="input"
                        type="number"
                        min="0"
                        max={union.quantity}
                        placeholder="Zurück"
                        bind:value={unionReturnData[i].returnedFull}
                    />
                </div>
            {:else if union.quantityInCrate === null}
                <div class="mb-2 px-2 border-b border-surface-200-800 pb-2">
                    <input
                        required
                        class="input"
                        type="number"
                        min="0"
                        max={union.quantity}
                        placeholder="Zurück"
                        bind:value={unionReturnData[i].returnedFull}
                    />
                </div>
            {:else if union.quantityInCrate > 0}
                <div class="grid grid-template-areas mb-2 px-2 border-b border-surface-200-800 pb-2 gap-2">
                    <input
                        required
                        class="input grid-area-first"
                        type="number" 
                        placeholder="Vollgut"
                        min="0"
                        max={union.quantity}
                        bind:value={unionReturnData[i].returnedFull}
                    />
                    <input
                        required
                        class="input grid-area-third"
                        type="number"
                        placeholder="Vollgut Flaschen"
                        min="0"
                        max={union.quantityInCrate}
                        bind:value={unionReturnData[i].returnedFullBottles}
                    />
                    <input
                        required
                        class="input grid-area-second"
                        type="number"
                        placeholder="Gesamt"
                        min="0"
                        max={union.quantity}
                        bind:value={unionReturnData[i].returnedTotal}
                    />
                    <input
                        required
                        class="input grid-area-fourth"
                        type="number"
                        placeholder="Gesamt Flaschen"
                        min="0"
                        max={union.quantityInCrate}
                        bind:value={unionReturnData[i].returnedTotalBottles}
                    />
                </div>
            {/if}
        {/each}
    </div>

    <div class="mt-4 mx-2">
        <button onclick={saveReturnNote} type="button" class="btn preset-filled w-full mb-150">
            <span>Speichern</span>
            <ChevronRight />
        </button>
    </div>
</main>

<style>
input:user-invalid {
    border: 1px red solid;
}
.grid-template-areas {
    grid-template-areas: "first second" "third fourth";
}
.grid-area-first {
    grid-area: first;
}
.grid-area-second {
    grid-area: second;
}
.grid-area-third {
    grid-area: third;
}
.grid-area-fourth {
    grid-area: fourth;
}
</style>