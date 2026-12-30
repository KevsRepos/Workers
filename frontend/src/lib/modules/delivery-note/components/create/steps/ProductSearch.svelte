<script lang="ts">
import { browser } from "$app/env";
import { addProductToDeliveryNote, updateDeliveryNoteProductQuantity } from "$lib/modules/delivery-note/actions";
import { searchProducts } from "$lib/modules/product/api";
import { highlightVolumePart } from "$lib/functions/volumeHighlighter";
import { toaster } from "$lib/state/toaster";
import { GripVertical, X } from "@lucide/svelte";
import Checkbox from "$lib/components/forms/Checkbox.svelte";
import SearchSelectionBox from "$lib/components/forms/SearchSelectionBox.svelte";
import OrderPresetPicker from "./OrderPresetPicker.svelte";
import { dragHandle, dragHandleZone, overrideItemIdKeyNameBeforeInitialisingDndZones } from "svelte-dnd-action";
import { flip } from "svelte/animate";

// Products have no guaranteed `id` (unsaved rows), but `productId` is unique per note
try {
    overrideItemIdKeyNameBeforeInitialisingDndZones("productId");
} catch(e) {"this is necessary because imagine this component remounts when you click a toast to load a note from localstorage"}

let { deliveryNoteForm, removedProductIds = [] } = $props();

type SearchProduct = { id: string; name: string; unit: number };

const removeProduct = (index: number) => {
    const removed = deliveryNoteForm.products.splice(index, 1);

    if (removed[0].id) {
        removedProductIds.push(removed[0].id);
    }
}

const getQuantityInputStorage = (): boolean => {
    if(!browser) return false;

    return window.localStorage.getItem('deliveryNoteHideQuantityInput') === '1' ? true : false;
}
const setQuantityInputStorage = (v: boolean) => {
    if(!browser) return;

    window.localStorage.setItem('deliveryNoteHideQuantityInput', v ? '1' : '0');
    hideQuantityInput = v;
}

let hideQuantityInput = $state(getQuantityInputStorage());

let inputElement: HTMLInputElement | null = $state(null);

let productInput = $state('');

let quantityInput: HTMLInputElement | null = $state(null);

let quantity = $state();

let searchTimeout: ReturnType<typeof setTimeout>;

let searchItems = $state<SearchProduct[]>([]);

let currentProduct: SearchProduct | null = $state(null);

let orderPresetPickerOpen = $state(false);

const sortProducts = (event: CustomEvent<{ items: typeof deliveryNoteForm.products }>) => {
    deliveryNoteForm.products = event.detail.items;
}

const searchProduct = async (event: Event) => {
    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(async () => {
        const query = (event.target as HTMLInputElement).value;

        if (query.length < 2) {
            searchItems = [];
            return;
        }
        
        try {
            searchItems = await searchProducts(query);
        } catch {
            searchItems = [];
            toaster.error({ title: 'Suche fehlgeschlagen' });
        }
    }, 300);
}

const selectProduct = (product: SearchProduct) => {
    addProductToDeliveryNote(deliveryNoteForm, product.id, null, product.name, product.unit);
    currentProduct = product;
    quantityInput?.focus();

    if(hideQuantityInput) {
        productInput = '';
        inputElement?.focus();
    } else {
        productInput = product.name;
    }

    searchItems = [];
}

const setQuantity = () => {
    if (!currentProduct?.id || typeof quantity !== 'number') {
        return;
    }

    updateDeliveryNoteProductQuantity(deliveryNoteForm, currentProduct.id, quantity);

    productInput = '';
    
    inputElement?.focus();

    quantity = '';
}
</script>

<Checkbox class="mb-4 flex-row" label="Mengen Eingabe verbergen" bind:checked={
    () => hideQuantityInput,
    (v: boolean) => setQuantityInputStorage(v)
}/>

<button onclick={() => orderPresetPickerOpen = true} class="mb-4 btn preset-filled">Vorlage wählen...</button>

<OrderPresetPicker bind:open={orderPresetPickerOpen} deliveryNote={deliveryNoteForm}/>

<SearchSelectionBox bind:inputElement={inputElement} bind:input={productInput} bind:items={searchItems} searchItem={searchProduct} onSelect={selectProduct} label="Artikel" placeholder="Krombacher, Coca Cola...">
    {#snippet content(item, onSelect)}
        <button onclick={() => onSelect(item)} class="w-full text-left p-2 hover:bg-gray-200 cursor-pointer">
            {#each highlightVolumePart(item.name) as part}
                {#if part.className}
                    <span class={part.className}>{part.text}</span>
                {:else}
                    {part.text}
                {/if}
            {/each}
        </button>
    {/snippet}
</SearchSelectionBox>

{#if !hideQuantityInput}
    <label class="label mt-2">
        <span class="label-text">Menge</span>
        <input type="number" class="input bg-surface-50-950" bind:this={quantityInput} bind:value={quantity} onfocusout={setQuantity} onkeydown={(e) => e.key === 'Enter' && setQuantity()} />
    </label>
{/if}

<div
    class="flex flex-col gap-2 mt-2 divider-y overflow-y-auto select-none"
    use:dragHandleZone={{ items: deliveryNoteForm.products, flipDurationMs: 150, dropTargetStyle: {}, dropTargetClasses: ['outline', 'outline-dashed'] }}
    onconsider={sortProducts}
    onfinalize={sortProducts}
>
    {#each deliveryNoteForm.products as product, index (product.productId)}
        <div animate:flip="{{duration: 150}}" class="flex row gap-2 justify-between items-center bg-surface-200-800 rounded">
            <div class="flex row justify-between w-full">
                <div class="flex gap-2 items-center">
                    <button class="p-4" onclick={() => removeProduct(index)} type="button">
                        <X />
                    </button>
                    <div>{product.name}</div>
                </div>

                <input placeholder="Menge" class="input bg-surface-300-700 w-18 md:w-32 m-1" type="number" min="1" bind:value={deliveryNoteForm.products[index].quantity} />
            </div>
            <div use:dragHandle class="p-4 touch-none" aria-label="Reihenfolge ändern">
                <GripVertical />
            </div>
        </div>
    {/each}
</div>