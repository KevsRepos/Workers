<script lang="ts">
import type { Snippet } from "svelte";

let { label, value = $bindable(""), error = "", children, ...restProps }: {
    label: string;
    value: string|number|null;
    error?: string;
    children?: Snippet;
    [key: string]: any;
} = $props();
</script>

<label class="label">
    <span class="label-text {error ? 'text-error-700-300' : ''}">{label}</span>
    <select
        class="select p-2 bg-surface-50-950 {error ? 'border border-error-700-300' : ''}"
        aria-invalid={error ? "true" : "false"}
        bind:value={value}
        {...restProps}
    >
        {@render children?.()}
    </select>

    {#if error}
        <p class="text-error-700-300 text-sm mt-1">{error}</p>
    {/if}
</label>
