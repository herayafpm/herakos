@extends('layouts.public')

@section('content')
@php
    $typeColors = [
        'kos' => 'bg-emerald-50 text-emerald-700',
        'kontrakan' => 'bg-teal-50 text-teal-700',
        'campuran' => 'bg-sky-50 text-sky-700',
    ];
@endphp

<div
    x-data="bookingModal({
        today: '{{ now()->toDateString() }}',
        dpType: '{{ $property->dp_type }}',
        dpValue: {{ (float) $property->dp_value }},
        property: @js($property->name),
    })"
>
    <div class="border-b border-slate-100 bg-gradient-to-b from-emerald-50/60 to-white">
        <div class="mx-auto max-w-6xl px-4 pt-6 pb-8 sm:px-6">
            <nav class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                <a href="{{ route('home') }}" class="hover:text-emerald-700">Beranda</a>
                <span>/</span>
                <a href="{{ route('public.properties.index') }}" class="hover:text-emerald-700">Properti</a>
                <span>/</span>
                <span class="text-slate-700">{{ $property->name }}</span>
            </nav>

            <div class="mt-4 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $typeColors[$property->type] ?? 'bg-slate-100 text-slate-700' }}">{{ $property->typeLabel() }}</span>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $property->name }}</h1>
                    <p class="mt-2 flex items-start gap-1.5 text-sm text-slate-600">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        {{ $property->address }}, {{ $property->city }}{{ $property->province ? ', '.$property->province : '' }} {{ $property->postal_code }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 004.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0012.04 2zm4.52 13.99c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.51.11-.11.25-.29.37-.43.13-.15.17-.25.25-.42.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.08.15-1.18-.06-.11-.22-.17-.47-.29z"/></svg>
                            Tanya via WhatsApp
                        </a>
                    @endif
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        Lihat peta
                    </a>
                </div>
            </div>

            <div class="mt-7 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                @if ($property->coverUrl())
                    <div class="aspect-[16/8] w-full bg-slate-100">
                        <img src="{{ $property->coverUrl() }}" alt="{{ $property->name }}" class="h-full w-full object-cover">
                    </div>
                @else
                    <div class="flex aspect-[16/8] w-full flex-col items-center justify-center bg-gradient-to-br from-emerald-100 via-teal-50 to-emerald-50 text-emerald-700/60">
                        <svg class="h-16 w-16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 10h.01M15 10h.01M9 13h.01M15 13h.01"/></svg>
                        <span class="mt-2 text-sm font-semibold">{{ $property->typeLabel() }} · {{ $property->city }}</span>
                    </div>
                @endif
                @if ($property->photos->count() > 0)
                    <div class="grid grid-cols-2 gap-1 p-1 sm:grid-cols-4">
                        @foreach ($property->photos as $photo)
                            <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="block aspect-[4/3] overflow-hidden rounded-xl bg-slate-100">
                                <img src="{{ $photo->url() }}" alt="{{ $photo->caption ?: $property->name }}" loading="lazy" class="h-full w-full object-cover transition hover:scale-[1.03]">
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-12">
        <div class="space-y-10 lg:col-span-8">
            <section>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Tentang properti</h2>
                <div class="hk-prose mt-3">
                    @if ($property->description)
                        {!! nl2br(e($property->description)) !!}
                    @else
                        <p>Belum ada deskripsi untuk properti ini. Hubungi pengelola untuk informasi lebih lanjut.</p>
                    @endif
                </div>
            </section>

            @if ($property->facilities->count() > 0)
                <section>
                    <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Fasilitas properti</h2>
                    <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        @foreach ($property->facilities as $facility)
                            <div class="flex items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white px-3.5 py-3 text-sm font-medium text-slate-700">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                {{ $facility->name }}
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section id="unit">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Unit &amp; harga</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $dpInfo }}.</p>
                    </div>
                    @if ($property->booking_enabled)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Booking online aktif
                        </span>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold">Booking belum berhasil diproses:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 space-y-4">
                    @forelse ($units as $unit)
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-bold text-slate-900">{{ $unit['name'] }}</h3>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">{{ $unit['rental_type_label'] }}</span>
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $unit['status_label'] === 'Tersedia' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $unit['status_label'] }}</span>
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <span>Kapasitas {{ $unit['capacity'] }} orang</span>
                                        @if ($unit['size_sqm'])
                                            <span>Luas {{ $unit['size_sqm'] }} m²</span>
                                        @endif
                                        <span>Deposit {{ rupiah($unit['deposit']) }}</span>
                                    </div>
                                    @if ($unit['description'])
                                        <p class="mt-2 text-sm leading-6 text-slate-500">{{ $unit['description'] }}</p>
                                    @endif
                                    @if (count($unit['facilities']) > 0)
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach ($unit['facilities'] as $facility)
                                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700">{{ $facility }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <div class="shrink-0 sm:text-right">
                                    <p class="text-2xl font-extrabold text-slate-900">{{ rupiah($unit['price']) }}</p>
                                    <p class="text-xs font-medium text-slate-500">per {{ strtolower($unit['billing_cycle_label']) }}</p>
                                    @if ($unit['bookable'])
                                        <button type="button" @click="openFor({{ Js::from($unit) }})" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 sm:w-auto">
                                            Booking unit ini
                                        </button>
                                    @else
                                        <button type="button" disabled class="mt-3 inline-flex w-full cursor-not-allowed items-center justify-center rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-400 sm:w-auto">
                                            Tidak dapat dibooking
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center text-sm text-slate-500">
                            Belum ada unit yang terdaftar pada properti ini.
                        </div>
                    @endforelse
                </div>
            </section>

            <section id="tanya">
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Tertarik atau ingin survei?</h2>
                <p class="mt-1 text-sm text-slate-500">Tinggalkan pesan Anda, pengelola akan menghubungi melalui WhatsApp atau telepon.</p>
                <form action="{{ route('public.inquiries.store') }}" method="POST" class="mt-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    @csrf
                    <input type="hidden" name="property_id" value="{{ $property->id }}">
                    <div class="hidden" aria-hidden="true">
                        <label>Website</label>
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama lengkap</label>
                            <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Nomor WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Email <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Pesan</label>
                            <textarea name="message" rows="4" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20" placeholder="Contoh: Apakah unit masih tersedia bulan depan? Boleh survei akhir pekan?">{{ old('message') }}</textarea>
                        </div>
                    </div>
                    <button type="submit" class="mt-4 inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">Kirim pesan</button>
                    <p class="mt-3 text-xs leading-5 text-slate-500">
                        Dengan mengirim pesan, Anda menyetujui
                        <a href="{{ route('legal.privacy') }}" class="font-semibold text-emerald-700 hover:underline">Kebijakan Privasi</a> dan
                        <a href="{{ route('legal.terms') }}" class="font-semibold text-emerald-700 hover:underline">Syarat &amp; Ketentuan</a>.
                    </p>
                </form>
            </section>
        </div>

        <aside class="space-y-5 lg:col-span-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h3 class="text-base font-bold text-slate-900">Informasi booking</h3>
                <ul class="mt-4 space-y-3 text-sm text-slate-600">
                    <li class="flex gap-2.5"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span><span>Pilih unit, tanggal mulai, dan durasi sewa (tanpa prorata).</span></li>
                    <li class="flex gap-2.5"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span><span>Slot ditahan sementara maksimal {{ $property->booking_hold_minutes }} menit sampai Anda mengirim bukti pembayaran DP.</span></li>
                    <li class="flex gap-2.5"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span><span>{{ $dpInfo }}.</span></li>
                    <li class="flex gap-2.5"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span><span>Pembayaran DP dapat melalui QRIS atau transfer bank, lalu diverifikasi manual oleh pengelola.</span></li>
                </ul>
            </div>

            @if (count($bankAccounts) > 0)
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <h3 class="text-base font-bold text-slate-900">Rekening resmi</h3>
                    <div class="mt-3 space-y-3">
                        @foreach ($bankAccounts as $account)
                            <div class="rounded-xl bg-slate-50 px-3.5 py-3">
                                <p class="text-xs font-semibold text-slate-500">{{ $account['bank_name'] }}</p>
                                <p class="mt-0.5 font-mono text-base font-bold text-slate-900">{{ $account['account_number'] }}</p>
                                <p class="text-xs text-slate-500">a.n. {{ $account['account_holder'] }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Hanya bayar ke rekening dan QRIS resmi yang tercantum di halaman ini.</p>
                </div>
            @endif

            @if ($property->latitude && $property->longitude)
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-2 px-5 py-4">
                        <h3 class="text-base font-bold text-slate-900">Lokasi properti</h3>
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="text-xs font-semibold text-emerald-700 hover:underline">Buka di Google Maps</a>
                    </div>
                    <iframe
                        title="Peta lokasi {{ $property->name }}"
                        src="https://www.google.com/maps?q={{ $property->latitude }},{{ $property->longitude }}&amp;z=16&amp;output=embed"
                        class="h-64 w-full border-0"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>
                </div>
            @endif
        </aside>
    </div>

    {{-- Modal booking --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 sm:p-6" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="close()"></div>
        <div class="relative z-10 my-4 w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Booking <span x-text="unitName"></span></h3>
                    <p class="text-sm text-slate-500">{{ $property->name }} · slot ditahan {{ $property->booking_hold_minutes }} menit</p>
                </div>
                <button type="button" @click="close()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('public.booking.store') }}" method="POST" class="px-6 py-5">
                @csrf
                <input type="hidden" name="unit_id" :value="unitId">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal mulai / check-in</label>
                        <input type="date" name="start_date" x-model="startDate" min="{{ now()->toDateString() }}" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Durasi (<span x-text="cycleLabel.toLowerCase()"></span>)</label>
                        <select name="duration_count" x-model.number="duration" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            <template x-for="n in maxDuration" :key="n">
                                <option :value="n" x-text="n + ' ' + cycleLabel.toLowerCase()"></option>
                            </template>
                        </select>
                    </div>

                    <div class="sm:col-span-2 rounded-xl bg-emerald-50/70 p-4">
                        <div class="space-y-1.5 text-sm">
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-600">Harga sewa</span>
                                <span class="font-semibold text-slate-900"><span x-text="rupiah(price)"></span> / <span x-text="cycleLabel.toLowerCase()"></span></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-600">Total sewa <span x-text="'(' + duration + ' ' + cycleLabel.toLowerCase() + ')'"></span></span>
                                <span class="font-semibold text-slate-900" x-text="rupiah(totalRent)"></span>
                            </div>
                            <div class="flex justify-between gap-3 border-t border-emerald-200/70 pt-2">
                                <span class="font-semibold text-emerald-800">DP yang dibayar sekarang <span class="text-xs font-normal" x-text="'(' + dpInfo + ')'"></span></span>
                                <span class="text-base font-extrabold text-emerald-700" x-text="rupiah(dpAmount)"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-600">Sisa sewa periode pertama saat check-in</span>
                                <span class="font-semibold text-slate-900" x-text="rupiah(price - dpAmount)"></span>
                            </div>
                            <p class="pt-1 text-xs text-emerald-700/80">DP akan mengurangi tagihan sewa periode pertama setelah check-in dikonversi menjadi kontrak.</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama lengkap</label>
                        <input type="text" name="guest_name" value="{{ old('guest_name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Nomor WhatsApp</label>
                        <input type="text" name="guest_phone" value="{{ old('guest_phone') }}" required placeholder="08xxxxxxxxxx" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                        <input type="email" name="guest_email" value="{{ old('guest_email') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                        <p class="mt-1 text-xs text-slate-500">Kode booking dan tautan pembayaran dikirim ke email ini.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <p class="mt-4 text-xs leading-5 text-slate-500">
                    Dengan melanjutkan booking, Anda menyetujui
                    <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-emerald-700 hover:underline">Kebijakan Privasi</a> dan
                    <a href="{{ route('legal.terms') }}" target="_blank" class="font-semibold text-emerald-700 hover:underline">Syarat &amp; Ketentuan</a>.
                </p>

                <div class="mt-3 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="close()" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">Lanjut ke pembayaran DP</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
