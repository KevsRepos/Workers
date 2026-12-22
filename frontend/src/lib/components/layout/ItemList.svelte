<script lang="ts" generics="T">
import { Pen } from "@lucide/svelte";
import type { Snippet } from "svelte";

let { items, children }: {
    items: Array<{
        id: string;
        href: string;
        label: string;
    } & T>
    children?: Snippet<[T]>
} = $props();
</script>

{#each items as item}
    <a class="flex items-center gap-2 border-b" href={item.href}>
        <div class="flex items-center px-6 py-4">
            <Pen />
        </div>
        <child-content>
            {#if children}
                {@render children(item)}
            {:else if item.label}
                {item.label}
            {/if}
        </child-content>
    </a>
{/each}