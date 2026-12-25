<script lang="ts">
import { Navigation } from '@skeletonlabs/skeleton-svelte';
import { fade } from 'svelte/transition';

let { children } = $props();
</script>

<div in:fade class="page-navigation">
    <Navigation class="no-scrollbar border-surface-200-800 [&_select]:border [&_select]:border-surface-200-800 bg-surface-50-950 [&_select]:rounded [&_select]:p-2">
        <Navigation.Menu class="overflow-x-auto">
            {@render children()}
        </Navigation.Menu>
    </Navigation>
</div>

<style>
:global(.page-navigation) {
    view-transition-name: page-navigation;
}
</style>