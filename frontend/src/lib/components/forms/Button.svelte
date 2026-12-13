<script lang="ts">
import { ChevronRight } from "@lucide/svelte";
import type { Component, Snippet } from "svelte";

// `icon` is shown behind the text, `null` shows no icon at all.
let { children, icon: Icon = ChevronRight, type = "button", ...restProps }: {
    children?: Snippet;
    icon?: Component<any> | null;
    type?: "button" | "submit" | "reset";
    [key: string]: any;
} = $props();
</script>

<button class="btn preset-filled flex items-center gap-1" {type} {...restProps}>
    {@render children?.()}
    {#if Icon}
        <Icon size="16" />
    {/if}
</button>
