<script>
    import { Link } from '@inertiajs/svelte';
    import OfficeMap from '../Components/OfficeMap.svelte';
    import { date, size } from '../format';
    import Site from '../Layouts/Site.svelte';

    let { tabs, package: paket } = $props();

    const perPage = 10;
    // Goes back to the first page when another package is opened.
    let current = $derived((paket.slug, 1));
    let pages = $derived(Math.max(1, Math.ceil(paket.offices.length / perPage)));
    let rows = $derived(paket.offices.slice((current - 1) * perPage, current * perPage));
</script>

<Site title={paket.name}>
    <div class="border-b-6 border-reog-red bg-ink text-cream">
        <div class="mx-auto max-w-5xl px-4 pt-8">
            <h1 class="mb-4 text-4xl font-bold">Paket pengadaan</h1>
            <nav aria-label="Pilih paket" class="flex flex-wrap">
                {#each tabs as tab}
                    <Link href="/paket/{tab.slug}" aria-current={tab.slug === paket.slug ? 'page' : undefined}
                        class="rounded-t-xl px-6 py-3 {tab.slug === paket.slug ? 'bg-reog-red font-bold text-white' : 'text-gold'}">{tab.name}</Link>
                {/each}
            </nav>
        </div>
    </div>

    <div class="mx-auto max-w-5xl space-y-8 px-4 py-6">
        {#if paket.description}<p class="whitespace-pre-line">{paket.description}</p>{/if}

        {#if paket.specs.length}
            <section>
                <h2 class="mb-3 text-2xl font-bold">Spesifikasi teknis</h2>
                <dl class="card grid gap-4 sm:grid-cols-3">
                    {#each paket.specs as spec}
                        <div>
                            <dt class="text-sm">{spec.label}</dt>
                            <dd class="text-lg font-bold">{spec.value}</dd>
                        </div>
                    {/each}
                    <div>
                        <dt class="text-sm">Jumlah titik lokasi</dt>
                        <dd class="text-lg font-bold">{paket.offices.length}</dd>
                    </div>
                </dl>
            </section>
        {/if}

        <section>
            <h2 class="mb-3 text-2xl font-bold">Titik Lokasi</h2>
            {#if paket.offices.length}
                <div class="grid gap-4 md:grid-cols-2">
                    {#key paket.slug}<OfficeMap offices={paket.offices} />{/key}
                    <div class="card overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead><tr class="border-b border-[#e3cfae]"><th class="py-2">Lokasi</th><th class="py-2">Koordinat</th></tr></thead>
                            <tbody>
                                {#each rows as office}
                                    <tr class="border-b border-[#e3cfae] align-middle sm:align-top">
                                        <td class="py-2 pr-3">{office.name}{#if office.address}<span class="block text-xs">{office.address}</span>{/if}</td>
                                        <td class="py-2">
                                            <a class="inline-flex min-h-11 min-w-11 items-center justify-center underline sm:min-h-0 sm:min-w-0 sm:py-1" target="_blank" rel="noopener"
                                                href="https://www.openstreetmap.org/?mlat={office.latitude}&mlon={office.longitude}#map=17/{office.latitude}/{office.longitude}">
                                                <!-- Phones: a pin; the numbers stay readable to screen readers. -->
                                                <svg aria-hidden="true" viewBox="0 0 24 24" class="size-6 text-reog-red sm:hidden" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                                    <circle cx="12" cy="10" r="3" />
                                                </svg>
                                                <span class="sr-only sm:not-sr-only">{office.latitude}, {office.longitude}</span>
                                            </a>
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                        {#if pages > 1}
                            <nav aria-label="Halaman tabel lokasi" class="mt-3 flex items-center justify-between gap-3 text-sm">
                                <button type="button" class="cursor-pointer rounded-full bg-ink px-4 py-2 text-white disabled:cursor-default disabled:opacity-40"
                                    disabled={current === 1} onclick={() => current--}>Sebelumnya</button>
                                <span aria-live="polite">Titik {(current - 1) * perPage + 1}-{Math.min(current * perPage, paket.offices.length)}</span>
                                <button type="button" class="cursor-pointer rounded-full bg-ink px-4 py-2 text-white disabled:cursor-default disabled:opacity-40"
                                    disabled={current === pages} onclick={() => current++}>Berikutnya</button>
                            </nav>
                        {/if}
                    </div>
                </div>
            {:else}
                <p>Belum ada data.</p>
            {/if}
        </section>

        <section>
            <h2 class="mb-3 text-2xl font-bold">Dokumen resmi</h2>
            {#each paket.documents as doc}
                <div class="card mb-2 flex flex-wrap items-center gap-3">
                    <span class="grow">{doc.title}<span class="block text-sm">PDF, {size(doc.size)}, {date(doc.published_at)}</span></span>
                    <a href={doc.url} download="{doc.title}.pdf" class="rounded-full bg-ink px-4 py-2 text-white">Unduh<span class="sr-only"> {doc.title}</span></a>
                </div>
            {:else}
                <p>Belum ada data.</p>
            {/each}
        </section>
    </div>
</Site>
