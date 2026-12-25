<script lang="ts">
import { fade } from "svelte/transition";

const { children } = $props();
</script>

<h1 in:fade class="page-headline mb-4 pt-2 pb-2 px-4 border-surface-200-800 text-xs lg:text-sm w-fit bg-surface-100-900 font-bold">{@render children()}</h1>

<style>
h1 {
    padding-right: 24px;
    clip-path: polygon(
        0 0,
        100% 0,
        85% 100%,
        0 100%
    );
}
:global(.page-headline) {
    view-transition-name: page-headline;
}
</style>