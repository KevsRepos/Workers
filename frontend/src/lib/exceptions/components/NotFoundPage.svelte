<script lang="ts">
let { errorMessage = "Diese Seite wurde nicht gefunden" } = $props();
</script>

<div class="flex min-h-[calc(100dvh-5.5rem)] flex-col items-center">
    <!-- Spacers in a 1:2 ratio put the content at the upper third -->
    <div class="flex-1"></div>

    <div class="text-center">
        <h1 class="text-9xl">404</h1>

        <p class="text-2xl">{errorMessage}</p>
    </div>

    <div class="flex-2"></div>
</div>