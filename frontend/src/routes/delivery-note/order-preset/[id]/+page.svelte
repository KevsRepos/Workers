<script lang="ts">
import OrderPresetForm from "$lib/modules/order-preset/components/OrderPresetForm.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { OrderPreset } from "$lib/modules/order-preset/model/OrderPreset";
import { updateOrderPreset } from "$lib/modules/order-preset/api";
import Main from "$lib/components/layout/Main.svelte";
import type { SaveOrderPresetSuccessData } from "$lib/modules/order-preset/model/Preset";
import { toaster } from "$lib/state/toaster";

let { data }: { data: { orderPreset: OrderPreset } } = $props();

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSubmit = (submittedOrderPreset: OrderPreset) => {
	return updateOrderPreset(submittedOrderPreset.id!, {
		name: submittedOrderPreset.name,
		productIds: submittedOrderPreset.items.map((item) => item.product.id)
	});
}

const onSuccess = (data: SaveOrderPresetSuccessData) => {
	toaster.success({
		title: 'Änderungen gespeichert',
		description: 'Die Bestellvorlage wurde aktualisiert.'
	});
}
</script>

<PageHeadline>Bestellvorlage bearbeiten</PageHeadline>

<Main>
	<OrderPresetForm
		orderPreset={data.orderPreset}
		onSubmit={handleSubmit}
		{onSuccess}
	/>
</Main>