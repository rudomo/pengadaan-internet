<script>
    import Site from '../Layouts/Site.svelte';

    let { open, closesAt, packages, mine } = $props();
</script>

<Site title="Market sounding">
    <div class="border-b-6 border-reog-red bg-ink text-cream">
        <h1 class="mx-auto max-w-2xl px-4 py-6 text-3xl font-bold">Market sounding</h1>
    </div>
    <div class="mx-auto max-w-2xl space-y-6 px-4 py-6">
        {#if !open}
            <p class="border-l-4 border-reog-red bg-white px-4 py-3 font-bold">Pendaftaran ditutup.</p>
        {:else if closesAt}
            <p class="font-bold">Ditutup pada {closesAt}.</p>
        {/if}

        {#if mine.length}
            <section>
                <h2 class="mb-2 text-2xl font-bold">Dokumen terkirim</h2>
                {#each mine as item (item.id)}
                    <div class="card mb-2 flex flex-wrap items-center gap-3">
                        <span class="grow">{item.file_name}<span class="block text-sm">{item.package}, {item.sent_at}</span></span>
                        <a class="underline" href="/market-sounding/{item.id}/file">Unduh<span class="sr-only"> {item.file_name}</span></a>
                    </div>
                {/each}
            </section>
        {/if}
    </div>
</Site>
