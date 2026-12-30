<script>
    import { dates } from '../format';

    let { item } = $props();
    const style = { done: 'bg-white', next: 'bg-reog-red text-white', later: 'border border-[#8a7350]' };
</script>

{#snippet body()}
    <span class="grow">
        <span class="block {item.status === 'next' ? 'text-xl font-bold' : ''}">{item.title}</span>
        <span class="block text-sm">{dates(item)}</span>
    </span>
{/snippet}

{#if item.url}
    <a href={item.url} target="_blank" rel="noopener" class="flex items-center gap-3 rounded-xl p-4 {style[item.status]}">
        {@render body()}
        <span class="text-sm underline">Buka tautan<span class="sr-only"> (tab baru)</span></span>
    </a>
{:else}
    <div class="flex items-center gap-3 rounded-xl p-4 {style[item.status]}">{@render body()}</div>
{/if}
