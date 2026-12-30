import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { authLayout, manageLayout, portalLayout, roleLayout } from './Layouts';

const pages = import.meta.glob('./Pages/**/*.tsx', { eager: true }) as Record<string, { default: any }>;

createInertiaApp({
    title: (title) => (title ? `${title} — Herakos` : 'Herakos'),
    resolve: (name) => {
        const key = `./Pages/${name}.tsx`;
        const module = pages[key];

        if (!module) {
            throw new Error(`Halaman Inertia tidak ditemukan: ${name}`);
        }

        const component = module.default;

        if (!component.layout) {
            if (name.startsWith('Manage/')) {
                component.layout = manageLayout;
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
