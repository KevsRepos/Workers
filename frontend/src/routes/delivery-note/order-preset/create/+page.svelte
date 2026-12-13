<script lang="ts">
import OrderPresetForm from "$lib/modules/order-preset/components/OrderPresetForm.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { OrderPreset } from "$lib/modules/order-preset/model/OrderPreset";
import { createOrderPreset } from "$lib/modules/order-preset/api";

const orderPreset = new OrderPreset(null, "", []);

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSubmit = (submittedOrderPreset: OrderPreset) =>
    createOrderPreset({
        name: submittedOrderPreset.name,
        productIds: submittedOrderPreset.items.map((item) => item.product.id)
    });
</script>

<PageHeadline>Bestellvorlage erstellen</PageHeadline>

<OrderPresetForm
    {orderPreset}
    onSubmit={handleSubmit}
/>