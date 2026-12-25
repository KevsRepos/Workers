<script lang="ts">
import { navigating } from "$app/state";
import type { Snippet } from "svelte";

// "default" keeps a small distance to the page edge, "full" uses the whole width (e.g. lists on mobile).
let { children, width = "default", class: className = "" }: {
    children?: Snippet;
    width?: "default" | "full";
    class?: string;
} = $props();

// Blink the page content while a client-side navigation is loading new data.
// Plain fetches (e.g. saving a form) and invalidate() do not set `navigating`, so they are excluded.
let loading = $derived(navigating.to !== null);
</script>

<main class="mx-auto lg:max-w-[70vw] {width === 'default' ? 'px-2' : ''} {loading ? 'animate-content-blink' : ''} {className}">
    {@render children?.()}
</main>
