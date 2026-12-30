<script lang="ts">
import Main from "$lib/components/layout/Main.svelte";
</script>

<Main class="flex flex-col gap-4">
    <a class="block p-2 border-b border-b-gray-400" href="/delivery-note/list/1">
        <div class="font-bold text-xl">Lieferscheine</div>
        <p>
            Verwalten von Lieferscheinen, Erstellen neuer Lieferscheine, Bearbeiten bestehender Lieferscheine, Erstellen von Rückschriften und Drucken von Lieferscheinen und Rückschriften.
        </p>
    </a>
    <a class="block p-2 border-b border-b-gray-400" href="/time-tracking">
        <div class="font-bold text-xl">Zeiterfassung</div>
        <p>
            Verwalten von Zeiterfassungen, Erstellen neuer Zeiterfassungen, Bearbeiten bestehender Zeiterfassungen.
        </p>
    </a>
</Main>