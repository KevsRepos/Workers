<script lang="ts">
import type { Snippet } from "svelte";

// "default" keeps a small distance to the page edge, "full" uses the whole width (e.g. lists on mobile).
let { children, width = "default", class: className = "" }: {
    children?: Snippet;
    width?: "default" | "full";
    class?: string;
} = $props();
</script>

<main class="mx-auto lg:max-w-[70vw] {width === 'default' ? 'px-2' : ''} {className}">
    {@render children?.()}
</main>
