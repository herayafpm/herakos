import { expect, test, type Page } from '@playwright/test';

/**
 * Uji E2E berjalan di atas data demo hasil `php artisan migrate:fresh --seed`.
 * Jalankan: npm run test:e2e (lihat README untuk prasyarat lokal & CI).
 */

async function login(page: Page, email: string, password = 'password'): Promise<void> {
    await page.goto('/masuk');
    await page.locator('input[type=email]').fill(email);
    await page.locator('input[type=password]').fill(password);
    await Promise.all([
        page.waitForURL((url) => !url.pathname.startsWith('/masuk')),
        page.locator('button[type=submit]').click(),
    ]);
}

test.describe('Website publik', () => {
    test('beranda, katalog, dan detail properti tampil lengkap', async ({ page }) => {
        await page.goto('/');

        await expect(page).toHaveTitle(/Herakos/);
        await expect(page.getByRole('heading', { name: /Temukan hunian nyaman/i })).toBeVisible();
        await expect(page.locator('img[src="/images/logo/herakos-mark.svg"]').first()).toBeVisible();

        // Foto properti unggulan benar-benar termuat dari /storage.
        const imagesLoaded = await page.evaluate(() =>
            Array.from(document.images)
                .filter((image) => image.src.includes('/storage/'))
                .every((image) => image.complete && image.naturalWidth > 0),
        );
        expect(imagesLoaded).toBe(true);

        await page.getByRole('link', { name: 'Cari Properti', exact: true }).first().click();
        await expect(page).toHaveURL(/\/properti$/);
        await expect(page.getByRole('heading', { name: /Cari kos & kontrakan/i })).toBeVisible();
        await expect(page.getByText('Kos Melati Jaya').first()).toBeVisible();

        await page.goto('/properti/kos-melati-jaya');
        await expect(page.locator('h1', { hasText: 'Kos Melati Jaya' })).toBeVisible();
        await expect(page.locator('#unit')).toContainText('Kamar A3');
        await expect(page.locator('#unit').getByRole('button', { name: /Booking unit ini/i }).first()).toBeVisible();
        await expect(page.locator('a[href*="wa.me"]').first()).toBeVisible();

        // Konten SEO: daftar artikel & artikel terbit.
        await page.goto('/artikel');
        await expect(page.getByRole('heading', { name: /Wawasan untuk pemilik/i })).toBeVisible();
        await expect(page.getByText('Cara Menghitung Harga Sewa Kos yang Wajar').first()).toBeVisible();
        await page.goto('/artikel/cara-menghitung-harga-sewa-kos-yang-wajar');
        await expect(page).toHaveURL(/\/artikel\/cara-menghitung-harga-sewa-kos-yang-wajar$/);
        await expect(page.getByRole('heading', { name: 'Cara Menghitung Harga Sewa Kos yang Wajar', level: 1 })).toBeVisible();
        await expect(page.getByRole('heading', { name: '1. Hitung biaya operasional per kamar' })).toBeVisible();

        // Halaman harga & pendaftaran SaaS.
        await page.goto('/harga');
        await expect(page.getByRole('heading', { name: /Harga sederhana untuk setiap skala/i })).toBeVisible();
        await expect(page.getByText('Rp 99.000').first()).toBeVisible();
        await page.goto('/daftar');
        await expect(page.getByRole('heading', { name: /Daftarkan bisnis kos Anda/i })).toBeVisible();
        await expect(page.getByText(/Gratis uji coba 14 hari/i).first()).toBeVisible();
    });

    test('halaman booking publik menampilkan rincian DP dan QRIS dinamis', async ({ page }) => {
        await login(page, 'owner@herakos.test');
        await page.goto('/manage/booking');

        const pendingCard = page.locator('article', { hasText: 'Menunggu pembayaran' }).first();
        const guestUrl = await pendingCard.getByRole('link', { name: 'Halaman tamu' }).getAttribute('href');
        expect(guestUrl).toContain('/booking/');

        await page.goto(guestUrl!);

        await expect(page.locator('body')).toContainText('Kode booking');
        await expect(page.getByText('Bayar dengan QRIS')).toBeVisible();

        const qr = page.getByAltText(/QRIS dinamis/).first();
        await expect(qr).toBeVisible();
        expect(await qr.evaluate((image: HTMLImageElement) => image.complete && image.naturalWidth > 0)).toBe(true);

        await expect(page.getByRole('heading', { name: 'Kirim bukti pembayaran DP' })).toBeAttached();
        await expect(page.getByRole('button', { name: 'Batalkan booking' })).toBeAttached();
    });
});

test.describe('Dashboard pengelola', () => {
    test('owner dapat login, melihat dashboard, laporan, dan preview QRIS', async ({ page }) => {
        await login(page, 'owner@herakos.test');

        await expect(page).toHaveURL(/\/manage$/);
        await expect(page.getByRole('heading', { name: /Halo, Rina Wijaya/i })).toBeVisible();
        await expect(page.getByText('Total piutang', { exact: true })).toBeVisible();

        await page.getByRole('link', { name: 'Laporan', exact: true }).click();
        await expect(page).toHaveURL(/\/manage\/laporan/);
        await expect(page.getByText('Laba-rugi kas', { exact: true }).first()).toBeVisible();
        await expect(page.getByRole('link', { name: /^Ringkasan \(CSV\)$/ })).toBeVisible();
        await expect(page.getByRole('link', { name: /^Pemasukan \(CSV\)$/ })).toBeVisible();

        await page.goto('/manage/laporan-kerusakan');
        await expect(page.getByRole('heading', { name: 'Laporan Kerusakan', exact: true, level: 1 })).toBeVisible();
        await expect(page.getByText('AC kamar kurang dingin').first()).toBeVisible();

        await page.goto('/manage/pengumuman');
        await expect(page.getByRole('heading', { name: 'Pengumuman', exact: true, level: 1 })).toBeVisible();
        await expect(page.getByText('Pemeliharaan air PAM hari Sabtu').first()).toBeVisible();

        await page.goto('/manage/impor');
        await expect(page.getByRole('heading', { name: 'Impor Data Awal', exact: true, level: 1 })).toBeVisible();
        await expect(page.getByText('Format kolom: Unit').first()).toBeVisible();
        await expect(page.getByRole('link', { name: /Template CSV/i }).first()).toBeVisible();

        await page.goto('/manage/rekonsiliasi');
        await expect(page.getByRole('heading', { name: 'Rekonsiliasi Mutasi Bank & QRIS', level: 1 })).toBeVisible();
        await expect(page.getByText('Transfer Andi Pratama sewa Rumah Type 36').first()).toBeVisible();

        await page.goto('/manage/log-aktivitas');
        await expect(page.getByRole('heading', { name: 'Log Aktivitas', exact: true, level: 1 })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Riwayat aktivitas' })).toBeVisible();

        await page.goto('/manage/kalender');
        await expect(page.getByRole('heading', { name: 'Kalender Ketersediaan Unit', exact: true, level: 1 })).toBeVisible();
        await expect(page.getByText('Kamar A1').first()).toBeVisible();

        await page.goto('/manage/langganan');
        await expect(page.getByRole('heading', { name: 'Langganan & Paket', level: 1 })).toBeVisible();
        await expect(page.getByText('Paket saat ini').first()).toBeVisible();

        await page.goto('/manage/pengaturan');
        await expect(page.getByText('Identitas situs dikelola admin platform').first()).toBeVisible();

        await page.goto('/profil');
        await expect(page.getByRole('heading', { name: 'Verifikasi dua langkah (2FA)' })).toBeVisible();
        await expect(page.getByRole('button', { name: /Aktifkan verifikasi dua langkah/i })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Perangkat & sesi login' })).toBeVisible();

        await page.goto('/manage/qris');
        await expect(page.getByRole('heading', { name: 'QRIS Dinamis', exact: true, level: 1 })).toBeVisible();

        const qrisCard = page.locator('article', { hasText: 'Kos Melati Jaya' }).first();
        const previewResponse = page.waitForResponse(
            (response) => response.url().includes('/preview') && response.request().method() === 'POST',
        );
        await qrisCard.getByRole('button', { name: /Preview/ }).click();

        expect((await previewResponse).status()).toBe(200);
        await expect(qrisCard.getByAltText(/QRIS dinamis/)).toBeVisible();
    });

    test('staf operasional dibatasi sesuai izin', async ({ page }) => {
        await login(page, 'operasional@herakos.test');
        await expect(page).toHaveURL(/\/manage$/);

        const forbidden = await page.goto('/manage/tagihan');
        expect(forbidden?.status()).toBe(403);

        await page.goto('/manage/staf');
        await expect(page).toHaveURL(/\/manage$/);
    });
});

test.describe('Portal penghuni', () => {
    test('penghuni dapat login dan membuka tagihan dengan QRIS serta transfer bank', async ({ page }) => {
        await login(page, 'penghuni@herakos.test');

        await expect(page).toHaveURL(/\/portal$/);
        await expect(page.getByRole('heading', { name: /Halo, Budi Santoso/i })).toBeVisible();
        await expect(page.getByRole('link', { name: /Unduh kontrak PDF/i }).first()).toBeVisible();

        await page.goto('/portal/tagihan/3');
        await expect(page.getByRole('heading', { name: /Tagihan INV-/ })).toBeVisible();
        await expect(page.getByRole('link', { name: /Unduh PDF/i }).first()).toBeVisible();
        await expect(page.getByText('Bayar dengan QRIS')).toBeVisible();
        await expect(page.getByAltText(/QRIS dinamis/)).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Kirim bukti pembayaran' })).toBeVisible();
        await expect(page.getByRole('button', { name: /Saya sudah bayar/i })).toBeVisible();

        await page.goto('/portal/pembayaran');
        await expect(page.getByRole('heading', { name: 'Riwayat Pembayaran' })).toBeVisible();

        await page.goto('/portal/perpanjangan');
        await expect(page.getByRole('heading', { name: 'Perpanjangan Sewa', level: 1 })).toBeVisible();
        await expect(page.getByText('Kontrak aktif').first()).toBeVisible();

        await page.goto('/portal/laporan');
        await expect(page.getByRole('heading', { name: 'Lapor Kerusakan', level: 1 })).toBeVisible();
        await expect(page.getByText('AC kamar kurang dingin').first()).toBeVisible();

        await page.goto('/portal/pengumuman');
        await expect(page.getByRole('heading', { name: 'Pengumuman', level: 1 })).toBeVisible();
        await expect(page.getByText('Pemeliharaan air PAM hari Sabtu').first()).toBeVisible();
    });
});

test.describe('Admin platform', () => {
    test('admin platform dapat melihat organisasi, artikel SEO, dan pengaturan situs', async ({ page }) => {
        await login(page, 'platform@herakos.test');

        await expect(page).toHaveURL(/\/platform$/);
        await expect(page.getByRole('heading', { name: 'Organisasi & Langganan', level: 1 })).toBeVisible();
        await expect(page.getByText('Herakos').first()).toBeVisible();
        await expect(page.getByText('Paket Bisnis').first()).toBeVisible();

        await page.goto('/platform/artikel');
        await expect(page.getByRole('heading', { name: 'Artikel SEO', exact: true, level: 1 })).toBeVisible();
        await expect(page.getByText('Cara Menghitung Harga Sewa Kos yang Wajar').first()).toBeVisible();

        await page.goto('/platform/pengaturan');
        await expect(page.getByRole('heading', { name: 'Pengaturan Situs Platform', level: 1 })).toBeVisible();
    });
});

test.describe('Autentikasi', () => {
    test('tautan lupa kata sandi dapat mengirim permintaan reset', async ({ page }) => {
        await page.goto('/masuk');
        await page.getByRole('link', { name: 'Lupa kata sandi?' }).click();

        await expect(page).toHaveURL(/\/lupa-sandi$/);
        await expect(page.getByRole('heading', { name: 'Lupa kata sandi?' })).toBeVisible();

        await page.locator('input[type=email]').fill('owner@herakos.test');
        await page.getByRole('button', { name: /Kirim tautan reset/i }).click();

        await expect(page.getByText(/Jika email terdaftar dan aktif/i)).toBeVisible();
    });
});
