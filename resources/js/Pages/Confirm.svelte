<script>
    import { Link, useForm } from '@inertiajs/svelte';
    import Site from '../Layouts/Site.svelte';

    let { token, valid } = $props();
    const form = useForm({});
    const submit = (e) => {
        e.preventDefault();
        form.post(`/masuk/${token}`);
    };
</script>

<Site title="Konfirmasi masuk">
    <div class="mx-auto max-w-sm px-4 py-12 text-center">
        {#if valid}
            <h1 class="mb-4 text-3xl font-bold">Lanjutkan masuk</h1>
            <form onsubmit={submit}><button class="btn" disabled={form.processing}>Masuk sekarang</button></form>
        {:else}
            <h1 class="mb-4 text-3xl font-bold">Tautan sudah tidak berlaku</h1>
            <Link href="/masuk" class="btn">Minta tautan baru</Link>
        {/if}
    </div>
</Site>
