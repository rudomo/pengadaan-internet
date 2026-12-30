import { createInertiaApp } from '@inertiajs/svelte';
import { mount } from 'svelte';

createInertiaApp({
    resolve: (name) => import.meta.glob('./Pages/**/*.svelte', { eager: true })[`./Pages/${name}.svelte`],
    setup({ el, App, props }) {
        mount(App, { target: el, props });
    },
});
