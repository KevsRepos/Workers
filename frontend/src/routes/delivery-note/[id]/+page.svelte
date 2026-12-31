<script lang="ts">
import type { DeliveryNoteProductDto } from '$lib/modules/delivery-note/state/DeliveryNoteForm.svelte';
import PrintedDeliveryNoteCustomer from '$lib/modules/delivery-note/components/printed/PrintedDeliveryNoteCustomer.svelte';
import PrintedDeliveryNoteInternal from '$lib/modules/delivery-note/components/printed/PrintedDeliveryNoteInternal.svelte';
import PrintedReturnNote from '$lib/modules/delivery-note/components/printed/PrintedReturnNote.svelte';
import PageHeadline from '$lib/components/layout/PageHeadline.svelte';
import TopNavigation from '$lib/components/navigation/TopNavigation.svelte';
import { updateDeliveryNoteStatus } from '$lib/modules/delivery-note/api';
import { formatDate, formatWeekdayLong, formatWeekdayShort } from '$lib/functions/formatDate.js';
import { Printer, Pen, Navigation as  NavigationIcon, Mail, Phone, Truck, CalendarDays, UserGroup, PhoneOutgoing, Plus, PlusCircle, CirclePlus, Info, CircleAlert, ReceiptText } from '@lucide/svelte';
import { Navigation } from '@skeletonlabs/skeleton-svelte';
import { tick } from 'svelte';
import ProductTable from './ProductTable.svelte';
import InfoCard from '$lib/components/feedback/InfoCard.svelte';
import Main from '$lib/components/layout/Main.svelte';
import { toaster } from '$lib/state/toaster';

let { data } = $props();

let printingDeliveryNote = $state(false);
let printingReturnNote = $state(false);
let printingInternalDeliveryNote = $state(false);

let desiredPrint: "deliveryNote" | "returnNote" |  "internalDeliveryNote" | null = $state(null);

let logoUrl = $state<string | null>(null);
let logoElement = $state<HTMLImageElement>();

// The logo is loaded as a blob first, and the rendered <img> is decoded before printing, so it is guaranteed to be
// there when the print dialog opens. A plain <img src> may still be loading at that point on a slow connection.
const loadLogo = async () => {
    if (logoUrl) {
        return;
    }

    const response = await fetch('/img/logo.png');
    if (!response.ok) {
        throw new Error(`Logo request failed with status ${response.status}`);
    }

    logoUrl = URL.createObjectURL(await response.blob());
}

const printDeliveryNote = async () => {
    try {
        await loadLogo();
    } catch {}

    desiredPrint = 'deliveryNote';
    printingDeliveryNote = true;

    await tick();

    try {
        await logoElement!.decode();
    } catch {}

    window.print();

    if(data.deliveryNote.status < 2) {
        await updateDeliveryNoteStatus(data.deliveryNote.id, 2);
    }
}

const printReturnNote = async () => {
    desiredPrint = 'returnNote';
    printingReturnNote = true;

    await tick();

    window.print();

    if(data.deliveryNote.status < 5) {
        await updateDeliveryNoteStatus(data.deliveryNote.id, 5);
    }
}

const printInternalDeliveryNote = async () => {
    desiredPrint = 'internalDeliveryNote';
    printingInternalDeliveryNote = true;

    await tick();

    window.print();

    if(data.deliveryNote.status < 2) {
        await updateDeliveryNoteStatus(data.deliveryNote.id, 2);
    }
}

const beforePrint = () => {
    if(desiredPrint === 'deliveryNote') {
        printingDeliveryNote = true;
    } else if(desiredPrint === 'returnNote') {
        printingReturnNote = true;
    } else if(desiredPrint === 'internalDeliveryNote') {
        printingInternalDeliveryNote = true;
    }
}

const afterPrint = async () => {
    printingDeliveryNote = false;
    printingReturnNote = false;
    printingInternalDeliveryNote = false;
}
</script>

<svelte:window 
    onbeforeprint={beforePrint} 
    onafterprint={afterPrint}
/>

{#if !printingDeliveryNote && !printingReturnNote && !printingInternalDeliveryNote}
    <TopNavigation>
        {#if data.deliveryNote.status < 4}
            <Navigation.TriggerAnchor href="/delivery-note/{data.deliveryNote.id}/edit">
                <Pen />
                <Navigation.TriggerText>Bearbeiten</Navigation.TriggerText>
            </Navigation.TriggerAnchor>
        {/if}
        <!-- <Navigation.TriggerAnchor href="/delivery-note/{data.deliveryNote.id}/return-note">
            <NotebookText />
            <Navigation.TriggerText>Zurückschreiben</Navigation.TriggerText>
        </Navigation.TriggerAnchor> -->
        <Navigation.TriggerAnchor onclick={() => printDeliveryNote()}>
            <Printer />
            <Navigation.TriggerText>Lieferschein Drucken</Navigation.TriggerText>
        </Navigation.TriggerAnchor>
        <Navigation.TriggerAnchor onclick={() => printInternalDeliveryNote()}>
            <ReceiptText />
            <Navigation.TriggerText>Durchschrift Drucken</Navigation.TriggerText>
        </Navigation.TriggerAnchor>
        {#if data.deliveryNote.status >= 4}
            <Navigation.TriggerAnchor onclick={() => printReturnNote()}>
                <Printer />
                <Navigation.TriggerText>Rückschrift drucken</Navigation.TriggerText>
            </Navigation.TriggerAnchor>
        {/if}
    </TopNavigation>

    <PageHeadline>Lieferschein</PageHeadline>

    {#if data.deliveryNote.deliveryNoteProducts.find((product: DeliveryNoteProductDto) => !product.quantity)}
        <InfoCard title="Mengenangaben unvollständig" message="Bitte überprüfe die Mengenangaben der Artikel." type="warning" />
    {/if}

    <div class="customer-name bg-primary-50-950 w-full py-8 text-xl md:text-3xl font-bold mb-2">
        <div class="lg:max-w-[70vw] px-2 lg:px-0 mx-auto flex justify-between">
            <div class="flex items-center gap-2">
                {data.deliveryNote.customer.displayName}
            </div>

            <div class="flex items-center gap-2">
                {formatDate(data.deliveryNote.deliveryDate)}
                <CalendarDays size="32"/>
            </div>
        </div>
    </div>

    <Main width="flex">
        {#if data.deliveryNote.status >= 4}
            <div class="badge preset-filled-success-500 mx-2 mb-2">Zurückgeschrieben</div>
        {/if}

        <div class="flex justify-between">
            <div class="flex flex-col gap-1 border-s border-surface-400-600 ps-2">
                <div class="delivery-info flex items-center gap-2">
                    <CalendarDays size="20"/>
                    {formatWeekdayLong(data.deliveryNote.deliveryDate)}
                </div>

                {#if data.deliveryNote.customer.email}
                    <div class="flex items-center gap-2">
                        <Mail size="20"/>
                        <a class="underline" href="mailto:{data.deliveryNote.customer.email}">{data.deliveryNote.customer.email}</a>
                    </div>
                {/if}

                {#if data.deliveryNote.customer.phoneNumber}
                    <div class="flex items-center gap-2">
                        <Phone size="20"/>
                        <a class="underline" href="tel:{data.deliveryNote.customer.phoneNumber}">{data.deliveryNote.customer.phoneNumber}</a>
                    </div>
                {/if}

                {#if data.deliveryNote.assignment}
                    <div class="mt-1">
                        <span class="badge preset-filled-surface-500">{data.deliveryNote.assignment}</span>
                    </div>
                {/if}

                <div class="delivery-info flex items-center gap-2">
                    <Truck size="20"/>
                    {#if data.deliveryNote.delivery}
                        Lieferung
                    {:else}
                        Selbstabholer
                    {/if}
                </div>

                {#if data.deliveryNote.adultGuests > 0 || data.deliveryNote.childGuests > 0}
                    <div class="delivery-info flex items-center gap-2">
                        <UserGroup size="20"/>
                        {#if data.deliveryNote.adultGuests > 0}
                            <span>{data.deliveryNote.adultGuests} Erwachsene</span>
                        {/if}
                        {#if data.deliveryNote.childGuests > 0}
                            -<span>{data.deliveryNote.childGuests} Kinder</span>
                        {/if}
                    </div>
                {/if}

                {#if data.deliveryNote.callBefore}
                    <div class="delivery-info flex items-center gap-2">
                        <PhoneOutgoing size="20"/>
                        <span>Vorher anrufen</span>
                    </div>
                {/if}

                {#if data.deliveryNote.pickupDate}
                    <div class="delivery-info flex items-center gap-2">
                        <CalendarDays size="20"/>
                        <span>Zurück am: {formatWeekdayShort(data.deliveryNote.pickupDate)}, den {formatDate(data.deliveryNote.pickupDate)}</span>
                    </div>
                {/if}
            </div>

            {#if data.deliveryNote.shippingAddress}
                <div class="flex items-center gap-4 px-2 border-e border-surface-400-600">
                    <address>
                        {data.deliveryNote.shippingAddress.street} {data.deliveryNote.shippingAddress.houseNumber}<br />
                        {data.deliveryNote.shippingAddress.postalCode} {data.deliveryNote.shippingAddress.city}
                    </address>
                    <a class="p-2 hover:bg-surface-200-800 flex items-center rounded" href="https://www.google.com/maps/search/?api=1&query={data.deliveryNote.shippingAddress.street}+{data.deliveryNote.shippingAddress.houseNumber}+{data.deliveryNote.shippingAddress.postalCode}+{data.deliveryNote.shippingAddress.city}" target="_blank">
                        <NavigationIcon/>
                    </a>
                </div>
            {/if}
        </div>

        {#if data.deliveryNote.shortDescription}
            <div class="px-2 mt-2 text-surface-800-200" style="white-space: pre-line;">{data.deliveryNote.shortDescription}</div>
        {/if}

        {#if data.deliveryNote.privateDescription}
            <div class="px-2 mt-2 text-surface-800-200" style="white-space: pre-line;">{data.deliveryNote.privateDescription}</div>
        {/if}

        <ProductTable deliveryNote={data.deliveryNote} returnUnions={data.returnUnions} />
    </Main>
{:else if printingDeliveryNote  && desiredPrint === 'deliveryNote' && logoUrl}
    <PrintedDeliveryNoteCustomer logoUrl={logoUrl} bind:logoElement deliveryNote={{
        id: data.deliveryNote.id,
        displayName: `${data.deliveryNote.customer.displayName}`,
        delivery: data.deliveryNote.delivery,
        deliveryDate: data.deliveryNote.deliveryDate,
        deliveryNoteProducts: data.deliveryNote.deliveryNoteProducts,
        shippingAddress: data.deliveryNote.shippingAddress,
        status: data.deliveryNote.status,
        shortDescription: data.deliveryNote.shortDescription,
    }} />
{:else if printingInternalDeliveryNote  && desiredPrint === 'internalDeliveryNote'}
    <PrintedDeliveryNoteInternal deliveryNote={{
        id: data.deliveryNote.id,
        displayName: `${data.deliveryNote.customer.displayName}`,
        delivery: data.deliveryNote.delivery,
        deliveryDate: data.deliveryNote.deliveryDate,
        deliveryNoteProducts: data.deliveryNote.deliveryNoteProducts,
        shippingAddress: data.deliveryNote.shippingAddress,
        billingAddress: data.deliveryNote?.billingAddress,
        status: data.deliveryNote.status,
        shortDescription: data.deliveryNote.shortDescription,
        privateDescription: data.deliveryNote.privateDescription,
        adultGuests: data.deliveryNote.adultGuests,
        childGuests: data.deliveryNote.childGuests,
        callBefore: data.deliveryNote.callBefore,
        pickupDate: data.deliveryNote.pickupDate
    }} />
{:else if printingReturnNote}
    <PrintedReturnNote deliveryNote={{
        id: data.deliveryNote.id,
        displayName: `${data.deliveryNote.customer.displayName}`,
        delivery: data.deliveryNote.delivery,
        deliveryDate: data.deliveryNote.deliveryDate,
        deliveryNoteProducts: data.deliveryNote.deliveryNoteProducts,
        status: data.deliveryNote.status
    }} returnUnions={data.returnUnions} />
{/if}