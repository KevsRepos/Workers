<script lang="ts">
import type { LucideProps } from "@lucide/svelte";
import type { Component } from "svelte";
import type { HTMLButtonAttributes } from "svelte/elements";

let {
    text,
    icon: IconComponent,
    ...restProps
}: HTMLButtonAttributes & {
    text: string,
    icon: Component<LucideProps>,
} = $props();
</script>

<button {...restProps} class="uppercase flex items-center justify-center gap-2 mt-4 shadow-sm h-48 w-full  bg-surface-50-950 hover:shadow-md transition rounded text-xl">
    <IconComponent />
    {text}
</button>