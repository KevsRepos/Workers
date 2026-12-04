<script lang="ts">
const trailers =  ["Kühlwagen", "Kühlkombi", "Bierwagen", "Riomobil", "Toilettenwagen"];

const beerBrands = ["Krombacher", "Bitburger", "Bayreuther", "KöPi", "Königshofer",  "Heineken", "Veltins", "Rolinck",  "Grolsch"];

const colaBottleStyles = ["1l", "0,33l", "0,5l PET"];

const standardLiquors = ["Korn 1l", "Korn 0,7l", "Kräuterwacholder  1l", "Roten", "Aperol", "Lillet",  "Sekt", "Hubertus Sortiment"];

const rentalItems = ["Gläser", "Korngläser", "Weingläser", "Sektgläser", "Bretter", "Tabletts", "Tische", "Bänke", "Stühle", "Stehtische", "Theke", "Zapfanlage"];
</script>

{#snippet checkbox(label: string)}
    <label class="flex items-center gap-2">
        <input type="checkbox"/>
        <span>{label}</span>
    </label>
{/snippet}

{#snippet checkboxAndInput(label: string)}
    <div class="flex">{@render checkbox(label)}<input class="w-[3ch] min-w-0 flex-1"/></div>
{/snippet}

<order-form class="flex flex-col gap-3 text-[16pt]!">
    <textarea rows="6" class="lined"></textarea>

    <general-info class="boxed w-fit inline-divided">
        <label>
            <span>Gäste:</span>
            <input class="w-[3ch]"/>
        </label>
        <label>
            <span>Kinder:</span>
            <input class="w-[3ch]"/>
        </label>
        {@render checkbox("vorher anrufen")}
        {@render checkbox("vorkühlen")}
    </general-info>

    <trailer-selection class="boxed inline-divided">
        {#each trailers as trailer}
            {@render checkbox(trailer)}
        {/each}
    </trailer-selection>

    <beer-brand-selection class="boxed inline-divided w-fit">
        {#each beerBrands as brand}
            {@render checkbox(brand)}
        {/each}
        <input class="flex-1 bg-gray-100"/>
    </beer-brand-selection>

    <beer-type class="boxed inline-divided  w-fit">
        <!-- <type-selection class="inline-divided"> -->
            {@render checkbox("Flaschenbiersortiment")}
            {@render checkbox("Fassbier")}
            {@render checkbox("5l Fässchen")}
            {@render checkbox("alkfr 0,0%")}
            {@render checkbox("Tango")}
            {@render checkbox("Naturradler")}
        <!-- </type-selection> -->
        <input class="flex-1 bg-gray-100"/>
    </beer-type>


    <soft-drink-selection class="flex flex-col gap-1 w-fit">
        <size-selection class="boxed inline-divided *:first:border-none">
            <div>
                Cola<input class="w-[3ch]"/>
                Fanta<input class="w-[3ch]"/>
                Sprite<input class="w-[3ch]"/>
                Wasser<input class="w-[3ch]"/>:
            </div>

            {#each colaBottleStyles as colaBottleStyle}
                {@render checkbox(colaBottleStyle)}
            {/each}

            <!-- <div><input class="w-[6ch]"/></div> -->
        </size-selection>
        
        <other-flavors class="boxed flex inline-divided">
            {@render checkboxAndInput("Regina")}
            {@render checkboxAndInput("Cola Zero")}
            {@render checkboxAndInput("Naturell")}
            {@render checkboxAndInput("Medium")}            
        </other-flavors>
    </soft-drink-selection>

    <lower-container class="grid grid-cols-2 gap-2 w-full">
        <liquor-selection class="boxed flex flex-col gap-2 w-full min-w-0 overflow-hidden">
            {#each standardLiquors as standardLiquor}
                    {@render checkboxAndInput(standardLiquor)}
            {/each}
            <textarea rows="11" class="lined w-full! min-w-0"></textarea>
        </liquor-selection>

        <other-items class="boxed flex flex-col gap-2 w-full! min-w-0 overflow-hidden">
            {#each rentalItems as rentalItem}
                {@render checkboxAndInput(rentalItem)}
            {/each}
            <textarea rows="5" class="lined w-full! min-w-0"></textarea>
        </other-items>
    </lower-container>
</order-form>

<style>
@reference "tailwindcss";

@layer components {
    .boxed {
        @apply border-[1pt]! border-gray-400! p-1!;
    }

    .inline-divided {
        @apply flex! wrap-break-word max-w-full! gap-2 flex-wrap;
    }
    .inline-divided > :global(*) {
        @apply shrink-0 flex! items-center! gap-2! border-e-2! px-2!;
    }

    .inline-divided > :global(*:last-child) {
        @apply border-none!;
    }
}

input {
    border-bottom: 1pt #999 solid;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}
input[type="checkbox"] {
    width: 16pt;
    height: 16pt;
}
textarea.lined {
    width: 100%;
    padding: 0 8px;

    /* 1. Define a consistent line-height and font-size */
    font-size: 16px;
    line-height: 28px; 

    /* 2. Create a 1px bottom line repeating every 28px (matching line-height) */
    background-image: linear-gradient(to bottom, transparent 26px, #999 26px);
    background-size: 100% 28px;

    /* 3. Ensure lines scroll together with the text */
    background-attachment: local;

    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

@media print {
    @page :first {
        size: A4;
        margin: 2mm;
    }
    .page {
        min-height: 100vh;
        break-after: page;
    }
    :global(header) {
        display: none;
    }
    :global([data-scope="navigation"]) {
        display: none;
    }
    tr {
        border-bottom: 0.06cm rgb(48, 48, 48) solid;
    }
    tbody td {
        padding-block: 0.1cm;
    }
    .logo {
        width: 5.5cm;
        height: auto;
        margin-bottom: .8cm;
    }
    .left-side {
        width: 10.5cm;
    }
    .right-side {
        width: 5.5cm;
    }
    tbody {
        font-size: 0.8em;
    }
    :global(nav) {
        display: none;
    }
}
</style>