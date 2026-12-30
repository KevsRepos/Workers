<script lang="ts">
import { goto, pushState } from "$app/navigation";
import DeliveryNoteFormular from "$lib/modules/delivery-note/components/create/DeliveryNoteFormular.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { apiDeliveryNoteToState, applyStateToDeliveryNoteForm, deliveryNoteFormToState, stateToUpdatePayload, type ApiDeliveryNoteForEdit } from "$lib/modules/delivery-note/mapping/formMapper";
import { updateDeliveryNote } from "$lib/modules/delivery-note/api";
import { DeliveryNoteForm, type DeliveryNoteFormErrors } from "$lib/modules/delivery-note/state/DeliveryNoteForm.svelte";
import { toaster } from "$lib/state/toaster";

const { data } = $props();

const deliveryNoteForm = new DeliveryNoteForm();
let initialized = $state(false);

$effect(() => {
    if (initialized) {
        return;
    }

    const deliveryNoteId = typeof data.id === 'string' ? data.id : null;
    deliveryNoteForm.id = deliveryNoteId;
    applyStateToDeliveryNoteForm(deliveryNoteForm, apiDeliveryNoteToState(data as ApiDeliveryNoteForEdit));
    initialized = true;
});

const removedProductIds: string[] = $state([]);

let errors = $state<DeliveryNoteFormErrors>({});

const saveEdits = async () => {
    const state = deliveryNoteFormToState(deliveryNoteForm);
    const payload = stateToUpdatePayload(state, removedProductIds);

    errors = {};

    // Data that changed behind the user's back is toasted, everything else is shown at the input it belongs to
    await updateDeliveryNote(deliveryNoteForm.id, payload).handleResult({
        DeliveryNoteNotFound: () => toaster.error({
            title: 'Lieferschein nicht gefunden',
            description: 'Dieser Lieferschein existiert nicht mehr und kann nicht bearbeitet werden.'
        }),
        CustomerNotFound: () => toaster.error({
            title: 'Kunde nicht gefunden',
            description: 'Der gewählte Kunde existiert nicht mehr. Bitte wähle den Kunden erneut aus.'
        }),
        CustomerAddressNotFound: () => toaster.error({
            title: 'Adresse nicht gefunden',
            description: 'Die gewählte Adresse existiert nicht mehr. Bitte wähle die Adresse erneut aus.'
        }),
        CustomerAddressDoesNotBelongToCustomer: () => toaster.error({
            title: 'Adresse passt nicht zum Kunden',
            description: 'Die gewählte Adresse gehört nicht zu diesem Kunden. Bitte wähle die Adresse erneut aus.'
        }),
        ProductNotFound: () => toaster.error({
            title: 'Artikel nicht gefunden',
            description: 'Einer der gewählten Artikel existiert nicht mehr. Bitte entferne ihn und wähle ihn erneut aus.'
        }),
        InvalidDeliveryNoteDate: () => (errors.deliveryDate = 'Das Lieferdatum ist ungültig.'),
        DeliveryNoteProductIdBlank: () => (errors.products = 'Einer der Artikel ist ungültig. Bitte entferne ihn und wähle ihn erneut aus.'),
        InvalidDeliveryNoteProductIds: () => (errors.products = 'Einer der Artikel gehört nicht zu diesem Lieferschein. Bitte lade die Seite neu.'),
        DeliveryNoteProductQuantityNotPositive: () => (errors.products = 'Die Menge eines Artikels muss mindestens 1 sein.'),
        RequestValidationFailed: () => (errors.form = 'Bitte überprüfe die Eingaben.'),
        AdultGuestsTooLow: () => (errors.adultGuests = 'Bitte gib ein minimum von 1 an.'),
        ChildGuestsTooLow: () => (errors.childGuests = 'Bitte gib ein minimum von 1 an.'),
        DeliveryNoteCustomerBlank: () => (errors.customer = 'Bitte einen Kunden auswählen.'),
        DeliveryNoteDateBlank: () => (errors.deliveryDate = 'Bitte ein Lieferdatum auswählen.'),
        DeliveryNoteProductsBlank: () => (errors.products = 'Bitte mindestens einen Artikel hinzufügen.'),
        ShortDescriptionTooShort: () => (errors.shortDescription = 'Bitte verwende mindestens 3 Zeichen.'),
        ShortDescriptionTooLong: () => (errors.shortDescription = 'Bitte verwende maximal 255 Zeichen'),
        PrivateDescriptionTooShort: () => (errors.privateDescription = 'Bitte verwende mindestens 3 Zeichen.'),
        PrivateDescriptionTooLong: () => (errors.privateDescription = 'Bitte verwende maximal 255 Zeichen.'),
    }, (json) => goto(`/delivery-note/${json.data.id}`));

    // Saving happens on the summary step: jump to the step that holds the first field error
    const stepOfError = { deliveryDate: 2, shortDescription: 1, privateDescription: 1, adultGuests: 1, childGuests: 1 };
    const erroneousField = (Object.keys(stepOfError) as Array<keyof typeof stepOfError>)
        .find((field) => errors[field]);
    const erroneousStep = erroneousField ? stepOfError[erroneousField] : undefined;

    if (erroneousStep !== undefined) {
        pushState('', { step: erroneousStep });
    }
}
</script>

<PageHeadline>Lieferschein bearbeiten</PageHeadline>

<DeliveryNoteFormular deliveryNoteForm={deliveryNoteForm} saveDeliveryNote={saveEdits} removedProductIds={removedProductIds} {errors} />