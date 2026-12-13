<script lang="ts">
let { children, submitText = "Speichern", formErrors = [], onSubmit } = $props();
</script>

<form>
    <form-children class="flex flex-col gap-3">
        {@render children?.()}
    </form-children>

    {#each formErrors as error}
        <p>{error}</p>
    {/each}

    <button onclick={onSubmit} class="btn preset-filled mt-3" type="button">{submitText}</button>
</form>