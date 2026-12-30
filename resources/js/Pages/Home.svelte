<script>
    import Site from '../Layouts/Site.svelte';
    import ReogFan from '../Components/ReogFan.svelte';
</script>

<Site title="Beranda">
    <section class="relative overflow-hidden bg-ink text-cream">
        <ReogFan />
        <div class="relative mx-auto max-w-5xl px-4 py-12 sm:py-20">
            <h1 class="max-w-xl text-4xl leading-none font-bold sm:text-6xl">Internet Ponorogo, dibuka untuk semua</h1>
            <p class="mt-4 max-w-md">Paket, lokasi, dan dokumen pengadaan dalam satu tempat.</p>
        </div>
    </section>
    <p class="bg-gold px-4 py-3 text-center">
        Proses resmi tetap melalui
        <a href="https://inaproc.id" target="_blank" rel="noopener" class="font-bold underline">Inaproc</a>.
    </p>
</Site>
