<script lang="ts">
import OrderPresetForm from "$lib/modules/order-preset/components/OrderPresetForm.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { OrderPreset } from "$lib/modules/order-preset/model/OrderPreset";
import { updateOrderPreset } from "$lib/modules/order-preset/api";

let { data } = $props<{ data: { orderPreset: OrderPreset } }>();

// Not async and not awaited: the form needs the unsent request to call `handleResult` on it
const handleSubmit = (submittedOrderPreset: OrderPreset) =>
	updateOrderPreset(submittedOrderPreset.id!, {
		name: submittedOrderPreset.name,
		productIds: submittedOrderPreset.items.map((item) => item.product.id)
	});
</script>

<PageHeadline>Bestellvorlage bearbeiten</PageHeadline>

<OrderPresetForm
	orderPreset={data.orderPreset}
	onSubmit={handleSubmit}
/>