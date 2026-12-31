<script lang="ts">
import { ChevronRight, Loader } from "@lucide/svelte";
import type { Component, Snippet } from "svelte";

// `icon` is shown behind the text, `null` shows no icon at all.
// If `onclick` returns a promise, the button shows a spinner and is disabled while it is pending.
// `busy` is bindable so a parent can react to it (e.g. dim a form).
let { children, icon: Icon = ChevronRight, type = "button", busy = $bindable(false), onclick, disabled, ...restProps }: {
    children?: Snippet;
    icon?: Component<any> | null;
    type?: "button" | "submit" | "reset";
    busy?: boolean;
    onclick?: (event: MouseEvent) => unknown;
    disabled?: boolean;
    [key: string]: any;
} = $props();

const handleClick = async (event: MouseEvent) => {
    // Only show the busy state if the action takes longer than 200ms, so fast actions do not flash it.
    const showTimeout = setTimeout(() => {
        busy = true;
    }, 200);

    try {
        await onclick?.(event);
    } finally {
        clearTimeout(showTimeout);
        busy = false;
    }
};
</script>

<button {...restProps} class="btn preset-filled flex items-center gap-1 {restProps.class}" {type} disabled={disabled || busy} onclick={handleClick}>
    <span class="m-auto">{@render children?.()}</span>

    {#if Icon}
        {@const ShownIcon = busy ? Loader : Icon}
        <ShownIcon class={{'animate-spin animation delay-200': busy}} size="16" />
    {/if}
</button>
