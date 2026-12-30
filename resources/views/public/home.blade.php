@extends('layouts.public')

@section('content')
<section class="relative overflow-hidden bg-gradient-to-br from-emerald-50 via-white to-teal-50">
    <div class="pointer-events-none absolute -top-24 -right-24 h-80 w-80 rounded-full bg-emerald-200/40 blur-3xl"></div>
    <div class="pointer-events-none absolute top-40 -left-24 h-72 w-72 rounded-full bg-teal-200/40 blur-3xl"></div>

    <div class="relative mx-auto max-w-6xl px-4 pt-14 pb-16 sm:px-6 sm:pt-20">
        <div class="mx-auto max-w-3xl text-center">
            <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 shadow-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                Kos &amp; kontrakan dengan booking online
            </span>
            <h1 class="mt-5 text-3xl leading-tight font-extrabold tracking-tight text-slate-900 sm:text-5xl">
                Temukan hunian nyaman,<br class="hidden sm:block">
                <span class="bg-gradient-to-r from-emerald-600 to-teal-500 bg-clip-text text-transparent">pesan langsung tanpa ribet.</span>
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
                {{ site_setting('site_description', 'Pilih kos atau kontrakan sesuai kebutuhan, cek ketersediaan unit secara real-time, lalu amankan slot Anda dengan DP melalui QRIS atau transfer bank.') }}
            </p>
        </div>

        <form action="{{ route('public.properties.index') }}" method="GET" class="mx-auto mt-9 max-w-4xl rounded-2xl border border-slate-200/80 bg-white p-4 shadow-lg shadow-emerald-900/5 sm:p-5">
            <div class="grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-500">Cari nama atau lokasi</label>
                    <input type="text" name="q" placeholder="Contoh: Depok, kos putri, Melati..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                </div>
                <div class="sm:col-span-3">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-500">Jenis</label>
                    <select name="type" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                        <option value="">Semua jenis</option>
                        <option value="kos">Kos</option>
                        <option value="kontrakan">Kontrakan</option>
                        <option value="campuran">Kos &amp; Kontrakan</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-500">Kota</label>
                    <select name="city" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                        <option value="">Semua kota</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city }}">{{ $city }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end sm:col-span-2">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/25 transition hover:bg-emerald-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                        Cari
                    </button>
                </div>
            </div>
        </form>

        <div class="mx-auto mt-8 grid max-w-3xl grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-2xl border border-slate-200/70 bg-white/70 px-4 py-3 text-center backdrop-blur">
                <p class="text-2xl font-extrabold text-slate-900">{{ $stats['properties'] }}</p>
                <p class="text-xs font-medium text-slate-500">Properti tersedia</p>
            </div>
            <div class="rounded-2xl border border-slate-200/70 bg-white/70 px-4 py-3 text-center backdrop-blur">
                <p class="text-2xl font-extrabold text-slate-900">{{ $stats['cities'] }}</p>
                <p class="text-xs font-medium text-slate-500">Kota terjangkau</p>
            </div>
            <div class="rounded-2xl border border-slate-200/70 bg-white/70 px-4 py-3 text-center backdrop-blur">
                <p class="text-2xl font-extrabold text-slate-900">QRIS</p>
                <p class="text-xs font-medium text-slate-500">&amp; transfer bank</p>
            </div>
            <div class="rounded-2xl border border-slate-200/70 bg-white/70 px-4 py-3 text-center backdrop-blur">
                <p class="text-2xl font-extrabold text-slate-900">Online</p>
                <p class="text-xs font-medium text-slate-500">Booking &amp; DP</p>
            </div>
        </div>
    </div>
</section>

@if (count($featured) > 0)
<section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Pilihan hunian</p>
            <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Properti unggulan</h2>
            <p class="mt-1 text-sm text-slate-500">Lokasi pilihan dengan fasilitas lengkap dan pengelolaan yang rapi.</p>
        </div>
        <a href="{{ route('public.properties.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:text-emerald-800">
            Lihat semua properti
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>

    <div class="mt-7 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($featured as $card)
            @include('public.partials.property-card', ['card' => $card])
        @endforeach
    </div>
</section>
@endif

<section class="bg-slate-50 py-14">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Mengapa Herakos</p>
            <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Sewa lebih tenang, bayar lebih transparan</h2>
        </div>
        <div class="mt-9 grid gap-5 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">Cek ketersediaan real-time</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">Tanggal sewa bentrok dengan kontrak atau booking lain? Sistem otomatis mencegah double booking.</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 6a2 2 0 00-2 2v8a2 2 0 002 2h16a2 2 0 002-2V8a2 2 0 00-2-2M4 6l8 7 8-7"/></svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">DP fleksibel via QRIS / transfer</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">Scan QRIS dengan nominal DP yang langsung terisi, atau transfer ke rekening resmi. DP mengurangi sewa periode pertama.</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">Terverifikasi pengelola</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">Setiap pembayaran DP dan sewa diverifikasi manual oleh staf. Anda mendapat notifikasi dan riwayat pembayaran yang jelas.</p>
            </div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
    <div class="grid gap-10 lg:grid-cols-2 lg:items-center">
        <div>
            <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Cara menyewa</p>
            <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Tiga langkah sederhana</h2>
            <div class="mt-6 space-y-5">
                <div class="flex gap-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">1</span>
                    <div>
                        <p class="font-semibold text-slate-900">Pilih properti dan unit</p>
                        <p class="mt-0.5 text-sm leading-6 text-slate-500">Bandingkan harga, fasilitas, dan status ketersediaan tiap unit.</p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">2</span>
                    <div>
                        <p class="font-semibold text-slate-900">Booking &amp; bayar DP</p>
                        <p class="mt-0.5 text-sm leading-6 text-slate-500">Slot ditahan sementara. Bayar DP lewat QRIS atau transfer lalu unggah bukti pembayaran.</p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">3</span>
                    <div>
                        <p class="font-semibold text-slate-900">Check-in &amp; mulai menempati</p>
                        <p class="mt-0.5 text-sm leading-6 text-slate-500">Setelah DP terverifikasi, datang pada tanggal check-in. DP otomatis mengurangi tagihan sewa pertama.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-600 p-8 text-white shadow-xl shadow-emerald-900/10">
            <h3 class="text-xl font-extrabold">Masih bingung memilih?</h3>
            <p class="mt-2 text-sm leading-6 text-emerald-50">Tanyakan ketersediaan, jadwalkan survei, atau konsultasikan kebutuhan hunian Anda langsung dengan pengelola melalui WhatsApp.</p>
            @php($ctaWa = wa_link(site_setting('owner_whatsapp'), 'Halo, saya ingin konsultasi mencari kos/kontrakan.'))
            <div class="mt-6 flex flex-wrap gap-3">
                @if ($ctaWa)
                    <a href="{{ $ctaWa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 004.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0012.04 2zm0 18.15h-.01a8.2 8.2 0 01-4.18-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.2 8.2 0 01-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24 2.2 0 4.27.86 5.83 2.42a8.19 8.19 0 012.41 5.83c0 4.54-3.7 8.23-8.25 8.23zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.51.11-.11.25-.29.37-.43.13-.15.17-.25.25-.42.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.08.15-1.18-.06-.11-.22-.17-.47-.29z"/></svg>
                        Chat via WhatsApp
                    </a>
                @endif
                <a href="{{ route('public.properties.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                    Jelajahi properti
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
