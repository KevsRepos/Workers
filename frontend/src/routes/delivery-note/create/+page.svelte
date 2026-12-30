<script>
import { goto, pushState } from "$app/navigation";
import DeliveryNoteFormular from "$lib/modules/delivery-note/components/create/DeliveryNoteFormular.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { applyStateToDeliveryNoteForm, createAutosaveSnapshot, deliveryNoteFormToState, stateToCreatePayload } from "$lib/modules/delivery-note/mapping/formMapper";
import { clearDeliveryNoteDraft, getDeliveryNoteDraftCustomerName, loadDeliveryNoteDraft, saveDeliveryNoteDraft } from "$lib/modules/delivery-note/storage/draftStore";
import { createDeliveryNote } from "$lib/modules/delivery-note/api";
import { getCustomerAddresses } from "$lib/modules/customer/api";
import { DeliveryNoteForm } from "$lib/modules/delivery-note/state/DeliveryNoteForm.svelte";
// Aliased: `toaster` on this page is the local one of the draft toast
import { toaster as appToaster } from "$lib/state/toaster";
import { createToaster, Toast } from "@skeletonlabs/skeleton-svelte";
import { onMount, tick } from "svelte";

const deliveryNoteForm = new DeliveryNoteForm();

const toaster = createToaster({
    placement: 'top-end'
});

let autoSaveEnabled = $state(false);
let draftToastId = $state('');
let formKey = $state(0);

/** @type {import('$lib/modules/delivery-note/state/DeliveryNoteForm.svelte').DeliveryNoteFormErrors} */
let errors = $state({});

const restoreDraft = () => {
    const draft = loadDeliveryNoteDraft();
    if (!draft) return;
    applyStateToDeliveryNoteForm(deliveryNoteForm, draft);

    if(deliveryNoteForm.customer !== null) {
        const customer = deliveryNoteForm.customer;
        getCustomerAddresses(deliveryNoteForm.customer.id)
        .then((json) => {
            customer.addresses = json;
        }).catch(() => {
            toaster.error({
                title: 'Ein Fehler ist aufgetreten',
                description: 'Die Adressen konnten nicht geladen werden.'
            });
        });
    }

    autoSaveEnabled = true;
    formKey++;
};

const discardDraft = () => {
    clearDeliveryNoteDraft();
    autoSaveEnabled = true;
    if (draftToastId) toaster.dismiss(draftToastId);
};

onMount(async () => {
    const customerName = getDeliveryNoteDraftCustomerName();
    if (customerName) {
        await tick();
        draftToastId = toaster.create({
            
            title: 'Entwurf vorhanden',
            description: `Lieferschein für ${customerName} weiter bearbeiten?`,
            type: 'info',
            duration: 60 * 60 * 1000,
            action: {
                label: 'Wiederherstellen',
                onClick: restoreDraft,
            },
        });
    } else {
        autoSaveEnabled = true;
    }
});

$effect(() => {
    if (!autoSaveEnabled) return;
    const _ = createAutosaveSnapshot(deliveryNoteFormToState(deliveryNoteForm));
    if (deliveryNoteForm.customer?.id) {
        saveDeliveryNoteDraft(deliveryNoteFormToState(deliveryNoteForm));
    }
});

const saveDeliveryNote = async () => {
    const state = deliveryNoteFormToState(deliveryNoteForm);

    errors = {};

    // Data that changed behind the user's back is toasted, everything else is shown at the input it belongs to
    await createDeliveryNote(stateToCreatePayload(state)).handleResult({
        CustomerNotFound: () => appToaster.error({
            title: 'Kunde nicht gefunden',
            description: 'Der gewählte Kunde existiert nicht mehr. Bitte wähle den Kunden erneut aus.'
        }),
        CustomerAddressNotFound: () => appToaster.error({
            title: 'Adresse nicht gefunden',
            description: 'Die gewählte Adresse existiert nicht mehr. Bitte wähle die Adresse erneut aus.'
        }),
        CustomerAddressDoesNotBelongToCustomer: () => appToaster.error({
            title: 'Adresse passt nicht zum Kunden',
            description: 'Die gewählte Adresse gehört nicht zu diesem Kunden. Bitte wähle die Adresse erneut aus.'
        }),
        ProductNotFound: () => appToaster.error({
            title: 'Artikel nicht gefunden',
            description: 'Einer der gewählten Artikel existiert nicht mehr. Bitte entferne ihn und wähle ihn erneut aus.'
        }),
        DeliveryNoteCustomerBlank: () => (errors.customer = 'Bitte einen Kunden auswählen.'),
        DeliveryNoteDateBlank: () => (errors.deliveryDate = 'Bitte ein Lieferdatum auswählen.'),
        InvalidDeliveryNoteDate: () => (errors.deliveryDate = 'Das Lieferdatum ist ungültig.'),
        DeliveryNoteProductsBlank: () => (errors.products = 'Bitte mindestens einen Artikel hinzufügen.'),
        DeliveryNoteProductIdBlank: () => (errors.products = 'Einer der Artikel ist ungültig. Bitte entferne ihn und wähle ihn erneut aus.'),
        DeliveryNoteProductQuantityNotPositive: () => (errors.products = 'Die Menge eines Artikels muss mindestens 1 sein.'),
        ShortDescriptionTooShort: () => (errors.shortDescription = 'Bitte verwende mindestens 3 Zeichen.'),
        ShortDescriptionTooLong: () => (errors.shortDescription = 'Bitte verwende maximal 255 Zeichen'),
        PrivateDescriptionTooShort: () => (errors.privateDescription = 'Bitte verwende mindestens 3 Zeichen.'),
        PrivateDescriptionTooLong: () => (errors.privateDescription = 'Bitte verwende maximal 255 Zeichen.'),
        AdultGuestsTooLow: () => (errors.adultGuests = 'Bitte gib ein minimum von 1 an.'),
        ChildGuestsTooLow: () => (errors.childGuests = 'Bitte gib ein minimum von 1 an.'),
        RequestValidationFailed: () => (errors.form = 'Bitte überprüfe die Eingaben.'),
    }, (json) => {
        if (autoSaveEnabled) {
            clearDeliveryNoteDraft();
        }

        goto(`/delivery-note/${json.data.id}`);
    });

    // Saving happens on the summary step: jump to the step that holds the first field error
    const stepOfError = { deliveryDate: 2, shortDescription: 1, privateDescription: 1, adultGuests: 1, childGuests: 1 };
    const erroneousStep = Object.entries(stepOfError).find(([field]) => errors[/** @type {keyof typeof stepOfError} */ (field)])?.[1];

    if (erroneousStep !== undefined) {
        pushState('', { step: erroneousStep });
    }
}
</script>

<PageHeadline>Lieferschein erstellen</PageHeadline>

{#key formKey}
    <DeliveryNoteFormular deliveryNoteForm={deliveryNoteForm} saveDeliveryNote={saveDeliveryNote} {errors} />
{/key}

<Toast.Group {toaster}>
    {#snippet children(toast)}
        <Toast {toast} class="flex flex-col">
            <Toast.Message class="w-full">
                <Toast.Title>{toast.title}</Toast.Title>
                <Toast.Description>{toast.description}</Toast.Description>
            </Toast.Message>
            <div class="flex gap-2 justify-between w-full">
                <div>
                    <Toast.ActionTrigger class="btn preset-filled-primary-500 btn-sm">
                        {toast.action?.label}
                    </Toast.ActionTrigger>
                    <button onclick={discardDraft} type="button" class="btn preset-filled-surface-500 btn-sm">
                        Verwerfen
                    </button>
                </div>
                <Toast.CloseTrigger />
            </div>
        </Toast>
    {/snippet}
</Toast.Group>