<script>
    import { router, useForm } from '@inertiajs/svelte';
    import { size } from '../format';
    import Site from '../Layouts/Site.svelte';

    let { open, closesAt, packages, mine } = $props();

    const steps = ['Data perusahaan', 'Dokumen', 'Tinjau dan kirim'];
    const fields = [['company_name', 'Nama perusahaan', 'organization'], ['contact_name', 'Nama penanggung jawab', 'name'], ['phone', 'Nomor telepon', 'tel']];
    const form = useForm({ company_name: '', contact_name: '', phone: '', package_id: '', file: null, declaration: false });
    let step = $state(0);
    let fileError = $state('');
    let sendError = $state('');
    const paket = $derived(packages.find((p) => p.id === form.package_id));

    const next = (e) => {
        e.preventDefault();
        if (step === 1) {
            if (!form.file) return (fileError = 'Pilih berkas PDF.');
            if (form.file.size > 10 * 1024 * 1024) return (fileError = 'Berkas terlalu besar (maksimal 10 MB).');
        }
        step += 1;
    };
    const pick = (file) => {
        form.file = file ?? null;
        fileError = '';
        form.clearErrors('file');
    };
    const send = (e) => {
        e.preventDefault();
        sendError = '';
        form.post('/market-sounding', {
            // Without this Inertia shows the server's error page in a dialog over the form.
            onHttpException: ({ status }) => {
                sendError = {
                    403: 'Market sounding sudah ditutup. Dokumen tidak terkirim.',
                    413: 'Berkas terlalu besar (maksimal 10 MB).',
                    429: 'Terlalu banyak percobaan. Coba lagi nanti.',
                }[status] ?? 'Dokumen belum terkirim. Coba lagi, atau hubungi Dinas Kominfo.';
                if (status === 403) router.reload();
                return false;
            },
            onSuccess: () => { form.reset(); step = 0; },
            onError: (errors) => {
                if (fields.some(([name]) => errors[name])) step = 0;
                else if (errors.file || errors.package_id) step = 1;
            },
        });
    };
</script>

<Site title="Market sounding">
    <div class="border-b-6 border-reog-red bg-ink text-cream">
        <h1 class="mx-auto max-w-2xl px-4 py-6 text-3xl font-bold">Market sounding</h1>
    </div>
    <div class="mx-auto max-w-2xl space-y-6 px-4 py-6">
        {#if !open}
            <p class="border-l-4 border-reog-red bg-white px-4 py-3 font-bold">Pendaftaran ditutup.</p>
        {:else if closesAt}
            <p class="font-bold">Ditutup pada {closesAt}.</p>
        {/if}

        {#if open}
            <section>
                <ol class="mb-4 flex flex-wrap gap-2">
                    {#each steps as label, i}
                        <li aria-current={i === step ? 'step' : undefined}
                            class="rounded-full px-3 py-1 {i === step ? 'bg-reog-red font-bold text-white' : 'bg-ink text-cream'}">{i + 1}. {label}</li>
                    {/each}
                </ol>

                {#if step === 0}
                    <form onsubmit={next}>
                        {#each fields as [name, label, autocomplete]}
                            <label for={name}>{label}</label>
                            <input id={name} class="field" required maxlength={name === 'phone' ? 30 : 255} {autocomplete}
                                type={name === 'phone' ? 'tel' : 'text'} bind:value={form[name]} aria-describedby="{name}-error" />
                            <p id="{name}-error" aria-live="polite" class="mb-2 text-sm text-[#a5120c]">{form.errors[name]}</p>
                        {/each}
                        <div class="text-right"><button class="btn">Lanjut ke dokumen</button></div>
                    </form>
                {:else if step === 1}
                    <form onsubmit={next}>
                        <label for="package">Paket</label>
                        <select id="package" class="field" required bind:value={form.package_id}>
                            <option value="" disabled>Pilih paket</option>
                            {#each packages as p (p.id)}<option value={p.id}>{p.name}</option>{/each}
                        </select>
                        <p aria-live="polite" class="mb-2 text-sm text-[#a5120c]">{form.errors.package_id}</p>
                        <label for="file" class="block rounded-xl border-2 border-dashed border-reog-red bg-white p-6 text-center"
                            ondragover={(e) => e.preventDefault()} ondrop={(e) => { e.preventDefault(); pick(e.dataTransfer.files[0]); }}>
                            Tarik satu berkas PDF ke sini atau pilih berkas (maksimal 10 MB)
                            <input id="file" type="file" accept="application/pdf,.pdf" class="mx-auto mt-3 block"
                                onchange={(e) => pick(e.currentTarget.files[0])} aria-describedby="file-error" />
                        </label>
                        {#if form.file}<p class="mt-2">Dipilih: {form.file.name} ({size(form.file.size)})</p>{/if}
                        <p id="file-error" aria-live="polite" class="text-sm text-[#a5120c]">{fileError || form.errors.file}</p>
                        <div class="mt-3 flex justify-between">
                            <button type="button" class="btn-outline" onclick={() => (step = 0)}>Kembali</button>
                            <button class="btn">Tinjau</button>
                        </div>
                    </form>
                {:else}
                    <form onsubmit={send}>
                        <div class="card mb-2">
                            <div class="flex justify-between gap-3">
                                <strong>Data perusahaan</strong>
                                <button type="button" class="cursor-pointer underline" onclick={() => (step = 0)}>Ubah</button>
                            </div>
                            <p>{form.company_name}, {form.contact_name}, {form.phone}</p>
                        </div>
                        <div class="card mb-3">
                            <div class="flex justify-between gap-3">
                                <strong>Dokumen, {paket?.name}</strong>
                                <button type="button" class="cursor-pointer underline" onclick={() => (step = 1)}>Ubah</button>
                            </div>
                            <p class="break-all">{form.file?.name}</p>
                        </div>
                        <p class="mb-2 text-sm">Data Anda hanya digunakan Dinas Kominfo Kabupaten Ponorogo untuk market sounding ini, tidak dipublikasikan, dan disimpan tanpa batas waktu.</p>
                        <label class="flex gap-2">
                            <input type="checkbox" required bind:checked={form.declaration} />
                            Saya menyatakan data dan dokumen yang saya kirim benar.
                        </label>
                        <p aria-live="polite" class="text-sm text-[#a5120c]">{form.errors.declaration}</p>
                        <div class="mt-3 flex justify-between">
                            <button type="button" class="btn-outline" onclick={() => (step = 1)}>Kembali</button>
                            <button class="btn" disabled={form.processing}>Kirim dokumen</button>
                        </div>
                    </form>
                {/if}
            </section>
        {/if}

        <p role="alert" class={sendError ? 'border-l-4 border-reog-red bg-white px-4 py-3 font-bold' : ''}>{sendError}</p>

        {#if mine.length}
            <section>
                <h2 class="mb-2 text-2xl font-bold">Dokumen terkirim</h2>
                {#each mine as item (item.id)}
                    <div class="card mb-2 flex flex-wrap items-center gap-3">
                        <span class="grow">{item.file_name}<span class="block text-sm">{item.package}, {item.sent_at}</span></span>
                        <a class="underline" href="/market-sounding/{item.id}/file">Unduh<span class="sr-only"> {item.file_name}</span></a>
                    </div>
                {/each}
            </section>
        {/if}
    </div>
</Site>
