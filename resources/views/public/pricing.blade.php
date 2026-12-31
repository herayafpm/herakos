@extends('layouts.public')

@push('head')
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => 'Herakos — Aplikasi Manajemen Kos & Kontrakan',
            'description' => $metaDescription,
            'brand' => ['@type' => 'Brand', 'name' => site_setting('site_name', config('app.name'))],
            'offers' => collect($plans)->map(fn ($plan, $key) => [
                '@type' => 'Offer',
                'name' => 'Paket '.$plan['label'],
                'price' => $plan['price'],
                'priceCurrency' => 'IDR',
                'description' => $plan['description'],
                'url' => route('register').'?plan='.$key,
            ])->values()->all(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('content')
    @php
        $formatRupiah = fn (int $value): string => 'Rp '.number_format($value, 0, ',', '.');
    @endphp

    <div class="border-b border-slate-100 bg-gradient-to-b from-emerald-50/70 to-white">
        <div class="mx-auto max-w-6xl px-4 pt-6 pb-12 text-center sm:px-6">
            <nav class="flex flex-wrap items-center justify-center gap-1.5 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-emerald-700">Beranda</a>
                <span>/</span>
                <span class="text-slate-700">Harga</span>
            </nav>
            <span class="mt-5 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Gratis uji coba 14 hari</span>
            <h1 class="mx-auto mt-3 max-w-3xl text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Harga sederhana untuk setiap skala pengelola kos</h1>
            <p class="mx-auto mt-3 max-w-2xl text-sm leading-7 text-slate-600 sm:text-base">
                Mulai dari pemilik satu properti hingga pengelola profesional. Semua paket mencakup website publik, portal penghuni, tagihan otomatis, kuitansi &amp; dokumen PDF,
                rekonsiliasi mutasi, dan impor data.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <div class="grid gap-6 lg:grid-cols-3">
            @foreach ($plans as $key => $plan)
                <div class="relative flex flex-col rounded-3xl border {{ $key === 'pro' ? 'border-emerald-500 shadow-lg shadow-emerald-600/10' : 'border-slate-200/80 shadow-sm' }} bg-white p-6">
                    @if ($key === 'pro')
                        <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-emerald-600 px-3 py-1 text-[11px] font-bold text-white">Paling populer</span>
                    @endif
                    <p class="text-lg font-extrabold text-slate-900">{{ $plan['label'] }}</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ $plan['description'] }}</p>
                    <p class="mt-5 text-3xl font-extrabold text-slate-900">
                        {{ $formatRupiah($plan['price']) }}
                        <span class="text-sm font-normal text-slate-500">/ bulan</span>
                    </p>
                    <ul class="mt-5 flex-1 space-y-2 text-sm text-slate-600">
                        <li>&check; Hingga <b>{{ $plan['max_properties'] }} properti</b></li>
                        <li>&check; Hingga <b>{{ $plan['max_units'] }} unit</b></li>
                        <li>&check; Website publik &amp; booking online dengan DP</li>
                        <li>&check; Portal penghuni, QRIS dinamis, kuitansi PDF</li>
                        <li>&check; Tagihan otomatis, denda, cicilan, rekonsiliasi mutasi</li>
                        <li>&check; Staf tanpa batas dengan izin granular</li>
                    </ul>
                    <a href="{{ route('register') }}?plan={{ $key }}" class="mt-6 inline-flex items-center justify-center rounded-xl {{ $key === 'pro' ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }} px-4 py-2.5 text-sm font-bold transition">
                        Mulai uji coba {{ $plan['label'] }}
                    </a>
                </div>
            @endforeach
        </div>

        <div class="mt-12 grid gap-6 rounded-3xl border border-slate-200/80 bg-slate-50 p-6 md:grid-cols-2">
            <div>
                <p class="text-sm font-extrabold text-slate-900">Apa yang terjadi setelah mendaftar?</p>
                <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-sm leading-6 text-slate-600">
                    <li>Organisasi Anda dibuat dan langsung mendapat masa uji coba gratis 14 hari sesuai paket pilihan.</li>
                    <li>Anda masuk sebagai owner dan dapat langsung menambah properti, unit, staf, serta mengimpor data awal.</li>
                    <li>Untuk melanjutkan setelah uji coba, pilih paket di menu <b>Langganan</b> dan konfirmasi ke admin platform.</li>
                </ol>
            </div>
            <div>
                <p class="text-sm font-extrabold text-slate-900">Pertanyaan umum</p>
                <dl class="mt-2 space-y-3 text-sm leading-6 text-slate-600">
                    <div>
                        <dt class="font-semibold text-slate-800">Apakah data saya terpisah dari pengguna lain?</dt>
                        <dd>Ya. Setiap organisasi memiliki properti, pengguna, tagihan, dan laporan yang terisolasi.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-800">Apakah ada biaya tersembunyi?</dt>
                        <dd>Tidak. Harga paket adalah biaya bulanan; aktivasi dilakukan manual oleh admin platform setelah pembayaran.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-800">Bisakah saya mengganti paket?</dt>
                        <dd>Bisa. Pilih paket baru di menu Langganan kapan saja.</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
@endsection
