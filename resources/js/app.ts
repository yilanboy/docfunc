import { createInertiaApp, type ResolvedComponent } from '@inertiajs/svelte';
import AppLayout from '@/layouts/AppLayout.svelte';

const appName = import.meta.env.VITE_APP_NAME || 'DocFunc';

void createInertiaApp({
    serverHead: 'head',
    title: (title) => (title ? title : appName),
    resolve: (name) => {
        const pages = import.meta.glob<ResolvedComponent>(
            './pages/**/*.svelte',
            { eager: true },
        );

        const page = pages[`./pages/${name}.svelte`];

        if (!page) {
            throw new Error(`Inertia page not found: ./pages/${name}.svelte`);
        }

        if (page.layout !== undefined || name.startsWith('auth/')) {
            return page;
        }

        return { ...page, layout: AppLayout };
    },
    progress: {
        color: '#10b981',
    },
});
