<script>
    import { Link, page } from '@inertiajs/svelte';

    let { title, children } = $props();

    // The third value is the admin switch that hides the link; the page itself stays reachable.
    const nav = $derived(
        [
            ['/', 'Beranda'],
            ['/paket', 'Paket pengadaan', 'packages'],
            ['/jadwal', 'Jadwal kegiatan', 'timeline'],
            ['/market-sounding', 'Market sounding', 'market_sounding'],
        ].filter(([, , key]) => !key || page.props.menu[key]),
    );
    // Phones only: from the sm breakpoint the links are always visible.
    let menuOpen = $state(false);
    const active = (href) => (href === '/' ? page.url === '/' : page.url.startsWith(href));
</script>

<svelte:window onkeydown={(e) => e.key === 'Escape' && (menuOpen = false)} />
<svelte:head><title>{title} | Kominfo Ponorogo</title></svelte:head>

<a href="#isi" class="sr-only focus:not-sr-only focus:block focus:bg-gold focus:p-2">Lompat ke isi</a>
<div class="flex min-h-screen flex-col">
    <header class="bg-ink text-cream">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
            <Link href="/" class="mr-auto leading-tight">
                <span class="block font-bold">Dinas Kominfo</span>
                <span class="block text-sm">Kabupaten Ponorogo</span>
            </Link>
            <nav id="menu-utama" aria-label="Utama"
                class="order-last w-full flex-col gap-y-1 sm:order-none sm:flex sm:w-auto sm:flex-row sm:flex-wrap sm:gap-x-5 {menuOpen ? 'flex' : 'hidden'}">
                {#each nav as [href, label]}
                    <Link {href} aria-current={active(href) ? 'page' : undefined} onclick={() => (menuOpen = false)}
                        class="self-start border-b-4 py-2 sm:py-1 {active(href) ? 'border-reog-red font-bold' : 'border-transparent'}">{label}</Link>
                {/each}
                {#if page.props.participant}
                    <Link href="/keluar" method="post" as="button" onclick={() => (menuOpen = false)}
                        class="my-1 cursor-pointer self-start rounded-full border border-cream px-4 py-1.5 sm:my-0 sm:self-center">Keluar</Link>
                {:else if page.props.menu.login}
                    <Link href="/masuk" onclick={() => (menuOpen = false)}
                        class="my-1 self-start rounded-full bg-reog-red px-4 py-1.5 text-white sm:my-0 sm:self-center">Masuk peserta</Link>
                {/if}
            </nav>
            <button type="button" class="-mx-2 flex size-11 cursor-pointer items-center justify-center text-2xl sm:hidden"
                aria-label="Menu" aria-controls="menu-utama" aria-expanded={menuOpen} onclick={() => (menuOpen = !menuOpen)}>
                <span aria-hidden="true">{menuOpen ? '✕' : '☰'}</span>
            </button>
        </div>
    </header>

    <main id="isi" class="grow">
        {#if page.props.status}
            <p role="status" class="bg-gold px-4 py-2 text-center">{page.props.status}</p>
        {/if}
        {@render children()}
    </main>

    <footer class="bg-ink px-4 py-6 text-center text-sm text-cream">
        <p class="font-bold">Dinas Komunikasi Informatika dan Statistik Kabupaten Ponorogo</p>
        {#if page.props.contact.address}<p>{page.props.contact.address}</p>{/if}
        {#if page.props.contact.phone}
            <p>Telepon: <a href="tel:{page.props.contact.phone.replace(/[^+\d]/g, '')}" class="inline-block py-1 underline">{page.props.contact.phone}</a></p>
        {/if}
        {#if page.props.contact.email}
            <p>Email: <a href="mailto:{page.props.contact.email}" class="inline-block py-1 underline">{page.props.contact.email}</a></p>
        {/if}
        {#if page.props.contact.website}
            <p>Situs web: <a href={page.props.contact.website} target="_blank" rel="noopener" class="inline-block py-1 underline">{page.props.contact.website}</a></p>
        {/if}
    </footer>
</div>
