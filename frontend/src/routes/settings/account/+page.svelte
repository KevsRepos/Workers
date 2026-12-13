<script lang="ts">
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import { changePassword } from "$lib/modules/account/api";

let oldPasswort = $state('');
let newPasswort = $state('');
let confirmNewPasswort = $state('');

let errors = $state<{ form?: string; oldPassword?: string; newPassword?: string; confirmNewPassword?: string }>({});

const saveNewPassword = async () => {
    errors = {};

    await changePassword({
        oldPassword: oldPasswort,
        newPassword: newPasswort,
        confirmNewPassword: confirmNewPasswort,
    }).handleErrors({
        AccountNotFound: () => (errors.form = 'Das Konto wurde nicht gefunden.'),
        OldPasswordBlank: () => (errors.oldPassword = 'Bitte das alte Passwort eingeben.'),
        NewPasswordBlank: () => (errors.newPassword = 'Bitte ein neues Passwort eingeben.'),
        ConfirmNewPasswordBlank: () => (errors.confirmNewPassword = 'Bitte das neue Passwort bestätigen.'),
        OldPasswordInvalid: () => (errors.oldPassword = 'Das alte Passwort ist falsch.'),
        PasswordsDoNotMatch: () => (errors.confirmNewPassword = 'Die Passwörter stimmen nicht überein.'),
        PasswordTooShort: () => (errors.newPassword = 'Das neue Passwort muss mindestens 8 Zeichen lang sein.'),
        PasswordTooLong: () => (errors.newPassword = 'Das neue Passwort darf höchstens 50 Zeichen lang sein.'),
        RequestValidationFailed: () => (errors.form = 'Bitte alle Felder ausfüllen.'),
    });
}
</script>

<PageHeadline>Kontoeinstellungen</PageHeadline>

<main class="mx-4">
    <input bind:value={oldPasswort} class="input mb-2" type="password" placeholder="Altes Passwort"/>
    {#if errors.oldPassword}<p class="text-red-500 text-sm mb-2">{errors.oldPassword}</p>{/if}

    <input bind:value={newPasswort} class="input mb-2" type="password" placeholder="Neues Passwort" />
    {#if errors.newPassword}<p class="text-red-500 text-sm mb-2">{errors.newPassword}</p>{/if}

    <input bind:value={confirmNewPasswort} class="input mb-2" type="password" placeholder="Neues Passwort bestätigen" />
    {#if errors.confirmNewPassword}<p class="text-red-500 text-sm mb-2">{errors.confirmNewPassword}</p>{/if}

    {#if errors.form}<p class="text-red-500 text-sm mb-2">{errors.form}</p>{/if}

    <button class="btn preset-filled" onclick={saveNewPassword}>Speichern</button>
</main>