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
    <div class="bg-ink px-4 py-10">
        <form onsubmit={submit} class="mx-auto max-w-sm rounded-xl bg-cream p-6">
            <h1 class="text-3xl font-bold">Masuk tanpa kata sandi</h1>
            <p class="my-3">Kami kirim tautan masuk ke email Anda.</p>
            <label for="email">Email</label>
            <input id="email" type="email" required autocomplete="email" class="field" bind:value={form.email}
                aria-describedby="email-error" />
            <p id="email-error" aria-live="polite" class="text-sm text-[#a5120c]">{form.errors.email}</p>
            <button class="btn mt-3 w-full" disabled={form.processing}>Kirim tautan masuk</button>
        </form>
    </div>
</Site>
