<script lang="ts">
import { goto } from "$app/navigation";
import Form from "$lib/components/forms/Form.svelte";
import Input from "$lib/components/forms/Input.svelte";
import SearchSelectionBox from "$lib/components/forms/SearchSelectionBox.svelte";
import Main from "$lib/components/layout/Main.svelte";
import type { ErrorHandlers } from "$lib/api/handleResult";
import { searchProducts } from "$lib/modules/product/api";
import type { OrderPresetSaveErrors } from "$lib/modules/order-preset/api";
import { toaster } from "$lib/state/toaster";
import { GripVertical, X } from "@lucide/svelte";
import { OrderPreset, type OrderPresetItem, type OrderPresetProduct } from "$lib/modules/order-preset/model/OrderPreset";
import { dragHandle, dragHandleZone, overrideItemIdKeyNameBeforeInitialisingDndZones } from "svelte-dnd-action";

let {
    orderPreset,
    onSubmit
}: {
    orderPreset: OrderPreset;
    onSubmit: (orderPreset: OrderPreset) => { handleResult: (handlers: ErrorHandlers<OrderPresetSaveErrors>, onSuccess?: () => void) => Promise<unknown> };
} = $props();

overrideItemIdKeyNameBeforeInitialisingDndZones("id");

let name = $state("");

let errors = $state<{ form?: string; name?: string }>({});

let productSearch: HTMLInputElement | null = $state(null);
let productSearchValue = $state("");

let items = $state<OrderPresetProduct[]>([]);
let selectedItems = $state<OrderPresetProduct[]>([]);

$effect(() => {
    name = orderPreset.name;
    selectedItems = orderPreset.items.map((item: OrderPresetItem) => item.product);
});

let searchTimeout: ReturnType<typeof setTimeout>;

const onSearch = async (event: Event) => {
    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(async () => {
        const query = (event.target as HTMLInputElement).value;

        if (query.length < 2) {
            items = [];
            return;
        }
        
        try {
            items = await searchProducts(query) as OrderPresetProduct[];
        } catch {
            items = [];
            toaster.error({ title: 'Suche fehlgeschlagen' });
        }
    }, 300);
};

const selectItem = (item: OrderPresetProduct) => {
    if (!selectedItems.some((selectedItem) => selectedItem.id === item.id)) {
        selectedItems.push(item);
    }
    items = [];
    productSearchValue = "";
};

const removeItem = (index: number) => {
    selectedItems = selectedItems.filter((_, i) => i !== index);
};

const sortProducts = (event: CustomEvent<{ items: typeof selectedItems }>) => {
    selectedItems = event.detail.items;
}

const handleSubmit = async () => {
    errors = {};

    await onSubmit(new OrderPreset(
        orderPreset.id,
        name,
        selectedItems.map((product) => ({ id: null, product }))
    )).handleResult({
        OrderPresetNameBlank: () => (errors.name = "Bitte einen Namen eingeben."),
        OrderPresetNameTooLong: () => (errors.name = "Der Name darf höchstens 255 Zeichen lang sein."),
        OrderPresetNameTooShort: () => (errors.name = "Der Name muss mindestens 3 Zeichen lang sein."),
        OrderPresetNotFound: () => (errors.form = "Die Bestellvorlage wurde nicht gefunden."),
        OrderPresetProductNotFound: () => (errors.form = "Eines der Produkte wurde nicht gefunden."),
        RequestValidationFailed: () => (errors.form = "Bitte alle Felder ausfüllen."),
        OrderPresetProductIdsTooFew: () => (errors.form = "Bitte mindestens zwei Artikel auswählen."),
    }, () => goto("/delivery-note/order-preset"));
};
</script>

<Main>
    <Form onSubmit={handleSubmit} formErrors={[errors.form]}>
        <Input
            label="Name"
            placeholder="Name der Bestellvorlage"
            bind:value={name}
            error={errors.name}
        />

        <SearchSelectionBox
            inputElement={productSearch}
            bind:input={productSearchValue}
            searchItem={onSearch}
            items={items}
            onSelect={selectItem}
            label="Artikel suchen"
        >
            {#snippet content(item, onSelect)}
                <button type="button" onclick={() => onSelect(item)} class="w-full text-left p-2 hover:bg-gray-200 cursor-pointer">{item.name}</button>
            {/snippet}
        </SearchSelectionBox>

        <div 
            class="flex flex-col gap-2 divider-y overflow-y-auto"
            use:dragHandleZone={{ items: selectedItems, flipDurationMs: 150, dropTargetStyle: {}, dropTargetClasses: ['outline', 'outline-dashed'] }}
            onconsider={sortProducts}
            onfinalize={sortProducts}
        >
            {#each selectedItems as product, index (product.id)}
                <div class="flex row gap-2 justify-between items-center bg-surface-200-800 rounded">
                    <div class="flex gap-2 items-center">
                        <button class="p-4" onclick={() => removeItem(index)} type="button" aria-label="Artikel entfernen" title="Artikel entfernen">
                            <X />
                        </button>
                        <div>{product.name}</div>
                    </div>

                    <div use:dragHandle class="p-4 touch-none" aria-label="Reihenfolge ändern">
                        <GripVertical />
                    </div>
                </div>
            {/each}
        </div>
    </Form>
</Main>