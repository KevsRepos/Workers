<script lang="ts">
import { navigating } from "$app/state";
import type { Snippet } from "svelte";

// "default" limits the width on large screens and keeps a small distance to the page edge.
// "flex" keeps the width limit but drops the distance to the page edge, so the content adapts to the screen (e.g. lists on mobile).
// "full" uses the whole screen width without any distance to the page edge.
let { children, width = "default", class: className = "" }: {
    children?: Snippet;
    width?: "default" | "flex" | "full";
    class?: string;
} = $props();

// Blink the page content while a client-side navigation is loading new data.
// Plain fetches (e.g. saving a form) and invalidate() do not set `navigating`, so they are excluded.
let loading = $derived(navigating.to !== null);
</script>

<main class="mx-auto {width === 'full' ? '' : 'lg:max-w-[70vw]'} {width === 'default' ? 'px-2' : ''} {loading ? 'animate-content-blink' : ''} {className}">
    {@render children?.()}
</main>
