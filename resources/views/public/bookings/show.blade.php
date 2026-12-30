@extends('layouts.public')

@section('content')
@php
    $statusStyles = [
        'pending_payment' => 'border-amber-200 bg-amber-50 text-amber-800',
        'waiting_verification' => 'border-sky-200 bg-sky-50 text-sky-800',
        'confirmed' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'converted' => 'border-teal-200 bg-teal-50 text-teal-800',
        'rejected' => 'border-rose-200 bg-rose-50 text-rose-800',
        'expired' => 'border-rose-200 bg-rose-50 text-rose-800',
        'cancelled' => 'border-slate-200 bg-slate-100 text-slate-700',
    ];
    $contactWa = wa_link(
        $property->whatsapp ?: site_setting('owner_whatsapp'),
        "Halo, saya ingin menanyakan booking {$booking->booking_code} untuk {$unit?->name} di {$property->name}."
    );
@endphp

<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Status booking</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Kode booking <span class="font-mono">{{ $booking->booking_code }}</span></h1>
        </div>
        <span class="inline-flex items-center rounded-full border px-3.5 py-1.5 text-sm font-semibold {{ $statusStyles[$booking->status] ?? 'border-slate-200 bg-slate-100 text-slate-700' }}">
            {{ $booking->statusLabel() }}
        </span>
    </div>

    @if ($booking->status === 'pending_payment' && $booking->expires_at)
        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:flex-row sm:items-center sm:justify-between" x-data="countdown('{{ $booking->expires_at->toIso8601String() }}')">
            <div>
                <p class="text-sm font-bold text-amber-900">Selesaikan pembayaran DP sebelum batas waktu</p>
                <p class="mt-0.5 text-sm text-amber-800">Slot unit Anda ditahan sementara. Setelah waktu habis, booking otomatis kedaluwarsa dan slot dilepas.</p>
            </div>
            <div class="shrink-0 rounded-xl bg-white px-4 py-2.5 text-center shadow-sm">
                <p class="text-[10px] font-bold tracking-wider text-amber-600 uppercase">Sisa waktu</p>
                <p class="font-mono text-2xl font-extrabold text-amber-900" x-text="label">--:--:--</p>
            </div>
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-7">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900">Detail booking</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Properti</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $property->name }}</dd>
                        <dd class="text-xs text-slate-500">{{ $property->city }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Unit</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $unit?->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Tanggal sewa</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->start_date->translatedFormat('d M Y') }} – {{ $booking->end_date->translatedFormat('d M Y') }}</dd>
                        <dd class="text-xs text-slate-500">{{ $booking->duration_count }} {{ strtolower($booking->cycleLabel()) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Pemesan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->guest_name }}</dd>
                        <dd class="text-xs text-slate-500">{{ $booking->guest_phone }} · {{ $booking->guest_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Harga sewa</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ rupiah($booking->rent_amount) }} / {{ strtolower($booking->cycleLabel()) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Total sewa {{ $booking->duration_count }} {{ strtolower($booking->cycleLabel()) }}</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ rupiah($booking->total_rent) }}</dd>
                    </div>
                </dl>

                <div class="mt-4 rounded-xl bg-emerald-50/70 p-4">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="font-semibold text-emerald-900">DP yang harus dibayar</span>
                        <span class="text-lg font-extrabold text-emerald-700">{{ rupiah($booking->dp_amount) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-emerald-800">DP mengurangi tagihan sewa periode pertama. Sisa yang dibayarkan saat check-in: <span class="font-semibold">{{ rupiah($booking->rent_amount - $booking->dp_amount) }}</span>.</p>
                </div>

                @if ($booking->notes)
                    <div class="mt-4">
                        <p class="text-xs font-medium text-slate-400">Catatan</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $booking->notes }}</p>
                    </div>
                @endif

                @if ($booking->rejection_reason)
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <span class="font-semibold">Alasan:</span> {{ $booking->rejection_reason }}
                    </div>
                @endif
            </section>

            @if (in_array($booking->status, ['rejected', 'expired', 'cancelled'], true))
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 text-center shadow-sm">
                    <p class="text-base font-bold text-slate-900">Booking ini tidak aktif</p>
                    <p class="mx-auto mt-1 max-w-lg text-sm text-slate-500">
                        @if ($booking->status === 'expired')
                            Batas waktu pembayaran telah terlewati sehingga slot unit dilepas.
                        @elseif ($booking->status === 'rejected')
                            Pembayaran DP ditolak oleh pengelola. Anda dapat membuat booking baru bila unit masih tersedia.
                        @else
                            Booking telah dibatalkan.
                        @endif
                    </p>
                    <a href="{{ route('public.properties.show', $property->slug) }}" class="mt-4 inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Kembali ke halaman properti</a>
                </section>
            @endif

            @if ($booking->status === 'waiting_verification')
                <section class="rounded-2xl border border-sky-200 bg-sky-50 p-6">
                    <h2 class="text-base font-bold text-sky-900">Bukti pembayaran sedang diverifikasi</h2>
                    <p class="mt-1 text-sm leading-6 text-sky-800">Terima kasih. Pengelola akan memeriksa pembayaran DP Anda. Slot unit tetap ditahan sampai proses verifikasi selesai. Anda dapat memantau halaman ini atau mengecek email untuk notifikasi.</p>
                    @if ($pendingPayment)
                        <div class="mt-4 rounded-xl bg-white/80 px-4 py-3 text-sm">
                            <p class="font-semibold text-slate-900">{{ rupiah($pendingPayment->amount) }} · {{ $pendingPayment->methodLabel() }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Dikirim {{ $pendingPayment->created_at?->translatedFormat('d M Y H:i') }}</p>
                            @if ($pendingPayment->notes)
                                <p class="mt-1 text-xs text-slate-500">Catatan: {{ $pendingPayment->notes }}</p>
                            @endif
                        </div>
                    @endif
                </section>
            @endif

            @if ($booking->status === 'confirmed')
                <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
                    <h2 class="text-base font-bold text-emerald-900">Pembayaran DP terverifikasi — booking terkonfirmasi!</h2>
                    <p class="mt-1 text-sm leading-6 text-emerald-800">Datang ke lokasi pada tanggal check-in (<span class="font-semibold">{{ $booking->start_date->translatedFormat('d M Y') }}</span>) dan tunjukkan kode booking ini. Saat check-in, pengelola akan mencatat kontrak sewa dan mengalokasikan DP Anda ke tagihan pertama.</p>
                </section>
            @endif

            @if ($booking->status === 'converted')
                <section class="rounded-2xl border border-teal-200 bg-teal-50 p-6">
                    <h2 class="text-base font-bold text-teal-900">Booking telah dikonversi menjadi kontrak sewa</h2>
                    <p class="mt-1 text-sm leading-6 text-teal-800">Anda sudah tercatat sebagai penghuni. Silakan cek email untuk tautan aktivasi portal penghuni agar dapat melihat tagihan dan riwayat pembayaran.</p>
                </section>
            @endif

            @if ($booking->status === 'pending_payment')
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900">Kirim bukti pembayaran DP</h2>
                    <p class="mt-1 text-sm text-slate-500">Bayar DP sebesar <span class="font-semibold text-slate-800">{{ rupiah($booking->dp_amount) }}</span> melalui QRIS atau transfer bank, lalu unggah bukti pembayaran di bawah ini.</p>

                    <form action="{{ route('public.booking.pay', $booking->guest_token) }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Metode pembayaran</label>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @if ($qrisData)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 p-3 text-sm font-medium text-slate-700 transition has-checked:border-emerald-500 has-checked:bg-emerald-50">
                                        <input type="radio" name="method" value="qris" @checked(old('method', $qrisData ? 'qris' : 'transfer') === 'qris') class="h-4 w-4 text-emerald-600">
                                        <span>QRIS <span class="block text-xs font-normal text-slate-500">Nominal otomatis {{ rupiah($booking->dp_amount) }}</span></span>
                                    </label>
                                @endif
                                @if (count($bankAccounts) > 0)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 p-3 text-sm font-medium text-slate-700 transition has-checked:border-emerald-500 has-checked:bg-emerald-50">
                                        <input type="radio" name="method" value="transfer" @checked(old('method', $qrisData ? 'qris' : 'transfer') === 'transfer') class="h-4 w-4 text-emerald-600">
                                        <span>Transfer bank <span class="block text-xs font-normal text-slate-500">Ke rekening resmi properti</span></span>
                                    </label>
                                @endif
                            </div>
                            @error('method')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Bukti pembayaran <span class="text-rose-500">*</span></label>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-600 outline-none file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100">
                            <p class="mt-1 text-xs text-slate-500">Format JPG, PNG, atau PDF, maksimal 5 MB. Pastikan nominal dan tujuan transfer terlihat jelas.</p>
                            @error('proof')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: transfer dari rekening a.n. Budi" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            @error('notes')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 sm:w-auto">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Saya sudah bayar — kirim bukti
                        </button>
                        <p class="text-xs text-slate-500">Konfirmasi dilakukan manual oleh pengelola setelah bukti diperiksa.</p>
                    </form>
                </section>
            @endif

            @if (in_array($booking->status, ['rejected', 'expired', 'cancelled'], true) && count($booking->payments) > 0)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900">Riwayat pembayaran</h2>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @foreach ($booking->payments as $payment)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span>
                                    <span class="font-semibold text-slate-800">{{ rupiah($payment->amount) }}</span>
                                    <span class="text-xs text-slate-500">· {{ $payment->methodLabel() }} · {{ $payment->created_at?->translatedFormat('d M Y H:i') }}</span>
                                </span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ $payment->statusLabel() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <aside class="space-y-5 lg:col-span-5">
            @if ($qrisData && $booking->status === 'pending_payment')
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 text-center shadow-sm">
                    <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Bayar dengan QRIS</p>
                    <h3 class="mt-1 text-base font-bold text-slate-900">{{ $qrisData['merchant_name'] }}</h3>
                    <p class="text-xs text-slate-500">{{ $qrisData['merchant_city'] }} · NMID terverifikasi</p>
                    <div class="mx-auto mt-4 w-full max-w-[280px] rounded-2xl border border-slate-200 bg-white p-3">
                        <img src="{{ $qrisData['image'] }}" alt="QRIS dinamis {{ rupiah($qrisData['amount']) }}" class="h-auto w-full">
                    </div>
                    <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ rupiah($qrisData['amount']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Nominal sudah terisi otomatis saat QRIS discan. Setelah membayar, unggah bukti pembayaran melalui formulir.</p>
                </div>
            @endif

            @if (count($bankAccounts) > 0 && $booking->status === 'pending_payment')
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" x-data="copyText()">
                    <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Transfer bank</p>
                    <div class="mt-3 space-y-3">
                        @foreach ($bankAccounts as $account)
                            <div class="rounded-xl bg-slate-50 px-4 py-3">
                                <p class="text-xs font-semibold text-slate-500">{{ $account['bank_name'] }}</p>
                                <div class="mt-1 flex items-center justify-between gap-3">
                                    <p class="font-mono text-base font-bold text-slate-900">{{ $account['account_number'] }}</p>
                                    <button type="button" @click="copy('{{ $account['account_number'] }}')" class="text-xs font-semibold text-emerald-700 hover:underline" x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
                                </div>
                                <p class="text-xs text-slate-500">a.n. {{ $account['account_holder'] }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Transfer tepat sebesar <span class="font-semibold text-slate-700">{{ rupiah($booking->dp_amount) }}</span>.</p>
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h3 class="text-base font-bold text-slate-900">Butuh bantuan?</h3>
                <p class="mt-1 text-sm leading-6 text-slate-500">Simpan kode booking <span class="font-mono font-semibold text-slate-700">{{ $booking->booking_code }}</span> dan tautan halaman ini. Hubungi pengelola bila mengalami kendala pembayaran.</p>
                <div class="mt-4 flex flex-col gap-2">
                    @if ($contactWa)
                        <a href="{{ $contactWa }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Hubungi pengelola (WhatsApp)</a>
                    @endif
                    <a href="{{ route('public.properties.show', $property->slug) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Lihat properti</a>
                </div>
            </div>

            @if ($booking->status === 'pending_payment')
                <form action="{{ route('public.booking.cancel', $booking->guest_token) }}" method="POST" onsubmit="return confirm('Batalkan booking ini dan lepaskan slot unit?');">
                    @csrf
                    <button type="submit" class="w-full rounded-xl px-4 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">Batalkan booking</button>
                </form>
            @endif
        </aside>
    </div>
</div>
@endsection
