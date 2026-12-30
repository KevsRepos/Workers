<script lang="ts">
import type { ErrorHandlers } from "$lib/api/handleResult";
import { searchProducts } from "$lib/modules/product/api";
import type { ProductUnionSaveErrors } from "$lib/modules/product-union/api";
import { toaster } from "$lib/state/toaster";
import { Combobox, Portal, type ComboboxRootProps, useListCollection } from "@skeletonlabs/skeleton-svelte";
import { CircleX } from "@lucide/svelte";
import Main from "$lib/components/layout/Main.svelte";

interface SearchProduct {
    id: string;
    name: string;
}

let {
    name = $bindable(),
    selectedProducts = $bindable(),
    onSave,
}: {
    name: string;
    selectedProducts: { id: string; name: string }[];
    onSave: () => { handleResult: (handlers: ErrorHandlers<ProductUnionSaveErrors>, onSuccess?: (data: any) => void) => Promise<unknown> };
} = $props();

let errors = $state<{ form?: string; name?: string }>({});
let saving = $state(false);

let searchResults = $state<SearchProduct[]>([]);
let searchTimeout: ReturnType<typeof setTimeout>;

const collection = $derived(useListCollection({
    items: searchResults,
    itemToString: (item) => item.name,
    itemToValue: (item) => item.id
}));

const onSearch: ComboboxRootProps['onInputValueChange'] = async (event) => {
    const query = event.inputValue;

    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(async () => {
        if (query.length < 2) {
            searchResults = [];
            return;
        }

        try {
            searchResults = await searchProducts(query) as SearchProduct[];
        } catch {
            searchResults = [];
            toaster.error({ title: 'Suche fehlgeschlagen' });
        }
    }, 300);
};

const onSelect: ComboboxRootProps['onSelect'] = (event) => {
    const value = event.itemValue;
    if (typeof value !== 'string') {
        return;
    }

    const product = searchResults.find((item) => item.id === value);
    if (!product) {
        return;
    }

    if (!selectedProducts.some((p: { id: string }) => p.id === product.id)) {
        selectedProducts.push({ id: product.id, name: product.name });
    }
};

const removeProduct = (index: number) => {
    selectedProducts.splice(index, 1);
};

const save = async () => {
    errors = {};
    saving = true;

    await onSave().handleResult({
        ProductNotFound: () => toaster.error({
            title: 'Artikel nicht gefunden',
            description: 'Einer der gewählten Artikel existiert nicht mehr. Bitte entferne ihn und wähle ihn erneut aus.'
        }),
        ProductUnionNotFound: () => (errors.form = 'Diese Einheit existiert nicht mehr.'),
        ProductUnionNameBlank: () => (errors.name = 'Bitte einen Namen eingeben.'),
        ProductUnionNameTooShort: () => (errors.name = 'Der Name muss mindestens 3 Zeichen lang sein.'),
        ProductUnionNameTooLong: () => (errors.name = 'Der Name darf höchstens 255 Zeichen lang sein.'),
        ProductUnionProductsBlank: () => (errors.form = 'Bitte Artikel auswählen.'),
        ProductUnionTooFewProducts: () => (errors.form = 'Bitte mindestens zwei Artikel auswählen.'),
        ProductUnionContainsDuplicateProduct: () => (errors.form = 'Ein Artikel ist mehrfach enthalten.'),
        RequestValidationFailed: () => (errors.form = 'Bitte überprüfe die Eingaben.'),
    });

    saving = false;
};
</script>

<Main class="py-4 flex flex-col gap-4">
    <label class="label">
        <span class="label-text {errors.name ? 'text-error-700-300' : ''}">Name</span>
        <input class="input {errors.name ? 'border border-error-700-300' : ''}" type="text" bind:value={name} />

        {#if errors.name}
            <p class="text-error-700-300 text-sm mt-1">{errors.name}</p>
        {/if}
    </label>

    <Combobox {collection} onSelect={onSelect} onInputValueChange={onSearch} placeholder="Artikel suchen" multiple>
        <Combobox.Label>Artikel</Combobox.Label>
        <Combobox.Control>
            <Combobox.Input />
        </Combobox.Control>
        <Portal>
            <Combobox.Positioner>
                {#if searchResults.length}
                    <Combobox.Content>
                        {#each searchResults as item}
                            <Combobox.Item {item}>
                                <Combobox.ItemText>{item.name}</Combobox.ItemText>
                                <Combobox.ItemIndicator />
                            </Combobox.Item>
                        {/each}
                    </Combobox.Content>
                {/if}
            </Combobox.Positioner>
        </Portal>
    </Combobox>

    <div class="flex flex-col gap-2">
        {#each selectedProducts as product, index}
            <div class="flex row gap-2 items-center bg-surface-200-800 p-2 rounded">
                <button onclick={() => removeProduct(index)} type="button">
                    <CircleX />
                </button>
                <div>{product.name}</div>
            </div>
        {/each}
    </div>

    {#if errors.form}
        <p class="text-error-700-300 text-sm">{errors.form}</p>
    {/if}

    <button class="btn preset-filled" onclick={save} disabled={saving || selectedProducts.length < 2}>
        {saving ? 'Speichert...' : 'Speichern'}
    </button>
</Main>
