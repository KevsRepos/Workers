<script lang="ts">
import { goto } from "$app/navigation";
import Checkbox from "$lib/components/forms/Checkbox.svelte";
import Form from "$lib/components/forms/Form.svelte";
import Input from "$lib/components/forms/Input.svelte";
import Select from "$lib/components/forms/Select.svelte";
import Main from "$lib/components/layout/Main.svelte";
import { centToEuro } from "$lib/functions/helpers";
import type { Deposit } from "$lib/modules/product/model/Deposit.d.ts";
import type { ErrorHandlers } from "$lib/api/handleResult";
import type { ProductSaveErrors } from "../api";
import { productUnits } from "../model/Product";

let {
    name = $bindable(),
    salesPrice = $bindable(),
    sellable = $bindable(),
    rentable = $bindable(),
    hasCrate = $bindable(),
    quantityInCrate = $bindable(),
    depositId = $bindable(),
    productUnit = $bindable(),
    deposits, 
    onSave,
}: {
    name: string;
    salesPrice: number | string;
    sellable: boolean;
    rentable: boolean;
    hasCrate: boolean;
    quantityInCrate: number;
    depositId: string;
    deposits: Deposit[];
    productUnit: number;
    onSave: () => { handleResult: (handlers: ErrorHandlers<ProductSaveErrors>, onSuccess?: () => void) => Promise<unknown> };
} = $props();

let errors = $state<{ form?: string; name?: string; quantityInCrate?: string; }>({});

const setType = (type: 'sellable' | 'rentable') => {
    if (type === 'sellable') {
        sellable = true;
        rentable = false;
    } else {
        sellable = false;
        rentable = true;
    }
}

const saveProduct = async () => {
    errors = {};

    await onSave().handleResult({
        DepositNotFound: () => (errors.form = 'Es ist ein Fehler aufgetreten. Bitte lade die Seite neu und versuche es erneut.'),
        ProductNameBlank: () => (errors.name = 'Bitte einen Namen eingeben.'),
        ProductNameTooLong: () => (errors.name = 'Der Name darf höchstens 255 Zeichen lang sein.'),
        ProductNameTooShort: () => (errors.name = 'Der Name muss mindestens 3 Zeichen lang sein.'),
        ProductSalesPriceNegative: () => (errors.form = 'Der Verkaufspreis darf nicht negativ sein.'),
        QuantityInCrateTooLow: () => (errors.quantityInCrate = 'Die Menge pro Kiste muss mindestens 1 sein.'),
        RequestValidationFailed: () => (errors.form = 'Bitte alle Felder ausfüllen.'),
        ProductNotFound: () => (errors.form = 'Es ist ein Fehler aufgetreten. Der Artikel kann zur Zeit nicht geändert werden.')
    }, () => goto('/products/list/all/1'));
}
</script>

<Main>
    <Form onSubmit={saveProduct} submitText="Speichern" formErrors={[errors.form]}>
        <Input label="Name" bind:value={name} error={errors.name} />

        <fieldset class="flex sm:flex-row flex-col gap-2 my-3">
            <Checkbox class="sm:w-fit! whitespace-nowrap" label="In Kiste?" bind:checked={hasCrate} />
            <Input label="Menge pro Kiste" type="number" min="1" bind:value={quantityInCrate} disabled={!hasCrate} error={errors.quantityInCrate} />
        </fieldset>

        <fieldset class="flex gap-4 my-3">
            <label class="flex items-center gap-2">
                <input type="radio" class="radio" name="productType" checked={sellable} onchange={() => setType('sellable')} />
                <span class="label-text">Verkäuflich</span>
            </label>

            <label class="flex items-center gap-2">
                <input type="radio" class="radio" name="productType" checked={rentable} onchange={() => setType('rentable')} />
                <span class="label-text">Leihbar</span>
            </label>
        </fieldset>

        <Select label="Mengeneinheit" bind:value={productUnit}>
            {#each productUnits as productUnit}
                <option value={productUnit[0]} selected={productUnit[0] === 0}>
                    {productUnit[0] === 0 ? 'Keine Mengeneinheit anzeigen' : productUnit[1]}
                </option>
            {/each}
        </Select>

        <Select label="Pfand" bind:value={depositId}>
            <option value="">Kein Pfand</option>
            {#each deposits as deposit}
                <option value={deposit.id}>
                    {centToEuro(deposit.singleAmount)} €
                    {#if deposit.crateAmount}
                        / {centToEuro(deposit.crateAmount)} € Kiste
                    {/if}
                </option>
            {/each}
        </Select>
    </Form>
</Main>