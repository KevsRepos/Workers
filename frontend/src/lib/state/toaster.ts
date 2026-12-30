import { createToaster } from '@skeletonlabs/skeleton-svelte';

/**
 * The one toaster of the app for general feedback (errors, success messages ...), rendered by the root layout.
 * Import it anywhere and call `toaster.error({ title, description })` etc., no component context needed.
 */
export const toaster = createToaster({ placement: 'top-end', duration: 12_000 });
