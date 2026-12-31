<script lang="ts">
import OrderPresetForm from "$lib/modules/order-preset/components/OrderPresetForm.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { OrderPreset } from "$lib/modules/order-preset/model/OrderPreset";
import { createOrderPreset } from "$lib/modules/order-preset/api";
import { goto } from "$app/navigation";
import type { SaveOrderPresetSuccessData } from "$lib/modules/order-preset/model/Preset";
import Main from "$lib/components/layout/Main.svelte";
import { toaster } from "$lib/state/toaster";

const orderPreset = new OrderPreset(null, "", []);

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSubmit = (submittedOrderPreset: OrderPreset) => {
    return createOrderPreset({
        name: submittedOrderPreset.name,
        productIds: submittedOrderPreset.items.map((item) => item.product.id)
    });
}

const onSuccess = (data: SaveOrderPresetSuccessData) => {
    toaster.success({
		title: 'Änderungen gespeichert',
		description: 'Die Bestellvorlage wurde angelegt.'
	});

	goto(`/delivery-note/order-preset/${data.id}`);
}
</script>

<PageHeadline>Bestellvorlage erstellen</PageHeadline>

<Main>
    <OrderPresetForm
        {orderPreset}
        onSubmit={handleSubmit}
        {onSuccess}
    />
</Main>