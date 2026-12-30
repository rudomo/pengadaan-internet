<script>
    import { Link, page } from '@inertiajs/svelte';

    let { title, children } = $props();

    const nav = [
        ['/', 'Beranda'],
        ['/paket', 'Paket pengadaan'],
        ['/jadwal', 'Jadwal kegiatan'],
        ['/market-sounding', 'Market sounding'],
    ];
    const active = (href) => (href === '/' ? page.url === '/' : page.url.startsWith(href));
</script>

<svelte:head><title>{title} | Kominfo Ponorogo</title></svelte:head>

<a href="#isi" class="sr-only focus:not-sr-only focus:block focus:bg-gold focus:p-2">Lompat ke isi</a>
<div class="flex min-h-screen flex-col">
    <header class="bg-ink text-cream">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
            <Link href="/" class="mr-auto leading-tight">
                <span class="block font-bold">Dinas Kominfo</span>
                <span class="block text-sm">Kabupaten Ponorogo</span>
            </Link>
            <nav aria-label="Utama" class="order-last flex w-full flex-wrap gap-x-5 gap-y-1 sm:order-none sm:w-auto">
                {#each nav as [href, label]}
                    <Link {href} aria-current={active(href) ? 'page' : undefined}
                        class="border-b-4 py-1 {active(href) ? 'border-reog-red font-bold' : 'border-transparent'}">{label}</Link>
                {/each}
            </nav>
            {#if page.props.participant}
                <Link href="/keluar" method="post" as="button" class="cursor-pointer rounded-full border border-cream px-4 py-1.5">Keluar</Link>
            {:else}
                <Link href="/masuk" class="rounded-full bg-reog-red px-4 py-1.5 text-white">Masuk peserta</Link>
            {/if}
        </div>
    </header>

    <main id="isi" class="grow">
        {#if page.props.status}
            <p role="status" class="bg-gold px-4 py-2 text-center">{page.props.status}</p>
        {/if}
        {@render children()}
    </main>

    <footer class="bg-ink px-4 py-4 text-center text-sm text-cream">
        Situs informasi ini tidak menggantikan proses resmi di
        <a href="https://inaproc.id" target="_blank" rel="noopener" class="underline">Inaproc</a>.
    </footer>
</div>
