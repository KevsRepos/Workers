// See https://svelte.dev/docs/kit/types#app.d.ts
// for information about these interfaces
declare global {
	namespace App {
		// interface Error {}
		interface Locals {
			loggedIn: boolean;
			token: string | null;
		}
		// interface PageData {}
		interface PageState {
			// Current step of the delivery note form, kept in history so the native back button steps backwards
			step?: number;
		}
		// interface Platform {}
	}
}

export {};
