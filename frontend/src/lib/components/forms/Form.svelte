<script lang="ts">
let { children, submitText = "Speichern", formErrors = [], onSubmit } = $props();
</script>

<form class="flex flex-col gap-3 p-3 bg-surface-100-900 rounded-xl shadow-md">
    <form-children class="flex flex-col gap-3">
        {@render children?.()}
    </form-children>

    {#each formErrors as error}
        <p class="text-error-700-300 text-sm">{error}</p>
    {/each}

    <button onclick={onSubmit} class="btn preset-filled mt-3" type="button">{submitText}</button>
</form>