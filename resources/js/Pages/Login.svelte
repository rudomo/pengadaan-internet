<script>
    import { useForm } from '@inertiajs/svelte';
    import Site from '../Layouts/Site.svelte';

    const form = useForm({ email: '' });
    const submit = (e) => {
        e.preventDefault();
        form.post('/masuk', { onSuccess: () => form.reset() });
    };
</script>

<Site title="Masuk peserta">
    <div class="border-b-6 border-reog-red bg-ink text-cream">
        <h1 class="mx-auto max-w-5xl px-4 py-8 text-4xl font-bold">Masuk ke Aplikasi</h1>
    </div>
    <div class="px-4 py-10">
        <form onsubmit={submit} class="mx-auto max-w-sm rounded-xl bg-white p-6">
            <h2 class="text-2xl font-bold">Masuk dengan email</h2>
            <p class="my-3">Kami kirim tautan masuk ke email Anda.</p>
            <label for="email">Email</label>
            <input id="email" type="email" required autocomplete="email" class="field" bind:value={form.email}
                aria-describedby="email-error" />
            <p id="email-error" aria-live="polite" class="text-sm text-[#a5120c]">{form.errors.email}</p>
            <button class="btn mt-3 w-full" disabled={form.processing}>Kirim tautan masuk</button>
        </form>
    </div>
</Site>
