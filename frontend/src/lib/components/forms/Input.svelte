<script lang="ts">
let { label, placeholder = "", value = $bindable(""), type, error = "", ...restProps }: {
    label: string;
    placeholder?: string;
    value: string|number|null;
    type?: 'text'|'number'|'password';
    error?: string;
    [key: string]: any;
    
} = $props();
</script>

<label class="label">
    <span class="label-text {error ? 'text-error-700-300' : ''}">{label}</span>
    <input
        class="input bg-surface-50-950 {error ? 'border border-error-700-300' : ''}"
        aria-invalid={error ? "true" : "false"}
        type={type || 'text'}
        placeholder={placeholder}
        bind:value={value}
        {...restProps}
    />

    {#if error}
        <p class="text-error-700-300 text-sm mt-1">{error}</p>
    {/if}
</label>