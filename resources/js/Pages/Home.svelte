<script>
    import { Link } from '@inertiajs/svelte';
    import ReogFan from '../Components/ReogFan.svelte';
    import TimelineEntry from '../Components/TimelineEntry.svelte';
    import Site from '../Layouts/Site.svelte';

    let { intro, open, closesAt, packages, items } = $props();
</script>

<Site title="Beranda">
    <section class="relative overflow-hidden bg-ink text-cream">
        <ReogFan />
        <div class="relative mx-auto max-w-5xl px-4 py-12 sm:py-20">
            <h1 class="max-w-xl text-4xl leading-none font-bold sm:text-6xl">Internet Ponorogo, dibuka untuk semua</h1>
            <p class="mt-4 max-w-md whitespace-pre-line">{intro || 'Paket, lokasi, dan dokumen pengadaan dalam satu tempat.'}</p>
        </div>
    </section>

    <div class="grid sm:grid-cols-2">
        {#each packages as paket, i (paket.id)}
            <Link href="/paket/{paket.slug}" class="p-6 {i === 0 ? 'bg-reog-red text-white' : 'bg-gold text-ink'}">
                <span class="block text-2xl font-bold">{paket.name}</span>
                <span class="block">{paket.offices_count} lokasi</span>
            </Link>
        {/each}
    </div>

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-6">
        <p class="border-l-4 border-reog-red bg-white px-4 py-3">
            Proses resmi tetap melalui
            <a href="https://inaproc.id" target="_blank" rel="noopener" class="font-bold underline">Inaproc</a>.
        </p>
        {#if closesAt}
            <p class="font-bold">{open ? `Market sounding ditutup pada ${closesAt}.` : 'Market sounding sudah ditutup.'}</p>
        {/if}
        {#if items.length}
            <section class="space-y-2">
                <h2 class="text-2xl font-bold">Jadwal terdekat</h2>
                {#each items as item (item.id)}<TimelineEntry {item} />{/each}
                <Link href="/jadwal" class="inline-block underline">Lihat semua jadwal</Link>
            </section>
        {/if}
    </div>
</Site>
