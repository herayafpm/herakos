import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { authLayout, manageLayout, platformLayout, portalLayout, roleLayout } from './Layouts';
import { registerServiceWorker } from './lib/pwa';

registerServiceWorker();

// Dimuat lazy per halaman agar bundle awal lebih kecil (code splitting oleh Vite).
const pages = import.meta.glob('./Pages/**/*.tsx');

createInertiaApp({
    title: (title) => (title ? `${title} — Herakos` : 'Herakos'),
    resolve: async (name) => {
        const key = `./Pages/${name}.tsx`;
        const loader = pages[key];

        if (!loader) {
            throw new Error(`Halaman Inertia tidak ditemukan: ${name}`);
        }

        const module = (await loader()) as { default: any };
        const component = module.default;

        if (!component.layout) {
            if (name.startsWith('Manage/')) {
                component.layout = manageLayout;
            } else if (name.startsWith('Platform/')) {
                component.layout = platformLayout;
            } else if (name.startsWith('Portal/')) {
                component.layout = portalLayout;
            } else if (name.startsWith('Auth/')) {
                component.layout = authLayout;
            } else {
                component.layout = roleLayout;
            }
        }

        return component;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#059669',
    },
});
