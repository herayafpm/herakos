@extends('layouts.public')

@section('content')
<section class="bg-gradient-to-br from-emerald-50 via-white to-teal-50">
    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 sm:py-16">
        <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Legal</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Kebijakan Privasi</h1>
        <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: {{ $updatedAt }}</p>
    </div>
</section>

<section class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <div class="km-prose space-y-8 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-9">
        <div>
            <p>
                {{ site_setting('site_name', config('app.name')) }} menghormati privasi Anda. Kebijakan ini menjelaskan data apa yang kami kumpulkan saat Anda
                menggunakan website, booking online, portal penghuni, dan dashboard pengelola, bagaimana data digunakan, serta hak Anda atas data tersebut.
            </p>
        </div>

        <div>
            <h2 class="!mt-0 text-lg font-extrabold text-slate-900">1. Data yang Kami Kumpulkan</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li><strong>Pengunjung &amp; tamu booking:</strong> nama, email, nomor WhatsApp, unit &amp; tanggal sewa yang dipilih, catatan, bukti pembayaran DP, serta data teknis seperti alamat IP dan waktu akses untuk keamanan.</li>
                <li><strong>Penghuni:</strong> nama, email, nomor telepon/WhatsApp, NIK sesuai data yang diberikan pengelola, alamat asal, kontak darurat, catatan, data kontrak, tagihan, pembayaran, bukti pembayaran, dan riwayat perpanjangan sewa.</li>
                <li><strong>Pengelola (owner/staf):</strong> nama, email, nomor telepon, peran &amp; izin, serta catatan aktivitas (audit log).</li>
                <li><strong>Pesan &amp; preferensi:</strong> isi pertanyaan dari form kontak, preferensi notifikasi push, dan langganan push perangkat (endpoint &amp; kunci langganan) bila Anda mengaktifkan notifikasi.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">2. Tujuan Penggunaan Data</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>Memproses booking, pembayaran DP, kontrak sewa, tagihan, pengingat, perpanjangan, dan pembayaran melalui portal.</li>
                <li>Memverifikasi pembayaran secara manual oleh pengelola serta menyusun laporan keuangan dan kuitansi.</li>
                <li>Mengirim notifikasi terkait akun dan transaksi (email, notifikasi in-app, dan Web Push bila diaktifkan).</li>
                <li>Menjaga keamanan layanan, mencegah penyalahgunaan (rate limit), dan memenuhi kewajiban hukum yang berlaku.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">3. Penyimpanan &amp; Keamanan</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>Bukti pembayaran dan kuitansi pengeluaran disimpan di penyimpanan privat dan hanya dapat diakses pengguna berizin melalui pemeriksaan hak akses.</li>
                <li>Payload QRIS statis disimpan terenkripsi menggunakan kunci aplikasi; kunci privat Web Push hanya berada di server.</li>
                <li>Kata sandi disimpan dalam bentuk hash; akses data dibatasi per properti dan per peran.</li>
                <li>Data disimpan selama diperlukan untuk layanan sewa, pembukuan, dan kewajiban hukum, lalu dihapus atau dianonimkan sesuai permintaan yang sah.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">4. Berbagi Data dengan Pihak Lain</h2>
            <p class="mt-3">
                Kami tidak menjual atau menyewakan data pribadi Anda. Data dapat dibagikan secara terbatas kepada pengelola properti yang bersangkutan, penyedia
                layanan hosting/email, serta layanan push browser (mis. FCM, Mozilla, Apple, WNS) untuk mengantarkan notifikasi yang Anda aktifkan.
            </p>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">5. Cookie &amp; Penyimpanan Lokal</h2>
            <p class="mt-3">
                Website menggunakan cookie sesi yang diperlukan untuk login dan keamanan formulir (CSRF). PWA menggunakan cache lokal di perangkat Anda untuk aset
                statis dan halaman offline; halaman terautentikasi tidak disimpan di cache. Kami tidak menggunakan cookie iklan atau pelacak pihak ketiga.
            </p>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">6. Hak Anda</h2>
            <p class="mt-3">
                Anda dapat meminta akses, koreksi, atau penghapusan data pribadi, serta menarik izin notifikasi push kapan saja melalui pengaturan browser/PWA atau
                tombol <strong>Matikan push</strong>. Untuk permintaan data, hubungi pengelola properti melalui WhatsApp atau kontak yang tercantum di website.
            </p>
        </div>

        <div>
            <h2 class="text-lg font-extrabold text-slate-900">7. Perubahan Kebijakan</h2>
            <p class="mt-3">
                Kebijakan ini dapat diperbarui sewaktu-waktu. Versi terbaru selalu tersedia di halaman ini dan tanggal pembaruan akan disesuaikan.
            </p>
        </div>

        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-5 text-sm text-emerald-900">
            Pertanyaan tentang privasi? Hubungi pengelola melalui
            @if ($wa = wa_link(site_setting('owner_whatsapp'), 'Halo, saya ingin bertanya tentang kebijakan privasi.'))
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="font-semibold underline">WhatsApp</a>
            @else
                kontak resmi yang tercantum
            @endif
            atau kunjungi halaman <a href="{{ route('legal.terms') }}" class="font-semibold underline">Syarat &amp; Ketentuan</a>.
        </div>
    </div>
</section>
@endsection
