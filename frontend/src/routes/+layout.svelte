<script lang="ts">
import './layout.css';
import favicon from '$lib/assets/favicon.svg';
import { ArrowLeft, Menu } from '@lucide/svelte';
import { AppBar, Toast } from '@skeletonlabs/skeleton-svelte';
import { invalidateAll, onNavigate } from '$app/navigation';
import { auth } from '$lib/state/auth.svelte';
import { toaster } from '$lib/state/toaster';
import PageHeadline from '$lib/components/layout/PageHeadline.svelte';
import HamburgerMenu from '$lib/components/navigation/HamburgerMenu.svelte';
import { page } from '$app/state';

let { data, children } = $props();

onNavigate((navigation) => {
	if (!document.startViewTransition) return;

	return new Promise<void>((resolve) => {
		const transition = document.startViewTransition(async () => {
			resolve();
			await navigation.complete;
		});

		const cleanup = () => {
			document.documentElement.removeAttribute('data-transition');
		};

		transition.finished.then(cleanup, cleanup);
	});
});

$effect(() => {
	auth.hydrate(data.loggedIn);
});

let username = $state('');
let password = $state('');
let error = $state('');

let menuOpen = $state(false);

let menuBtn = $state<HTMLButtonElement>();
let previousScrollY = 0;

async function handleLogin(e: Event) {
    e.preventDefault();
    error = '';
    
    const result = await auth.login(username, password);
    
    if (!result.success) {
        error = result.error || 'Login fehlgeschlagen';
        return;
    }

    await invalidateAll();
}

const slideHeaderIntoView = () => {
	const currentScrollY = window.scrollY;
	const header = document.querySelector('.app-header') as HTMLElement;
	if (!header) return;

	if (currentScrollY <= 0) {
		header.style.transform = 'translateY(0)';
		previousScrollY = currentScrollY;
		return;
	}

	const scrollDelta = currentScrollY - previousScrollY;
	if (Math.abs(scrollDelta) >= 4) {
		header.style.transform = scrollDelta > 0 ? 'translateY(-100%)' : 'translateY(0)';
		previousScrollY = currentScrollY;
	}
};

const goBack = () => {
	document.documentElement.dataset.transition = 'back';
	window.history.back();
}
</script>

<svelte:head><link rel="icon" href={favicon} /></svelte:head>

<svelte:document onscroll={slideHeaderIntoView} />

{#if page.url.pathname === '/'}
	<HamburgerMenu bind:open={menuOpen} {menuBtn} />
{/if}

<AppBar class="app-header bg-white py-0 ps-0 sticky top-0 z-40">
	<AppBar.Toolbar class="flex gap-0 w-fit">
		{#if data.loggedIn}
			{#if page.url.pathname === '/'}
				<button class="header-padding-giver py-6 px-4" bind:this={menuBtn} onclick={() => menuOpen = true}><Menu /></button>
			{:else}
				<button class="header-padding-giver py-6 px-4" onclick={goBack}>
					<ArrowLeft />
				</button>
			{/if}
		{/if}
		
		<a href="/"><AppBar.Headline class="falcon-poster-bold text-3xl text-[#003E18]">Workers</AppBar.Headline></a>
	</AppBar.Toolbar>
</AppBar>

{#if !data.loggedIn}
	<PageHeadline>Login</PageHeadline>

	<form class="flex flex-col gap-2 p-4 md:max-w-200 mx-auto" onsubmit={handleLogin}>
		<input class="input bg-surface-200-800" placeholder="E-Mail" bind:value={username} />
		<input class="input bg-surface-200-800" placeholder="Passwort" type="password" bind:value={password} />
		{#if error}<p class="text-red-500">{error}</p>{/if}
		<button class="btn preset-filled">Login</button>
	</form>
{:else}
    {@render children()}
{/if}

<footer class="bottom-0 w-full bg-gray-200 text-center p-2"></footer>

<!-- The app-wide toaster (`$lib/state/toaster`), styled by Skeleton via the toast type -->
<Toast.Group {toaster}>
	{#snippet children(toast)}
		<Toast {toast}>
			<Toast.Message>
				<Toast.Title>{toast.title}</Toast.Title>
				<Toast.Description>{toast.description}</Toast.Description>
			</Toast.Message>
			<Toast.CloseTrigger />
		</Toast>
	{/snippet}
</Toast.Group>

<style>
@keyframes fade-in {
	from {
		opacity: 0;
	}
}

@keyframes fade-out {
	to {
		opacity: 0;
	}
}

@keyframes slide-from-right {
	from {
		transform: translateX(30px);
	}
}

@keyframes slide-to-left {
	to {
		transform: translateX(-30px);
	}
}

:root::view-transition-old(root) {
	animation:
		90ms cubic-bezier(0.4, 0, 1, 1) both fade-out,
		300ms cubic-bezier(0.4, 0, 0.2, 1) both slide-to-left;
}

:root::view-transition-new(root) {
	animation:
		210ms cubic-bezier(0, 0, 0.2, 1) 90ms both fade-in,
		300ms cubic-bezier(0.4, 0, 0.2, 1) both slide-from-right;
}




@keyframes slide-to-right {
    to {
        transform: translateX(30px);
    }
}

@keyframes slide-from-left {
    from {
        transform: translateX(-30px);
    }
}

:root[data-transition="back"]::view-transition-old(root) {
    animation:
        90ms cubic-bezier(0.4, 0, 1, 1) both fade-out,
        300ms cubic-bezier(0.4, 0, 0.2, 1) both slide-to-right;
}

:root[data-transition="back"]::view-transition-new(root) {
    animation:
        210ms cubic-bezier(0, 0, 0.2, 1) 90ms both fade-in,
        300ms cubic-bezier(0.4, 0, 0.2, 1) both slide-from-left;
}


:global(.app-header) {
	view-transition-name: header;
}
</style>