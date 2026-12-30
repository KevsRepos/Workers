<script lang="ts">
import Input from "$lib/components/forms/Input.svelte";
import type { DeliveryNoteForm, DeliveryNoteFormErrors } from "$lib/modules/delivery-note/state/DeliveryNoteForm.svelte";
import Checkbox from "$lib/components/forms/Checkbox.svelte";

let { deliveryNoteForm, errors = {} }: { deliveryNoteForm: DeliveryNoteForm; errors?: DeliveryNoteFormErrors } = $props();
</script>

<div class="flex flex-col gap-4">
    <Checkbox label="Vorher anrufen" bind:checked={deliveryNoteForm.callBefore} />

    <h2 class="font-bold border-b">Freitextinformationen</h2>
    <label>
        <span class="label-text {errors.shortDescription ? 'text-error-700-300' : ''}">Informationen für den Kunden (Sichtbar auf Lieferschein)</span>
        <textarea
            class="textarea bg-surface-50-950 {errors.shortDescription ? 'border border-error-700-300' : ''}"
            rows="5"
            placeholder="Optionale Informationen für den Kunden"
            bind:value={deliveryNoteForm.shortDescription}
        ></textarea>

        {#if errors.shortDescription}
            <p class="text-error-700-300 text-sm mt-1">{errors.shortDescription}</p>
        {/if}
    </label>

    <label>
        <span class="label-text {errors.privateDescription ? 'text-error-700-300' : ''}">Private Informationen</span>
        <textarea
            class="textarea bg-surface-50-950 {errors.privateDescription ? 'border border-error-700-300' : ''}"
            rows="5"
            placeholder="Optionale private Informationen"
            bind:value={deliveryNoteForm.privateDescription}
        ></textarea>

        {#if errors.privateDescription}
            <p class="text-error-700-300 text-sm mt-1">{errors.privateDescription}</p>
        {/if}
    </label>

    <h2 class="font-bold border-b">Gäste</h2>

    <fieldset class="flex flex-col sm:flex-row justify-between gap-2">
        <Input label="Anzahl der Erwachsenen Gäste" type="number" min="0" bind:value={deliveryNoteForm.adultGuests} error={errors.adultGuests} />
        <Input label="Anzahl der Kinder" type="number" min="0" bind:value={deliveryNoteForm.childGuests} error={errors.childGuests} />
    </fieldset>
</div>