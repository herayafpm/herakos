# Panduan Kontribusi Herakos

Terima kasih telah tertarik berkontribusi! Proyek ini terbuka untuk perbaikan bug, peningkatan dokumentasi, penambahan test, maupun fitur baru yang sejalan dengan tujuan Herakos.

## Sebelum Memulai

- Baca [`README.md`](README.md) untuk gambaran proyek dan cara instalasi lokal.
- Pahami aturan bisnis di [`docs/FITUR.md`](docs/FITUR.md) — terutama prinsip **konfirmasi pembayaran manual**, **QRIS dinamis dari payload statis**, **DP dihitung sekali**, dan **izin per properti**.
- Untuk perubahan besar (fitur baru, perubahan skema, dependensi baru), buka **Issue** terlebih dahulu agar bisa didiskusikan.

## Alur Kontribusi

1. **Fork** repositori lalu buat branch dari `main`:
   - `feat/nama-fitur-singkat` untuk fitur baru;
   - `fix/nama-bug-singkat` untuk perbaikan bug;
   - `docs/topik` untuk dokumentasi.
2. Lakukan perubahan dengan gaya kode yang konsisten dengan kode di sekitarnya.
3. Tambahkan atau perbarui test untuk logika bisnis yang berubah.
4. Jalankan pemeriksaan lokal:
   ```bash
   php artisan test
   vendor/bin/pint --format agent
   npx tsc --noEmit
   npm run build
   # E2E (opsional tapi disarankan bila mengubah alur UI):
   php artisan migrate:fresh --seed --force && php artisan storage:link
   npm run test:e2e          # lokal dengan Chrome: PLAYWRIGHT_CHANNEL=chrome
   ```
   CI (`.github/workflows/ci.yml`) menjalankan pemeriksaan yang sama pada setiap push/PR ke `main`.
5. Commit dengan pesan yang jelas (disarankan format [Conventional Commits](https://www.conventionalcommits.org/), mis. `fix: tangani DP nol saat konversi booking`).
6. Push branch dan buka **Pull Request** ke `main` dengan menjelaskan:
   - masalah yang diselesaikan / fitur yang ditambahkan;
   - langkah pengujian yang sudah dilakukan;
   - tangkapan layar bila ada perubahan tampilan.

## Standar Kode

- **PHP**: ikuti Laravel Pint (`vendor/bin/pint --format agent`), gunakan tipe parameter & return, kurung kurawal untuk semua blok kontrol, dan pola Laravel 13 di `bootstrap/app.php` / `routes/`.
- **TypeScript/React**: komponen di `resources/js/Pages` atau `resources/js/Components`, helper di `resources/js/lib`, gunakan tipe dari `resources/js/types.ts`. Kelas komponen memakai prefiks `hk-`.
- **Inertia v3**: layout resolver di `resources/js/app.tsx` harus berupa *arrow function* (`const ... = (page) => ...`); fungsi `function` deklarasi memiliki `prototype` sehingga dianggap komponen layout oleh Inertia v3.
- **Database**: perubahan skema harus berupa migrasi baru; jangan mengubah migrasi yang sudah dirilis. Sertakan factory/seeder bila menambah model.
- **Validasi & otorisasi**: lakukan pengecekan akses (`AccessService::authorize`) sebelum validasi input pada aksi tulis.
- **Test**: gunakan factory, `RefreshDatabase`, dan `Storage::fake()` untuk test yang melibatkan file. Test berjalan dengan SQLite in-memory (lihat `phpunit.xml`).

## Hal yang Perlu Dijaga

- Jangan mengekspos payload QRIS statis ke frontend, log, atau pengguna non-owner.
- Jangan menghapus verifikasi manual pembayaran atau menambah settlement otomatis tanpa diskusi.
- Jangan menambah ketergantungan Node/SSR permanen di server — target deployment adalah shared hosting cPanel.
- Jangan mengubah `.env` produksi, kredensial, atau data demo di dalam commit.

## Dokumentasi

- Dokumentasi pengguna & fitur: `docs/FITUR.md`, `docs/PANDUAN_PENGGUNAAN.md`.
- Panduan deploy: `docs/DEPLOY_CPANEL.md`.
- Catatan pengembangan & rencana: `docs/RENCANA.md`.
- Riwayat perubahan: `CHANGELOG.md` (tambahkan entri di bagian `[Unreleased]` untuk perubahan baru).
- Bila mengubah tampilan utama, perbarui tangkapan layar terkait di `docs/screenshots/` (ambil dari data demo, tanpa data pribadi).

Dengan berkontribusi, Anda menyetujui bahwa kontribusi Anda dilisensikan di bawah lisensi MIT proyek ini.
