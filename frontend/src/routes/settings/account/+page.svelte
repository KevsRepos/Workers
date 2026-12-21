<script lang="ts">
import Form from "$lib/components/forms/Form.svelte";
import Input from "$lib/components/forms/Input.svelte";
import PageHeadline from "$lib/components/layout/PageHeadline.svelte";
import Main from "$lib/components/layout/Main.svelte";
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
    }).handleResult({
        AccountNotFound: () => (errors.form = 'Das Konto wurde nicht gefunden.'),
        OldPasswordBlank: () => (errors.oldPassword = 'Bitte das alte Passwort eingeben.'),
        NewPasswordBlank: () => (errors.newPassword = 'Bitte ein neues Passwort eingeben.'),
        ConfirmNewPasswordBlank: () => (errors.confirmNewPassword = 'Bitte das neue Passwort bestätigen.'),
        OldPasswordInvalid: () => (errors.oldPassword = 'Das alte Passwort ist falsch.'),
        PasswordsDoNotMatch: () => (errors.confirmNewPassword = 'Die Passwörter stimmen nicht überein.'),
        PasswordTooShort: () => (errors.newPassword = 'Das neue Passwort muss mindestens 8 Zeichen lang sein.'),
        PasswordTooLong: () => (errors.newPassword = 'Das neue Passwort darf höchstens 50 Zeichen lang sein.'),
        RequestValidationFailed: () => (errors.form = 'Es ist ein Fehler aufgetreten. Bitte überprüfe die Eingaben.'),
    });
}
</script>

<PageHeadline>Kontoeinstellungen</PageHeadline>

<Main>
    <Form onSubmit={saveNewPassword} formErrors={[errors.form]}>
        <Input label="Altes Passwort" bind:value={oldPasswort} type="password" error={errors.oldPassword} />

        <Input label="Neues Passwort" bind:value={newPasswort} type="password" error={errors.newPassword} />

        <Input label="Neues Passwort bestätigen" bind:value={confirmNewPasswort} type="password" error={errors.confirmNewPassword} />
    </Form>
</Main>