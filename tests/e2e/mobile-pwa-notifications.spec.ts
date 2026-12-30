import { expect, test, type Page } from '@playwright/test';

async function login(page: Page, email: string, password = 'password'): Promise<void> {
    await page.goto('/masuk');
    await page.locator('input[type=email]').fill(email);
    await page.locator('input[type=password]').fill(password);
    await Promise.all([
        page.waitForURL((url) => !url.pathname.startsWith('/masuk')),
        page.locator('button[type=submit]').click(),
    ]);
    await page.waitForLoadState('networkidle').catch(() => {});
}

async function expectNoHorizontalOverflow(page: Page, label: string): Promise<void> {
    await page.waitForTimeout(350);
    const metrics = await page.evaluate(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        innerWidth: window.innerWidth,
    }));

    expect(metrics.innerWidth, `${label}: layout viewport melebar (${metrics.innerWidth}px)`).toBe(390);
    expect(metrics.scrollWidth, `${label}: konten melebihi lebar layar`).toBeLessThanOrEqual(metrics.innerWidth + 1);
}

test.describe('Tampilan mobile', () => {
    test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

    test('halaman publik, pengelola, dan portal tidak melebar di layar ponsel', async ({ page }) => {
        for (const url of ['/', '/properti', '/properti/kos-melati-jaya', '/masuk']) {
            await page.goto(url, { waitUntil: 'networkidle' });
            await expect(page.locator('meta[name="viewport"]')).toHaveAttribute('content', /width=device-width/);
            await expectNoHorizontalOverflow(page, url);
        }

        await login(page, 'owner@herakos.test');

        for (const url of ['/manage', '/manage/laporan', '/manage/tagihan', '/manage/tagihan/1']) {
            await page.goto(url, { waitUntil: 'networkidle' });
            await expectNoHorizontalOverflow(page, url);
        }

        // Drawer navigasi mobile berfungsi.
        await page.goto('/manage', { waitUntil: 'networkidle' });
        await page.getByRole('button', { name: 'Buka menu navigasi' }).click();
        await expect(page.getByRole('link', { name: 'Tagihan', exact: true }).first()).toBeVisible();

        await page.context().clearCookies();
        await login(page, 'penghuni@herakos.test');

        for (const url of ['/portal', '/portal/tagihan', '/portal/tagihan/3', '/portal/pembayaran']) {
            await page.goto(url, { waitUntil: 'networkidle' });
            await expectNoHorizontalOverflow(page, url);
        }
    });
});

test.describe('PWA', () => {
    test('manifest, service worker, dan halaman offline bekerja', async ({ page, context }) => {
        await page.goto('/', { waitUntil: 'networkidle' });

        await expect(page.locator('link[rel="manifest"]')).toHaveAttribute('href', '/site.webmanifest');

        const manifestResponse = await page.request.get('/site.webmanifest');
        expect(manifestResponse.ok()).toBe(true);

        const manifest = await manifestResponse.json();
        expect(manifest.short_name).toBe('Herakos');
        expect(manifest.display).toBe('standalone');
        expect(manifest.icons.length).toBeGreaterThanOrEqual(2);
        expect(manifest.screenshots.length).toBeGreaterThanOrEqual(2);

        const swReady = await page.evaluate(async () => {
            if (!('serviceWorker' in navigator)) {
                return false;
            }

            await navigator.serviceWorker.ready;

            return true;
        });
        expect(swReady).toBe(true);

        // Tunggu service worker mengontrol halaman (clients.claim()).
        await page.waitForFunction(() => Boolean(navigator.serviceWorker.controller), undefined, { timeout: 15_000 });

        await context.setOffline(true);

        try {
            await page.goto('/properti', { waitUntil: 'domcontentloaded' });
            await expect(page.getByRole('heading', { name: 'Anda sedang offline' })).toBeVisible();
        } finally {
            await context.setOffline(false);
        }
    });
});

test.describe('Notifikasi in-app', () => {
    test('pesan dari website publik memicu notifikasi owner yang dapat dibaca', async ({ page }) => {
        await page.goto('/properti/kos-melati-jaya', { waitUntil: 'networkidle' });

        const form = page.locator('#tanya');
        await form.locator('input[name="name"]').fill('Tamu E2E');
        await form.locator('input[name="phone"]').fill('081234567801');
        await form.locator('textarea[name="message"]').fill('Halo, apakah kamar masih tersedia? (uji notifikasi)');

        await Promise.all([page.waitForLoadState('networkidle'), form.locator('button[type="submit"]').click()]);
        await expect(page.locator('body')).toContainText('Pesan Anda sudah terkirim');

        await login(page, 'owner@herakos.test');

        const bell = page.getByRole('button', { name: /^Notifikasi/ });
        await expect(bell).toBeVisible();
        await bell.click();

        await expect(page.getByText('Pesan baru dari Tamu E2E').first()).toBeVisible();
        await expect(page.getByRole('button', { name: /Tandai semua dibaca/ })).toBeVisible();
        await page.getByRole('button', { name: /Tandai semua dibaca/ }).click();

        await expect(bell).toHaveAttribute('aria-label', 'Notifikasi');

        await page.getByRole('link', { name: /Lihat semua notifikasi/ }).click();
        await expect(page).toHaveURL(/\/notifikasi$/);
        await expect(page.getByRole('heading', { name: 'Notifikasi', exact: true, level: 1 })).toBeVisible();
        await expect(page.getByText('Pesan baru dari Tamu E2E').first()).toBeVisible();
        await expect(page.getByText('Notifikasi Web Push').first()).toBeVisible();
    });
});
