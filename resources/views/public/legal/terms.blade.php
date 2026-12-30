@extends('layouts.public')

@section('content')
<section class="bg-gradient-to-br from-emerald-50 via-white to-teal-50">
    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 sm:py-16">
        <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Legal</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Syarat &amp; Ketentuan</h1>
        <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: {{ $updatedAt }}</p>
    </div>
</section>

<section class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <div class="km-prose space-y-8 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-9">
        <div>
            <p>
                Dengan mengakses website, membuat booking, atau menggunakan portal {{ site_setting('site_name', config('app.name')) }}, Anda dianggap telah membaca
                dan menyetujui syarat dan ketentuan berikut. Layanan pengelolaan properti diselenggarakan oleh pengelola/pemilik properti masing-masing.
            </p>
        </div>

        <div>
            <h2 class="!mt-0 text-lg font-extrabold text-slate-900">1. Booking Online &amp; DP</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>Booking hanya tersedia untuk properti dan unit yang berstatus tersedia. Slot ditahan sementara sesuai batas waktu yang tertera pada halaman booking.</li>
                <li>Jika batas waktu pembayaran terlewati sebelum bukti DP dikirim, booking otomatis kedaluwarsa dan slot dilepas tanpa pemberitahuan lebih lanjut.</li>
                <li>DP dihitung dari persentase atau nominal tetap yang ditetapkan pengelola dan akan mengurangi tagihan sewa periode pertama saat check-in.</li>
                <li>Semua pembayaran DP diverifikasi secara manual oleh pengelola berdasarkan bukti yang Anda unggah. Pengelola berhak menolak bukti yang tidak sesuai.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">2. Pembayaran</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>Pembayaran hanya dilakukan melalui QRIS dinamis atau rekening resmi yang tercantum pada halaman properti/portal. Waspadai penipuan di luar kanal resmi.</li>
                <li>Anda wajib mengunggah bukti pembayaran yang jelas (JPG/PNG/PDF, maksimal 5 MB). Status tagihan tetap belum lunas sampai pengelola memverifikasi.</li>
                <li>Kuitansi elektronik diterbitkan untuk pembayaran yang telah terverifikasi dan dapat diunduh melalui portal.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">3. Kontrak, Perpanjangan &amp; Pengakhiran</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>Masa sewa mengikuti periode kontrak yang disepakati. Perpanjangan diajukan melalui portal dan berlaku setelah disetujui pengelola; tagihan periode baru diterbitkan setelah persetujuan.</li>
                <li>Pengakhiran kontrak lebih awal mengikuti kebijakan pengelola properti, termasuk ketentuan deposit dan pengembalian dana.</li>
                <li>Penghuni wajib menjaga kebersihan, keamanan, dan ketertiban sesuai aturan properti yang disampaikan pengelola.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">4. Pembatalan &amp; Pengembalian Dana</h2>
            <p class="mt-3">
                Pembatalan booking sebelum pengiriman bukti pembayaran dapat dilakukan melalui halaman booking. Setelah pembayaran dikirim, pembatalan dan pengembalian
                dana mengikuti keputusan dan kebijakan pengelola properti. Hubungi pengelola melalui WhatsApp untuk pengajuan pembatalan.
            </p>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">5. Akun &amp; Keamanan</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>Anda bertanggung jawab menjaga kerahasiaan kata sandi dan tautan undangan/aktivasi akun.</li>
                <li>Pengelola berhak menonaktifkan akun yang melanggar ketentuan atau menyalahgunakan layanan.</li>
                <li>Laporkan segera kepada pengelola bila mencurigai akses tidak sah pada akun Anda.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">6. Batasan Layanan</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>Ketersediaan QRIS dinamis bergantung pada penerbit/dompet yang Anda gunakan; transfer bank tersedia sebagai alternatif.</li>
                <li>Notifikasi email/push dapat tertunda atau gagal karena faktor jaringan/penyedia layanan di luar kendali pengelola; status transaksi selalu mengacu pada data di portal.</li>
                <li>Pengelola berhak memperbarui fitur, harga sewa, serta syarat dan ketentuan ini dengan pemberitahuan yang wajar melalui website.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">7. Hukum yang Berlaku</h2>
            <p class="mt-3">
                Syarat dan ketentuan ini tunduk pada hukum yang berlaku di Republik Indonesia. Sengketa diselesaikan terlebih dahulu secara musyawarah dengan pengelola
                properti.
            </p>
        </div>

        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-5 text-sm text-emerald-900">
            Dengan mengirim booking atau menggunakan layanan, Anda juga menyetujui
            <a href="{{ route('legal.privacy') }}" class="font-semibold underline">Kebijakan Privasi</a> kami.
        </div>
    </div>
</section>
@endsection
