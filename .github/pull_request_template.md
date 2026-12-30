## Ringkasan

Jelaskan perubahan yang dibuat dan alasan singkatnya.

## Jenis Perubahan

- [ ] Perbaikan bug
- [ ] Fitur baru
- [ ] Dokumentasi
- [ ] Refactor / peningkatan internal
- [ ] Perubahan dependensi

## Cara Menguji

Tuliskan langkah pengujian atau skenario yang sudah diverifikasi.

## Checklist

- [ ] `php artisan test` lulus
- [ ] `vendor/bin/pint --format agent` bersih
- [ ] `npx tsc --noEmit` bersih
- [ ] `npm run build` sukses (dan `public/build` diperbarui bila frontend berubah)
- [ ] `npm run test:e2e` lulus (bila relevan)
- [ ] Menambah/memperbarui test untuk perubahan logika bisnis
- [ ] Tidak ada data sensitif (`.env`, bukti pembayaran, payload QRIS asli) di commit
- [ ] Dokumentasi (`README.md`/`docs/`) diperbarui bila perilaku/fitur berubah
- [ ] Tangkapan layar disertakan untuk perubahan tampilan
