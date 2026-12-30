import { useCallback, useEffect, useState } from 'react';

interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed'; platform: string }>;
}

/**
 * Daftarkan service worker Herakos (hanya pada build produksi & browser yang mendukung).
 */
export function registerServiceWorker(): void {
    if (!import.meta.env.PROD || typeof navigator === 'undefined' || !('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // PWA tetap berjalan tanpa service worker (mis. browser privat); abaikan kegagalan registrasi.
        });
    });
}

/**
 * Hook tombol "Pasang aplikasi": menangkap event beforeinstallprompt dari browser.
 */
export function useInstallPrompt() {
    const [promptEvent, setPromptEvent] = useState<BeforeInstallPromptEvent | null>(null);

    useEffect(() => {
        const onBeforeInstall = (event: Event) => {
            event.preventDefault();
            setPromptEvent(event as BeforeInstallPromptEvent);
        };
        const onInstalled = () => setPromptEvent(null);

        window.addEventListener('beforeinstallprompt', onBeforeInstall);
        window.addEventListener('appinstalled', onInstalled);

        return () => {
            window.removeEventListener('beforeinstallprompt', onBeforeInstall);
            window.removeEventListener('appinstalled', onInstalled);
        };
    }, []);

    const install = useCallback(async () => {
        if (!promptEvent) {
            return;
        }

        await promptEvent.prompt();
        await promptEvent.userChoice.catch(() => null);
        setPromptEvent(null);
    }, [promptEvent]);

    return { canInstall: promptEvent !== null, install };
}
