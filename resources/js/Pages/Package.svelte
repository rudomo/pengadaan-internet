<script>
    import { Link } from '@inertiajs/svelte';
    import OfficeMap from '../Components/OfficeMap.svelte';
    import { date, size } from '../format';
    import Site from '../Layouts/Site.svelte';

    let { tabs, package: paket } = $props();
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
        {#if paket.description}<p class="max-w-2xl whitespace-pre-line">{paket.description}</p>{/if}

        <section>
            <h2 class="mb-3 text-2xl font-bold">Lokasi kantor</h2>
            {#if paket.offices.length}
                <div class="grid gap-4 md:grid-cols-2">
                    {#key paket.slug}<OfficeMap offices={paket.offices} />{/key}
                    <div class="card overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead><tr class="border-b border-[#e3cfae]"><th class="py-2">Kantor</th><th class="py-2">Koordinat</th></tr></thead>
                            <tbody>
                                {#each paket.offices as office, i}
                                    <tr class="border-b border-[#e3cfae] align-top">
                                        <td class="py-2 pr-3">{i + 1}. {office.name}{#if office.address}<span class="block text-xs">{office.address}</span>{/if}</td>
                                        <td class="py-2">
                                            <a class="underline" target="_blank" rel="noopener"
                                                href="https://www.openstreetmap.org/?mlat={office.latitude}&mlon={office.longitude}#map=17/{office.latitude}/{office.longitude}">{office.latitude}, {office.longitude}</a>
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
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
