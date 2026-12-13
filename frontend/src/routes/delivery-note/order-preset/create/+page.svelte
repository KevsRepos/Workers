<script lang="ts">
import OrderPresetForm from "$lib/modules/order-preset/components/OrderPresetForm.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { OrderPreset } from "$lib/modules/order-preset/model/OrderPreset";
import { createOrderPreset } from "$lib/modules/order-preset/api";
import { goto } from "$app/navigation";

const orderPreset = new OrderPreset(null, "", []);

let error = $state("");

const handleSubmit = async (submittedOrderPreset: OrderPreset) => {
    error = "";

    const response = await createOrderPreset({
        name: submittedOrderPreset.name,
        productIds: submittedOrderPreset.items.map((item) => item.product.id)
    }).handleErrors({
        OrderPresetNameBlank: () => (error = "Bitte einen Namen eingeben."),
        OrderPresetNameTooLong: () => (error = "Der Name darf höchstens 255 Zeichen lang sein."),
        OrderPresetProductNotFound: () => (error = "Eines der Produkte wurde nicht gefunden."),
        RequestValidationFailed: () => (error = "Bitte alle Felder ausfüllen.")
    });

    // The handlers have run (and set the message) instead of returning the data
    if (error) return;

    goto(`/delivery-note/order-preset/${response.data.id}`);
};
</script>

<PageHeadline>Bestellvorlage erstellen</PageHeadline>

<main class="lg:max-w-200 mx-auto px-4">
    {#if error}<p class="text-red-500 text-sm mb-2">{error}</p>{/if}

    <OrderPresetForm
        {orderPreset}
        onSubmit={handleSubmit}
    />
</main>