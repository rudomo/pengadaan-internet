<script>
    import TimelineEntry from '../Components/TimelineEntry.svelte';
    import Site from '../Layouts/Site.svelte';

    let { items } = $props();
    const label = { done: 'Selesai', next: 'Berikutnya', later: 'Akan datang' };
    const line = { done: 'border-done', next: 'border-reog-red', later: 'border-dashed border-[#8a7350]' };
</script>

<Site title="Jadwal kegiatan">
    <div class="border-b-6 border-reog-red bg-ink text-cream">
        <h1 class="mx-auto max-w-5xl px-4 py-8 text-4xl font-bold">Jadwal kegiatan</h1>
    </div>
    <ol class="mx-auto max-w-5xl px-4 py-6">
        {#each items as item (item.id)}
            <li class="border-l-4 pb-4 pl-4 {line[item.status]}">
                <p class="mb-1 font-bold">{label[item.status]}</p>
                <TimelineEntry {item} />
            </li>
        {:else}
            <li>Belum ada data.</li>
        {/each}
    </ol>
</Site>
