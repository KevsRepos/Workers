<script lang="ts">
import { createCustomerAddress, getCustomer, searchCustomers } from "$lib/modules/customer/api";
import { useListCollection, Listbox } from "@skeletonlabs/skeleton-svelte";
import SearchSelectionBox from "$lib/components/forms/SearchSelectionBox.svelte";
import CreateCustomerFormular from "./CreateCustomerFormular.svelte";
import Checkbox from "$lib/components/forms/Checkbox.svelte";
import AddressFormular from "$lib/modules/customer/components/AddressFormular.svelte";
import { Address } from "$lib/modules/customer/components/Address.svelte";
import { toaster } from "$lib/state/toaster";
import { Mail, MapPinHouse, Phone } from "@lucide/svelte";
import { onMount } from "svelte";

let {
    selectedCustomer = $bindable(),
    selectedShippingAddress = $bindable(),
    selectedBillingAddress = $bindable(),
    autoFocus = false
} = $props();

let searchTimeout: ReturnType<typeof setTimeout>;

let searchItems = $state([]);

let inputElement: HTMLInputElement | null = $state(null);

onMount(() => {
    if (autoFocus) {
        inputElement?.focus();
    }
});

let error = $state('');
let errors = $state<({ city?: string; street?: string; postalCode?: string; houseNumber?: string; })>({});

let customerInput: string = $state('');

let freezedInput = $state('');

let addingCustomer = $state(false);

let differentBillingAddress = $state(selectedBillingAddress !== null);

let newAddress: Address | null = $state(null);

$effect(() => {
    if(!differentBillingAddress) {
        selectedBillingAddress = null;
    }
});

const searchCustomer = async (event: Event) => {

    const query = (event.target as HTMLInputElement).value;

    customerInput = query;
    
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(async () => {
        if (query.length < 2) {
            searchItems = [];

            return;
        }
        
        try {
            const json = await searchCustomers(query);

            searchItems = json.map((item: any) => {
                return {id: item.id, name: item.customerName};
            });
        } catch {
            searchItems = [];
            toaster.error({ title: 'Suche fehlgeschlagen' });
        }
    }, 300);
}

const selectCustomer = async (item: { id: string; name: string }) => {
    error = '';

    // Success logic lives in `onSuccess`: on an error `handleResult` returns the handler's result, not a customer
    await getCustomer(item.id).handleResult({
        CustomerNotFound: () => { error = 'Es ist ein unerwarteter Fehler aufgetreten, bitte lade die Seite neu.'}
    }, (customer) => {
        if(customer.defaultShippingAddress) {
            selectedShippingAddress = customer.defaultShippingAddress.id;
        }

        if(customer.defaultBillingAddress) {
            selectedBillingAddress = customer.defaultBillingAddress.id;
        }

        selectedCustomer = customer;

        customerInput = '';
    });
}

const addCustomer = async () => {
    freezedInput = customerInput;
    customerInput = '';

    addingCustomer = true;

    selectedCustomer = null;
}

const onCustomerCreation = (customer: any) => {
    console.log(customer);
    addingCustomer = false;
    selectedCustomer = customer;
    freezedInput = '';

    if(customer.defaultShippingAddress) {
        selectedShippingAddress = customer.defaultShippingAddress.id;
    }

    if(customer.defaultBillingAddress) {
        selectedBillingAddress = customer.defaultBillingAddress.id;
    }
}

const saveAddress = async () => {
    if(!selectedCustomer || !newAddress) {
        return;
    }

    errors = {};
    error = '';

    await createCustomerAddress(selectedCustomer.id, {
        street: newAddress.street,
        houseNumber: newAddress.houseNumber,
        postalCode: newAddress.postalCode,
        city: newAddress.city,
        standardShippingAddress: newAddress.standardShippingAddress,
        standardBillingAddress: newAddress.standardBillingAddress
    }).handleResult({
        CustomerAddressCityBlank: () => { errors.city = 'Bitte gib einen Ort an.' },
        CustomerAddressStreetBlank: () => { errors.street = 'Bitte gib eine Straße an.' },
        CustomerAddressPostalCodeBlank: () => { errors.postalCode = 'Bitte gib eine Postleitzahl an.' },
        CustomerAddressHouseNumberBlank: () => { errors.houseNumber = 'Bitte gib eine Hausnummer an.' },
        CustomerNotFound: () => { error = 'Es ist ein Fehler aufgetreten, bitte lade die Seite neu.' },
        RequestValidationFailed: () => { error = 'Bitte überprüfe die Eingaben.' }
    }, json => {
        if(newAddress?.standardShippingAddress) {
            selectedShippingAddress = json.data[0];
        }

        selectedCustomer.addresses.push(json.data[0]);

        newAddress = null;
    });
};

let addressCollection = $derived(useListCollection({
    items: Object.values(selectedCustomer?.addresses ?? []).map((a: any) => ({ ...a, value: a.id }))
}));
</script>

<SearchSelectionBox bind:inputElement={inputElement} bind:input={customerInput} bind:items={searchItems} searchItem={searchCustomer} onSelect={selectCustomer} label="Kunde" placeholder="Kundename, Firma, Verein...">
    {#snippet aboveContent()}
        <button onclick={addCustomer} class="btn preset-filled m-1">Kunden {customerInput} anlegen</button>
    {/snippet}

    {#snippet content(item, onSelect)}
        <button onclick={() => onSelect(item)} class="w-full text-left p-2 hover:bg-gray-200 cursor-pointer">{item.name}</button>
    {/snippet}
</SearchSelectionBox>

{#if selectedCustomer}
    <div class="border-y border-surface-400-600 my-3 py-2 flex flex-col gap-1">
        <div class="flex items-center gap-2 text-2xl font-bold">
            <div>{selectedCustomer.displayName}</div>
        </div>

        {#if selectedCustomer.phoneNumber}
            <div class="flex items-center gap-2">
                <Phone size="18" />
                <div>{selectedCustomer.phoneNumber}</div>
            </div>
        {/if}

        {#if selectedCustomer.email}
            <div class="flex items-center gap-2">
                <Mail size="18" />
                <div>{selectedCustomer.email}</div>
            </div>
        {/if}
    </div>

    {#if selectedCustomer.addresses.length === 0}
        <div class="pb-4 text-gray-400">Keine Adressen vorhanden</div>
    {:else}
        <Listbox defaultValue={selectedShippingAddress ? [selectedShippingAddress] : []} onValueChange={(e) => selectedShippingAddress = e.value[0]} collection={addressCollection} deselectable={true} class="mb-2">
            <Listbox.Label>Adresse</Listbox.Label>
            <Listbox.Content>
                {#each addressCollection.items as address (address.id)}
                    <Listbox.Item item={address}>
                        <div class="flex justify-between w-full">
                            <div>{address.street} {address.houseNumber}, {address.postalCode} {address.city}</div>
                            <div class="text-sm text-surface-400-600 italic">
                                {#if address.defaultShippingAddress}
                                    <span class="align-middle">Standard Versandadresse</span>
                                {/if}
                                {#if address.defaultBillingAddress}
                                    <span class="align-middle">Standard Rechnungsadresse</span>
                                {/if}
                            </div>
                        </div>
                    </Listbox.Item>
                {/each}
            </Listbox.Content>
        </Listbox>

        <Checkbox label="Abweichende Rechnungsadresse" bind:checked={differentBillingAddress} />

        {#if differentBillingAddress}
            <Listbox defaultValue={selectedBillingAddress ? [selectedBillingAddress] : []} onValueChange={(e) => {console.log(e.value); selectedBillingAddress = e.value[0]}} collection={addressCollection} deselectable={true} class="mt-2">
                <Listbox.Label>Rechnungsadresse</Listbox.Label>
                <Listbox.Content>
                    {#each addressCollection.items as address (address.id)}
                        <Listbox.Item item={address}>
                            <div class="flex justify-between w-full">
                                <div>{address.street} {address.houseNumber}, {address.postalCode} {address.city}</div>
                                <div class="text-sm text-surface-400-600 italic">
                                    {#if address.defaultShippingAddress}
                                        <span class="align-middle">Standard Versandadresse</span>
                                    {/if}
                                    {#if address.defaultBillingAddress}
                                        <span class="align-middle">Standard Rechnungsadresse</span>
                                    {/if}
                                </div>
                            </div>
                        </Listbox.Item>
                    {/each}
                </Listbox.Content>
            </Listbox>
        {/if}
    {/if}

    {#if !newAddress}
        <button class="flex items-center justify-center gap-2 mt-8 shadow-sm h-48 w-full  bg-surface-50-950 hover:shadow-md transition rounded text-xl" onclick={() => newAddress = new Address("", "", "", "", false, false)}>
            <MapPinHouse />
            Neue Adresse hinzufügen
        </button>
    {/if}

    {#if newAddress}
        <AddressFormular address={newAddress} bind:validity={newAddress.validity} errors={errors} />
        <button type="button" disabled={newAddress?.validity !== true} onclick={saveAddress} class="btn preset-filled-primary-50-950 mt-2 w-full">Addresse anlegen</button>
    {/if}
{/if}

{#if error}
    <div class="text-error-700-300">{error}</div>
{/if}

{#if addingCustomer}
    <CreateCustomerFormular input={freezedInput} oncreate={onCustomerCreation} />
{/if}