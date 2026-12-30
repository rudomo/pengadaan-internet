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

        const icon = L.divIcon({
            className: '',
            iconSize: [20, 20],
            html: '<span class="block size-5 rounded-full border-2 border-white bg-reog-red"></span>',
        });
        const points = offices.map((office) => {
            const point = [office.latitude, office.longitude];
            // Text node, so an office name is never read as HTML.
            L.marker(point, { icon, title: office.name }).addTo(map).bindPopup(document.createTextNode(office.name));
            return point;
        });
        map.fitBounds(points, { padding: [30, 30], maxZoom: 15 });

        // Leaflet must be told when the table beside it changes the map's height.
        const resize = new ResizeObserver(() => map.invalidateSize());
        resize.observe(element);

        return () => {
            resize.disconnect();
            map.remove();
        };
    });
</script>

<div bind:this={element} class="isolate h-80 w-full rounded-xl md:h-auto md:min-h-80" role="region" aria-label="Peta titik lokasi"></div>
