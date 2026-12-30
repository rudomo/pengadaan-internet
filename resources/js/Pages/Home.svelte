<script>
    import { Link } from "@inertiajs/svelte";
    import ReogFan from "../Components/ReogFan.svelte";
    import TimelineEntry from "../Components/TimelineEntry.svelte";
    import Site from "../Layouts/Site.svelte";

    let { heroTitle, intro, overview, notice, scope, open, closesAt, packages, items } =
        $props();
</script>

<Site title="Beranda">
    <section class="relative overflow-hidden border-b-6 border-reog-red bg-ink text-cream">
        <ReogFan />
        <div class="relative mx-auto max-w-5xl px-4 pt-6 pb-12 sm:py-20">
            <h1 class="max-w-3xl text-3xl leading-tight font-bold sm:text-5xl">
                {heroTitle || "Informasi Kegiatan Pengadaan Layanan Internet"}
            </h1>
            <p class="mt-3 max-w-md whitespace-pre-line sm:mt-4">
                {intro || "Dinas Komunikasi Informatika dan Statistik Ponorogo"}
            </p>
        </div>
    </section>

    {#if overview || scope.length}
        <div class="mx-auto max-w-5xl space-y-4 px-4 pt-6">
            {#if overview}
                <section>
                    <h2 class="mb-3 text-2xl font-bold">Gambaran umum</h2>
                    <p
                        class="whitespace-pre-line rounded-xl bg-[#0b7a5d] p-5 text-cream"
                    >
                        {overview}
                    </p>
                </section>
            {/if}
            {#if scope.length}
                <section>
                    <h2 class="mb-3 text-2xl font-bold">
                        Ruang lingkup kegiatan
                    </h2>
                    <ul
                        class="list-disc space-y-2 rounded-xl bg-[#0b7a5d] p-5 text-cream pl-9 marker:text-gold"
                    >
                        {#each scope as item}<li>{item}</li>{/each}
                    </ul>
                </section>
            {/if}
        </div>
    {/if}

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-6">
        {#if packages.length}
            <div class="grid overflow-hidden rounded-xl sm:grid-cols-2">
                {#each packages as paket, i (paket.id)}
                    <Link
                        href="/paket/{paket.slug}"
                        class="p-6 {i === 0
                            ? 'bg-reog-red text-white'
                            : 'bg-gold text-ink'}"
                    >
                        <span class="block text-2xl font-bold">
                            {paket.name}
                        </span>
                        <span class="block">{paket.offices_count} lokasi</span>
                    </Link>
                {/each}
            </div>
        {/if}
        {#if closesAt}
            <p class="font-bold">
                {open
                    ? `Market sounding ditutup pada ${closesAt}.`
                    : "Market sounding sudah ditutup."}
            </p>
        {/if}
        {#if items.length}
            <section class="space-y-2">
                <h2 class="text-2xl font-bold">Jadwal terdekat</h2>
                {#each items as item (item.id)}<TimelineEntry {item} />{/each}
                <Link href="/jadwal" class="inline-block underline">
                    Lihat semua jadwal
                </Link>
            </section>
        {/if}
        <p class="whitespace-pre-line border-l-4 border-reog-red bg-white px-4 py-3">
            {#each notice.split(/(Inaproc)/) as part}{#if part === 'Inaproc'}<a href="https://inaproc.id" target="_blank" rel="noopener" class="font-bold underline">Inaproc</a>{:else}{part}{/if}{/each}
        </p>
    </div>
</Site>
