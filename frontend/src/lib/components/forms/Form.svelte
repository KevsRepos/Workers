<script lang="ts">
import Button from "./Button.svelte";

let { 
    children,
    submitText = "Speichern",
    formErrors = [],
    onSubmit,
} = $props();

let submitting = $state(false);
</script>

<form class="flex flex-col gap-3 p-3 bg-surface-100-900 rounded-xl shadow-md">
    <form-children class="flex flex-col gap-3 {submitting ? 'opacity-25': ''}">
        {@render children?.()}
    </form-children>

    {#each formErrors as error}
        <p class="text-error-700-300 text-sm">{error}</p>
    {/each}

    <Button onclick={onSubmit} bind:busy={submitting}>{submitText}</Button>
</form>