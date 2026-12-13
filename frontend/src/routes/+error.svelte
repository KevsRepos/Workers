<script lang="ts">
import { page } from '$app/state';
import NotFoundPage from '$lib/exceptions/components/NotFoundPage.svelte';
</script>

{#if page.status === 404}
    <NotFoundPage errorMessage={page.error?.message} />
{/if}