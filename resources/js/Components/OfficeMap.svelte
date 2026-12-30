<script>
    import L from 'leaflet';
    import 'leaflet/dist/leaflet.css';
    import { onMount } from 'svelte';

    let { offices } = $props();
    let element;

    onMount(() => {
        const map = L.map(element, { scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; kontributor OpenStreetMap',
        }).addTo(map);

        const points = offices.map((office, i) => {
            const point = [office.latitude, office.longitude];
            const icon = L.divIcon({
                className: '',
                iconSize: [28, 28],
                html: `<span class="flex size-7 items-center justify-center rounded-full bg-reog-red font-bold text-white">${i + 1}</span>`,
            });
            // Text node, so an office name is never read as HTML.
            L.marker(point, { icon, title: office.name }).addTo(map).bindPopup(document.createTextNode(office.name));
            return point;
        });
        map.fitBounds(points, { padding: [30, 30], maxZoom: 15 });

        return () => map.remove();
    });
</script>

<div bind:this={element} class="isolate h-80 w-full rounded-xl" role="region" aria-label="Peta lokasi kantor"></div>
